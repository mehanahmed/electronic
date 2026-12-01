<?php
// Remembers where this visitor came from (see system/library/bx_order_source.php), so the order they place
// records it. A visit that names a source (ad click, utm link, another site) replaces the remembered one: the
// last ad or link that brought them in gets the order. Pages inside the shop keep it as it is.
class ControllerStartupBxSource extends Controller {
	public function index() {
		if (isset($this->request->get['api_token'])) {
			return; // admin creating an order through the API: not a visit
		}

		require_once(DIR_SYSTEM . 'library/bx_order_source.php');

		$touch = BxOrderSource::fromVisit(
			$this->request->get,
			isset($this->request->server['HTTP_REFERER']) ? $this->request->server['HTTP_REFERER'] : '',
			isset($this->request->server['HTTP_HOST']) ? $this->request->server['HTTP_HOST'] : '',
			isset($this->request->server['HTTP_USER_AGENT']) ? $this->request->server['HTTP_USER_AGENT'] : ''
		);

		if ($touch) {
			$this->session->data['bx_source'] = $touch;
		}
	}
}
