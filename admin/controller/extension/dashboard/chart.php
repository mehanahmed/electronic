<?php
class ControllerExtensionDashboardChart extends Controller {
	private $error = array();

	public function index() {
		$this->load->language('extension/dashboard/chart');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('setting/setting');

		if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
			$this->model_setting_setting->editSetting('dashboard_chart', $this->request->post);

			$this->session->data['success'] = $this->language->get('text_success');

			$this->response->redirect($this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=dashboard', true));
		}

		if (isset($this->error['warning'])) {
			$data['error_warning'] = $this->error['warning'];
		} else {
			$data['error_warning'] = '';
		}

		$data['breadcrumbs'] = array();

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=dashboard', true)
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/dashboard/chart', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['action'] = $this->url->link('extension/dashboard/chart', 'user_token=' . $this->session->data['user_token'], true);

		$data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=dashboard', true);

		if (isset($this->request->post['dashboard_chart_width'])) {
			$data['dashboard_chart_width'] = $this->request->post['dashboard_chart_width'];
		} else {
			$data['dashboard_chart_width'] = $this->config->get('dashboardchart_width');
		}
	
		$data['columns'] = array();
		
		for ($i = 3; $i <= 12; $i++) {
			$data['columns'][] = $i;
		}
				
		if (isset($this->request->post['dashboard_chart_status'])) {
			$data['dashboard_chart_status'] = $this->request->post['dashboard_chart_status'];
		} else {
			$data['dashboard_chart_status'] = $this->config->get('dashboard_chart_status');
		}

		if (isset($this->request->post['dashboard_chart_sort_order'])) {
			$data['dashboard_chart_sort_order'] = $this->request->post['dashboard_chart_sort_order'];
		} else {
			$data['dashboard_chart_sort_order'] = $this->config->get('dashboard_chart_sort_order');
		}

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/dashboard/chart_form', $data));
	}

	protected function validate() {
		if (!$this->user->hasPermission('modify', 'extension/dashboard/chart')) {
			$this->error['warning'] = $this->language->get('error_permission');
		}

		return !$this->error;
	}	
	
	public function dashboard() {
		$this->load->language('extension/dashboard/chart');

		$data['user_token'] = $this->session->data['user_token'];

		return $this->load->view('extension/dashboard/chart_info', $data);
	}

	public function chart() {
		$this->load->language('extension/dashboard/chart');

		$json = array();

		$this->load->model('extension/dashboard/chart');

		$json['order'] = array();
		$json['customer'] = array();
		$json['xaxis'] = array();

		$json['order']['label'] = $this->language->get('text_order');
		$json['customer']['label'] = $this->language->get('text_customer');
		$json['order']['data'] = array();
		// revenue per period (sum of order totals, default currency) for the Revenue & Sales chart
		$json['revenue'] = array('label' => $this->language->get('text_revenue'), 'data' => array());
		$json['currency'] = array('left' => $this->currency->getSymbolLeft($this->config->get('config_currency')), 'right' => $this->currency->getSymbolRight($this->config->get('config_currency')));
		$json['customer']['data'] = array();

		// date range from the dashboard date picker: one day -> by hour, up to 62 days -> by day, longer -> by month
		$from = isset($this->request->get['from']) ? (string)$this->request->get['from'] : '';
		$to = isset($this->request->get['to']) ? (string)$this->request->get['to'] : '';

		if ($from !== '' || $to !== '') {
			$valid = function($date) {
				$d = DateTime::createFromFormat('Y-m-d', $date);

				return $d && $d->format('Y-m-d') === $date;
			};

			if (!$valid($from) || !$valid($to) || $from > $to) {
				$this->response->addHeader('Content-Type: application/json');
				$this->response->setOutput(json_encode(array('error' => 'Invalid date range')));

				return;
			}

			$start = new DateTime($from);
			$end = new DateTime($to);
			$days = (int)$start->diff($end)->days + 1;
			$group = $days == 1 ? 'hour' : ($days <= 62 ? 'day' : 'month');
			$rows = $this->model_extension_dashboard_chart->getOrdersByRange($from, $to, $group);
			$multi_year = $start->format('Y') != $end->format('Y');

			$buckets = array();

			if ($group == 'hour') {
				for ($i = 0; $i < 24; $i++) {
					$buckets[(string)$i] = sprintf('%02d:00', $i);
				}
			} elseif ($group == 'day') {
				for ($d = clone $start; $d <= $end; $d->modify('+1 day')) {
					$buckets[$d->format('Y-m-d')] = $d->format($multi_year ? 'M d, Y' : 'M d');
				}
			} else {
				for ($d = new DateTime($start->format('Y-m-01')); $d <= $end; $d->modify('+1 month')) {
					$buckets[$d->format('Y-m')] = $d->format($multi_year ? 'M Y' : 'M');
				}
			}

			$i = 0;

			foreach ($buckets as $key => $label) {
				$row = isset($rows[$key]) ? $rows[$key] : array('total' => 0, 'revenue' => 0);

				$json['order']['data'][] = array($i, $row['total']);
				$json['revenue']['data'][] = array($i, $row['revenue']);
				$json['xaxis'][] = array($i, $label);

				$i++;
			}

			$this->response->addHeader('Content-Type: application/json');
			$this->response->setOutput(json_encode($json));

			return;
		}

		if (isset($this->request->get['range'])) {
			$range = $this->request->get['range'];
		} else {
			$range = 'day';
		}

		switch ($range) {
			default:
			case 'day':
				$results = $this->model_extension_dashboard_chart->getTotalOrdersByDay();

				foreach ($results as $key => $value) {
					$json['order']['data'][] = array($key, $value['total']);
					$json['revenue']['data'][] = array($key, $value['revenue']);
				}

				$results = $this->model_extension_dashboard_chart->getTotalCustomersByDay();

				foreach ($results as $key => $value) {
					$json['customer']['data'][] = array($key, $value['total']);
				}

				for ($i = 0; $i < 24; $i++) {
					$json['xaxis'][] = array($i, $i);
				}
				break;
			case 'week':
				$results = $this->model_extension_dashboard_chart->getTotalOrdersByWeek();

				foreach ($results as $key => $value) {
					$json['order']['data'][] = array($key, $value['total']);
					$json['revenue']['data'][] = array($key, $value['revenue']);
				}

				$results = $this->model_extension_dashboard_chart->getTotalCustomersByWeek();

				foreach ($results as $key => $value) {
					$json['customer']['data'][] = array($key, $value['total']);
				}

				$date_start = strtotime('-' . date('w') . ' days');

				for ($i = 0; $i < 7; $i++) {
					$date = date('Y-m-d', $date_start + ($i * 86400));

					$json['xaxis'][] = array(date('w', strtotime($date)), date('D', strtotime($date)));
				}
				break;
			case 'month':
				$results = $this->model_extension_dashboard_chart->getTotalOrdersByMonth();

				foreach ($results as $key => $value) {
					$json['order']['data'][] = array($key, $value['total']);
					$json['revenue']['data'][] = array($key, $value['revenue']);
				}

				$results = $this->model_extension_dashboard_chart->getTotalCustomersByMonth();

				foreach ($results as $key => $value) {
					$json['customer']['data'][] = array($key, $value['total']);
				}

				for ($i = 1; $i <= date('t'); $i++) {
					$date = date('Y') . '-' . date('m') . '-' . $i;

					$json['xaxis'][] = array(date('j', strtotime($date)), date('d', strtotime($date)));
				}
				break;
			case 'year':
				$results = $this->model_extension_dashboard_chart->getTotalOrdersByYear();

				foreach ($results as $key => $value) {
					$json['order']['data'][] = array($key, $value['total']);
					$json['revenue']['data'][] = array($key, $value['revenue']);
				}

				$results = $this->model_extension_dashboard_chart->getTotalCustomersByYear();

				foreach ($results as $key => $value) {
					$json['customer']['data'][] = array($key, $value['total']);
				}

				for ($i = 1; $i <= 12; $i++) {
					$json['xaxis'][] = array($i, date('M', mktime(0, 0, 0, $i)));
				}
				break;
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}