<?php
// Database setup page: index.php?route=tool/bx_setup, and shown by itself after login when something is missing.
// Opening it runs the setup: safe to repeat, it only adds tables and columns (see model/tool/bx_setup.php).
class ControllerToolBxSetup extends Controller {
	public function index() {
		$this->load->model('tool/bx_setup');

		$this->document->setTitle('Database setup');
		$this->document->addStyle('view/stylesheet/bx-list.css');

		$token = 'user_token=' . $this->session->data['user_token'];

		$data['steps_before'] = array_column($this->model_tool_bx_setup->getSteps(), 'label');
		$data['result'] = $data['steps_before'] ? $this->model_tool_bx_setup->setup() : array('done' => array(), 'failed' => array());
		$data['ready'] = !$data['result']['failed'] && !$this->model_tool_bx_setup->getSteps();
		// each table's state for the page: fail (a step on it failed) > new (changed now) > ready
		$data['tables'] = array();

		foreach ($this->model_tool_bx_setup->getTables() as $table) {
			$on = function ($label) use ($table) { return strpos($label, '`' . $table . '`') !== false || strpos($label, '`' . $table . '.') !== false; };
			$state = array_filter(array_keys($data['result']['failed']), $on) ? 'fail' : (array_filter($data['result']['done'], $on) ? 'new' : 'ready');

			$data['tables'][] = array('name' => $table, 'state' => $state);
		}

		$data['tables_ready'] = count(array_filter($data['tables'], function ($t) { return $t['state'] != 'fail'; }));
		$data['database'] = DB_DATABASE;

		// back to the page the admin was opening; only an admin route, never an outside address
		$return = isset($this->request->get['return']) ? preg_replace('/[^a-zA-Z0-9_\/]/', '', (string)$this->request->get['return']) : '';
		$data['continue'] = $this->url->link($return && $return != 'tool/bx_setup' ? $return : 'common/dashboard', $token, true);
		$data['retry'] = $this->url->link('tool/bx_setup', $token . ($return ? '&return=' . urlencode($return) : ''), true);

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('tool/bx_setup', $data));
	}
}
