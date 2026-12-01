<?php
class ControllerCommonLogin extends Controller {
	private $error = array();

	public function index() {
		$this->load->language('common/login');

		$this->document->setTitle($this->language->get('heading_title'));

		if ($this->user->isLogged() && isset($this->request->get['user_token']) && ($this->request->get['user_token'] == $this->session->data['user_token'])) {
			$this->response->redirect($this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true));
		}

		if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
			$this->session->data['user_token'] = token(32);
			
			if (isset($this->request->post['redirect']) && (strpos($this->request->post['redirect'], HTTP_SERVER) === 0 || strpos($this->request->post['redirect'], HTTPS_SERVER) === 0)) {
				$this->response->redirect($this->request->post['redirect'] . '&user_token=' . $this->session->data['user_token']);
			} else {
				$this->response->redirect($this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true));
			}
		}

		if ((isset($this->session->data['user_token']) && !isset($this->request->get['user_token'])) || ((isset($this->request->get['user_token']) && (isset($this->session->data['user_token']) && ($this->request->get['user_token'] != $this->session->data['user_token']))))) {
			$this->error['warning'] = $this->language->get('error_token');
		}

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

		$data['action'] = $this->url->link('common/login', '', true);

		if (isset($this->request->post['username'])) {
			$data['username'] = $this->request->post['username'];
		} else {
			$data['username'] = '';
		}

		if (isset($this->request->post['password'])) {
			$data['password'] = $this->request->post['password'];
		} else {
			$data['password'] = '';
		}

		if (isset($this->request->get['route'])) {
			$route = $this->request->get['route'];

			unset($this->request->get['route']);
			unset($this->request->get['user_token']);

			$url = '';

			if ($this->request->get) {
				$url .= http_build_query($this->request->get);
			}

			$data['redirect'] = $this->url->link($route, $url, true);
		} else {
			$data['redirect'] = '';
		}

		if ($this->config->get('config_password')) {
			$data['forgotten'] = $this->url->link('common/forgotten', '', true);
		} else {
			$data['forgotten'] = '';
		}

		$data['header'] = $this->load->controller('common/header');
		$data['footer'] = $this->load->controller('common/footer');

		$data['base'] = $this->request->server['HTTPS'] ? HTTPS_SERVER : HTTP_SERVER;
		$data['logo'] = is_file(DIR_IMAGE . $this->config->get('config_logo')) ? '../image/' . $this->config->get('config_logo') : '';

		$this->response->setOutput($this->load->view('common/login', $data));
	}

	protected function validate() {
		// Lock a username from one IP for an hour (cache_expire) after 5 failed attempts. Per IP too, so a stranger
		// guessing "admin" locks out only themselves, not the real admin.
		// shortcut: read-then-write counter, so parallel guesses can slightly exceed 5; fine against brute force.
		$attempt_key = 'admin_login_attempts.' . md5((isset($this->request->post['username']) ? utf8_strtolower($this->request->post['username']) : '') . '|' . $this->request->server['REMOTE_ADDR']);
		$attempts = (int)$this->cache->get($attempt_key);

		// and at most 50 failures per username per clock hour from all IPs together, against guessing spread over
		// many IPs; the hour is in the key, so even under attack the real admin waits at most until the hour ends
		$total_key = 'admin_login_attempts_all.' . md5(isset($this->request->post['username']) ? utf8_strtolower($this->request->post['username']) : '') . '.' . date('YmdH');
		$total = (int)$this->cache->get($total_key);

		if ($attempts >= 5 || $total >= 50) {
			$this->error['warning'] = $this->language->get('error_attempts');
		} elseif (!isset($this->request->post['username']) || !isset($this->request->post['password']) || !$this->user->login($this->request->post['username'], html_entity_decode($this->request->post['password'], ENT_QUOTES, 'UTF-8'))) {
			$this->error['warning'] = $this->language->get('error_login');
			$this->cache->set($attempt_key, $attempts + 1);
			$this->cache->set($total_key, $total + 1);
		} else {
			$this->cache->delete($attempt_key);
		}

		return !$this->error;
	}
}
