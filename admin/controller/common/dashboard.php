<?php
class ControllerCommonDashboard extends Controller {
	public function index() {
		$this->load->language('common/dashboard');

		$this->document->setTitle($this->language->get('heading_title'));

		$data['user_token'] = $this->session->data['user_token'];
		
		$data['breadcrumbs'] = array();

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
		);
		
		// Check install directory exists
		if (is_dir(DIR_APPLICATION . 'install')) {
			$data['error_install'] = $this->language->get('error_install');
		} else {
			$data['error_install'] = '';
		}
		
		// summary cards: label, icon, colour and link (only when the user may open that page)
		$token = 'user_token=' . $this->session->data['user_token'];
		$data['stat_cards'] = array();

		foreach (array(
			array('sales',    'Total Sales',     'fa-shopping-bag',  'sale/order'),
			array('revenue',  'Total Revenue',   'fa-money',         'sale/order'),
			array('order',    'Total Orders',    'fa-shopping-cart', 'sale/order'),
			array('customer', 'Total Customers', 'fa-user',          'customer/customer'),
			array('product',  'Total Products',  'fa-cube',          'catalog/product')
		) as $card) {
			$data['stat_cards'][] = array(
				'key'   => $card[0],
				'title' => $card[1],
				'icon'  => $card[2],
				'href'  => $this->user->hasPermission('access', $card[3]) ? $this->url->link($card[3], $token, true) : ''
			);
		}

		// Dashboard Extensions
		$dashboards = array();

		$this->load->model('setting/extension');

		// Get a list of installed modules
		$extensions = $this->model_setting_extension->getInstalled('dashboard');
		
		// Add all the modules which have multiple settings for each module
		// these four tiles are replaced by the summary cards row in common/dashboard.twig
		foreach ($extensions as $code) {
			if (in_array($code, array('order', 'sale', 'customer', 'online'))) {
				continue;
			}

			if ($this->config->get('dashboard_' . $code . '_status') && $this->user->hasPermission('access', 'extension/dashboard/' . $code)) {
				$output = $this->load->controller('extension/dashboard/' . $code . '/dashboard');
				
				if ($output) {
					$dashboards[] = array(
						'code'       => $code,
						'width'      => $this->config->get('dashboard_' . $code . '_width'),
						'sort_order' => $this->config->get('dashboard_' . $code . '_sort_order'),
						'output'     => $output
					);
				}
			}
		}

		$sort_order = array();

		foreach ($dashboards as $key => $value) {
			$sort_order[$key] = $value['sort_order'];
		}

		array_multisort($sort_order, SORT_ASC, $dashboards);
		
		// Split the array so the columns width is not more than 12 on each row.
		$width = 0;
		$column = array();
		$data['rows'] = array();
		
		foreach ($dashboards as $dashboard) {
			$column[] = $dashboard;
			
			$width = ($width + $dashboard['width']);
			
			if ($width >= 12) {
				$data['rows'][] = $column;
				
				$width = 0;
				$column = array();
			}
		}

		// "Move storage directory" popup turned off on request; storage stays in system/storage/
		$data['security'] = '';
		
		// welcome banner: greet the signed-in admin by full name, fall back to the username
		$this->load->model('user/user');
		$user_info = $this->model_user_user->getUser($this->user->getId());
		$full_name = $user_info ? trim($user_info['firstname'] . ' ' . $user_info['lastname']) : '';
		$data['welcome_name'] = $full_name !== '' ? $full_name : $this->user->getUserName();

		$this->document->addStyle('view/stylesheet/bx-dashboard.css?v=39');
		$this->document->addStyle('view/stylesheet/bx-daterange.css?v=1');
		$this->document->addScript('view/javascript/bx-daterange.js?v=1');
		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		// Run currency update
		if ($this->config->get('config_currency_auto')) {
			$this->load->model('localisation/currency');

			$this->model_localisation_currency->refresh();
		}

		$this->response->setOutput($this->load->view('common/dashboard', $data));
	}

	// JSON totals for the summary cards over ?from=Y-m-d&to=Y-m-d (both empty = all time),
	// each compared with the period of the same length just before it.
	public function summary() {
		$json = array();

		$from = isset($this->request->get['from']) ? $this->request->get['from'] : '';
		$to = isset($this->request->get['to']) ? $this->request->get['to'] : '';

		$valid = function($date) {
			$d = DateTime::createFromFormat('Y-m-d', $date);

			return $d && $d->format('Y-m-d') === $date;
		};

		if (($from !== '' && !$valid($from)) || ($to !== '' && !$valid($to)) || ($from === '') !== ($to === '') || ($from !== '' && $from > $to)) {
			$json['error'] = 'Invalid date range';
		} else {
			$this->load->model('extension/dashboard/summary');

			$current = $this->model_extension_dashboard_summary->getTotals($from ?: null, $to ?: null);
			$previous = null;

			if ($from !== '') {
				$days = (int)((strtotime($to) - strtotime($from)) / 86400) + 1;
				$prev_to = date('Y-m-d', strtotime($from . ' -1 day'));
				$prev_from = date('Y-m-d', strtotime($from . ' -' . $days . ' days'));

				$previous = $this->model_extension_dashboard_summary->getTotals($prev_from, $prev_to);
			}

			foreach ($current as $key => $value) {
				$percentage = null;

				if ($previous && $previous[$key] > 0) {
					$percentage = round(($value - $previous[$key]) / $previous[$key] * 100);
				}

				$json[$key] = array(
					'total'      => ($key == 'revenue' ? $this->currency->getSymbolLeft($this->config->get('config_currency')) : '') . $this->shortNumber($value) . ($key == 'revenue' ? $this->currency->getSymbolRight($this->config->get('config_currency')) : ''),
					'percentage' => $percentage
				);
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	// JSON for the Top Selling Products and Low Stock cards: ?from=Y-m-d&to=Y-m-d
	public function insights() {
		$json = array();

		$from = isset($this->request->get['from']) ? (string)$this->request->get['from'] : '';
		$to = isset($this->request->get['to']) ? (string)$this->request->get['to'] : '';

		$valid = function($date) {
			$d = DateTime::createFromFormat('Y-m-d', $date);

			return $d && $d->format('Y-m-d') === $date;
		};

		if (!$valid($from) || !$valid($to) || $from > $to) {
			$json['error'] = 'Invalid date range';
		} else {
			$this->load->model('extension/dashboard/summary');
			$this->load->model('tool/image');

			$token = 'user_token=' . $this->session->data['user_token'];
			// url->link() escapes & for HTML; these links travel in JSON and are set as href by script
			$link = function($route, $args) { return str_replace('&amp;', '&', $this->url->link($route, $args, true)); };
			$currency = $this->config->get('config_currency');
			$thumb = function($image) {
				return $this->model_tool_image->resize(is_file(DIR_IMAGE . $image) ? $image : 'no_image.png', 40, 40);
			};

			if ($this->user->hasPermission('access', 'sale/order')) {
				$json['top'] = array();

				foreach ($this->model_extension_dashboard_summary->getTopProducts($from, $to) as $row) {
					$json['top'][] = array(
						'name'     => html_entity_decode($row['name'], ENT_QUOTES, 'UTF-8'),
						'image'    => $thumb($row['image']),
						'quantity' => (int)$row['quantity'],
						'revenue'  => $this->currency->format($row['revenue'], $currency),
						'href'     => $this->user->hasPermission('access', 'catalog/product') ? $link('catalog/product/edit', $token . '&product_id=' . $row['product_id']) : ''
					);
				}

				$json['orders_href'] = $link('sale/order', $token);
			}

			if ($this->user->hasPermission('access', 'catalog/product')) {
				$json['stock'] = $this->model_extension_dashboard_summary->getTotalLowStock();
				$json['stock']['items'] = array();
				$json['stock']['href'] = $link('catalog/product', $token . '&sort=p.quantity&order=ASC');

				foreach ($this->model_extension_dashboard_summary->getLowStock(5, 5) as $row) {
					$json['stock']['items'][] = array(
						'name'     => html_entity_decode($row['name'], ENT_QUOTES, 'UTF-8'),
						'image'    => $thumb($row['image']),
						'quantity' => (int)$row['quantity'],
						'href'     => $link('catalog/product/edit', $token . '&product_id=' . $row['product_id'])
					);
				}
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	// same K/M/B/T shortening the summary card extensions use
	private function shortNumber($value) {
		foreach (array(1000000000000 => 'T', 1000000000 => 'B', 1000000 => 'M', 1000 => 'K') as $limit => $suffix) {
			if ($value > $limit) {
				return round($value / $limit, 1) . $suffix;
			}
		}

		return (string)round($value);
	}
}
