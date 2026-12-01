<?php
// Design › Landing Pages: list + Add / Edit modal (same kit as Information: view/javascript/bx-list.js).
// A page = one design from system/landing_templates + one product + the admin's text / picture / video changes.
// The store draws it with catalog/controller/information/landing.php (order form, thank-you page).
class ControllerDesignLandingPage extends Controller {
	private $error = array();

	public function index() {
		$this->load->language('design/landing_page');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('design/landing_page');

		$this->model_design_landing_page->install();

		$this->getList();
	}

	// the form lives in a modal on the list; old links and bookmarks land there
	public function add() {
		$this->response->redirect($this->url->link('design/landing_page', 'user_token=' . $this->session->data['user_token'] . '&dialog=add', true));
	}

	public function edit() {
		$this->response->redirect($this->url->link('design/landing_page', 'user_token=' . $this->session->data['user_token'] . '&dialog=edit&landing_page_id=' . (isset($this->request->get['landing_page_id']) ? (int)$this->request->get['landing_page_id'] : 0), true));
	}

	public function delete() {
		$this->load->language('design/landing_page');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('design/landing_page');

		if (!$this->user->hasPermission('modify', 'design/landing_page')) {
			$this->error['warning'] = $this->language->get('error_permission');

			return $this->getList();
		}

		// nothing ticked (or the page was reloaded): back to the list, no message
		if (!empty($this->request->post['selected'])) {
			foreach ((array)$this->request->post['selected'] as $landing_page_id) {
				$this->model_design_landing_page->deleteLandingPage($landing_page_id);
			}

			$this->session->data['success'] = $this->language->get('text_deleted');
		}

		$this->response->redirect($this->url->link('design/landing_page', 'user_token=' . $this->session->data['user_token'], true));
	}

	// modal body; &landing_page_id=N to edit
	public function form() {
		$this->load->language('design/landing_page');

		$this->load->model('design/landing_page');
		$this->load->model('catalog/product');
		$this->load->model('tool/image');

		$info = isset($this->request->get['landing_page_id']) ? $this->model_design_landing_page->getLandingPage($this->request->get['landing_page_id']) : array();

		foreach (array('name' => '', 'template' => '', 'product_id' => 0, 'keyword' => '', 'meta_title' => '', 'meta_description' => '', 'status' => 1) as $key => $default) {
			$data[$key] = isset($info[$key]) ? $info[$key] : $default;
		}

		$data['landing_page_id'] = isset($info['landing_page_id']) ? (int)$info['landing_page_id'] : 0;
		$data['templates'] = $this->model_design_landing_page->getTemplates();

		$product = $data['product_id'] ? $this->model_catalog_product->getProduct($data['product_id']) : array();
		$data['product_name'] = $product ? $product['name'] : '';
		$data['product_price'] = $product ? $this->currency->format((float)$product['price'], $this->config->get('config_currency')) : '';
		$data['price'] = isset($info['content']['price']) ? $info['content']['price'] : '';
		$data['coupon'] = !empty($info['content']['coupon']);
		$data['product_thumb'] = $product ? $this->model_tool_image->resize(($product['image'] && is_file(DIR_IMAGE . $product['image'])) ? $product['image'] : 'no_image.png', 40, 40) : '';

		$data['editor'] = $data['template'] ? $this->editorHtml($data['template'], isset($info['content']) ? $info['content'] : array()) : '';
		$data['preview'] = HTTP_CATALOG . 'index.php?route=information/landing/preview';
		$data['user_token'] = $this->session->data['user_token'];

		$this->response->setOutput($this->load->view('design/landing_page_form', $data));
	}

	// "Texts & pictures" tab for a design (reloaded when the design changes)
	public function editor() {
		$this->load->language('design/landing_page');

		$this->load->model('design/landing_page');

		$info = isset($this->request->get['landing_page_id']) ? $this->model_design_landing_page->getLandingPage($this->request->get['landing_page_id']) : array();
		$template = isset($this->request->get['template']) ? (string)$this->request->get['template'] : '';

		// edits belong to the design they were made on
		$content = ($info && $info['template'] == $template) ? $info['content'] : array();

		$this->response->setOutput($this->editorHtml($template, $content));
	}

	// modal save; answers JSON for ctModalForm()
	public function save() {
		$this->load->language('design/landing_page');

		$this->load->model('design/landing_page');

		$json = array();

		if ($this->request->server['REQUEST_METHOD'] != 'POST' || !isset($this->request->post['name'])) {
			$json['error']['warning'] = $this->language->get('error_permission');
		} else {
			$post = $this->request->post;
			$landing_page_id = isset($this->request->get['landing_page_id']) ? (int)$this->request->get['landing_page_id'] : 0;

			$data = array(
				'name'             => trim($post['name']),
				'template'         => isset($post['template']) ? (string)$post['template'] : '',
				'product_id'       => isset($post['product_id']) ? (int)$post['product_id'] : 0,
				'keyword'          => isset($post['keyword']) ? trim($post['keyword']) : '',
				'meta_title'       => isset($post['meta_title']) ? trim($post['meta_title']) : '',
				'meta_description' => isset($post['meta_description']) ? trim($post['meta_description']) : '',
				'status'           => !empty($post['status'])
			);

			$template = $this->model_design_landing_page->getTemplate($data['template']);

			if (isset($post['price']) && trim($post['price']) !== '' && (!is_numeric($post['price']) || $post['price'] <= 0)) {
				$this->error['price'] = $this->language->get('error_price');
			}

			if ($this->validateForm($data, $template, $landing_page_id) && !$this->error) {
				$data['content'] = $this->content($template, isset($post['content']) ? (array)$post['content'] : array());

				// this page's own price (empty = the product's price) and the coupon box switch
				if (isset($post['price']) && is_numeric($post['price']) && $post['price'] > 0) {
					$data['content']['price'] = round((float)$post['price'], 4);
				}

				$data['content']['coupon'] = !empty($post['coupon']);

				if (!isset($this->error['video'])) {
					if ($landing_page_id) {
						$this->model_design_landing_page->editLandingPage($landing_page_id, $data);
					} else {
						$this->model_design_landing_page->addLandingPage($data);
					}

					$json['success'] = $this->language->get('text_success');
				}
			}

			if ($this->error) {
				$this->error['warning'] = isset($this->error['warning']) ? $this->error['warning'] : $this->language->get('error_warning');
				$json['error'] = $this->error;
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	protected function getList() {
		$this->document->addStyle('view/stylesheet/bx-list.css');
		$this->document->addScript('view/javascript/bx-list.js');

		$token = 'user_token=' . $this->session->data['user_token'];
		$page = isset($this->request->get['page']) ? max(1, (int)$this->request->get['page']) : 1;
		$limit = (int)$this->config->get('config_limit_admin');

		$data['add'] = $this->url->link('design/landing_page/add', $token, true);
		$data['delete'] = $this->url->link('design/landing_page/delete', $token, true);

		$templates = $this->model_design_landing_page->getTemplates();
		$usage = $this->model_design_landing_page->getTemplateUsage();
		$total = $this->model_design_landing_page->getTotalLandingPages();

		$data['designs'] = array();

		foreach ($templates as $code => $label) {
			$data['designs'][] = array('code' => $code, 'name' => $label, 'pages' => isset($usage[$code]) ? $usage[$code] : 0);
		}

		$data['preview'] = HTTP_CATALOG . 'index.php?route=information/landing/preview';

		$data['landing_pages'] = array();

		foreach ($this->model_design_landing_page->getLandingPages(($page - 1) * $limit, $limit) as $result) {
			$view = ($result['keyword'] && $this->config->get('config_seo_url')) ? HTTP_CATALOG . $result['keyword'] : HTTP_CATALOG . 'index.php?route=information/landing&landing_page_id=' . $result['landing_page_id'];

			$data['landing_pages'][] = array(
				'landing_page_id' => $result['landing_page_id'],
				'name'            => $result['name'],
				'template'        => isset($templates[$result['template']]) ? $templates[$result['template']] : $result['template'],
				'product'         => $result['product_name'] ? $result['product_name'] : '—',
				'keyword'         => $result['keyword'],
				'orders'          => (int)$result['orders'],
				'enabled'         => (bool)$result['status'],
				'modified'        => date($this->language->get('date_format_short'), strtotime($result['date_modified'])),
				'view'            => $view,
				'preview'         => $data['preview'] . '&template=' . urlencode($result['template']) . '&product_id=' . (int)$result['product_id'] . '&landing_page_id=' . (int)$result['landing_page_id'],
				'edit'            => $this->url->link('design/landing_page/edit', $token . '&landing_page_id=' . $result['landing_page_id'], true)
			);
		}

		$data['error_warning'] = isset($this->error['warning']) ? $this->error['warning'] : '';

		if (isset($this->session->data['success'])) {
			$data['success'] = $this->session->data['success'];

			unset($this->session->data['success']);
		} else {
			$data['success'] = '';
		}

		$pagination = new Pagination();
		$pagination->total = $total;
		$pagination->page = $page;
		$pagination->limit = $limit;
		$pagination->url = $this->url->link('design/landing_page', $token . '&page={page}', true);

		$data['pagination'] = $pagination->render();
		$data['results'] = sprintf($this->language->get('text_pagination'), $total ? (($page - 1) * $limit) + 1 : 0, min($total, $page * $limit), $total, ceil($total / $limit));

		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('design/landing_page_list', $data));
	}

	// Import design: an Elementor / CartFlows .json file, uploaded or from a link, becomes a design (system/landing_templates/<code>.json)
	public function import() {
		$this->load->language('design/landing_page');

		$json = array();
		$file = isset($this->request->files['file']) ? $this->request->files['file'] : array();
		$link = isset($this->request->post['url']) ? trim(html_entity_decode($this->request->post['url'], ENT_QUOTES, 'UTF-8')) : '';
		$uploaded = !empty($file['tmp_name']) && $file['error'] == UPLOAD_ERR_OK && is_uploaded_file($file['tmp_name']);

		if (!$this->user->hasPermission('modify', 'design/landing_page')) {
			$json['error'] = $this->language->get('error_permission');
		} elseif (!$uploaded && $link === '') {
			$json['error'] = $this->language->get('error_upload');
		} elseif ($uploaded && $file['size'] > 10 * 1024 * 1024) {
			$json['error'] = $this->language->get('error_upload_size');
		} elseif ($uploaded && strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) != 'json') {
			$json['error'] = $this->language->get('error_upload_type');
		} else {
			require_once DIR_SYSTEM . 'library/landing_template.php';

			$dir = DIR_SYSTEM . 'landing_templates/';

			try {
				$name = isset($this->request->post['name']) ? trim(html_entity_decode($this->request->post['name'], ENT_QUOTES, 'UTF-8')) : '';
				$source = $uploaded ? file_get_contents($file['tmp_name']) : LandingTemplate::download(utf8_substr($link, 0, 2000), true);
				$layout = !$uploaded && LandingTemplate::isPage($source);

				if ($layout) {
					// a web page: only its section structure, rebuilt in the store's design with placeholder texts
					require_once DIR_SYSTEM . 'library/landing_layout.php';

					$reader = new LandingLayout();
					$design = $reader->fromHtml($source, utf8_substr($name, 0, 64));
					unset($design['sections']);
				} else {
					$converter = new LandingTemplate();
					$design = $converter->convert($source, utf8_substr($name, 0, 64));
				}

				if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
					throw new Exception($this->language->get('error_folder'));
				}

				$code = LandingTemplate::code($design['name'], $dir);

				if (file_put_contents($dir . $code . '.json', json_encode($design, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) === false) {
					throw new Exception($this->language->get('error_folder'));
				}

				$json['success'] = sprintf($this->language->get($layout ? 'text_imported_layout' : 'text_imported'), $design['name']);
				$json['code'] = $code;
			} catch (Exception $ex) {
				$json['error'] = $ex->getMessage();
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	// Delete design: only when no landing page uses it
	public function deleteTemplate() {
		$this->load->language('design/landing_page');

		$this->load->model('design/landing_page');

		$json = array();
		$code = isset($this->request->post['code']) ? preg_replace('/[^a-z0-9-]/', '', (string)$this->request->post['code']) : '';
		$used = $this->model_design_landing_page->getTemplateUsage();

		if (!$this->user->hasPermission('modify', 'design/landing_page')) {
			$json['error'] = $this->language->get('error_permission');
		} elseif ($code === '' || !is_file(DIR_SYSTEM . 'landing_templates/' . $code . '.json')) {
			$json['error'] = $this->language->get('error_template');
		} elseif (!empty($used[$code])) {
			$json['error'] = sprintf($this->language->get('error_template_used'), $used[$code]);
		} else {
			unlink(DIR_SYSTEM . 'landing_templates/' . $code . '.json');

			$json['success'] = $this->language->get('text_template_deleted');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	// texts / pictures / videos of a design with this page's current values
	private function editorHtml($code, $content) {
		require_once DIR_SYSTEM . 'library/landing_render.php';

		$this->load->model('tool/image');

		$template = $this->model_design_landing_page->getTemplate($code);
		$data['fields'] = array();
		$data['placeholder'] = $this->model_tool_image->resize('no_image.png', 120, 120);
		$data['user_token'] = $this->session->data['user_token'];
		$no = 0;

		foreach ($template ? LandingRender::fields(isset($template['page']) ? $template['page'] : array()) : array() as $field) {
			$value = $field['value'];
			$thumb = '';

			if ($field['type'] == 'picture') {
				$value = isset($content['pictures'][$field['key']]) ? $content['pictures'][$field['key']] : '';
				$thumb = ($value && is_file(DIR_IMAGE . $value)) ? $this->model_tool_image->resize($value, 120, 120) : $data['placeholder'];
			} elseif ($field['type'] == 'video') {
				// '-' = the admin removed the design's video
				if (isset($content['videos'][$field['key']])) {
					$value = $content['videos'][$field['key']] == '-' ? '' : 'https://youtu.be/' . $content['videos'][$field['key']];
				}
			} elseif (isset($content['texts'][$field['key']])) {
				$value = $content['texts'][$field['key']];
			}

			$data['fields'][] = $field + array('no' => $no++, 'current' => $value, 'thumb' => $thumb, 'long' => $field['type'] == 'html' || utf8_strlen($value) > 70);
		}

		// colours of the design, each with this page's replacement (if any)
		$data['colors'] = array();

		foreach ($template ? LandingRender::colors(isset($template['page']) ? $template['page'] : array()) : array() as $hex => $uses) {
			$data['colors'][] = array('hex' => $hex, 'current' => isset($content['colors'][$hex]) ? $content['colors'][$hex] : $hex, 'uses' => $uses);
		}

		$data['button_color'] = isset($content['button_color']) ? $content['button_color'] : '#38BDF8';

		return $this->load->view('design/landing_page_editor', $data);
	}

	// keep only what differs from the design: edited texts, chosen pictures, YouTube ids
	private function content($template, $posted) {
		require_once DIR_SYSTEM . 'library/landing_render.php';

		$content = array('texts' => array(), 'pictures' => array(), 'videos' => array(), 'colors' => array());

		// colours: only the design's own colours, only real changes, only #RRGGBB
		foreach (LandingRender::colors(isset($template['page']) ? $template['page'] : array()) as $hex => $uses) {
			$to = isset($posted['colors'][$hex]) ? strtoupper(trim($posted['colors'][$hex])) : '';

			if (preg_match('/^#[0-9A-F]{6}$/', $to) && $to !== $hex) {
				$content['colors'][$hex] = $to;
			}
		}

		$button = isset($posted['button_color']) ? strtoupper(trim($posted['button_color'])) : '';

		if (preg_match('/^#[0-9A-F]{6}$/', $button) && $button !== '#38BDF8') {
			$content['button_color'] = $button;
		}

		foreach (LandingRender::fields(isset($template['page']) ? $template['page'] : array()) as $field) {
			$key = $field['key'];

			if ($field['type'] == 'picture') {
				$file = isset($posted['pictures'][$key]) ? html_entity_decode($posted['pictures'][$key], ENT_QUOTES, 'UTF-8') : '';

				if ($file !== '' && is_file(DIR_IMAGE . $file) && strpos(realpath(DIR_IMAGE . $file), realpath(DIR_IMAGE)) === 0) {
					$content['pictures'][$key] = $file;
				}
			} elseif ($field['type'] == 'video') {
				$url = isset($posted['videos'][$key]) ? trim(html_entity_decode($posted['videos'][$key], ENT_QUOTES, 'UTF-8')) : $field['value'];
				$default = LandingRender::youtube($field['value']);

				if ($url === '') {
					if ($default) {
						$content['videos'][$key] = '-'; // the design's video, removed
					}
				} elseif (LandingRender::youtube($url)) {
					if (LandingRender::youtube($url) !== $default) {
						$content['videos'][$key] = LandingRender::youtube($url);
					}
				} else {
					$this->error['video'] = $this->language->get('error_video');
					$this->error['content'][$key] = $this->language->get('error_video');
				}
			} else {
				$text = isset($posted['texts'][$key]) ? html_entity_decode($posted['texts'][$key], ENT_QUOTES, 'UTF-8') : $field['value'];

				if (trim($text) !== trim($field['value'])) {
					$content['texts'][$key] = $text;
				}
			}
		}

		return $content;
	}

	protected function validateForm($data, $template, $landing_page_id) {
		if (!$this->user->hasPermission('modify', 'design/landing_page')) {
			$this->error['warning'] = $this->language->get('error_permission');
		}

		if (utf8_strlen($data['name']) < 1 || utf8_strlen($data['name']) > 128) {
			$this->error['name'] = $this->language->get('error_name');
		}

		if (!$template) {
			$this->error['template'] = $this->language->get('error_template');
		}

		$this->load->model('catalog/product');

		if (!$data['product_id'] || !$this->model_catalog_product->getProduct($data['product_id'])) {
			$this->error['product'] = $this->language->get('error_product');
		}

		if ($data['keyword'] !== '') {
			if (!preg_match('/^[a-z0-9-]+$/i', $data['keyword'])) {
				$this->error['keyword'] = $this->language->get('error_keyword_format');
			} else {
				$this->load->model('design/seo_url');

				foreach ($this->model_design_seo_url->getSeoUrlsByKeyword($data['keyword']) as $seo_url) {
					if ($seo_url['store_id'] == 0 && $seo_url['query'] != 'landing_page_id=' . $landing_page_id) {
						$this->error['keyword'] = $this->language->get('error_keyword');
					}
				}
			}
		}

		return !$this->error;
	}
}
