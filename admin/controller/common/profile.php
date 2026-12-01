<?php
class ControllerCommonProfile extends Controller {
	private $error = array();

	public function index() {
		// the profile page is gone: old links and bookmarks land on the dashboard with the profile dialog open (header.twig)
		$this->response->redirect($this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'] . '&profile=1', true));
	}

	// JSON for the header's profile dialog: current values of the signed-in user
	public function info() {
		$this->load->model('user/user');

		$user_info = $this->model_user_user->getUser($this->user->getId());

		$json = array(
			'username'    => html_entity_decode($user_info['username'], ENT_QUOTES, 'UTF-8'),
			'firstname'   => html_entity_decode($user_info['firstname'], ENT_QUOTES, 'UTF-8'),
			'lastname'    => html_entity_decode($user_info['lastname'], ENT_QUOTES, 'UTF-8'),
			'email'       => html_entity_decode($user_info['email'], ENT_QUOTES, 'UTF-8'),
			'image'       => $user_info['image'],
			'user_group'  => $user_info['user_group'],
			'thumb'       => $this->thumb($user_info['image'], 128),
			'placeholder' => $this->thumb('', 128)
		);

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	// JSON save for the header's profile dialog; same rules as index()
	public function save() {
		$this->load->language('common/profile');

		$this->load->model('user/user');

		$json = array();

		if ($this->request->server['REQUEST_METHOD'] != 'POST') {
			$json['error']['warning'] = $this->language->get('error_permission');
		} elseif ($this->validateForm()) {
			$this->model_user_user->editUser($this->user->getId(), array_merge($this->request->post, array(
				'user_group_id' => $this->user->getGroupId(),
				'status'        => 1,
			)));

			$json['success']   = $this->language->get('text_success');
			$json['firstname'] = html_entity_decode($this->request->post['firstname'], ENT_QUOTES, 'UTF-8');
			$json['lastname']  = html_entity_decode($this->request->post['lastname'], ENT_QUOTES, 'UTF-8');
			$json['avatar']    = $this->thumb($this->request->post['image'], 45);
		} else {
			$json['error'] = $this->error;
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	private function thumb($image, $size) {
		$this->load->model('tool/image');

		return $this->model_tool_image->resize(($image && is_file(DIR_IMAGE . $image)) ? $image : 'profile.png', $size, $size);
	}

	protected function validateForm() {
		if (!$this->user->hasPermission('modify', 'common/profile')) {
			$this->error['warning'] = $this->language->get('error_permission');
		}

		if ((utf8_strlen($this->request->post['username']) < 3) || (utf8_strlen($this->request->post['username']) > 20)) {
			$this->error['username'] = $this->language->get('error_username');
		}

		$user_info = $this->model_user_user->getUserByUsername($this->request->post['username']);

		if ($user_info && ($this->user->getId() != $user_info['user_id'])) {
			$this->error['warning'] = $this->language->get('error_exists_username');
		}

		if ((utf8_strlen(trim($this->request->post['firstname'])) < 1) || (utf8_strlen(trim($this->request->post['firstname'])) > 32)) {
			$this->error['firstname'] = $this->language->get('error_firstname');
		}

		if ((utf8_strlen(trim($this->request->post['lastname'])) < 1) || (utf8_strlen(trim($this->request->post['lastname'])) > 32)) {
			$this->error['lastname'] = $this->language->get('error_lastname');
		}

		if ((utf8_strlen($this->request->post['email']) > 96) || !filter_var($this->request->post['email'], FILTER_VALIDATE_EMAIL)) {
			$this->error['email'] = $this->language->get('error_email');
		}

		$user_info = $this->model_user_user->getUserByEmail($this->request->post['email']);

		if ($user_info && ($this->user->getId() != $user_info['user_id'])) {
			$this->error['warning'] = $this->language->get('error_exists_email');
		}

		if ($this->request->post['password']) {
			if ((utf8_strlen(html_entity_decode($this->request->post['password'], ENT_QUOTES, 'UTF-8')) < 8) || (utf8_strlen(html_entity_decode($this->request->post['password'], ENT_QUOTES, 'UTF-8')) > 40)) {
				$this->error['password'] = $this->language->get('error_password');
			}

			if ($this->request->post['password'] != $this->request->post['confirm']) {
				$this->error['confirm'] = $this->language->get('error_confirm');
			}
		}

		return !$this->error;
	}
}