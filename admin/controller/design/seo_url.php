<?php
// SEO URL page (Design › SEO URL): card list with page-type tabs and search by keyword, query or page name.
// Add / Edit open in a modal (design/seo_url/form, saved by design/seo_url/save), like the Manufacturers page.
class ControllerDesignSeoUrl extends Controller {
	private $error = array();

	// list filters kept in every link on the page
	private $filters = array('filter_query', 'filter_keyword', 'filter_type', 'filter_store_id', 'filter_language_id');

	private $type_labels = array('product' => 'Product', 'category' => 'Category', 'manufacturer' => 'Brand', 'information' => 'Page', 'landing' => 'Landing page', 'other' => 'Other');

	public function index() {
		$this->load->language('design/seo_url');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('design/seo_url');

		$this->getList();
	}

	public function add() {
		// the form lives in a modal on the list; old links and bookmarks land there
		if ($this->request->server['REQUEST_METHOD'] != 'POST') {
			$this->response->redirect($this->url->link('design/seo_url', 'user_token=' . $this->session->data['user_token'] . '&dialog=add', true));
		}

		$this->load->language('design/seo_url');

		$this->load->model('design/seo_url');

		if ($this->validateForm()) {
			$this->model_design_seo_url->addSeoUrl($this->request->post);

			$this->session->data['success'] = $this->language->get('text_success');
		} else {
			$this->session->data['error_warning'] = $this->error ? implode(' ', $this->error) : '';
		}

		$this->response->redirect($this->url->link('design/seo_url', 'user_token=' . $this->session->data['user_token'] . $this->urlParams(), true));
	}

	public function edit() {
		if ($this->request->server['REQUEST_METHOD'] != 'POST') {
			$this->response->redirect($this->url->link('design/seo_url', 'user_token=' . $this->session->data['user_token'] . '&dialog=edit&seo_url_id=' . (isset($this->request->get['seo_url_id']) ? (int)$this->request->get['seo_url_id'] : 0), true));
		}

		$this->load->language('design/seo_url');

		$this->load->model('design/seo_url');

		if (isset($this->request->get['seo_url_id']) && $this->validateForm()) {
			$this->model_design_seo_url->editSeoUrl((int)$this->request->get['seo_url_id'], $this->request->post);

			$this->session->data['success'] = $this->language->get('text_success');
		} else {
			$this->session->data['error_warning'] = $this->error ? implode(' ', $this->error) : '';
		}

		$this->response->redirect($this->url->link('design/seo_url', 'user_token=' . $this->session->data['user_token'] . $this->urlParams(), true));
	}

	public function delete() {
		$this->load->language('design/seo_url');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('design/seo_url');

		if (isset($this->request->post['selected']) && $this->validateDelete()) {
			foreach ((array)$this->request->post['selected'] as $seo_url_id) {
				$this->model_design_seo_url->deleteSeoUrl((int)$seo_url_id);
			}

			$this->session->data['success'] = $this->language->get('text_success');

			$this->response->redirect($this->url->link('design/seo_url', 'user_token=' . $this->session->data['user_token'] . $this->urlParams(), true));
		}

		$this->getList();
	}

	// modal body (design/seo_url_form.twig without page chrome); &seo_url_id=N to edit
	public function form() {
		$this->load->language('design/seo_url');

		$this->load->model('design/seo_url');

		$this->getForm();
	}

	// modal save: validateForm() then add or edit; answers JSON
	public function save() {
		$this->load->language('design/seo_url');

		$this->load->model('design/seo_url');

		$json = array();

		if ($this->request->server['REQUEST_METHOD'] != 'POST') {
			$json['error']['warning'] = $this->language->get('error_permission');
		} elseif ($this->validateForm()) {
			if (isset($this->request->get['seo_url_id'])) {
				$this->model_design_seo_url->editSeoUrl((int)$this->request->get['seo_url_id'], $this->request->post);
			} else {
				$this->model_design_seo_url->addSeoUrl($this->request->post);
			}

			$json['success'] = $this->language->get('text_success');
		} else {
			$json['error'] = $this->error;
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	// '&filter_x=..&sort=..' for the current request, leaving out the keys in $skip
	private function urlParams($skip = array()) {
		$url = '';

		foreach (array_merge($this->filters, array('sort', 'order', 'page')) as $key) {
			if (isset($this->request->get[$key]) && $this->request->get[$key] !== '' && !in_array($key, $skip)) {
				$url .= '&' . $key . '=' . urlencode(html_entity_decode($this->request->get[$key], ENT_QUOTES, 'UTF-8'));
			}
		}

		return $url;
	}

	protected function getList() {
		$this->document->addStyle('view/stylesheet/bx-list.css');
		$this->document->addScript('view/javascript/bx-list.js');

		$get = $this->request->get;

		$filter = array();

		foreach ($this->filters as $key) {
			$filter[$key] = isset($get[$key]) ? trim($get[$key]) : '';
		}

		if (!isset(ModelDesignSeoUrl::$types[$filter['filter_type']]) && $filter['filter_type'] != 'other') {
			$filter['filter_type'] = '';
		}

		$sorts = array('query', 'keyword', 'store_id', 'language_id');
		$sort = isset($get['sort']) && in_array($get['sort'], $sorts) ? $get['sort'] : 'keyword';
		$order = isset($get['order']) && $get['order'] == 'DESC' ? 'DESC' : 'ASC';
		$page = isset($get['page']) ? max(1, (int)$get['page']) : 1;
		$limit = (int)$this->config->get('config_limit_admin');

		$language_id = (int)$this->config->get('config_language_id');

		$filter_data = $filter + array(
			'sort'  => $sort,
			'order' => $order,
			'start' => ($page - 1) * $limit,
			'limit' => $limit
		);

		// the search box also finds pages by name: product, category, brand, information and landing page names
		if ($filter['filter_keyword'] !== '') {
			$filter_data['filter_ids'] = $this->model_design_seo_url->getQueriesByPageName($filter['filter_keyword'], $language_id);
		}

		$total = $this->model_design_seo_url->getTotalSeoUrls($filter_data);
		$results = $this->model_design_seo_url->getSeoUrls($filter_data);

		$names = $this->model_design_seo_url->getPageNames(array_column($results, 'query'), $language_id);

		$data['seo_urls'] = array();

		foreach ($results as $result) {
			$type = ModelDesignSeoUrl::typeOf($result['query']);

			$data['seo_urls'][] = array(
				'seo_url_id' => $result['seo_url_id'],
				'type'       => $type,
				'type_label' => $this->type_labels[$type],
				'name'       => isset($names[$result['query']]) ? $names[$result['query']] : '',
				'query'      => $result['query'],
				'keyword'    => $result['keyword'],
				'view'       => HTTP_CATALOG . $result['keyword'],
				'store'      => $result['store_id'] ? $result['store'] : $this->language->get('text_default'),
				'language'   => $result['language'],
				'edit'       => $this->url->link('design/seo_url/edit', 'user_token=' . $this->session->data['user_token'] . '&seo_url_id=' . $result['seo_url_id'] . $this->urlParams(), true)
			);
		}

		// tabs: one per page type; Landing page and Other only when they have rows
		$counts = $this->model_design_seo_url->getTypeCounts();
		$tab_url = $this->urlParams(array('filter_type', 'page'));

		$data['tabs'] = array();

		foreach (array('' => 'All', 'product' => 'Products', 'category' => 'Categories', 'manufacturer' => 'Brands', 'information' => 'Pages', 'landing' => 'Landing pages', 'other' => 'Other') as $type => $label) {
			$count = $counts[$type === '' ? 'all' : $type];

			if (in_array($type, array('landing', 'other')) && !$count && $filter['filter_type'] != $type) {
				continue;
			}

			$data['tabs'][] = array(
				'label'  => $label,
				'count'  => $count,
				'active' => $filter['filter_type'] === $type,
				'href'   => $this->url->link('design/seo_url', 'user_token=' . $this->session->data['user_token'] . $tab_url . ($type !== '' ? '&filter_type=' . $type : ''), true)
			);
		}

		$data['breadcrumbs'] = array(
			array('text' => $this->language->get('text_home'), 'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)),
			array('text' => $this->language->get('heading_title'), 'href' => $this->url->link('design/seo_url', 'user_token=' . $this->session->data['user_token'], true))
		);

		$data['add'] = $this->url->link('design/seo_url/add', 'user_token=' . $this->session->data['user_token'] . $this->urlParams(), true);
		$data['delete'] = $this->url->link('design/seo_url/delete', 'user_token=' . $this->session->data['user_token'] . $this->urlParams(), true);

		// sort links flip the order of the current column and go back to page 1
		$sort_url = $this->urlParams(array('sort', 'order', 'page'));

		foreach (array('query' => 'query', 'keyword' => 'keyword', 'store' => 'store_id', 'language' => 'language_id') as $name => $column) {
			$data['sort_' . $name] = $this->url->link('design/seo_url', 'user_token=' . $this->session->data['user_token'] . $sort_url . '&sort=' . $column . '&order=' . ($sort == $column && $order == 'ASC' ? 'DESC' : 'ASC'), true);
		}

		$pagination = new Pagination();
		$pagination->total = $total;
		$pagination->page = $page;
		$pagination->limit = $limit;
		$pagination->url = $this->url->link('design/seo_url', 'user_token=' . $this->session->data['user_token'] . $this->urlParams(array('page')) . '&page={page}', true);

		$data['pagination'] = $pagination->render();

		$data['results'] = sprintf($this->language->get('text_pagination'), $total ? (($page - 1) * $limit) + 1 : 0, min($total, $page * $limit), $total, ceil($total / $limit));

		$data = array_merge($data, $filter);

		$data['sort'] = $sort;
		$data['order'] = $order;

		$this->load->model('setting/store');
		$this->load->model('localisation/language');

		$data['stores'] = $this->model_setting_store->getStores();
		$data['languages'] = $this->model_localisation_language->getLanguages();

		// one store and one language (this shop): their columns and filters are left out
		$data['multi_store'] = count($data['stores']) > 0;
		$data['multi_language'] = count($data['languages']) > 1;

		$data['user_token'] = $this->session->data['user_token'];

		if (isset($this->error['warning'])) {
			$data['error_warning'] = $this->error['warning'];
		} elseif (!empty($this->session->data['error_warning'])) {
			$data['error_warning'] = $this->session->data['error_warning'];
		} else {
			$data['error_warning'] = '';
		}

		unset($this->session->data['error_warning']);

		if (isset($this->session->data['success'])) {
			$data['success'] = $this->session->data['success'];

			unset($this->session->data['success']);
		} else {
			$data['success'] = '';
		}

		$data['selected'] = isset($this->request->post['selected']) ? (array)$this->request->post['selected'] : array();

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('design/seo_url_list', $data));
	}

	protected function getForm() {
		$seo_url_info = array();

		if (isset($this->request->get['seo_url_id'])) {
			$seo_url_info = $this->model_design_seo_url->getSeoUrl((int)$this->request->get['seo_url_id']);
		}

		$data['query'] = isset($seo_url_info['query']) ? $seo_url_info['query'] : '';
		$data['keyword'] = isset($seo_url_info['keyword']) ? $seo_url_info['keyword'] : '';
		$data['store_id'] = isset($seo_url_info['store_id']) ? $seo_url_info['store_id'] : 0;
		$data['language_id'] = isset($seo_url_info['language_id']) ? $seo_url_info['language_id'] : (int)$this->config->get('config_language_id');

		// name of the page this address opens, shown above the fields when editing
		$data['page_name'] = '';
		$data['page_type'] = '';

		if ($data['query']) {
			$names = $this->model_design_seo_url->getPageNames(array($data['query']), (int)$this->config->get('config_language_id'));
			$data['page_name'] = isset($names[$data['query']]) ? $names[$data['query']] : '';
			$data['page_type'] = $this->type_labels[ModelDesignSeoUrl::typeOf($data['query'])];
		}

		$data['catalog'] = HTTP_CATALOG;

		$this->load->model('setting/store');

		$data['stores'] = array(array('store_id' => 0, 'name' => $this->language->get('text_default')));

		foreach ($this->model_setting_store->getStores() as $store) {
			$data['stores'][] = array('store_id' => $store['store_id'], 'name' => $store['name']);
		}

		$this->load->model('localisation/language');

		$data['languages'] = $this->model_localisation_language->getLanguages();

		$this->response->setOutput($this->load->view('design/seo_url_form', $data));
	}

	protected function validateForm() {
		if (!$this->user->hasPermission('modify', 'design/seo_url')) {
			$this->error['warning'] = $this->language->get('error_permission');
		}

		foreach (array('query', 'keyword', 'store_id', 'language_id') as $key) {
			$this->request->post[$key] = isset($this->request->post[$key]) ? trim($this->request->post[$key]) : '';
		}

		$post = $this->request->post;
		$seo_url_id = isset($this->request->get['seo_url_id']) ? (int)$this->request->get['seo_url_id'] : 0;

		if (utf8_strlen($post['query']) < 3 || utf8_strlen($post['query']) > 255) {
			$this->error['query'] = $this->language->get('error_query');
		} else {
			// one address per page in each store and language
			foreach ($this->model_design_seo_url->getSeoUrlsByQuery($post['query']) as $seo_url) {
				if ($seo_url['seo_url_id'] != $seo_url_id && $seo_url['store_id'] == $post['store_id'] && $seo_url['language_id'] == $post['language_id']) {
					$this->error['query'] = $this->language->get('error_query_exists');

					break;
				}
			}
		}

		if (utf8_strlen($post['keyword']) < 1 || utf8_strlen($post['keyword']) > 255) {
			$this->error['keyword'] = $this->language->get('error_keyword');
		} elseif (preg_match('/[\s\/?#&]/', $post['keyword'])) {
			$this->error['keyword'] = $this->language->get('error_keyword_character');
		} else {
			foreach ($this->model_design_seo_url->getSeoUrlsByKeyword($post['keyword']) as $seo_url) {
				if ($seo_url['seo_url_id'] != $seo_url_id && $seo_url['store_id'] == $post['store_id']) {
					$this->error['keyword'] = $this->language->get('error_exists');

					break;
				}
			}
		}

		if ($this->error && !isset($this->error['warning'])) {
			$this->error['warning'] = $this->language->get('error_warning');
		}

		return !$this->error;
	}

	protected function validateDelete() {
		if (!$this->user->hasPermission('modify', 'design/seo_url')) {
			$this->error['warning'] = $this->language->get('error_permission');
		}

		return !$this->error;
	}
}
