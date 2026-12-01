<?php
// After login: if the database is missing a table or column this shop's code needs, open the Database setup page
// first (it sets the database up by itself). Checked against the cache, so a set-up shop pays one cache read.
class ControllerStartupBxSetup extends Controller {
	public function index() {
		$route = isset($this->request->get['route']) ? (string)$this->request->get['route'] : '';

		if (!$this->user->isLogged() || !isset($this->session->data['user_token']) || in_array($route, array('tool/bx_setup', 'common/login', 'common/logout', 'common/forgotten', 'common/reset'))) {
			return;
		}

		// only plain page loads: a background request (AJAX) cannot show a page, and redirecting a form save loses what was typed
		if ($this->request->server['REQUEST_METHOD'] != 'GET' || (isset($this->request->server['HTTP_X_REQUESTED_WITH']) && strtolower($this->request->server['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest')) {
			return;
		}

		// once per sign-in: if a step cannot succeed (e.g. no ALTER right), staff still reach the admin after seeing why
		if (isset($this->session->data['bx_setup_shown']) && $this->session->data['bx_setup_shown'] === $this->session->data['user_token']) {
			return;
		}

		$this->load->model('tool/bx_setup');

		if (!$this->model_tool_bx_setup->isReady()) {
			$this->session->data['bx_setup_shown'] = $this->session->data['user_token']; // a new login has a new token

			$this->response->redirect($this->url->link('tool/bx_setup', 'user_token=' . $this->session->data['user_token'] . ($route ? '&return=' . urlencode($route) : ''), true));
		}
	}
}
