<?php
class ControllerDesignBanner extends Controller {
	private $error = array();

	public function index() {
		$this->load->language('design/banner');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('design/banner');

		$this->getList();
	}

	public function add() {
		// the form lives in a modal on the Banners page; old links and bookmarks land there
		if ($this->request->server['REQUEST_METHOD'] != 'POST') {
			$this->response->redirect($this->url->link('design/banner', 'user_token=' . $this->session->data['user_token'] . '&dialog=add', true));
		}

		$this->load->language('design/banner');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('design/banner');

		if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validateForm()) {
			$this->model_design_banner->addBanner($this->request->post);

			$this->session->data['success'] = $this->language->get('text_success');

			$this->clearJournalCache();

			$url = '';

			if (isset($this->request->get['sort'])) {
				$url .= '&sort=' . $this->request->get['sort'];
			}

			if (isset($this->request->get['order'])) {
				$url .= '&order=' . $this->request->get['order'];
			}

			if (isset($this->request->get['page'])) {
				$url .= '&page=' . $this->request->get['page'];
			}

			$this->response->redirect($this->url->link('design/banner', 'user_token=' . $this->session->data['user_token'] . $url, true));
		}

		$this->getForm();
	}

	public function edit() {
		// the form lives in a modal on the Banners page; old links and bookmarks land there
		if ($this->request->server['REQUEST_METHOD'] != 'POST' && isset($this->request->get['banner_id'])) {
			$this->response->redirect($this->url->link('design/banner', 'user_token=' . $this->session->data['user_token'] . '&dialog=edit&banner_id=' . (int)$this->request->get['banner_id'], true));
		}

		$this->load->language('design/banner');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('design/banner');

		if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validateForm()) {
			$this->model_design_banner->editBanner($this->request->get['banner_id'], $this->request->post);

			$this->session->data['success'] = $this->language->get('text_success');

			$this->clearJournalCache();

			$url = '';

			if (isset($this->request->get['sort'])) {
				$url .= '&sort=' . $this->request->get['sort'];
			}

			if (isset($this->request->get['order'])) {
				$url .= '&order=' . $this->request->get['order'];
			}

			if (isset($this->request->get['page'])) {
				$url .= '&page=' . $this->request->get['page'];
			}

			$this->response->redirect($this->url->link('design/banner', 'user_token=' . $this->session->data['user_token'] . $url, true));
		}

		$this->getForm();
	}

	public function delete() {
		$this->load->language('design/banner');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('design/banner');

		if (isset($this->request->post['selected']) && $this->validateDelete()) {
			foreach ($this->request->post['selected'] as $banner_id) {
				$this->model_design_banner->deleteBanner($banner_id);
			}

			$this->session->data['success'] = $this->language->get('text_success');

			$this->clearJournalCache();

			$url = '';

			if (isset($this->request->get['sort'])) {
				$url .= '&sort=' . $this->request->get['sort'];
			}

			if (isset($this->request->get['order'])) {
				$url .= '&order=' . $this->request->get['order'];
			}

			if (isset($this->request->get['page'])) {
				$url .= '&page=' . $this->request->get['page'];
			}

			$this->response->redirect($this->url->link('design/banner', 'user_token=' . $this->session->data['user_token'] . $url, true));
		}

		$this->getList();
	}

	// modal body (design/banner_form.twig without page chrome); &banner_id=N to edit
	public function form() {
		$this->load->language('design/banner');

		$this->load->model('design/banner');

		$this->getForm();
	}

	// modal save: same validateForm() and model calls as add() / edit(); answers JSON
	public function save() {
		$this->load->language('design/banner');

		$this->load->model('design/banner');

		$json = array();

		if ($this->request->server['REQUEST_METHOD'] != 'POST' || !isset($this->request->post['name'])) {
			$json['error']['warning'] = $this->language->get('error_permission');
		} elseif ($this->validateForm()) {
			if (isset($this->request->get['banner_id'])) {
				$this->model_design_banner->editBanner((int)$this->request->get['banner_id'], $this->request->post);
			} else {
				$this->model_design_banner->addBanner($this->request->post);
			}

			$json['success'] = $this->language->get('text_success');
		} else {
			$json['error'] = $this->error;
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	// the Banners page is the home page preview only (no table): each banner opens its Edit pop-up
	protected function getList() {
		$this->document->addStyle('view/stylesheet/bx-list.css');
		$this->document->addScript('view/javascript/bx-list.js');

		$this->load->model('tool/image');

		// home page hero preview: big slider on the left, two banners stacked on the right, as on the store.
		// shortcut: slots are found by banner name, the way the store's Journal slider / static banner modules find them;
		// renaming one of these banners empties its slot here and on the store, so move it to module settings if names start to change
		$data['hero'] = array();

		// 'promo' is the two-up row further down the home page (catalog/controller/common/header.php reads the same name)
		$sizes = array('main' => array(1280, 720), 'top' => array(640, 360), 'bottom' => array(640, 360), 'promo' => array(620, 286));

		foreach (array('main' => 'Home Slider', 'top' => 'Meta Ray Ban Glasses', 'bottom' => 'WHOOP', 'promo' => 'Home Promo') as $slot => $name) {
			$hero_query = $this->db->query("SELECT banner_id, name, status FROM `" . DB_PREFIX . "banner` WHERE name = '" . $this->db->escape($name) . "' LIMIT 1");

			if (!$hero_query->num_rows) {
				$data['hero'][$slot] = array('name' => $name, 'edit' => '', 'enabled' => false, 'slides' => array());

				continue;
			}

			$images = $this->model_design_banner->getBannerImages($hero_query->row['banner_id']);
			$images = isset($images[$this->config->get('config_language_id')]) ? $images[$this->config->get('config_language_id')] : (reset($images) ?: array());

			$slides = array();

			foreach ($images as $image) {
				if (is_file(DIR_IMAGE . $image['image'])) {
					$slides[] = array(
						'src'   => $this->model_tool_image->resize($image['image'], $sizes[$slot][0], $sizes[$slot][1]),
						'title' => $image['title']
					);
				}
			}

			$data['hero'][$slot] = array(
				'name'    => $hero_query->row['name'],
				'edit'    => $this->url->link('design/banner/edit', 'user_token=' . $this->session->data['user_token'] . '&banner_id=' . $hero_query->row['banner_id'], true),
				'enabled' => (bool)$hero_query->row['status'],
				'slides'  => $slides
			);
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

		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('design/banner_list', $data));
	}

	protected function getForm() {
		$data['text_form'] = !isset($this->request->get['banner_id']) ? $this->language->get('text_add') : $this->language->get('text_edit');

		if (isset($this->error['warning'])) {
			$data['error_warning'] = $this->error['warning'];
		} else {
			$data['error_warning'] = '';
		}

		if (isset($this->error['name'])) {
			$data['error_name'] = $this->error['name'];
		} else {
			$data['error_name'] = '';
		}

		if (isset($this->error['banner_image'])) {
			$data['error_banner_image'] = $this->error['banner_image'];
		} else {
			$data['error_banner_image'] = array();
		}

		$url = '';

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		if (isset($this->request->get['page'])) {
			$url .= '&page=' . $this->request->get['page'];
		}

		$data['breadcrumbs'] = array();

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('design/banner', 'user_token=' . $this->session->data['user_token'] . $url, true)
		);

		if (!isset($this->request->get['banner_id'])) {
			$data['action'] = $this->url->link('design/banner/add', 'user_token=' . $this->session->data['user_token'] . $url, true);
		} else {
			$data['action'] = $this->url->link('design/banner/edit', 'user_token=' . $this->session->data['user_token'] . '&banner_id=' . $this->request->get['banner_id'] . $url, true);
		}

		$data['cancel'] = $this->url->link('design/banner', 'user_token=' . $this->session->data['user_token'] . $url, true);

		if (isset($this->request->get['banner_id']) && ($this->request->server['REQUEST_METHOD'] != 'POST')) {
			$banner_info = $this->model_design_banner->getBanner($this->request->get['banner_id']);
		}

		$data['user_token'] = $this->session->data['user_token'];

		if (isset($this->request->post['name'])) {
			$data['name'] = $this->request->post['name'];
		} elseif (!empty($banner_info)) {
			$data['name'] = $banner_info['name'];
		} else {
			$data['name'] = '';
		}

		if (isset($this->request->post['status'])) {
			$data['status'] = $this->request->post['status'];
		} elseif (!empty($banner_info)) {
			$data['status'] = $banner_info['status'];
		} else {
			$data['status'] = true;
		}

		$this->load->model('localisation/language');

		$data['languages'] = $this->model_localisation_language->getLanguages();

		$this->load->model('tool/image');

		if (isset($this->request->post['banner_image'])) {
			$banner_images = $this->request->post['banner_image'];
		} elseif (isset($this->request->get['banner_id'])) {
			$banner_images = $this->model_design_banner->getBannerImages($this->request->get['banner_id']);
		} else {
			$banner_images = array();
		}

		$data['banner_images'] = array();

		foreach ($banner_images as $key => $value) {
			foreach ($value as $banner_image) {
				if (is_file(DIR_IMAGE . $banner_image['image'])) {
					$image = $banner_image['image'];
					$thumb = $banner_image['image'];
				} else {
					$image = '';
					$thumb = 'no_image.png';
				}
				
				$data['banner_images'][$key][] = array(
					'title'      => $banner_image['title'],
					'link'       => $banner_image['link'],
					'image'      => $image,
					'thumb'      => $this->model_tool_image->resize($thumb, 480, 270),
					'sort_order' => $banner_image['sort_order']
				);
			}
		}

		$data['placeholder'] = $this->model_tool_image->resize('no_image.png', 480, 270);

		$this->response->setOutput($this->load->view('design/banner_form', $data));
	}

	protected function validateForm() {
		if (!$this->user->hasPermission('modify', 'design/banner')) {
			$this->error['warning'] = $this->language->get('error_permission');
		}

		if ((utf8_strlen($this->request->post['name']) < 3) || (utf8_strlen($this->request->post['name']) > 64)) {
			$this->error['name'] = $this->language->get('error_name');
		}

		if (isset($this->request->post['banner_image'])) {
			foreach ($this->request->post['banner_image'] as $language_id => $value) {
				foreach ($value as $banner_image_id => $banner_image) {
					if ((utf8_strlen($banner_image['title']) < 2) || (utf8_strlen($banner_image['title']) > 64)) {
						$this->error['banner_image'][$language_id][$banner_image_id] = $this->language->get('error_title');
					}
				}
			}
		}

		return !$this->error;
	}

	protected function validateDelete() {
		if (!$this->user->hasPermission('modify', 'design/banner')) {
			$this->error['warning'] = $this->language->get('error_permission');
		}

		return !$this->error;
	}

	// Journal's slider / static banners read banners of the same name and cache their HTML: drop that cache
	private function clearJournalCache() {
		if (is_file(DIR_SYSTEM . 'journal2/classes/journal2_cache.php')) {
			require_once DIR_SYSTEM . 'journal2/classes/journal2_cache.php';

			Journal2Cache::deleteCache();
		}
	}
}