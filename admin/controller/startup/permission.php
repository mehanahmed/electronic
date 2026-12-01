<?php
class ControllerStartupPermission extends Controller {
	// The method as PHP will run it: Action drops characters outside [a-zA-Z0-9_] and PHP method names
	// ignore case, so "Delete" and "de.lete" both run delete() and must be checked as "delete".
	private static function methodName($method) {
		return strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', (string)$method));
	}

	public function index() {
		if (isset($this->request->get['route'])) {
			$route = '';

			$part = explode('/', $this->request->get['route']);

			if (isset($part[0])) {
				$route .= $part[0];
			}

			if (isset($part[1])) {
				$route .= '/' . $part[1];
			}

			// If a 3rd part is found we need to check if its under one of the extension folders.
			$extension = array(
				'extension/dashboard',
				'extension/analytics',
				'extension/captcha',
				'extension/extension',
				'extension/feed',
				'extension/fraud',
				'extension/module',
				'extension/payment',
				'extension/shipping',
				'extension/theme',
				'extension/total',
				'extension/report',
                'extension/openbay'
			);

			if (isset($part[2]) && in_array($route, $extension)) {
				$route .= '/' . $part[2];
			}

			// We want to ingore some pages from having its permission checked.
			$ignore = array(
				'common/dashboard',
				'common/login',
				'common/logout',
				'common/forgotten',
				'common/reset',
				'error/not_found',
				'error/permission',
				'tool/bx_setup' // any signed-in admin: setup only adds missing tables/columns, and pages fail without them
			);

			if (!in_array($route, $ignore) && !$this->user->hasPermission('access', $route)) {
				return new Action('error/permission');
			}

			// Create / Delete permissions (Roles & Permissions page): the method after the page route decides
			$method = self::methodName(isset($part[substr_count($route, '/') + 1]) ? $part[substr_count($route, '/') + 1] : '');

			if (in_array($method, array('add', 'copy')) && !$this->user->hasPermission('create', $route)) {
				return new Action('error/permission');
			}

			if ($method == 'delete' && !$this->user->hasPermission('delete', $route)) {
				return new Action('error/permission');
			}
		}
	}
}
