<?php
class ControllerSaleOrder extends Controller {
	private $error = array();

	public function index() {
		$this->load->language('sale/order');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('sale/order');

		$this->getList();
	}

	public function add() {
		$this->load->language('sale/order');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('sale/order');

		$this->getForm();
	}

	public function edit() {
		$this->load->language('sale/order');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('sale/order');

		$this->getForm();
	}
	
	public function delete() {
		$this->load->language('sale/order');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->session->data['success'] = $this->language->get('text_success');

		$url = '';

		if (isset($this->request->get['filter_order_id'])) {
			$url .= '&filter_order_id=' . $this->request->get['filter_order_id'];
		}

		if (isset($this->request->get['filter_customer'])) {
			$url .= '&filter_customer=' . urlencode(html_entity_decode($this->request->get['filter_customer'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_order_status'])) {
			$url .= '&filter_order_status=' . $this->request->get['filter_order_status'];
		}
	
		if (isset($this->request->get['filter_order_status_id'])) {
			$url .= '&filter_order_status_id=' . $this->request->get['filter_order_status_id'];
		}
			
		if (isset($this->request->get['filter_total'])) {
			$url .= '&filter_total=' . $this->request->get['filter_total'];
		}

		if (isset($this->request->get['filter_date_added'])) {
			$url .= '&filter_date_added=' . $this->request->get['filter_date_added'];
		}

		if (isset($this->request->get['filter_date_modified'])) {
			$url .= '&filter_date_modified=' . $this->request->get['filter_date_modified'];
		}

		if (isset($this->request->get['filter_date_from'])) {
			$url .= '&filter_date_from=' . $this->request->get['filter_date_from'];
		}

		if (isset($this->request->get['filter_date_to'])) {
			$url .= '&filter_date_to=' . $this->request->get['filter_date_to'];
		}

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		if (isset($this->request->get['page'])) {
			$url .= '&page=' . $this->request->get['page'];
		}

		$this->response->redirect($this->url->link('sale/order', 'user_token=' . $this->session->data['user_token'] . $url, true));
	}
			
	protected function getList() {
		if (isset($this->request->get['filter_order_id'])) {
			$filter_order_id = $this->request->get['filter_order_id'];
		} else {
			$filter_order_id = '';
		}

		if (isset($this->request->get['filter_customer'])) {
			$filter_customer = $this->request->get['filter_customer'];
		} else {
			$filter_customer = '';
		}

		if (isset($this->request->get['filter_order_status'])) {
			$filter_order_status = $this->request->get['filter_order_status'];
		} else {
			$filter_order_status = '';
		}
		
		if (isset($this->request->get['filter_order_status_id'])) {
			$filter_order_status_id = $this->request->get['filter_order_status_id'];
		} else {
			$filter_order_status_id = '';
		}
		
		if (isset($this->request->get['filter_total'])) {
			$filter_total = $this->request->get['filter_total'];
		} else {
			$filter_total = '';
		}

		if (isset($this->request->get['filter_date_added'])) {
			$filter_date_added = $this->request->get['filter_date_added'];
		} else {
			$filter_date_added = '';
		}

		if (isset($this->request->get['filter_date_modified'])) {
			$filter_date_modified = $this->request->get['filter_date_modified'];
		} else {
			$filter_date_modified = '';
		}

		// date range picker; anything that is not YYYY-MM-DD is ignored (it goes into SQL)
		foreach (array('filter_date_from', 'filter_date_to') as $key) {
			$$key = (isset($this->request->get[$key]) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->request->get[$key])) ? $this->request->get[$key] : '';
		}

		// no range in the URL: this month by default ("All Time" sends filter_date_from=all, which the check above empties)
		if (!isset($this->request->get['filter_date_from'])) {
			$filter_date_from = date('Y-m-01');
			$filter_date_to = date('Y-m-t');
		}

		if (isset($this->request->get['sort'])) {
			$sort = $this->request->get['sort'];
		} else {
			$sort = 'o.order_id';
		}

		if (isset($this->request->get['order'])) {
			$order = $this->request->get['order'];
		} else {
			$order = 'DESC';
		}

		if (isset($this->request->get['page'])) {
			$page = $this->request->get['page'];
		} else {
			$page = 1;
		}

		$url = '';

		if (isset($this->request->get['filter_order_id'])) {
			$url .= '&filter_order_id=' . $this->request->get['filter_order_id'];
		}

		if (isset($this->request->get['filter_customer'])) {
			$url .= '&filter_customer=' . urlencode(html_entity_decode($this->request->get['filter_customer'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_order_status'])) {
			$url .= '&filter_order_status=' . $this->request->get['filter_order_status'];
		}
	
		if (isset($this->request->get['filter_order_status_id'])) {
			$url .= '&filter_order_status_id=' . $this->request->get['filter_order_status_id'];
		}
			
		if (isset($this->request->get['filter_total'])) {
			$url .= '&filter_total=' . $this->request->get['filter_total'];
		}

		if (isset($this->request->get['filter_date_added'])) {
			$url .= '&filter_date_added=' . $this->request->get['filter_date_added'];
		}

		if (isset($this->request->get['filter_date_modified'])) {
			$url .= '&filter_date_modified=' . $this->request->get['filter_date_modified'];
		}

		if (isset($this->request->get['filter_date_from'])) {
			$url .= '&filter_date_from=' . $this->request->get['filter_date_from'];
		}

		if (isset($this->request->get['filter_date_to'])) {
			$url .= '&filter_date_to=' . $this->request->get['filter_date_to'];
		}

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		if (isset($this->request->get['page'])) {
			$url .= '&page=' . $this->request->get['page'];
		}

		$data['breadcrumbs'] = array();

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('sale/order', 'user_token=' . $this->session->data['user_token'] . $url, true)
		);

		$data['invoice'] = $this->url->link('sale/order/invoice', 'user_token=' . $this->session->data['user_token'], true);
		$data['shipping'] = $this->url->link('sale/order/shipping', 'user_token=' . $this->session->data['user_token'], true);
		$data['add'] = $this->url->link('sale/order/add', 'user_token=' . $this->session->data['user_token'] . $url, true);
		$data['delete'] = str_replace('&amp;', '&', $this->url->link('sale/order/delete', 'user_token=' . $this->session->data['user_token'] . $url, true));

		$data['orders'] = array();

		$filter_data = array(
			'filter_order_id'        => $filter_order_id,
			'filter_customer'	     => $filter_customer,
			'filter_order_status'    => $filter_order_status,
			'filter_order_status_id' => $filter_order_status_id,
			'filter_total'           => $filter_total,
			'filter_date_added'      => $filter_date_added,
			'filter_date_modified'   => $filter_date_modified,
			'filter_date_from'       => $filter_date_from,
			'filter_date_to'         => $filter_date_to,
			'sort'                   => $sort,
			'order'                  => $order,
			'start'                  => ($page - 1) * $this->config->get('config_limit_admin'),
			'limit'                  => $this->config->get('config_limit_admin')
		);

		$order_total = $this->model_sale_order->getTotalOrders($filter_data);

		$results = $this->model_sale_order->getOrders($filter_data);

		// first few products of each order on this page, with thumbnails
		$this->load->model('tool/image');

		$order_products = $this->model_sale_order->getProductsByOrderIds(array_column($results, 'order_id'));

		// Score column: saved fraud checks for this page's phones (no BD Courier calls here; the page asks
		// fraudCheck() only for numbers never checked)
		$data['fraud_on'] = trim((string)$this->config->get('config_bdcourier_api_key')) !== '';
		$fraud_saved = $data['fraud_on'] ? $this->fraudSaved(array_map(array($this, 'fraudPhone'), array_column($results, 'telephone'))) : array();

		$sources = $this->orderSources(array_column($results, 'order_id'));

		foreach ($results as $result) {
			$products = array();
			$item_count = 0;

			if (isset($order_products[$result['order_id']])) {
				foreach ($order_products[$result['order_id']] as $product) {
					$item_count += (int)$product['quantity'];

					if (count($products) < 3) {
						$image = ($product['image'] && is_file(DIR_IMAGE . $product['image'])) ? $product['image'] : 'no_image.png';

						$products[] = array(
							'name'     => $product['name'],
							'quantity' => (int)$product['quantity'],
							'thumb'    => $this->model_tool_image->resize($image, 80, 80)
						);
					}
				}
			}

			$line_count = isset($order_products[$result['order_id']]) ? count($order_products[$result['order_id']]) : 0;

			// avatar image view/image/avatars/avatar-0..6.png from the name (same customer, same avatar); a different customer in the row above never shares it
			$avatar_key = utf8_strtolower(trim($result['customer']));
			$avatar = crc32($avatar_key) % 7;

			if (isset($prev_avatar_key) && $avatar_key !== $prev_avatar_key && $avatar === $prev_avatar) {
				$avatar = ($avatar + 1) % 7;
			}

			$prev_avatar_key = $avatar_key;
			$prev_avatar = $avatar;

			$fraud_phone = $data['fraud_on'] ? $this->fraudPhone($result['telephone']) : '';
			$fraud = isset($fraud_saved[$fraud_phone]) ? $fraud_saved[$fraud_phone] : null;

			$data['orders'][] = array(
				'fraud_phone'   => $fraud_phone,
				// last saved score: found, ratio, risk; 'today' false means the page asks BD Courier again (once) today
				'fraud'         => $fraud ? array(
					'found' => !empty($fraud['data']['found']),
					'ratio' => isset($fraud['data']['ratio']) ? $fraud['data']['ratio'] : 0,
					'total' => isset($fraud['data']['total']) ? (int)$fraud['data']['total'] : 0,
					'risk'  => isset($fraud['data']['risk']) ? $fraud['data']['risk'] : 'new',
					'today' => $fraud['today']
				) : null,
				'products'      => $products,
				'more_products' => max(0, $line_count - 1),
				'item_count'    => $item_count,
				'order_id'      => $result['order_id'],
				'source'        => isset($sources[$result['order_id']]) ? $sources[$result['order_id']] : null,
				'customer'      => $result['customer'],
				'avatar'        => $avatar,
				'telephone'     => $result['telephone'],
				'payment_method'=> $result['payment_method'],
				'order_status'  => $result['order_status'] ? $result['order_status'] : $this->language->get('text_draft'),
				'tone'          => $this->statusTone($result['order_status']),
				'total'         => $this->currency->format($result['total'], $result['currency_code'], $result['currency_value']),
				'date_added'    => date($this->language->get('date_format_short'), strtotime($result['date_added'])),
				'time_added'    => date('g:i A', strtotime($result['date_added'])),
				'date_modified' => date($this->language->get('date_format_short'), strtotime($result['date_modified'])),
				'shipping_code' => $result['shipping_code'],
				'view'          => $this->url->link('sale/order/info', 'user_token=' . $this->session->data['user_token'] . '&order_id=' . $result['order_id'] . $url, true),
				'edit'          => $this->url->link('sale/order/edit', 'user_token=' . $this->session->data['user_token'] . '&order_id=' . $result['order_id'] . $url, true)
			);
		}

		$data['user_token'] = $this->session->data['user_token'];

		if (isset($this->error['warning'])) {
			$data['error_warning'] = $this->error['warning'];
		} else {
			$data['error_warning'] = '';
		}

		if (isset($this->session->data['success'])) {
			$data['success'] = $this->session->data['success'];

			unset($this->session->data['success']);
		} else {
			$data['success'] = '';
		}
		
		if (isset($this->request->post['selected'])) {
			$data['selected'] = (array)$this->request->post['selected'];
		} else {
			$data['selected'] = array();
		}

		$url = '';

		if (isset($this->request->get['filter_order_id'])) {
			$url .= '&filter_order_id=' . $this->request->get['filter_order_id'];
		}

		if (isset($this->request->get['filter_customer'])) {
			$url .= '&filter_customer=' . urlencode(html_entity_decode($this->request->get['filter_customer'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_order_status'])) {
			$url .= '&filter_order_status=' . $this->request->get['filter_order_status'];
		}
		
		if (isset($this->request->get['filter_order_status_id'])) {
			$url .= '&filter_order_status_id=' . $this->request->get['filter_order_status_id'];
		}
			
		if (isset($this->request->get['filter_total'])) {
			$url .= '&filter_total=' . $this->request->get['filter_total'];
		}

		if (isset($this->request->get['filter_date_added'])) {
			$url .= '&filter_date_added=' . $this->request->get['filter_date_added'];
		}

		if (isset($this->request->get['filter_date_modified'])) {
			$url .= '&filter_date_modified=' . $this->request->get['filter_date_modified'];
		}

		if (isset($this->request->get['filter_date_from'])) {
			$url .= '&filter_date_from=' . $this->request->get['filter_date_from'];
		}

		if (isset($this->request->get['filter_date_to'])) {
			$url .= '&filter_date_to=' . $this->request->get['filter_date_to'];
		}

		if ($order == 'ASC') {
			$url .= '&order=DESC';
		} else {
			$url .= '&order=ASC';
		}

		if (isset($this->request->get['page'])) {
			$url .= '&page=' . $this->request->get['page'];
		}

		$data['sort_order'] = $this->url->link('sale/order', 'user_token=' . $this->session->data['user_token'] . '&sort=o.order_id' . $url, true);
		$data['sort_customer'] = $this->url->link('sale/order', 'user_token=' . $this->session->data['user_token'] . '&sort=customer' . $url, true);
		$data['sort_status'] = $this->url->link('sale/order', 'user_token=' . $this->session->data['user_token'] . '&sort=order_status' . $url, true);
		$data['sort_total'] = $this->url->link('sale/order', 'user_token=' . $this->session->data['user_token'] . '&sort=o.total' . $url, true);
		$data['sort_date_added'] = $this->url->link('sale/order', 'user_token=' . $this->session->data['user_token'] . '&sort=o.date_added' . $url, true);
		$data['sort_date_modified'] = $this->url->link('sale/order', 'user_token=' . $this->session->data['user_token'] . '&sort=o.date_modified' . $url, true);

		$url = '';

		if (isset($this->request->get['filter_order_id'])) {
			$url .= '&filter_order_id=' . $this->request->get['filter_order_id'];
		}

		if (isset($this->request->get['filter_customer'])) {
			$url .= '&filter_customer=' . urlencode(html_entity_decode($this->request->get['filter_customer'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_order_status'])) {
			$url .= '&filter_order_status=' . $this->request->get['filter_order_status'];
		}
		
		if (isset($this->request->get['filter_order_status_id'])) {
			$url .= '&filter_order_status_id=' . $this->request->get['filter_order_status_id'];
		}
			
		if (isset($this->request->get['filter_total'])) {
			$url .= '&filter_total=' . $this->request->get['filter_total'];
		}

		if (isset($this->request->get['filter_date_added'])) {
			$url .= '&filter_date_added=' . $this->request->get['filter_date_added'];
		}

		if (isset($this->request->get['filter_date_modified'])) {
			$url .= '&filter_date_modified=' . $this->request->get['filter_date_modified'];
		}

		if (isset($this->request->get['filter_date_from'])) {
			$url .= '&filter_date_from=' . $this->request->get['filter_date_from'];
		}

		if (isset($this->request->get['filter_date_to'])) {
			$url .= '&filter_date_to=' . $this->request->get['filter_date_to'];
		}

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		$pagination = new Pagination();
		$pagination->total = $order_total;
		$pagination->page = $page;
		$pagination->limit = $this->config->get('config_limit_admin');
		$pagination->url = $this->url->link('sale/order', 'user_token=' . $this->session->data['user_token'] . $url . '&page={page}', true);

		$data['pagination'] = $pagination->render();

		$data['results'] = sprintf($this->language->get('text_pagination'), ($order_total) ? (($page - 1) * $this->config->get('config_limit_admin')) + 1 : 0, ((($page - 1) * $this->config->get('config_limit_admin')) > ($order_total - $this->config->get('config_limit_admin'))) ? $order_total : ((($page - 1) * $this->config->get('config_limit_admin')) + $this->config->get('config_limit_admin')), $order_total, ceil($order_total / $this->config->get('config_limit_admin')));

		$data['filter_order_id'] = $filter_order_id;
		$data['filter_customer'] = $filter_customer;
		$data['filter_order_status'] = $filter_order_status;
		$data['filter_order_status_id'] = $filter_order_status_id;
		$data['filter_total'] = $filter_total;
		$data['filter_date_added'] = $filter_date_added;
		$data['filter_date_modified'] = $filter_date_modified;
		$data['filter_date_from'] = $filter_date_from;
		$data['filter_date_to'] = $filter_date_to;

		$data['sort'] = $sort;
		$data['order'] = $order;

		$this->load->model('localisation/order_status');

		$data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();

		// redesigned list: status tabs, active-filter chips (view/template/sale/order_list.twig, view/stylesheet/bx-orders.css)
		$this->document->addStyle('view/stylesheet/bx-orders.css?v=20');
		$this->document->addStyle('view/stylesheet/bx-fraud.css?v=6');
		$this->document->addScript('view/javascript/bx-fraud.js?v=7');
		$this->document->addStyle('view/stylesheet/bx-daterange.css?v=1');
		$this->document->addScript('view/javascript/bx-daterange.js?v=1');

		$token = 'user_token=' . $this->session->data['user_token'];
		$filter_keys = array('filter_order_id', 'filter_customer', 'filter_order_status_id', 'filter_total', 'filter_date_added', 'filter_date_modified', 'filter_date_from', 'filter_date_to');

		// keeps current filters and sort, minus the given keys; always back to page 1
		$build_url = function ($skip) use ($filter_keys) {
			$url = '';

			foreach (array_merge($filter_keys, array('sort', 'order')) as $key) {
				if (!in_array($key, $skip) && isset($this->request->get[$key]) && $this->request->get[$key] !== '') {
					$url .= '&' . $key . '=' . urlencode(html_entity_decode($this->request->get[$key], ENT_QUOTES, 'UTF-8'));
				}
			}

			return $url;
		};

		$status_counts = $this->model_sale_order->getOrderStatusCounts($filter_data); // counts follow the date range

		// status 0: checkout started but never finished; its own tab, not part of "All"
		$abandoned_count = isset($status_counts[0]) ? $status_counts[0] : 0;
		unset($status_counts[0]);

		$data['status_tabs'] = array();

		$data['status_tabs'][] = array(
			'name'   => $this->language->get('text_all_orders'),
			'count'  => array_sum($status_counts),
			'href'   => $this->url->link('sale/order', $token . $build_url(array('filter_order_status_id')), true),
			'active' => $filter_order_status_id === '',
			'tone'   => 'all'
		);

		$status_names = array();

		foreach ($data['order_statuses'] as $order_status) {
			$status_names[(int)$order_status['order_status_id']] = $order_status['name'];
		}

		arsort($status_counts); // busiest status first

		foreach ($status_counts as $order_status_id => $count) {
			if (!isset($status_names[$order_status_id])) {
				continue;
			}

			$data['status_tabs'][] = array(
				'name'   => $status_names[$order_status_id],
				'count'  => $count,
				'href'   => $this->url->link('sale/order', $token . $build_url(array('filter_order_status_id')) . '&filter_order_status_id=' . $order_status_id, true),
				'active' => (string)$filter_order_status_id === (string)$order_status_id,
				'tone'   => $this->statusTone($status_names[$order_status_id])
			);
		}

		// tabs under the page title: real orders | draft orders (abandoned checkouts)
		$data['list_tabs'] = array(
			array(
				'name'   => $this->language->get('text_orders_tab'),
				'count'  => array_sum($status_counts),
				'href'   => $this->url->link('sale/order', $token . $build_url(array('filter_order_status_id')), true),
				'active' => (string)$filter_order_status_id !== '0'
			),
			array(
				'name'   => $this->language->get('text_abandoned'),
				'count'  => $abandoned_count,
				'href'   => $this->url->link('sale/order', $token . $build_url(array('filter_order_status_id')) . '&filter_order_status_id=0', true),
				'active' => (string)$filter_order_status_id === '0'
			)
		);

		// chips for active filters (status shows as the active tab, so it has no chip)
		$chip_labels = array(
			'filter_order_id'      => $this->language->get('entry_order_id'),
			'filter_customer'      => $this->language->get('entry_customer'),
			'filter_total'         => $this->language->get('entry_total'),
			'filter_date_added'    => $this->language->get('entry_date_added'),
			'filter_date_modified' => $this->language->get('entry_date_modified')
		);

		$data['filter_chips'] = array();

		foreach ($chip_labels as $key => $label) {
			if (isset($this->request->get[$key]) && $this->request->get[$key] !== '') {
				$data['filter_chips'][] = array(
					'label'  => $label,
					'value'  => $this->request->get[$key],
					'remove' => $this->url->link('sale/order', $token . $build_url(array($key)), true)
				);
			}
		}

		$data['clear_filters'] = $this->url->link('sale/order', $token, true);
		$data['order_total'] = $order_total;

		// API login
		$data['catalog'] = $this->request->server['HTTPS'] ? HTTPS_CATALOG : HTTP_CATALOG;
		
		// API login
		$this->load->model('user/api');

		$api_info = $this->model_user_api->getApi($this->config->get('config_api_id'));

		if ($api_info && $this->user->hasPermission('modify', 'sale/order')) {
			$session = new Session($this->config->get('session_engine'), $this->registry);
			
			$session->start();
					
			$this->model_user_api->deleteApiSessionBySessonId($session->getId());
			
			$this->model_user_api->addApiSession($api_info['api_id'], $session->getId(), $this->request->server['REMOTE_ADDR']);
			
			$session->data['api_id'] = $api_info['api_id'];

			$data['api_token'] = $session->getId();
		} else {
			$data['api_token'] = '';
		}

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('sale/order_list', $data));
	}

	// colour group for a status pill on the order list; matched by name so renamed or new statuses still get a colour
	private function statusTone($name) {
		$name = utf8_strtolower((string)$name);

		$tones = array(
			'danger'  => array('cancel', 'fail', 'denied', 'refund', 'revers', 'chargeback', 'void', 'expired', 'fraud'),
			'warning' => array('pending', 'review', 'hold', 'await'),
			'success' => array('complete', 'deliver', 'picked'),
			'info'    => array('shipped', 'dispatch', 'courier'),
			'primary' => array('process', 'contact', 'confirm')
		);

		// "Fraud Review" and "Canceled Reversal" need a look, not a dead end
		if (strpos($name, 'review') !== false || strpos($name, 'reversal') !== false) {
			return 'warning';
		}

		foreach ($tones as $tone => $words) {
			foreach ($words as $word) {
				if (strpos($name, $word) !== false) {
					return $tone;
				}
			}
		}

		return 'neutral';
	}
		
	// Add / Edit Order page: customers whose phone matches what is typed (registered customers first, then past guest buyers),
	// with their last delivery address and area. Phones are compared as digits without the +880 / 0 prefix.
	public function customerLookup() {
		$json = array();

		$digits = isset($this->request->get['phone']) ? preg_replace('/\D/', '', $this->request->get['phone']) : '';
		$core = preg_replace('/^(880|0)+/', '', $digits);

		if (strlen($core) >= 4 && $this->user->hasPermission('modify', 'sale/order')) {
			$phone_sql = "REPLACE(REPLACE(REPLACE(REPLACE(%s, ' ', ''), '-', ''), '+', ''), '.', '') LIKE '%%" . $this->db->escape($core) . "%%'";
			$seen = array();

			$customers = $this->db->query("SELECT customer_id, customer_group_id, firstname, lastname, email, telephone FROM `" . DB_PREFIX . "customer` WHERE status = '1' AND " . sprintf($phone_sql, 'telephone') . " ORDER BY date_added DESC LIMIT 5");

			foreach ($customers->rows as $customer) {
				// latest order for the address, plus the order count (plain subquery: the live server may be MySQL 5.7, no window functions)
				$last = $this->db->query("SELECT shipping_address_1, payment_address_1, shipping_code, (SELECT COUNT(*) FROM `" . DB_PREFIX . "order` WHERE customer_id = '" . (int)$customer['customer_id'] . "' AND order_status_id > '0') AS orders FROM `" . DB_PREFIX . "order` WHERE customer_id = '" . (int)$customer['customer_id'] . "' AND order_status_id > '0' ORDER BY order_id DESC LIMIT 1");

				$json[] = array(
					'customer_id'       => (int)$customer['customer_id'],
					'customer_group_id' => (int)$customer['customer_group_id'],
					'name'              => html_entity_decode(trim($customer['firstname'] . ' ' . $customer['lastname']), ENT_QUOTES, 'UTF-8'),
					'email'             => html_entity_decode($customer['email'], ENT_QUOTES, 'UTF-8'),
					'telephone'         => $customer['telephone'],
					'address'           => $last->num_rows ? html_entity_decode($last->row['shipping_address_1'] ?: $last->row['payment_address_1'], ENT_QUOTES, 'UTF-8') : '',
					'shipping_code'     => $last->num_rows ? $last->row['shipping_code'] : '',
					'orders'            => $last->num_rows ? (int)$last->row['orders'] : 0
				);

				$seen[preg_replace('/^(880|0)+/', '', preg_replace('/\D/', '', $customer['telephone']))] = true;
			}

			// guests: one row per phone, from their latest order
			$guests = $this->db->query("SELECT o.firstname, o.lastname, o.email, o.telephone, o.shipping_address_1, o.payment_address_1, o.shipping_code, g.orders FROM `" . DB_PREFIX . "order` o JOIN (SELECT MAX(order_id) AS order_id, COUNT(*) AS orders FROM `" . DB_PREFIX . "order` WHERE customer_id = '0' AND order_status_id > '0' AND " . sprintf($phone_sql, 'telephone') . " GROUP BY telephone) g ON (g.order_id = o.order_id) ORDER BY o.order_id DESC LIMIT 8");

			foreach ($guests->rows as $guest) {
				$key = preg_replace('/^(880|0)+/', '', preg_replace('/\D/', '', $guest['telephone']));

				if (isset($seen[$key]) || count($json) >= 8) {
					continue;
				}

				$seen[$key] = true;

				$json[] = array(
					'customer_id'       => 0,
					'customer_group_id' => 0,
					'name'              => html_entity_decode(trim($guest['firstname'] . ' ' . $guest['lastname']), ENT_QUOTES, 'UTF-8'),
					'email'             => html_entity_decode($guest['email'], ENT_QUOTES, 'UTF-8'),
					'telephone'         => $guest['telephone'],
					'address'           => html_entity_decode($guest['shipping_address_1'] ?: $guest['payment_address_1'], ENT_QUOTES, 'UTF-8'),
					'shipping_code'     => $guest['shipping_code'],
					'orders'            => (int)$guest['orders']
				);
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	// Fraud checker: courier delivery history for a phone number from BD Courier (api.bdcourier.com/courier-check).
	// The API key stays on the server (System › Settings › Fraud checker). Answers are kept in DB_PREFIX . fraud_check.
	// Automatic checks (Score column, order details, Add / Edit Order) ask BD Courier once per number, then reuse the saved answer.
	// refresh=1 (the admin's Fraud check button on the Orders list) asks again, at most once a day per number.
	// Used by view/javascript/bx-fraud.js.
	public function fraudCheck() {
		$json = array();

		$key = trim((string)$this->config->get('config_bdcourier_api_key'));
		$digits = $this->fraudPhone(isset($this->request->get['phone']) ? $this->request->get['phone'] : '');

		if (!$this->user->hasPermission('access', 'sale/order')) {
			$json['error'] = 'You do not have permission to check customers.';
		} elseif ($key === '') {
			$json['error'] = 'no_key';
			$json['settings'] = str_replace('&amp;', '&', $this->url->link('setting/setting', 'user_token=' . $this->session->data['user_token'], true));
		} elseif (!preg_match('/^01\d{9}$/', $digits)) {
			$json['error'] = 'Enter an 11-digit Bangladeshi mobile number (01XXXXXXXXX).';
		} else {
			$saved = $this->fraudSaved(array($digits));

			$refresh = !empty($this->request->get['refresh']);

			if (isset($saved[$digits]) && ($saved[$digits]['today'] || !$refresh)) {
				$json = $saved[$digits]['data'];
				$json['cached'] = true;
				$json['today'] = $saved[$digits]['today'];
			} elseif (!$refresh && ($down = $this->cache->get('bx_fraud_down.' . floor(time() / 300)))) {
				// BD Courier failed in the last few minutes: answer at once instead of every list load waiting 10 s per number
				$json['error'] = $down;
			} else {
				$curl = curl_init('https://api.bdcourier.com/courier-check');

				curl_setopt_array($curl, array(
					CURLOPT_POST           => true,
					CURLOPT_POSTFIELDS     => json_encode(array('phone' => $digits)),
					CURLOPT_HTTPHEADER     => array('Content-Type: application/json', 'Accept: application/json', 'Authorization: Bearer ' . $key),
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_CONNECTTIMEOUT => 5,
					CURLOPT_TIMEOUT        => 10
				));

				$body = curl_exec($curl);
				$status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
				$curl_error = curl_error($curl);

				curl_close($curl);

				$response = is_string($body) ? json_decode($body, true) : null;

				if ($body === false) {
					$json['error'] = 'Could not reach BD Courier (' . $curl_error . '). Try again in a moment.';
				} elseif ($status == 401 || $status == 403) {
					$json['error'] = 'BD Courier refused the API key. Check it in System › Settings › Fraud checker.';
				} elseif (!is_array($response)) {
					$json['error'] = 'BD Courier sent an unexpected answer (HTTP ' . $status . ').';
				} elseif (isset($response['status']) && $response['status'] == 'error') {
					// "Phone number not found": no courier has delivered to this number yet
					$json = array('phone' => $digits, 'found' => false, 'message' => isset($response['message']) ? (string)$response['message'] : '');
				} else {
					$json = $this->fraudSummary($digits, $response);
				}

				// a failure is remembered for this 5-minute slot (the slot is in the key), so the Score column stops asking
				if (isset($json['error'])) {
					$this->cache->set('bx_fraud_down.' . floor(time() / 300), $json['error']);
				}

				// keep answers about the number (found or not) for the rest of the day, never errors
				if (!isset($json['error'])) {
					$json['checked'] = date('d/m/Y H:i');

					$this->db->query("REPLACE INTO `" . DB_PREFIX . "fraud_check` SET phone = '" . $this->db->escape($digits) . "', data = '" . $this->db->escape(json_encode($json)) . "', date_checked = NOW()");
				}
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	// 8801712345678 / +880 1712-345678 / 1712345678 / 01712345678 -> 01712345678 ('' if it is not a BD mobile number)
	private function fraudPhone($raw) {
		$digits = preg_replace('/\D/', '', (string)$raw);

		if (strpos($digits, '880') === 0) {
			$digits = substr($digits, 3);
		}

		if (strlen($digits) == 10 && $digits[0] == '1') {
			$digits = '0' . $digits;
		}

		return preg_match('/^01\d{9}$/', $digits) ? $digits : '';
	}

	// order_id => array(code, label, title) for the order list's source logo, in one query for the whole page.
	// Orders saved before sources were recorded: the social app's in-app browser in their user agent, if any.
	private function orderSources($order_ids) {
		$order_ids = array_filter(array_map('intval', $order_ids));

		if (!$order_ids) {
			return array();
		}

		require_once(DIR_SYSTEM . 'library/bx_order_source.php');

		try {
			$rows = $this->db->query("SELECT o.order_id, o.user_agent, os.source, os.detail FROM `" . DB_PREFIX . "order` o LEFT JOIN `" . DB_PREFIX . "order_source` os ON (os.order_id = o.order_id) WHERE o.order_id IN (" . implode(',', $order_ids) . ")")->rows;
		} catch (\Exception $e) {
			return array(); // order_source not created yet (Database setup not run): the list works without logos
		}

		$sources = array();

		foreach ($rows as $row) {
			$code = $row['source'] ? $row['source'] : BxOrderSource::fromUserAgent($row['user_agent']);
			$detail = $row['source'] ? $row['detail'] : 'In-app browser';

			if (!$code || !isset(BxOrderSource::$labels[$code])) {
				continue;
			}

			$sources[$row['order_id']] = array(
				'code'  => $code,
				'label' => BxOrderSource::$labels[$code],
				'title' => BxOrderSource::$labels[$code] . ($detail !== '' ? ' · ' . $detail : '')
			);
		}

		return $sources;
	}

	// saved checks for these numbers: phone => array('data' => ..., 'today' => checked today?). Creates the table on first use.
	private function fraudSaved($phones) {
		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "fraud_check` (`phone` CHAR(11) NOT NULL, `data` TEXT NOT NULL, `date_checked` DATETIME NOT NULL, PRIMARY KEY (`phone`)) ENGINE=MyISAM DEFAULT CHARSET=utf8");

		$saved = array();
		$phones = array_unique(array_filter($phones));

		if ($phones) {
			$query = $this->db->query("SELECT phone, data, DATE(date_checked) = CURDATE() AS today FROM `" . DB_PREFIX . "fraud_check` WHERE phone IN ('" . implode("','", array_map(array($this->db, 'escape'), $phones)) . "')");

			foreach ($query->rows as $row) {
				$saved[$row['phone']] = array('data' => json_decode($row['data'], true), 'today' => (bool)$row['today']);
			}
		}

		return $saved;
	}

	// BD Courier answer -> what the order pages show: overall ratio, a risk level, one line per courier, merchant reports
	private function fraudSummary($phone, $response) {
		$data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
		$summary = isset($data['summary']) && is_array($data['summary']) ? $data['summary'] : array();

		$couriers = array();

		foreach ($data as $code => $courier) {
			// couriers with no parcels stay in the list: the Orders list report shows every courier (the order pages hide empty ones)
			if ($code === 'summary' || !is_array($courier)) {
				continue;
			}

			$couriers[] = array(
				'name'      => isset($courier['name']) ? (string)$courier['name'] : (string)$code,
				'logo'      => isset($courier['logo']) && preg_match('#^https://#', $courier['logo']) ? (string)$courier['logo'] : '',
				'total'     => isset($courier['total_parcel']) ? (int)$courier['total_parcel'] : 0,
				'success'   => isset($courier['success_parcel']) ? (int)$courier['success_parcel'] : 0,
				'cancelled' => isset($courier['cancelled_parcel']) ? (int)$courier['cancelled_parcel'] : 0,
				'ratio'     => isset($courier['success_ratio']) ? round((float)$courier['success_ratio'], 1) : 0
			);
		}

		usort($couriers, function ($a, $b) { return $b['total'] - $a['total']; });

		$total = isset($summary['total_parcel']) ? (int)$summary['total_parcel'] : 0;
		$ratio = isset($summary['success_ratio']) ? round((float)$summary['success_ratio'], 1) : 0;

		$reports = array();

		if (!empty($response['reports']) && is_array($response['reports'])) {
			foreach ($response['reports'] as $report) {
				$reports[] = array(
					'name'    => isset($report['name']) ? (string)$report['name'] : '',
					'details' => isset($report['details']) ? (string)$report['details'] : '',
					'courier' => isset($report['courierName']) ? (string)$report['courierName'] : '',
					'date'    => !empty($report['created_at']) ? date('d/m/Y', strtotime($report['created_at'])) : ''
				);
			}
		}

		// risk: merchant fraud reports or a poor delivery record; no history at all is "new"
		if ($reports || ($total >= 3 && $ratio < 50)) {
			$risk = 'high';
		} elseif ($total == 0) {
			$risk = 'new';
		} elseif ($ratio < 80) {
			$risk = 'medium';
		} else {
			$risk = 'low';
		}

		return array(
			'phone'     => $phone,
			'found'     => true,
			'risk'      => $risk,
			'total'     => $total,
			'success'   => isset($summary['success_parcel']) ? (int)$summary['success_parcel'] : 0,
			'cancelled' => isset($summary['cancelled_parcel']) ? (int)$summary['cancelled_parcel'] : 0,
			'ratio'     => $ratio,
			'couriers'  => $couriers,
			'reports'   => $reports,
			'checked'   => date('d/m/Y H:i')
		);
	}

	public function getForm() {
		$data['text_form'] = !isset($this->request->get['order_id']) ? $this->language->get('text_add') : $this->language->get('text_edit');

		$url = '';

		if (isset($this->request->get['filter_order_id'])) {
			$url .= '&filter_order_id=' . $this->request->get['filter_order_id'];
		}

		if (isset($this->request->get['filter_customer'])) {
			$url .= '&filter_customer=' . urlencode(html_entity_decode($this->request->get['filter_customer'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_order_status'])) {
			$url .= '&filter_order_status=' . $this->request->get['filter_order_status'];
		}
		
		if (isset($this->request->get['filter_order_status_id'])) {
			$url .= '&filter_order_status_id=' . $this->request->get['filter_order_status_id'];
		}
			
		if (isset($this->request->get['filter_total'])) {
			$url .= '&filter_total=' . $this->request->get['filter_total'];
		}

		if (isset($this->request->get['filter_date_added'])) {
			$url .= '&filter_date_added=' . $this->request->get['filter_date_added'];
		}

		if (isset($this->request->get['filter_date_modified'])) {
			$url .= '&filter_date_modified=' . $this->request->get['filter_date_modified'];
		}

		if (isset($this->request->get['filter_date_from'])) {
			$url .= '&filter_date_from=' . $this->request->get['filter_date_from'];
		}

		if (isset($this->request->get['filter_date_to'])) {
			$url .= '&filter_date_to=' . $this->request->get['filter_date_to'];
		}

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		if (isset($this->request->get['page'])) {
			$url .= '&page=' . $this->request->get['page'];
		}

		$data['breadcrumbs'] = array();

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('sale/order', 'user_token=' . $this->session->data['user_token'] . $url, true)
		);

		$data['cancel'] = $this->url->link('sale/order', 'user_token=' . $this->session->data['user_token'] . $url, true);

		$data['user_token'] = $this->session->data['user_token'];

		if (isset($this->request->get['order_id'])) {
			$order_info = $this->model_sale_order->getOrder($this->request->get['order_id']);
		}

		if (!empty($order_info)) {
			$data['order_id'] = (int)$this->request->get['order_id'];
			$data['store_id'] = $order_info['store_id'];
			$data['store_url'] = $this->request->server['HTTPS'] ? HTTPS_CATALOG : HTTP_CATALOG;

			$data['customer'] = $order_info['customer'];
			$data['customer_id'] = $order_info['customer_id'];
			$data['customer_group_id'] = $order_info['customer_group_id'];
			$data['firstname'] = $order_info['firstname'];
			$data['lastname'] = $order_info['lastname'];
			$data['email'] = $order_info['email'];
			$data['telephone'] = $order_info['telephone'];
			$data['account_custom_field'] = $order_info['custom_field'];

			$this->load->model('customer/customer');

			$data['addresses'] = $this->model_customer_customer->getAddresses($order_info['customer_id']);

			$data['payment_firstname'] = $order_info['payment_firstname'];
			$data['payment_lastname'] = $order_info['payment_lastname'];
			$data['payment_company'] = $order_info['payment_company'];
			$data['payment_address_1'] = $order_info['payment_address_1'];
			$data['payment_address_2'] = $order_info['payment_address_2'];
			$data['payment_city'] = $order_info['payment_city'];
			$data['payment_postcode'] = $order_info['payment_postcode'];
			$data['payment_country_id'] = $order_info['payment_country_id'];
			$data['payment_zone_id'] = $order_info['payment_zone_id'];
			$data['payment_custom_field'] = $order_info['payment_custom_field'];
			$data['payment_method'] = $order_info['payment_method'];
			$data['payment_code'] = $order_info['payment_code'];

			$data['shipping_firstname'] = $order_info['shipping_firstname'];
			$data['shipping_lastname'] = $order_info['shipping_lastname'];
			$data['shipping_company'] = $order_info['shipping_company'];
			$data['shipping_address_1'] = $order_info['shipping_address_1'];
			$data['shipping_address_2'] = $order_info['shipping_address_2'];
			$data['shipping_city'] = $order_info['shipping_city'];
			$data['shipping_postcode'] = $order_info['shipping_postcode'];
			$data['shipping_country_id'] = $order_info['shipping_country_id'];
			$data['shipping_zone_id'] = $order_info['shipping_zone_id'];
			$data['shipping_custom_field'] = $order_info['shipping_custom_field'];
			$data['shipping_method'] = $order_info['shipping_method'];
			$data['shipping_code'] = $order_info['shipping_code'];

			// Products
			$data['order_products'] = array();

			$products = $this->model_sale_order->getOrderProducts($this->request->get['order_id']);

			foreach ($products as $product) {
				$data['order_products'][] = array(
					'product_id' => $product['product_id'],
					'name'       => $product['name'],
					'model'      => $product['model'],
					'option'     => $this->model_sale_order->getOrderOptions($this->request->get['order_id'], $product['order_product_id']),
					'quantity'   => $product['quantity'],
					'price'      => $product['price'],
					'total'      => $product['total'],
					'reward'     => $product['reward']
				);
			}

			// Vouchers
			$data['order_vouchers'] = $this->model_sale_order->getOrderVouchers($this->request->get['order_id']);

			$data['coupon'] = '';
			$data['voucher'] = '';
			$data['reward'] = '';

			$data['order_totals'] = array();

			$order_totals = $this->model_sale_order->getOrderTotals($this->request->get['order_id']);

			foreach ($order_totals as $order_total) {
				// If coupon, voucher or reward points
				$start = strpos($order_total['title'], '(') + 1;
				$end = strrpos($order_total['title'], ')');

				if ($start && $end) {
					$data[$order_total['code']] = substr($order_total['title'], $start, $end - $start);
				}
			}

			$data['order_status_id'] = $order_info['order_status_id'];
			$data['comment'] = $order_info['comment'];
			$data['affiliate_id'] = $order_info['affiliate_id'];
			$data['affiliate'] = $order_info['affiliate_firstname'] . ' ' . $order_info['affiliate_lastname'];
			$data['currency_code'] = $order_info['currency_code'];
		} else {
			$data['order_id'] = 0;
			$data['store_id'] = 0;
			$data['store_url'] = $this->request->server['HTTPS'] ? HTTPS_CATALOG : HTTP_CATALOG;
			
			$data['customer'] = '';
			$data['customer_id'] = '';
			$data['customer_group_id'] = $this->config->get('config_customer_group_id');
			$data['firstname'] = '';
			$data['lastname'] = '';
			$data['email'] = '';
			$data['telephone'] = '';
			$data['customer_custom_field'] = array();

			$data['addresses'] = array();

			$data['payment_firstname'] = '';
			$data['payment_lastname'] = '';
			$data['payment_company'] = '';
			$data['payment_address_1'] = '';
			$data['payment_address_2'] = '';
			$data['payment_city'] = '';
			$data['payment_postcode'] = '';
			$data['payment_country_id'] = '';
			$data['payment_zone_id'] = '';
			$data['payment_custom_field'] = array();
			$data['payment_method'] = '';
			$data['payment_code'] = '';

			$data['shipping_firstname'] = '';
			$data['shipping_lastname'] = '';
			$data['shipping_company'] = '';
			$data['shipping_address_1'] = '';
			$data['shipping_address_2'] = '';
			$data['shipping_city'] = '';
			$data['shipping_postcode'] = '';
			$data['shipping_country_id'] = '';
			$data['shipping_zone_id'] = '';
			$data['shipping_custom_field'] = array();
			$data['shipping_method'] = '';
			$data['shipping_code'] = '';

			$data['order_products'] = array();
			$data['order_vouchers'] = array();
			$data['order_totals'] = array();

			$data['order_status_id'] = $this->config->get('config_order_status_id');
			$data['comment'] = '';
			$data['affiliate_id'] = '';
			$data['affiliate'] = '';
			$data['currency_code'] = $this->config->get('config_currency');

			$data['coupon'] = '';
			$data['voucher'] = '';
			$data['reward'] = '';
		}

		// Stores
		$this->load->model('setting/store');

		$data['stores'] = array();

		$data['stores'][] = array(
			'store_id' => 0,
			'name'     => $this->language->get('text_default')
		);

		$results = $this->model_setting_store->getStores();

		foreach ($results as $result) {
			$data['stores'][] = array(
				'store_id' => $result['store_id'],
				'name'     => $result['name']
			);
		}

		// Customer Groups
		$this->load->model('customer/customer_group');

		$data['customer_groups'] = $this->model_customer_customer_group->getCustomerGroups();

		// Custom Fields
		$this->load->model('customer/custom_field');

		$data['custom_fields'] = array();

		$filter_data = array(
			'sort'  => 'cf.sort_order',
			'order' => 'ASC'
		);

		$custom_fields = $this->model_customer_custom_field->getCustomFields($filter_data);

		foreach ($custom_fields as $custom_field) {
			$data['custom_fields'][] = array(
				'custom_field_id'    => $custom_field['custom_field_id'],
				'custom_field_value' => $this->model_customer_custom_field->getCustomFieldValues($custom_field['custom_field_id']),
				'name'               => $custom_field['name'],
				'value'              => $custom_field['value'],
				'type'               => $custom_field['type'],
				'location'           => $custom_field['location'],
				'sort_order'         => $custom_field['sort_order']
			);
		}

		$this->load->model('localisation/order_status');

		$data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();

		$this->load->model('localisation/country');

		$data['countries'] = $this->model_localisation_country->getCountries();

		$this->load->model('localisation/currency');

		$data['currencies'] = $this->model_localisation_currency->getCurrencies();

		$data['voucher_min'] = $this->config->get('config_voucher_min');

		$this->load->model('sale/voucher_theme');

		$data['voucher_themes'] = $this->model_sale_voucher_theme->getVoucherThemes();

		// API login
		$data['catalog'] = $this->request->server['HTTPS'] ? HTTPS_CATALOG : HTTP_CATALOG;
		
		// API login
		$this->load->model('user/api');

		$api_info = $this->model_user_api->getApi($this->config->get('config_api_id'));

		if ($api_info && $this->user->hasPermission('modify', 'sale/order')) {
			$session = new Session($this->config->get('session_engine'), $this->registry);
			
			$session->start();
					
			$this->model_user_api->deleteApiSessionBySessonId($session->getId());
			
			$this->model_user_api->addApiSession($api_info['api_id'], $session->getId(), $this->request->server['REMOTE_ADDR']);
			
			$session->data['api_id'] = $api_info['api_id'];

			$data['api_token'] = $session->getId();
		} else {
			$data['api_token'] = '';
		}

		// single-page order (template/sale/order_form.twig): address defaults, delivery areas, receipt link,
		// and the custom items / discounts saved with this order (catalog/model/checkout/pos.php)
		$data['config_country_id'] = (int)$this->config->get('config_country_id');

		// new orders get the Dhaka region of the store's country when it exists (the store's default region may be a leftover, e.g. a UK county)
		$dhaka_zone = $this->db->query("SELECT zone_id FROM `" . DB_PREFIX . "zone` WHERE country_id = '" . (int)$data['config_country_id'] . "' AND name = 'Dhaka' AND status = '1' LIMIT 1");
		$data['config_zone_id'] = $dhaka_zone->num_rows ? (int)$dhaka_zone->row['zone_id'] : (int)$this->config->get('config_zone_id');
		$data['invoice'] = str_replace('&amp;', '&', $this->url->link('sale/order/invoice', 'user_token=' . $this->session->data['user_token'], true));
		$data['shipping_address_1'] = !empty($order_info) ? $order_info['shipping_address_1'] : '';

		// Delivery Area = the Weight Based Shipping areas (Inside / Outside Dhaka, see bd-checkout-migration.sql), with their fee.
		// shortcut: shows the fee of the highest weight band only (one band = any cart here); the real fee is taken when saving
		$data['delivery_areas'] = array();

		if ($this->config->get('shipping_weight_status')) {
			$this->load->model('localisation/geo_zone');

			foreach ($this->model_localisation_geo_zone->getGeoZones() as $geo_zone) {
				if ($this->config->get('shipping_weight_' . $geo_zone['geo_zone_id'] . '_status')) {
					$bands = explode(',', (string)$this->config->get('shipping_weight_' . $geo_zone['geo_zone_id'] . '_rate'));
					$band = explode(':', trim(end($bands)));

					// catalog/model/extension/shipping/weight.php picks Inside / Outside Dhaka by the address city
					// (the storefront checkout stores the district there), so each area sends the city that rule expects
					$data['delivery_areas'][] = array(
						'code' => 'weight.weight_' . $geo_zone['geo_zone_id'],
						'name' => $geo_zone['name'],
						'city' => $geo_zone['name'] == 'Inside Dhaka' ? 'Dhaka' : $geo_zone['name'],
						'fee'  => isset($band[1]) ? (float)$band[1] : 0
					);
				}
			}
		}

		$data['pos'] = array('items' => array(), 'line_discount' => array(), 'special_type' => 'amount', 'special_value' => 0);

		if (!empty($order_info)) {
			if ($this->db->query("SHOW TABLES LIKE '" . DB_PREFIX . "order_pos'")->num_rows) {
				$pos_query = $this->db->query("SELECT data FROM `" . DB_PREFIX . "order_pos` WHERE order_id = '" . (int)$order_info['order_id'] . "'");

				if ($pos_query->num_rows) {
					$data['pos'] = array_merge($data['pos'], (array)json_decode($pos_query->row['data'], true));
				}
			}

			// custom items are saved as order products without a catalog product; they go back into the page as custom items
			$catalog_products = array();
			$custom_items = array();

			foreach ($data['order_products'] as $order_product) {
				if ($order_product['product_id']) {
					$catalog_products[] = $order_product;
				} else {
					$custom_items[] = array('name' => html_entity_decode($order_product['name'], ENT_QUOTES, 'UTF-8'), 'quantity' => (int)$order_product['quantity'], 'price' => (float)$order_product['price'], 'discount' => 0);
				}
			}

			$data['order_products'] = $catalog_products;

			if (!$data['pos']['items']) {
				$data['pos']['items'] = $custom_items;
			}
		}

		// Add / Edit Order look; markup in template/sale/order_form.twig
		$this->document->addStyle('view/stylesheet/bx-order-form.css?v=7');
		$this->document->addStyle('view/stylesheet/bx-fraud.css?v=6');
		$this->document->addScript('view/javascript/bx-fraud.js?v=7');

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('sale/order_form', $data));
	}

	public function info() {
		$this->load->model('sale/order');

		if (isset($this->request->get['order_id'])) {
			$order_id = $this->request->get['order_id'];
		} else {
			$order_id = 0;
		}

		$order_info = $this->model_sale_order->getOrder($order_id);

		if ($order_info) {
			$this->load->language('sale/order');

			$this->document->setTitle($this->language->get('heading_title'));

			$data['text_ip_add'] = sprintf($this->language->get('text_ip_add'), $this->request->server['REMOTE_ADDR']);
			$data['text_order'] = sprintf($this->language->get('text_order'), $this->request->get['order_id']);

			$url = '';

			if (isset($this->request->get['filter_order_id'])) {
				$url .= '&filter_order_id=' . $this->request->get['filter_order_id'];
			}

			if (isset($this->request->get['filter_customer'])) {
				$url .= '&filter_customer=' . urlencode(html_entity_decode($this->request->get['filter_customer'], ENT_QUOTES, 'UTF-8'));
			}

			if (isset($this->request->get['filter_order_status'])) {
				$url .= '&filter_order_status=' . $this->request->get['filter_order_status'];
			}
			
			if (isset($this->request->get['filter_order_status_id'])) {
				$url .= '&filter_order_status_id=' . $this->request->get['filter_order_status_id'];
			}
			
			if (isset($this->request->get['filter_total'])) {
				$url .= '&filter_total=' . $this->request->get['filter_total'];
			}

			if (isset($this->request->get['filter_date_added'])) {
				$url .= '&filter_date_added=' . $this->request->get['filter_date_added'];
			}

			if (isset($this->request->get['filter_date_modified'])) {
				$url .= '&filter_date_modified=' . $this->request->get['filter_date_modified'];
			}

			if (isset($this->request->get['sort'])) {
				$url .= '&sort=' . $this->request->get['sort'];
			}

			if (isset($this->request->get['order'])) {
				$url .= '&order=' . $this->request->get['order'];
			}

			if (isset($this->request->get['page'])) {
				$url .= '&page=' . $this->request->get['page'];
			}

			$data['breadcrumbs'] = array();

			$data['breadcrumbs'][] = array(
				'text' => $this->language->get('text_home'),
				'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
			);

			$data['breadcrumbs'][] = array(
				'text' => $this->language->get('heading_title'),
				'href' => $this->url->link('sale/order', 'user_token=' . $this->session->data['user_token'] . $url, true)
			);

			$data['shipping'] = $this->url->link('sale/order/shipping', 'user_token=' . $this->session->data['user_token'] . '&order_id=' . (int)$this->request->get['order_id'], true);
			$data['invoice'] = $this->url->link('sale/order/invoice', 'user_token=' . $this->session->data['user_token'] . '&order_id=' . (int)$this->request->get['order_id'], true);
			$data['edit'] = $this->url->link('sale/order/edit', 'user_token=' . $this->session->data['user_token'] . '&order_id=' . (int)$this->request->get['order_id'], true);
			$data['cancel'] = $this->url->link('sale/order', 'user_token=' . $this->session->data['user_token'] . $url, true);

			$data['user_token'] = $this->session->data['user_token'];

			$data['order_id'] = (int)$this->request->get['order_id'];

			$data['store_id'] = $order_info['store_id'];
			$data['store_name'] = $order_info['store_name'];
			
			if ($order_info['store_id'] == 0) {
				$data['store_url'] = $this->request->server['HTTPS'] ? HTTPS_CATALOG : HTTP_CATALOG;
			} else {
				$data['store_url'] = $order_info['store_url'];
			}

			if ($order_info['invoice_no']) {
				$data['invoice_no'] = $order_info['invoice_prefix'] . $order_info['invoice_no'];
			} else {
				$data['invoice_no'] = '';
			}

			$data['date_added'] = date($this->language->get('date_format_short'), strtotime($order_info['date_added']));

			$data['firstname'] = $order_info['firstname'];
			$data['lastname'] = $order_info['lastname'];

			if ($order_info['customer_id']) {
				$data['customer'] = $this->url->link('customer/customer/edit', 'user_token=' . $this->session->data['user_token'] . '&customer_id=' . $order_info['customer_id'], true);
			} else {
				$data['customer'] = '';
			}

			$this->load->model('customer/customer_group');

			$customer_group_info = $this->model_customer_customer_group->getCustomerGroup($order_info['customer_group_id']);

			if ($customer_group_info) {
				$data['customer_group'] = $customer_group_info['name'];
			} else {
				$data['customer_group'] = '';
			}

			$data['email'] = $order_info['email'];
			$data['telephone'] = $order_info['telephone'];

			$data['shipping_method'] = $order_info['shipping_method'];
			$data['payment_method'] = $order_info['payment_method'];

			// Payment Address
			if ($order_info['payment_address_format']) {
				$format = $order_info['payment_address_format'];
			} else {
				$format = '{firstname} {lastname}' . "\n" . '{company}' . "\n" . '{address_1}' . "\n" . '{address_2}' . "\n" . '{city} {postcode}' . "\n" . '{zone}' . "\n" . '{country}';
			}

			$find = array(
				'{firstname}',
				'{lastname}',
				'{company}',
				'{address_1}',
				'{address_2}',
				'{city}',
				'{postcode}',
				'{zone}',
				'{zone_code}',
				'{country}'
			);

			$replace = array(
				'firstname' => $order_info['payment_firstname'],
				'lastname'  => $order_info['payment_lastname'],
				'company'   => $order_info['payment_company'],
				'address_1' => $order_info['payment_address_1'],
				'address_2' => $order_info['payment_address_2'],
				'city'      => $order_info['payment_city'],
				'postcode'  => $order_info['payment_postcode'],
				'zone'      => $order_info['payment_zone'],
				'zone_code' => $order_info['payment_zone_code'],
				'country'   => $order_info['payment_country']
			);

			$data['payment_address'] = str_replace(array("\r\n", "\r", "\n"), '<br />', preg_replace(array("/\s\s+/", "/\r\r+/", "/\n\n+/"), '<br />', trim(str_replace($find, $replace, $format))));

			// Shipping Address
			if ($order_info['shipping_address_format']) {
				$format = $order_info['shipping_address_format'];
			} else {
				$format = '{firstname} {lastname}' . "\n" . '{company}' . "\n" . '{address_1}' . "\n" . '{address_2}' . "\n" . '{city} {postcode}' . "\n" . '{zone}' . "\n" . '{country}';
			}

			$find = array(
				'{firstname}',
				'{lastname}',
				'{company}',
				'{address_1}',
				'{address_2}',
				'{city}',
				'{postcode}',
				'{zone}',
				'{zone_code}',
				'{country}'
			);

			$replace = array(
				'firstname' => $order_info['shipping_firstname'],
				'lastname'  => $order_info['shipping_lastname'],
				'company'   => $order_info['shipping_company'],
				'address_1' => $order_info['shipping_address_1'],
				'address_2' => $order_info['shipping_address_2'],
				'city'      => $order_info['shipping_city'],
				'postcode'  => $order_info['shipping_postcode'],
				'zone'      => $order_info['shipping_zone'],
				'zone_code' => $order_info['shipping_zone_code'],
				'country'   => $order_info['shipping_country']
			);

			$data['shipping_address'] = str_replace(array("\r\n", "\r", "\n"), '<br />', preg_replace(array("/\s\s+/", "/\r\r+/", "/\n\n+/"), '<br />', trim(str_replace($find, $replace, $format))));

			// Uploaded files
			$this->load->model('tool/upload');

			$data['products'] = array();

			$products = $this->model_sale_order->getOrderProducts($this->request->get['order_id']);

			// product thumbnails on the order page (deleted products fall back to the placeholder)
			$this->load->model('catalog/product');
			$this->load->model('tool/image');

			foreach ($products as $product) {
				$option_data = array();

				$product_info = $this->model_catalog_product->getProduct($product['product_id']);

				$thumb = ($product_info && $product_info['image'] && is_file(DIR_IMAGE . $product_info['image'])) ? $product_info['image'] : 'no_image.png';

				$options = $this->model_sale_order->getOrderOptions($this->request->get['order_id'], $product['order_product_id']);

				foreach ($options as $option) {
					if ($option['type'] != 'file') {
						$option_data[] = array(
							'name'  => $option['name'],
							'value' => $option['value'],
							'type'  => $option['type']
						);
					} else {
						$upload_info = $this->model_tool_upload->getUploadByCode($option['value']);

						if ($upload_info) {
							$option_data[] = array(
								'name'  => $option['name'],
								'value' => $upload_info['name'],
								'type'  => $option['type'],
								'href'  => $this->url->link('tool/upload/download', 'user_token=' . $this->session->data['user_token'] . '&code=' . $upload_info['code'], true)
							);
						}
					}
				}

				$data['products'][] = array(
					'order_product_id' => $product['order_product_id'],
					'product_id'       => $product['product_id'],
					'name'    	 	   => $product['name'],
					'model'    		   => $product['model'],
					'thumb'            => $this->model_tool_image->resize($thumb, 96, 96),
					'option'   		   => $option_data,
					'quantity'		   => $product['quantity'],
					'price'    		   => $this->currency->format($product['price'] + ($this->config->get('config_tax') ? $product['tax'] : 0), $order_info['currency_code'], $order_info['currency_value']),
					'total'    		   => $this->currency->format($product['total'] + ($this->config->get('config_tax') ? ($product['tax'] * $product['quantity']) : 0), $order_info['currency_code'], $order_info['currency_value']),
					'href'     		   => $this->url->link('catalog/product/edit', 'user_token=' . $this->session->data['user_token'] . '&product_id=' . $product['product_id'], true)
				);
			}

			$data['vouchers'] = array();

			$vouchers = $this->model_sale_order->getOrderVouchers($this->request->get['order_id']);

			foreach ($vouchers as $voucher) {
				$data['vouchers'][] = array(
					'description' => $voucher['description'],
					'amount'      => $this->currency->format($voucher['amount'], $order_info['currency_code'], $order_info['currency_value']),
					'href'        => $this->url->link('sale/voucher/edit', 'user_token=' . $this->session->data['user_token'] . '&voucher_id=' . $voucher['voucher_id'], true)
				);
			}

			$data['totals'] = array();

			$totals = $this->model_sale_order->getOrderTotals($this->request->get['order_id']);

			foreach ($totals as $total) {
				$data['totals'][] = array(
					'title' => $total['title'],
					'text'  => $this->currency->format($total['value'], $order_info['currency_code'], $order_info['currency_value'])
				);
			}

			$data['comment'] = nl2br($order_info['comment']);

			$this->load->model('customer/customer');

			$data['reward'] = $order_info['reward'];

			$data['reward_total'] = $this->model_customer_customer->getTotalCustomerRewardsByOrderId($this->request->get['order_id']);

			$data['affiliate_firstname'] = $order_info['affiliate_firstname'];
			$data['affiliate_lastname'] = $order_info['affiliate_lastname'];

			if ($order_info['affiliate_id']) {
				$data['affiliate'] = $this->url->link('customer/customer/edit', 'user_token=' . $this->session->data['user_token'] . '&customer_id=' . $order_info['affiliate_id'], true);
			} else {
				$data['affiliate'] = '';
			}

			$data['commission'] = $this->currency->format($order_info['commission'], $order_info['currency_code'], $order_info['currency_value']);

			$this->load->model('customer/customer');

			$data['commission_total'] = $this->model_customer_customer->getTotalTransactionsByOrderId($this->request->get['order_id']);

			$this->load->model('localisation/order_status');

			$order_status_info = $this->model_localisation_order_status->getOrderStatus($order_info['order_status_id']);

			if ($order_status_info) {
				$data['order_status'] = $order_status_info['name'];
			} else {
				$data['order_status'] = '';
			}

			$data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();

			$data['order_status_id'] = $order_info['order_status_id'];

			// redesigned order page (view/template/sale/order_info.twig): status pill colour, page styles
			$data['order_status_tone'] = $this->statusTone($data['order_status']);

			// status dropdown on the order page: each status with its pill colour
			$data['status_options'] = array();

			foreach ($data['order_statuses'] as $status) {
				$data['status_options'][] = array('id' => $status['order_status_id'], 'name' => $status['name'], 'tone' => $this->statusTone($status['name']));
			}

			// the same customer's other orders (by account or phone), shown under Items
			$data['past_orders'] = array();

			$this->load->model('catalog/product');
			$this->load->model('tool/image');

			$thumbs = array(); // product_id => thumb, shared across rows

			foreach ($this->model_sale_order->getCustomerOrders($order_info['order_id'], $order_info['customer_id'], $order_info['telephone']) as $past) {
				$items = array();

				foreach ($this->model_sale_order->getOrderProducts($past['order_id']) as $product) {
					if (!isset($thumbs[$product['product_id']])) {
						$product_info = $this->model_catalog_product->getProduct($product['product_id']);

						$thumbs[$product['product_id']] = $this->model_tool_image->resize(($product_info && $product_info['image'] && is_file(DIR_IMAGE . $product_info['image'])) ? $product_info['image'] : 'no_image.png', 80, 80);
					}

					$items[] = array('name' => $product['name'], 'quantity' => $product['quantity'], 'thumb' => $thumbs[$product['product_id']]);
				}

				$data['past_orders'][] = array(
					'items'      => $items,
					'order_id'   => $past['order_id'],
					'date_added' => date($this->language->get('date_format_short'), strtotime($past['date_added'])),
					'status'     => $past['status'] ? $past['status'] : $this->language->get('text_missing'),
					'tone'       => $this->statusTone($past['status']),
					'total'      => $this->currency->format($past['total'], $past['currency_code'], $past['currency_value']),
					'href'       => $this->url->link('sale/order/info', 'user_token=' . $this->session->data['user_token'] . '&order_id=' . $past['order_id'], true)
				);
			}
			$this->document->addStyle('view/stylesheet/bx-order-info.css?v=15');
			$this->document->addStyle('view/stylesheet/bx-fraud.css?v=6');
			$this->document->addScript('view/javascript/bx-fraud.js?v=7');

			$data['account_custom_field'] = $order_info['custom_field'];

			// Custom Fields
			$this->load->model('customer/custom_field');

			$data['account_custom_fields'] = array();

			$filter_data = array(
				'sort'  => 'cf.sort_order',
				'order' => 'ASC'
			);

			$custom_fields = $this->model_customer_custom_field->getCustomFields($filter_data);

			foreach ($custom_fields as $custom_field) {
				if ($custom_field['location'] == 'account' && isset($order_info['custom_field'][$custom_field['custom_field_id']])) {
					if ($custom_field['type'] == 'select' || $custom_field['type'] == 'radio') {
						$custom_field_value_info = $this->model_customer_custom_field->getCustomFieldValue($order_info['custom_field'][$custom_field['custom_field_id']]);

						if ($custom_field_value_info) {
							$data['account_custom_fields'][] = array(
								'name'  => $custom_field['name'],
								'value' => $custom_field_value_info['name']
							);
						}
					}

					if ($custom_field['type'] == 'checkbox' && is_array($order_info['custom_field'][$custom_field['custom_field_id']])) {
						foreach ($order_info['custom_field'][$custom_field['custom_field_id']] as $custom_field_value_id) {
							$custom_field_value_info = $this->model_customer_custom_field->getCustomFieldValue($custom_field_value_id);

							if ($custom_field_value_info) {
								$data['account_custom_fields'][] = array(
									'name'  => $custom_field['name'],
									'value' => $custom_field_value_info['name']
								);
							}
						}
					}

					if ($custom_field['type'] == 'text' || $custom_field['type'] == 'textarea' || $custom_field['type'] == 'file' || $custom_field['type'] == 'date' || $custom_field['type'] == 'datetime' || $custom_field['type'] == 'time') {
						$data['account_custom_fields'][] = array(
							'name'  => $custom_field['name'],
							'value' => $order_info['custom_field'][$custom_field['custom_field_id']]
						);
					}

					if ($custom_field['type'] == 'file') {
						$upload_info = $this->model_tool_upload->getUploadByCode($order_info['custom_field'][$custom_field['custom_field_id']]);

						if ($upload_info) {
							$data['account_custom_fields'][] = array(
								'name'  => $custom_field['name'],
								'value' => $upload_info['name']
							);
						}
					}
				}
			}

			// Custom fields
			$data['payment_custom_fields'] = array();

			foreach ($custom_fields as $custom_field) {
				if ($custom_field['location'] == 'address' && isset($order_info['payment_custom_field'][$custom_field['custom_field_id']])) {
					if ($custom_field['type'] == 'select' || $custom_field['type'] == 'radio') {
						$custom_field_value_info = $this->model_customer_custom_field->getCustomFieldValue($order_info['payment_custom_field'][$custom_field['custom_field_id']]);

						if ($custom_field_value_info) {
							$data['payment_custom_fields'][] = array(
								'name'  => $custom_field['name'],
								'value' => $custom_field_value_info['name'],
								'sort_order' => $custom_field['sort_order']
							);
						}
					}

					if ($custom_field['type'] == 'checkbox' && is_array($order_info['payment_custom_field'][$custom_field['custom_field_id']])) {
						foreach ($order_info['payment_custom_field'][$custom_field['custom_field_id']] as $custom_field_value_id) {
							$custom_field_value_info = $this->model_customer_custom_field->getCustomFieldValue($custom_field_value_id);

							if ($custom_field_value_info) {
								$data['payment_custom_fields'][] = array(
									'name'  => $custom_field['name'],
									'value' => $custom_field_value_info['name'],
									'sort_order' => $custom_field['sort_order']
								);
							}
						}
					}

					if ($custom_field['type'] == 'text' || $custom_field['type'] == 'textarea' || $custom_field['type'] == 'file' || $custom_field['type'] == 'date' || $custom_field['type'] == 'datetime' || $custom_field['type'] == 'time') {
						$data['payment_custom_fields'][] = array(
							'name'  => $custom_field['name'],
							'value' => $order_info['payment_custom_field'][$custom_field['custom_field_id']],
							'sort_order' => $custom_field['sort_order']
						);
					}

					if ($custom_field['type'] == 'file') {
						$upload_info = $this->model_tool_upload->getUploadByCode($order_info['payment_custom_field'][$custom_field['custom_field_id']]);

						if ($upload_info) {
							$data['payment_custom_fields'][] = array(
								'name'  => $custom_field['name'],
								'value' => $upload_info['name'],
								'sort_order' => $custom_field['sort_order']
							);
						}
					}
				}
			}

			// Shipping
			$data['shipping_custom_fields'] = array();

			foreach ($custom_fields as $custom_field) {
				if ($custom_field['location'] == 'address' && isset($order_info['shipping_custom_field'][$custom_field['custom_field_id']])) {
					if ($custom_field['type'] == 'select' || $custom_field['type'] == 'radio') {
						$custom_field_value_info = $this->model_customer_custom_field->getCustomFieldValue($order_info['shipping_custom_field'][$custom_field['custom_field_id']]);

						if ($custom_field_value_info) {
							$data['shipping_custom_fields'][] = array(
								'name'  => $custom_field['name'],
								'value' => $custom_field_value_info['name'],
								'sort_order' => $custom_field['sort_order']
							);
						}
					}

					if ($custom_field['type'] == 'checkbox' && is_array($order_info['shipping_custom_field'][$custom_field['custom_field_id']])) {
						foreach ($order_info['shipping_custom_field'][$custom_field['custom_field_id']] as $custom_field_value_id) {
							$custom_field_value_info = $this->model_customer_custom_field->getCustomFieldValue($custom_field_value_id);

							if ($custom_field_value_info) {
								$data['shipping_custom_fields'][] = array(
									'name'  => $custom_field['name'],
									'value' => $custom_field_value_info['name'],
									'sort_order' => $custom_field['sort_order']
								);
							}
						}
					}

					if ($custom_field['type'] == 'text' || $custom_field['type'] == 'textarea' || $custom_field['type'] == 'file' || $custom_field['type'] == 'date' || $custom_field['type'] == 'datetime' || $custom_field['type'] == 'time') {
						$data['shipping_custom_fields'][] = array(
							'name'  => $custom_field['name'],
							'value' => $order_info['shipping_custom_field'][$custom_field['custom_field_id']],
							'sort_order' => $custom_field['sort_order']
						);
					}

					if ($custom_field['type'] == 'file') {
						$upload_info = $this->model_tool_upload->getUploadByCode($order_info['shipping_custom_field'][$custom_field['custom_field_id']]);

						if ($upload_info) {
							$data['shipping_custom_fields'][] = array(
								'name'  => $custom_field['name'],
								'value' => $upload_info['name'],
								'sort_order' => $custom_field['sort_order']
							);
						}
					}
				}
			}

			$data['ip'] = $order_info['ip'];
			$data['forwarded_ip'] = $order_info['forwarded_ip'];
			$data['user_agent'] = $order_info['user_agent'];
			$data['accept_language'] = $order_info['accept_language'];

			// Additional Tabs
			$data['tabs'] = array();

			if ($this->user->hasPermission('access', 'extension/payment/' . $order_info['payment_code'])) {
				if (is_file(DIR_CATALOG . 'controller/extension/payment/' . $order_info['payment_code'] . '.php')) {
					$content = $this->load->controller('extension/payment/' . $order_info['payment_code'] . '/order');
				} else {
					$content = '';
				}

				if ($content) {
					$this->load->language('extension/payment/' . $order_info['payment_code']);

					$data['tabs'][] = array(
						'code'    => $order_info['payment_code'],
						'title'   => $this->language->get('heading_title'),
						'content' => $content
					);
				}
			}

			$this->load->model('setting/extension');

			$extensions = $this->model_setting_extension->getInstalled('fraud');

			foreach ($extensions as $extension) {
				if ($this->config->get('fraud_' . $extension . '_status')) {
					$this->load->language('extension/fraud/' . $extension, 'extension');

					$content = $this->load->controller('extension/fraud/' . $extension . '/order');

					if ($content) {
						$data['tabs'][] = array(
							'code'    => $extension,
							'title'   => $this->language->get('extension')->get('heading_title'),
							'content' => $content
						);
					}
				}
			}
			
			// The URL we send API requests to
			$data['catalog'] = $this->request->server['HTTPS'] ? HTTPS_CATALOG : HTTP_CATALOG;
			
			// API login
			$this->load->model('user/api');

			$api_info = $this->model_user_api->getApi($this->config->get('config_api_id'));

			if ($api_info && $this->user->hasPermission('modify', 'sale/order')) {
				$session = new Session($this->config->get('session_engine'), $this->registry);
				
				$session->start();
				
				$this->model_user_api->deleteApiSessionBySessonId($session->getId());
				
				$this->model_user_api->addApiSession($api_info['api_id'], $session->getId(), $this->request->server['REMOTE_ADDR']);
				
				$session->data['api_id'] = $api_info['api_id'];

				$data['api_token'] = $session->getId();
			} else {
				$data['api_token'] = '';
			}

			$data['header'] = $this->load->controller('common/header');
			$data['column_left'] = $this->load->controller('common/column_left');
			$data['footer'] = $this->load->controller('common/footer');

			$this->response->setOutput($this->load->view('sale/order_info', $data));
		} else {
			return new Action('error/not_found');
		}
	}
	
	protected function validate() {
		if (!$this->user->hasPermission('modify', 'sale/order')) {
			$this->error['warning'] = $this->language->get('error_permission');
		}

		return !$this->error;
	}
	
	public function createInvoiceNo() {
		$this->load->language('sale/order');

		$json = array();

		if (!$this->user->hasPermission('modify', 'sale/order')) {
			$json['error'] = $this->language->get('error_permission');
		} elseif (isset($this->request->get['order_id'])) {
			if (isset($this->request->get['order_id'])) {
				$order_id = $this->request->get['order_id'];
			} else {
				$order_id = 0;
			}

			$this->load->model('sale/order');

			$invoice_no = $this->model_sale_order->createInvoiceNo($order_id);

			if ($invoice_no) {
				$json['invoice_no'] = $invoice_no;
			} else {
				$json['error'] = $this->language->get('error_action');
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function addReward() {
		$this->load->language('sale/order');

		$json = array();

		if (!$this->user->hasPermission('modify', 'sale/order')) {
			$json['error'] = $this->language->get('error_permission');
		} else {
			if (isset($this->request->get['order_id'])) {
				$order_id = $this->request->get['order_id'];
			} else {
				$order_id = 0;
			}

			$this->load->model('sale/order');

			$order_info = $this->model_sale_order->getOrder($order_id);

			if ($order_info && $order_info['customer_id'] && ($order_info['reward'] > 0)) {
				$this->load->model('customer/customer');

				$reward_total = $this->model_customer_customer->getTotalCustomerRewardsByOrderId($order_id);

				if (!$reward_total) {
					$this->model_customer_customer->addReward($order_info['customer_id'], $this->language->get('text_order_id') . ' #' . $order_id, $order_info['reward'], $order_id);
				}
			}

			$json['success'] = $this->language->get('text_reward_added');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function removeReward() {
		$this->load->language('sale/order');

		$json = array();

		if (!$this->user->hasPermission('modify', 'sale/order')) {
			$json['error'] = $this->language->get('error_permission');
		} else {
			if (isset($this->request->get['order_id'])) {
				$order_id = $this->request->get['order_id'];
			} else {
				$order_id = 0;
			}

			$this->load->model('sale/order');

			$order_info = $this->model_sale_order->getOrder($order_id);

			if ($order_info) {
				$this->load->model('customer/customer');

				$this->model_customer_customer->deleteReward($order_id);
			}

			$json['success'] = $this->language->get('text_reward_removed');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function addCommission() {
		$this->load->language('sale/order');

		$json = array();

		if (!$this->user->hasPermission('modify', 'sale/order')) {
			$json['error'] = $this->language->get('error_permission');
		} else {
			if (isset($this->request->get['order_id'])) {
				$order_id = $this->request->get['order_id'];
			} else {
				$order_id = 0;
			}

			$this->load->model('sale/order');

			$order_info = $this->model_sale_order->getOrder($order_id);

			if ($order_info) {
				$this->load->model('customer/customer');

				$affiliate_total = $this->model_customer_customer->getTotalTransactionsByOrderId($order_id);

				if (!$affiliate_total) {
					$this->model_customer_customer->addTransaction($order_info['affiliate_id'], $this->language->get('text_order_id') . ' #' . $order_id, $order_info['commission'], $order_id);
				}
			}

			$json['success'] = $this->language->get('text_commission_added');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function removeCommission() {
		$this->load->language('sale/order');

		$json = array();

		if (!$this->user->hasPermission('modify', 'sale/order')) {
			$json['error'] = $this->language->get('error_permission');
		} else {
			if (isset($this->request->get['order_id'])) {
				$order_id = $this->request->get['order_id'];
			} else {
				$order_id = 0;
			}

			$this->load->model('sale/order');

			$order_info = $this->model_sale_order->getOrder($order_id);

			if ($order_info) {
				$this->load->model('customer/customer');

				$this->model_customer_customer->deleteTransactionByOrderId($order_id);
			}

			$json['success'] = $this->language->get('text_commission_removed');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function history() {
		$this->load->language('sale/order');

		if (isset($this->request->get['page'])) {
			$page = $this->request->get['page'];
		} else {
			$page = 1;
		}

		$data['histories'] = array();

		$this->load->model('sale/order');

		$results = $this->model_sale_order->getOrderHistories($this->request->get['order_id'], ($page - 1) * 10, 10);

		foreach ($results as $result) {
			$data['histories'][] = array(
				'notify'     => $result['notify'] ? $this->language->get('text_yes') : $this->language->get('text_no'),
				'status'     => $result['status'],
				'comment'    => nl2br($result['comment']),
				'date_added' => date($this->language->get('date_format_short'), strtotime($result['date_added']))
			);
		}

		$history_total = $this->model_sale_order->getTotalOrderHistories($this->request->get['order_id']);

		$pagination = new Pagination();
		$pagination->total = $history_total;
		$pagination->page = $page;
		$pagination->limit = 10;
		$pagination->url = $this->url->link('sale/order/history', 'user_token=' . $this->session->data['user_token'] . '&order_id=' . $this->request->get['order_id'] . '&page={page}', true);

		$data['pagination'] = $pagination->render();

		$data['results'] = sprintf($this->language->get('text_pagination'), ($history_total) ? (($page - 1) * 10) + 1 : 0, ((($page - 1) * 10) > ($history_total - 10)) ? $history_total : ((($page - 1) * 10) + 10), $history_total, ceil($history_total / 10));

		$this->response->setOutput($this->load->view('sale/order_history', $data));
	}

	public function invoice() {
		$this->load->language('sale/order');

		$data['title'] = $this->language->get('text_invoice');

		if ($this->request->server['HTTPS']) {
			$data['base'] = HTTPS_SERVER;
		} else {
			$data['base'] = HTTP_SERVER;
		}

		$data['direction'] = $this->language->get('direction');
		$data['lang'] = $this->language->get('code');

		$this->load->model('sale/order');

		$this->load->model('setting/setting');

		$data['orders'] = array();

		$orders = array();

		if (isset($this->request->post['selected'])) {
			$orders = $this->request->post['selected'];
		} elseif (isset($this->request->get['order_id'])) {
			$orders[] = $this->request->get['order_id'];
		}

		foreach ($orders as $order_id) {
			$order_info = $this->model_sale_order->getOrder($order_id);

			if ($order_info) {
				$store_info = $this->model_setting_setting->getSetting('config', $order_info['store_id']);

				if ($store_info) {
					$store_address = $store_info['config_address'];
					$store_email = $store_info['config_email'];
					$store_telephone = $store_info['config_telephone'];
					$store_fax = $store_info['config_fax'];
					$store_logo = isset($store_info['config_logo']) ? $store_info['config_logo'] : '';
				} else {
					$store_address = $this->config->get('config_address');
					$store_email = $this->config->get('config_email');
					$store_telephone = $this->config->get('config_telephone');
					$store_fax = $this->config->get('config_fax');
					$store_logo = $this->config->get('config_logo');
				}

				if ($order_info['invoice_no']) {
					$invoice_no = $order_info['invoice_prefix'] . $order_info['invoice_no'];
				} else {
					$invoice_no = '';
				}

				if ($order_info['payment_address_format']) {
					$format = $order_info['payment_address_format'];
				} else {
					$format = '{firstname} {lastname}' . "\n" . '{company}' . "\n" . '{address_1}' . "\n" . '{address_2}' . "\n" . '{city} {postcode}' . "\n" . '{zone}' . "\n" . '{country}';
				}

				$find = array(
					'{firstname}',
					'{lastname}',
					'{company}',
					'{address_1}',
					'{address_2}',
					'{city}',
					'{postcode}',
					'{zone}',
					'{zone_code}',
					'{country}'
				);

				$replace = array(
					'firstname' => $order_info['payment_firstname'],
					'lastname'  => $order_info['payment_lastname'],
					'company'   => $order_info['payment_company'],
					'address_1' => $order_info['payment_address_1'],
					'address_2' => $order_info['payment_address_2'],
					'city'      => $order_info['payment_city'],
					'postcode'  => $order_info['payment_postcode'],
					'zone'      => $order_info['payment_zone'],
					'zone_code' => $order_info['payment_zone_code'],
					'country'   => $order_info['payment_country']
				);

				$payment_address = str_replace(array("\r\n", "\r", "\n"), '<br />', preg_replace(array("/\s\s+/", "/\r\r+/", "/\n\n+/"), '<br />', trim(str_replace($find, $replace, $format))));

				if ($order_info['shipping_address_format']) {
					$format = $order_info['shipping_address_format'];
				} else {
					$format = '{firstname} {lastname}' . "\n" . '{company}' . "\n" . '{address_1}' . "\n" . '{address_2}' . "\n" . '{city} {postcode}' . "\n" . '{zone}' . "\n" . '{country}';
				}

				$find = array(
					'{firstname}',
					'{lastname}',
					'{company}',
					'{address_1}',
					'{address_2}',
					'{city}',
					'{postcode}',
					'{zone}',
					'{zone_code}',
					'{country}'
				);

				$replace = array(
					'firstname' => $order_info['shipping_firstname'],
					'lastname'  => $order_info['shipping_lastname'],
					'company'   => $order_info['shipping_company'],
					'address_1' => $order_info['shipping_address_1'],
					'address_2' => $order_info['shipping_address_2'],
					'city'      => $order_info['shipping_city'],
					'postcode'  => $order_info['shipping_postcode'],
					'zone'      => $order_info['shipping_zone'],
					'zone_code' => $order_info['shipping_zone_code'],
					'country'   => $order_info['shipping_country']
				);

				$shipping_address = str_replace(array("\r\n", "\r", "\n"), '<br />', preg_replace(array("/\s\s+/", "/\r\r+/", "/\n\n+/"), '<br />', trim(str_replace($find, $replace, $format))));

				$this->load->model('tool/upload');

				$product_data = array();

				$products = $this->model_sale_order->getOrderProducts($order_id);

				foreach ($products as $product) {
					$option_data = array();

					$options = $this->model_sale_order->getOrderOptions($order_id, $product['order_product_id']);

					foreach ($options as $option) {
						if ($option['type'] != 'file') {
							$value = $option['value'];
						} else {
							$upload_info = $this->model_tool_upload->getUploadByCode($option['value']);

							if ($upload_info) {
								$value = $upload_info['name'];
							} else {
								$value = '';
							}
						}

						$option_data[] = array(
							'name'  => $option['name'],
							'value' => $value
						);
					}

					$product_data[] = array(
						'name'     => $product['name'],
						'model'    => $product['model'],
						'option'   => $option_data,
						'quantity' => $product['quantity'],
						'price'    => $this->currency->format($product['price'] + ($this->config->get('config_tax') ? $product['tax'] : 0), $order_info['currency_code'], $order_info['currency_value']),
						'total'    => $this->currency->format($product['total'] + ($this->config->get('config_tax') ? ($product['tax'] * $product['quantity']) : 0), $order_info['currency_code'], $order_info['currency_value'])
					);
				}

				$voucher_data = array();

				$vouchers = $this->model_sale_order->getOrderVouchers($order_id);

				foreach ($vouchers as $voucher) {
					$voucher_data[] = array(
						'description' => $voucher['description'],
						'amount'      => $this->currency->format($voucher['amount'], $order_info['currency_code'], $order_info['currency_value'])
					);
				}

				$total_data = array();

				$totals = $this->model_sale_order->getOrderTotals($order_id);

				foreach ($totals as $total) {
					$total_data[] = array(
						'title' => $total['title'],
						'text'  => $this->currency->format($total['value'], $order_info['currency_code'], $order_info['currency_value'])
					);
				}

				$data['orders'][] = array(
					'order_id'	       => $order_id,
					'invoice_no'       => $invoice_no,
					'date_added'       => date($this->language->get('date_format_short'), strtotime($order_info['date_added'])),
					'store_name'       => $order_info['store_name'],
					'store_url'        => rtrim($order_info['store_url'], '/'),
					'store_address'    => nl2br($store_address),
					'store_email'      => $store_email,
					'store_telephone'  => $store_telephone,
					'store_fax'        => $store_fax,
					'store_logo'       => ($store_logo && is_file(DIR_IMAGE . $store_logo)) ? ($this->request->server['HTTPS'] ? HTTPS_CATALOG : HTTP_CATALOG) . 'image/' . $store_logo : '',
					'email'            => $order_info['email'],
					'telephone'        => $order_info['telephone'],
					'shipping_address' => $shipping_address,
					'shipping_method'  => $order_info['shipping_method'],
					'payment_address'  => $payment_address,
					'payment_method'   => $order_info['payment_method'],
					'product'          => $product_data,
					'voucher'          => $voucher_data,
					'total'            => $total_data,
					'comment'          => nl2br($order_info['comment'])
				);
			}
		}

		$this->response->setOutput($this->load->view('sale/order_invoice', $data));
	}

	public function shipping() {
		$this->load->language('sale/order');

		$data['title'] = $this->language->get('text_shipping');

		if ($this->request->server['HTTPS']) {
			$data['base'] = HTTPS_SERVER;
		} else {
			$data['base'] = HTTP_SERVER;
		}

		$data['direction'] = $this->language->get('direction');
		$data['lang'] = $this->language->get('code');

		$this->load->model('sale/order');

		$this->load->model('catalog/product');

		$this->load->model('setting/setting');

		$data['orders'] = array();

		$orders = array();

		if (isset($this->request->post['selected'])) {
			$orders = $this->request->post['selected'];
		} elseif (isset($this->request->get['order_id'])) {
			$orders[] = $this->request->get['order_id'];
		}

		foreach ($orders as $order_id) {
			$order_info = $this->model_sale_order->getOrder($order_id);

			// Make sure there is a shipping method
			if ($order_info && $order_info['shipping_code']) {
				$store_info = $this->model_setting_setting->getSetting('config', $order_info['store_id']);

				if ($store_info) {
					$store_address = $store_info['config_address'];
					$store_email = $store_info['config_email'];
					$store_telephone = $store_info['config_telephone'];
					$store_logo = isset($store_info['config_logo']) ? $store_info['config_logo'] : '';
				} else {
					$store_address = $this->config->get('config_address');
					$store_email = $this->config->get('config_email');
					$store_telephone = $this->config->get('config_telephone');
					$store_logo = $this->config->get('config_logo');
				}

				if ($order_info['invoice_no']) {
					$invoice_no = $order_info['invoice_prefix'] . $order_info['invoice_no'];
				} else {
					$invoice_no = '';
				}

				if ($order_info['shipping_address_format']) {
					$format = $order_info['shipping_address_format'];
				} else {
					$format = '{firstname} {lastname}' . "\n" . '{company}' . "\n" . '{address_1}' . "\n" . '{address_2}' . "\n" . '{city} {postcode}' . "\n" . '{zone}' . "\n" . '{country}';
				}

				$find = array(
					'{firstname}',
					'{lastname}',
					'{company}',
					'{address_1}',
					'{address_2}',
					'{city}',
					'{postcode}',
					'{zone}',
					'{zone_code}',
					'{country}'
				);

				$replace = array(
					'firstname' => $order_info['shipping_firstname'],
					'lastname'  => $order_info['shipping_lastname'],
					'company'   => $order_info['shipping_company'],
					'address_1' => $order_info['shipping_address_1'],
					'address_2' => $order_info['shipping_address_2'],
					'city'      => $order_info['shipping_city'],
					'postcode'  => $order_info['shipping_postcode'],
					'zone'      => $order_info['shipping_zone'],
					'zone_code' => $order_info['shipping_zone_code'],
					'country'   => $order_info['shipping_country']
				);

				$shipping_address = str_replace(array("\r\n", "\r", "\n"), '<br />', preg_replace(array("/\s\s+/", "/\r\r+/", "/\n\n+/"), '<br />', trim(str_replace($find, $replace, $format))));

				$this->load->model('tool/upload');

				$product_data = array();

				$products = $this->model_sale_order->getOrderProducts($order_id);

				foreach ($products as $product) {
					$option_weight = 0; // was '': PHP 8 throws on '' + weight

					$product_info = $this->model_catalog_product->getProduct($product['product_id']);

					if ($product_info) {
						$option_data = array();

						$options = $this->model_sale_order->getOrderOptions($order_id, $product['order_product_id']);

						foreach ($options as $option) {
							if ($option['type'] != 'file') {
								$value = $option['value'];
							} else {
								$upload_info = $this->model_tool_upload->getUploadByCode($option['value']);

								if ($upload_info) {
									$value = $upload_info['name'];
								} else {
									$value = '';
								}
							}

							$option_data[] = array(
								'name'  => $option['name'],
								'value' => $value
							);

							$product_option_value_info = $this->model_catalog_product->getProductOptionValue($product['product_id'], $option['product_option_value_id']);

							if ($product_option_value_info) {
								if ($product_option_value_info['weight_prefix'] == '+') {
									$option_weight += (float)$product_option_value_info['weight'];
								} elseif ($product_option_value_info['weight_prefix'] == '-') {
									$option_weight -= (float)$product_option_value_info['weight'];
								}
							}
						}

						$product_data[] = array(
							'name'     => $product_info['name'],
							'model'    => $product_info['model'],
							'option'   => $option_data,
							'quantity' => $product['quantity'],
							'location' => $product_info['location'],
							'sku'      => $product_info['sku'],
							'upc'      => $product_info['upc'],
							'ean'      => $product_info['ean'],
							'jan'      => $product_info['jan'],
							'isbn'     => $product_info['isbn'],
							'mpn'      => $product_info['mpn'],
							'weight'   => $this->weight->format(((float)$product_info['weight'] + $option_weight) * $product['quantity'], $product_info['weight_class_id'], $this->language->get('decimal_point'), $this->language->get('thousand_point'))
						);
					}
				}

				$data['orders'][] = array(
					'order_id'	       => $order_id,
					'invoice_no'       => $invoice_no,
					'date_added'       => date($this->language->get('date_format_short'), strtotime($order_info['date_added'])),
					'store_name'       => $order_info['store_name'],
					'store_url'        => rtrim($order_info['store_url'], '/'),
					'store_address'    => nl2br($store_address),
					'store_email'      => $store_email,
					'store_telephone'  => $store_telephone,
					'email'            => $order_info['email'],
					'telephone'        => $order_info['telephone'],
					'shipping_address' => $shipping_address,
					'shipping_method'  => $order_info['shipping_method'],
					'payment_method'   => $order_info['payment_method'],
					'total'            => $this->currency->format($order_info['total'], $order_info['currency_code'], $order_info['currency_value']),
					'store_logo'       => ($store_logo && is_file(DIR_IMAGE . $store_logo)) ? ($this->request->server['HTTPS'] ? HTTPS_CATALOG : HTTP_CATALOG) . 'image/' . $store_logo : '',
					'product'          => $product_data,
					'comment'          => nl2br($order_info['comment'])
				);
			}
		}

		$this->response->setOutput($this->load->view('sale/order_shipping', $data));
	}
}
