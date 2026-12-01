<?php
// Brothers Electronics runs without customer accounts: checkout is guest-only.
// Account and affiliate pages send visitors to the home page, and anyone still signed in from before
// is signed out. Customer records in the database are not touched, so this is reversible: remove
// 'startup/bx_no_accounts' from action_pre_action in system/config/catalog.php.
class ControllerStartupBxNoAccounts extends Controller {
	// still reachable: buying a gift certificate is not an account feature
	private static $allowed = array('account/voucher', 'account/voucher/success');

	public function index() {
		if ($this->customer->isLogged()) {
			$this->customer->logout();
		}

		// the route as it will run: Action drops characters outside [a-zA-Z0-9_/], so "-account/register" opens account/register
		$route = isset($this->request->get['route']) ? strtolower(trim(preg_replace('/[^a-zA-Z0-9_\/]/', '', (string)$this->request->get['route']), '/')) : '';

		if (preg_match('#^(account|affiliate)(/|$)#', $route) && !in_array($route, self::$allowed)) {
			$this->response->redirect($this->url->link('common/home'));
		}
	}
}
