<?php
// Renders a landing page template (system/landing_templates/*.json: Elementor page trees converted from
// CartFlows exports) into HTML + CSS for catalog/controller/information/landing.php.
// Every colour, size and font name is validated before it reaches CSS, and every text goes through an HTML allow-list,
// so a template or an admin edit cannot inject script.
// Pictures come from the chosen product (in order, repeating), unless the admin picked one for that spot.
// shortcut: Elementor features the templates barely use (shape dividers, entrance animations, sticky, motion effects,
// box shadows) are not drawn; add them to widget()/box() if a template needs them.
class LandingRender {
	private $ctx;
	private $css = array('all' => array(), 'tablet' => array(), 'mobile' => array());
	private $fonts = array();
	private $image_no = 0;
	public $has_form = false;

	// Elementor's default kit colours (templates point at them through __globals__)
	private static $kit = array('primary' => '#6EC1E4', 'secondary' => '#54595F', 'text' => '#7A7A7A', 'accent' => '#61CE70');

	// FontAwesome 5 names the templates use that FontAwesome 4.7 (loaded by the store) spells differently
	private static $fa = array('phone-alt' => 'phone', 'phone-volume' => 'volume-control-phone', 'hand-point-right' => 'hand-o-right', 'hand-point-down' => 'hand-o-down',
		'check-double' => 'check', 'shipping-fast' => 'truck', 'shopping-basket' => 'shopping-basket', 'cart-arrow-down' => 'cart-arrow-down', 'money-bill' => 'money',
		'money-bill-wave' => 'money', 'hand-holding-usd' => 'money', 'whatsapp' => 'whatsapp', 'facebook-messenger' => 'comment', 'facebook-f' => 'facebook', 'star-half-alt' => 'star-half-o',
		'arrow-alt-circle-right' => 'arrow-circle-right', 'arrow-alt-circle-down' => 'arrow-circle-down', 'long-arrow-alt-right' => 'long-arrow-right', 'long-arrow-alt-down' => 'long-arrow-down',
		'external-link-alt' => 'external-link', 'clock' => 'clock-o', 'calendar-alt' => 'calendar', 'map-marker-alt' => 'map-marker', 'times' => 'times', 'times-circle' => 'times-circle',
		'thumbs-up' => 'thumbs-up', 'smile' => 'smile-o', 'gem' => 'diamond', 'award' => 'trophy', 'medal' => 'trophy', 'tshirt' => 'shopping-bag', 'headset' => 'headphones', 'headphones-alt' => 'headphones',
		'battery-full' => 'battery-full', 'charging-station' => 'bolt', 'bolt' => 'bolt', 'shield-alt' => 'shield', 'user-shield' => 'shield', 'undo' => 'undo', 'undo-alt' => 'undo', 'sync-alt' => 'refresh',
		'box' => 'archive', 'box-open' => 'archive', 'truck-moving' => 'truck', 'mobile-alt' => 'mobile', 'tablet-alt' => 'tablet', 'stopwatch' => 'clock-o', 'hourglass-half' => 'hourglass-half');

	public function __construct(array $ctx) {
		// images: list of picture URLs; pictures: key => URL chosen by the admin; texts: key => edited text;
		// videos: key => YouTube id; order_form / order_details: HTML; logo, store_phone, store_copyright: strings
		$this->ctx = $ctx + array('images' => array(), 'pictures' => array(), 'texts' => array(), 'videos' => array(), 'order_form' => '', 'order_details' => '', 'logo' => '', 'store_phone' => '', 'store_copyright' => '', 'store_name' => '', 'product_name' => '', 'product_price' => '', 'colors' => array());
	}

	// array('html' => ..., 'css' => ..., 'fonts' => Google Fonts URL or '')
	public function render(array $tree) {
		$html = '';

		foreach ($tree as $el) {
			$html .= $this->element($el);
		}

		$css = $this->flush('all');

		if ($this->css['tablet']) {
			$css .= '@media (max-width:1024px){' . $this->flush('tablet') . '}';
		}

		if ($this->css['mobile']) {
			$css .= '@media (max-width:767px){' . $this->flush('mobile') . '}';
		}

		$fonts = '';

		if ($this->fonts) {
			$families = array();

			foreach (array_keys($this->fonts) as $font) {
				$families[] = 'family=' . str_replace(' ', '+', $font) . ':wght@400;500;600;700;800';
			}

			$fonts = 'https://fonts.googleapis.com/css2?' . implode('&', $families) . '&display=swap';
		}

		return array('html' => $html, 'css' => $css, 'fonts' => $fonts);
	}

	// every editable text / video / picture in the tree, for the admin editor:
	// array(key, type: text|html|video|picture, label, value)
	public static function fields(array $tree) {
		$out = array();

		$walk = function ($els) use (&$walk, &$out) {
			foreach ($els as $el) {
				$s = isset($el['s']) ? $el['s'] : array();
				$id = $el['id'];
				$w = isset($el['w']) ? $el['w'] : '';

				$add = function ($key, $type, $label, $value) use (&$out) {
					if ($type == 'picture' || $type == 'video' || trim(strip_tags((string)$value)) !== '') {
						$out[] = array('key' => $key, 'type' => $type, 'label' => $label, 'value' => (string)$value);
					}
				};

				switch ($w) {
					case 'heading':
						$add($id . '.title', 'html', 'Heading', isset($s['title']) ? $s['title'] : '');
						break;
					case 'text-editor':
						$add($id . '.editor', 'html', 'Text', isset($s['editor']) ? $s['editor'] : '');
						break;
					case 'button':
					case 'next-step-button':
					case 'wc-add-to-cart':
					case 'woocommerce-product-add-to-cart':
						$add($id . '.text', 'text', 'Button', isset($s['text']) ? $s['text'] : (isset($s['title']) ? $s['title'] : 'অর্ডার করুন'));
						break;
					case 'animated-headline':
						$add($id . '.before_text', 'text', 'Headline start', isset($s['before_text']) ? $s['before_text'] : '');
						$add($id . '.highlighted_text', 'text', 'Headline highlight', isset($s['highlighted_text']) ? $s['highlighted_text'] : '');
						$add($id . '.after_text', 'text', 'Headline end', isset($s['after_text']) ? $s['after_text'] : '');
						break;
					case 'icon-list':
						foreach (isset($s['icon_list']) ? (array)$s['icon_list'] : array() as $i => $item) {
							$add($id . '.icon_list.' . $i, 'text', 'List item', isset($item['text']) ? $item['text'] : '');
						}
						break;
					case 'image-box':
					case 'icon-box':
						$add($id . '.title_text', 'text', $w == 'image-box' ? 'Picture box title' : 'Icon box title', isset($s['title_text']) ? $s['title_text'] : '');
						$add($id . '.description_text', 'html', $w == 'image-box' ? 'Picture box text' : 'Icon box text', isset($s['description_text']) ? $s['description_text'] : '');

						if ($w == 'image-box') {
							$add($id . '.image', 'picture', 'Picture', '');
						}
						break;
					case 'image':
						$add($id . '.image', 'picture', 'Picture', '');
						break;
					case 'video':
						$add($id . '.video', 'video', 'YouTube video link', isset($s['youtube_url']) && self::youtube($s['youtube_url']) ? 'https://youtu.be/' . self::youtube($s['youtube_url']) : '');
						break;
					case 'accordion':
					case 'toggle':
						foreach (isset($s['tabs']) ? (array)$s['tabs'] : array() as $i => $tab) {
							$add($id . '.tabs.' . $i . '.tab_title', 'text', 'Question', isset($tab['tab_title']) ? $tab['tab_title'] : '');
							$add($id . '.tabs.' . $i . '.tab_content', 'html', 'Answer', isset($tab['tab_content']) ? $tab['tab_content'] : '');
						}
						break;
					case 'testimonial':
						$add($id . '.testimonial_content', 'html', 'Review', isset($s['testimonial_content']) ? $s['testimonial_content'] : '');
						$add($id . '.testimonial_name', 'text', 'Reviewer', isset($s['testimonial_name']) ? $s['testimonial_name'] : '');
						break;
					case 'counter':
						$add($id . '.title', 'text', 'Counter label', isset($s['title']) ? $s['title'] : '');
						break;
					case 'divider':
						if (!empty($s['look']) && $s['look'] != 'line') {
							$add($id . '.text', 'text', 'Divider text', isset($s['text']) ? $s['text'] : '');
						}
						break;
				}

				if (!empty($el['c'])) {
					$walk($el['c']);
				}
			}
		};

		$walk($tree);

		return $out;
	}

	// YouTube id from a watch / share / embed / shorts link, '' if it is not one
	public static function youtube($url) {
		return preg_match('#(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})#', (string)$url, $m) ? $m[1] : '';
	}

	// ---------- elements ----------

	private function element($el) {
		$type = isset($el['w']) ? 'widget' : $el['el'];
		$s = isset($el['s']) ? $el['s'] : array();
		$cls = 'lpe-' . preg_replace('/[^a-z0-9]/i', '', $el['id']);
		$sel = '.' . $cls;
		$children = '';

		foreach (isset($el['c']) ? $el['c'] : array() as $child) {
			$children .= $this->element($child);
		}

		if ($type == 'section') {
			// nothing to show inside (e.g. only a video block without a video): no empty band on the page
			if (strpos($children, 'lp-w ') === false) {
				return '';
			}

			$this->box($sel, $s, '');
			$width = ($this->get($s, 'layout') == 'full_width') ? '' : ($this->unit($this->get($s, 'content_width')) ?: '1140px');

			if ($width) {
				$this->rule($sel . '>.lp-row', array('max-width' => $width));
			}

			if ($this->get($s, 'height') == 'min-height') {
				$this->resp($sel . '>.lp-row', 'min-height', $s, 'custom_height', 'unit');
			}

			if ($this->get($s, 'gap') == 'no') {
				$this->rule($sel . '>.lp-row>.lp-col>.lp-colin', array('padding' => '0'));
			}

			$align = array('top' => 'flex-start', 'middle' => 'center', 'bottom' => 'flex-end');

			if (isset($align[$this->get($s, 'content_position')])) {
				$this->rule($sel . '>.lp-row', array('align-items' => $align[$this->get($s, 'content_position')]));
			}

			return '<section class="lp-sec ' . $cls . $this->anim($sel, $s, '') . '"><div class="lp-row">' . $children . '</div></section>';
		}

		if ($type == 'column') {
			$size = $this->get($s, '_inline_size') ?: $this->get($s, '_column_size');

			if (is_numeric($size)) {
				$this->rule($sel, array('width' => (float)$size . '%'));
			}

			$this->box($sel . '>.lp-colin', $s, '');

			return '<div class="lp-col ' . $cls . '"><div class="lp-colin' . $this->anim($sel . '>.lp-colin', $s, '') . '">' . $children . '</div></div>';
		}

		if ($type == 'container') {
			$this->box($sel, $s, '');
			$inner = $sel . '>.lp-ctin';

			if ($this->get($s, 'content_width') != 'full') {
				$this->rule($inner, array('max-width' => $this->unit($this->get($s, 'boxed_width')) ?: '1140px'));
			}

			if (!empty($el['inner']) || $this->get($s, 'width')) {
				$this->resp($sel, 'width', $s, 'width', 'unit');
			}

			$dirs = array('row' => 'row', 'column' => 'column', 'row-reverse' => 'row-reverse', 'column-reverse' => 'column-reverse');

			foreach (array('' => 'all', '_tablet' => 'tablet', '_mobile' => 'mobile') as $suffix => $device) {
				$dir = $this->get($s, 'flex_direction' . $suffix);

				if (isset($dirs[$dir])) {
					$this->rule($inner, array('flex-direction' => $dirs[$dir]), $device);
				}
			}

			$flex = array('flex-start' => 1, 'center' => 1, 'flex-end' => 1, 'space-between' => 1, 'space-around' => 1, 'space-evenly' => 1, 'stretch' => 1);

			if (isset($flex[$this->get($s, 'flex_justify_content')])) {
				$this->rule($inner, array('justify-content' => $this->get($s, 'flex_justify_content')));
			}

			if (isset($flex[$this->get($s, 'flex_align_items')])) {
				$this->rule($inner, array('align-items' => $this->get($s, 'flex_align_items')));
			}

			if ($this->get($s, 'flex_wrap') == 'wrap') {
				$this->rule($inner, array('flex-wrap' => 'wrap'));
			}

			$gap = $this->get($s, 'flex_gap');

			if (is_array($gap)) {
				$row = isset($gap['row']) && is_numeric($gap['row']) ? $gap['row'] : (isset($gap['size']) && is_numeric($gap['size']) ? $gap['size'] : null);
				$column = isset($gap['column']) && is_numeric($gap['column']) ? $gap['column'] : $row;

				if ($row !== null) {
					$this->rule($inner, array('gap' => (float)$row . 'px ' . (float)$column . 'px'));
				}
			}

			return '<div class="lp-ct ' . $cls . $this->anim($sel, $s, '') . '"><div class="lp-ctin">' . $children . '</div></div>';
		}

		return $this->widget($el, $s, $cls, $sel);
	}

	private function widget($el, $s, $cls, $sel) {
		$w = $el['w'];
		$id = $el['id'];
		$inner = '';

		// common widget box: margin, padding, background, border, alignment
		$this->box($sel, $s, '_');

		foreach (array('' => 'all', '_tablet' => 'tablet', '_mobile' => 'mobile') as $suffix => $device) {
			$align = $this->get($s, 'align' . $suffix);
			$map = array('left' => 'left', 'center' => 'center', 'right' => 'right', 'justify' => 'center', 'start' => 'left', 'end' => 'right');

			if (isset($map[$align]) && !in_array($w, array('icon-list'))) {
				$this->rule($sel, array('text-align' => $map[$align]), $device);
			}
		}

		switch ($w) {
			case 'heading':
				$tag = in_array($this->get($s, 'header_size'), array('h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div', 'span')) ? $this->get($s, 'header_size') : 'h2';
				$this->color($sel . ' .lp-h', $s, 'title_color', 'color');
				$this->type($sel . ' .lp-h', $s, 'typography');
				$inner = '<' . $tag . ' class="lp-h">' . $this->html($this->text($id . '.title', $s, 'title')) . '</' . $tag . '>';
				break;

			case 'text-editor':
				$this->color($sel, $s, 'text_color', 'color');
				$this->type($sel, $s, 'typography');
				$inner = '<div class="lp-text">' . $this->html($this->text($id . '.editor', $s, 'editor')) . '</div>';
				break;

			case 'button':
			case 'next-step-button':
				$b = $sel . ' .lp-btn';
				$this->color($b, $s, 'background_color', 'background-color');
				$this->color($b, $s, 'button_text_color', 'color');
				$this->type($b, $s, 'typography');
				$this->boxes($b, $s, array('border_radius' => 'border-radius', 'text_padding' => 'padding', 'border_width' => 'border-width'));
				$this->border($b, $s, '');
				$this->color($b . ':hover', $s, 'button_background_hover_color', 'background-color');
				$this->color($b . ':hover', $s, 'hover_color', 'color');

				if ($this->get($s, 'align') == 'justify') {
					$this->rule($b, array('display' => 'flex', 'width' => '100%'));
				}

				if ($this->get($s, 'align_mobile') == 'justify') {
					$this->rule($b, array('display' => 'flex', 'width' => '100%'), 'mobile');
				}

				$icon = $this->icon(isset($s['selected_icon']) ? $s['selected_icon'] : null);
				$label = $this->plain($this->text($id . '.text', $s, isset($s['text']) ? 'text' : 'title', 'অর্ডার করুন'));
				$inner = '<a href="#lp-order" class="lp-btn' . $this->hover($s) . '">'
					. ($icon && $this->get($s, 'icon_align') == 'left' ? $icon : '') . '<span>' . $label . '</span>' . ($icon && $this->get($s, 'icon_align') != 'left' ? $icon : '') . '</a>';
				break;

			case 'image':
				$this->resp($sel . ' img', 'width', $s, 'width', 'unit');
				$this->img_style($sel . ' img', $s);

				// a small picture (20% / 160px wide or less) was the template seller's logo: show the store's logo there
				$width = $this->get($s, 'width', 'size');
				$small = is_numeric($width) && ($this->get($s, 'width', 'unit') == '%' ? $width <= 20 : $width <= 160);

				if ($small && $this->ctx['logo'] && empty($this->ctx['pictures'][$id . '.image'])) {
					// the store logo sits in the middle, whatever side the template put its own logo on
					$this->rule($sel . ' img', array('display' => 'block', 'width' => 'auto', 'max-width' => '220px', 'max-height' => '90px', 'margin' => '0 auto'));

					foreach (array('all', 'tablet', 'mobile') as $device) {
						$this->rule($sel . ' img', array('width' => 'auto', 'margin' => '0 auto'), $device);
					}
					$inner = '<img src="' . $this->attr($this->ctx['logo']) . '" alt="' . $this->attr($this->ctx['store_name']) . '" />';
				} else {
					$inner = $this->picture($id . '.image', isset($s['image']['alt']) ? $s['image']['alt'] : '');
				}
				break;

			case 'image-box':
				$this->resp($sel . ' .lp-ibox-img img', 'width', $s, 'image_size', 'unit');
				$this->img_style($sel . ' .lp-ibox-img img', $s);
				$this->color($sel . ' .lp-ibox-title', $s, 'title_color', 'color');
				$this->type($sel . ' .lp-ibox-title', $s, 'title_typography');
				$this->color($sel . ' .lp-ibox-text', $s, 'description_color', 'color');
				$this->type($sel . ' .lp-ibox-text', $s, 'description_typography');
				$title = $this->plain($this->text($id . '.title_text', $s, 'title_text'));
				$inner = '<div class="lp-ibox-img">' . $this->picture($id . '.image', $title) . '</div>'
					. ($title !== '' ? '<h3 class="lp-ibox-title">' . $title . '</h3>' : '')
					. '<div class="lp-ibox-text">' . $this->html($this->text($id . '.description_text', $s, 'description_text')) . '</div>';
				break;

			case 'icon-box':
				$this->color($sel . ' .lp-icon', $s, 'primary_color', 'color');
				$this->resp($sel . ' .lp-icon', 'font-size', $s, 'icon_size', 'unit');
				$this->color($sel . ' .lp-ibox-title', $s, 'title_color', 'color');
				$this->type($sel . ' .lp-ibox-title', $s, 'title_typography');
				$this->color($sel . ' .lp-ibox-text', $s, 'description_color', 'color');
				$this->type($sel . ' .lp-ibox-text', $s, 'description_typography');
				$title = $this->plain($this->text($id . '.title_text', $s, 'title_text'));
				$inner = '<div class="lp-ibox-ico">' . $this->icon(isset($s['selected_icon']) ? $s['selected_icon'] : null) . '</div>'
					. ($title !== '' ? '<h3 class="lp-ibox-title">' . $title . '</h3>' : '')
					. '<div class="lp-ibox-text">' . $this->html($this->text($id . '.description_text', $s, 'description_text')) . '</div>';
				break;

			case 'icon':
				$this->color($sel . ' .lp-icon', $s, 'primary_color', 'color');
				$this->resp($sel . ' .lp-icon', 'font-size', $s, 'size', 'unit');
				$inner = $this->icon(isset($s['selected_icon']) ? $s['selected_icon'] : null);
				break;

			case 'icon-list':
				$this->color($sel . ' .lp-li-ico', $s, 'icon_color', 'color');
				$this->resp($sel . ' .lp-li-ico', 'font-size', $s, 'icon_size', 'unit');
				$this->color($sel . ' .lp-li-txt', $s, 'text_color', 'color');
				$this->type($sel . ' .lp-li-txt', $s, 'icon_typography');
				$this->resp($sel . ' li+li', 'margin-top', $s, 'space_between', 'unit');

				if ($this->get($s, 'divider') == 'yes') {
					$this->rule($sel . ' li+li', array('border-top' => '1px solid ' . ($this->colour($this->get($s, 'divider_color')) ?: '#ddd'), 'padding-top' => '8px'));
				}

				$justify = array('left' => 'flex-start', 'center' => 'center', 'right' => 'flex-end');

				if (isset($justify[$this->get($s, 'icon_align')])) {
					$this->rule($sel . ' li', array('justify-content' => $justify[$this->get($s, 'icon_align')]));
				}

				$items = '';

				foreach (isset($s['icon_list']) ? (array)$s['icon_list'] : array() as $i => $item) {
					$text = $this->plain($this->text($id . '.icon_list.' . $i, $item, 'text'));
					$icon = $this->icon(isset($item['selected_icon']) ? $item['selected_icon'] : null);
					$items .= '<li><span class="lp-li-ico">' . $icon . '</span><span class="lp-li-txt">' . $text . '</span></li>';
				}

				$inner = '<ul class="lp-list' . ($this->get($s, 'view') == 'inline' ? ' lp-inline' : '') . '">' . $items . '</ul>';
				break;

			case 'animated-headline':
				$h = $sel . ' .lp-ah';
				$this->color($h, $s, 'title_color', 'color');
				$this->type($h, $s, 'title_typography');
				$this->color($h . ' .lp-ah-w', $s, 'words_color', 'color');
				$this->type($h . ' .lp-ah-w', $s, 'words_typography');
				$marker = $this->colour($this->get($s, 'marker_color')) ?: '#F30303';
				$style = $this->get($s, 'marker') ?: 'circle';
				$strike = in_array($style, array('strikethrough', 'diagonal', 'x'));
				$this->rule($h . ' .lp-ah-w', $strike ? array('text-decoration' => 'line-through', 'text-decoration-color' => $marker, 'text-decoration-thickness' => '3px') : array('text-decoration' => 'underline', 'text-decoration-color' => $marker, 'text-decoration-thickness' => '3px', 'text-underline-offset' => '6px'));

				if ($this->get($s, 'headline_style') == 'rotate') {
					$words = preg_split('/\r\n|\n/', isset($s['rotating_text']) ? $s['rotating_text'] : '');
					$word = $this->plain($words ? $words[0] : '');
				} else {
					$word = $this->plain($this->text($id . '.highlighted_text', $s, 'highlighted_text'));
				}

				$tag = in_array($this->get($s, 'tag'), array('h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div', 'span')) ? $this->get($s, 'tag') : 'h3';
				$inner = '<' . $tag . ' class="lp-ah">' . $this->plain($this->text($id . '.before_text', $s, 'before_text')) . ' <span class="lp-ah-w">' . $word . '</span> ' . $this->plain($this->text($id . '.after_text', $s, 'after_text')) . '</' . $tag . '>';
				break;

			case 'image-carousel':
			case 'media-carousel':
				$show = max(1, min(6, (int)($this->get($s, 'slides_to_show') ?: 1)));
				$this->rule($sel . ' .lp-slide', array('flex' => '0 0 ' . round(100 / $show, 4) . '%'));
				$this->rule($sel . ' .lp-slide', array('flex' => '0 0 100%'), 'mobile');
				$this->img_style($sel . ' .lp-slide img', $s);
				$slides = '';

				foreach ($this->ctx['images'] ?: array('') as $url) {
					$slides .= '<div class="lp-slide">' . ($url ? '<img src="' . $this->attr($url) . '" alt="" loading="lazy" />' : '') . '</div>';
				}

				$inner = '<div class="lp-carousel" tabindex="0" aria-label="Product pictures">' . $slides . '</div>';
				break;

			case 'video':
				// the admin's video, else the template's YouTube link; '-' = the admin removed the video
				$video = isset($this->ctx['videos'][$id . '.video']) ? $this->ctx['videos'][$id . '.video'] : self::youtube(isset($s['youtube_url']) ? $s['youtube_url'] : '');

				if (!preg_match('/^[A-Za-z0-9_-]{11}$/', $video)) {
					return '';
				}

				$inner = '<div class="lp-video"><iframe src="https://www.youtube-nocookie.com/embed/' . $video . '?rel=0" title="Video" loading="lazy" allow="accelerometer; encrypted-media; picture-in-picture" allowfullscreen></iframe></div>';
				break;

			case 'divider':
				$line = $sel . ' .lp-hr';
				$this->rule($line, array('border-top' => (is_numeric($this->get($s, 'weight', 'size')) ? (float)$this->get($s, 'weight', 'size') : 1) . 'px ' . (in_array($this->get($s, 'style'), array('dotted', 'dashed', 'double')) ? $this->get($s, 'style') : 'solid') . ' ' . ($this->colour($this->get($s, 'color')) ?: '#ccc')));
				$this->resp($line, 'width', $s, 'width', 'unit');
				$this->resp($sel, 'padding-top', $s, 'gap', 'unit');
				$this->resp($sel, 'padding-bottom', $s, 'gap', 'unit');
				$margin = array('left' => '0 auto 0 0', 'center' => '0 auto', 'right' => '0 0 0 auto');
				$this->rule($line, array('margin' => isset($margin[$this->get($s, 'align')]) ? $margin[$this->get($s, 'align')] : '0 auto'));
				$inner = '<div class="lp-hr"></div>';
				break;

			case 'spacer':
				$this->resp($sel . ' .lp-space', 'height', $s, 'space', 'unit');
				$inner = '<div class="lp-space"></div>';
				break;

			case 'countdown':
				// evergreen: a fresh deadline per visitor (kept in their browser); else the template's date
				$hours = (int)$this->get($s, 'evergreen_counter_hours') + (float)$this->get($s, 'evergreen_counter_minutes') / 60;
				$due = $this->get($s, 'due_date');
				$attr = ($this->get($s, 'countdown_type') == 'evergreen' || !$due) ? ' data-hours="' . max(1, $hours ?: 47) . '"' : ' data-due="' . $this->attr((string)$due) . '"';
				$this->color($sel . ' .lp-cd b', $s, 'digits_color', 'color');
				$this->color($sel . ' .lp-cd span', $s, 'box_background_color', 'background-color');
				$inner = '<div class="lp-cd" data-id="' . $this->attr($id) . '"' . $attr . '><span><b>0</b>দিন</span><span><b>0</b>ঘণ্টা</span><span><b>0</b>মিনিট</span><span><b>0</b>সেকেন্ড</span></div>';
				break;

			case 'star-rating':
				$rating = max(0, min(5, (float)($this->get($s, 'rating') ?: 5)));
				$this->color($sel . ' .lp-stars', $s, 'stars_color', 'color');
				$inner = '<span class="lp-stars" role="img" aria-label="' . $rating . ' / 5">' . str_repeat('&#9733;', (int)round($rating)) . str_repeat('&#9734;', 5 - (int)round($rating)) . '</span>';
				break;

			case 'accordion':
			case 'toggle':
				$this->color($sel . ' summary', $s, 'title_color', 'color');
				$this->type($sel . ' summary', $s, 'title_typography');
				$items = '';

				foreach (isset($s['tabs']) ? (array)$s['tabs'] : array() as $i => $tab) {
					$items .= '<details class="lp-acc"><summary>' . $this->plain($this->text($id . '.tabs.' . $i . '.tab_title', $tab, 'tab_title')) . '</summary><div>' . $this->html($this->text($id . '.tabs.' . $i . '.tab_content', $tab, 'tab_content')) . '</div></details>';
				}

				$inner = $items;
				break;

			case 'counter':
				$this->color($sel . ' .lp-count b', $s, 'number_color', 'color');
				$inner = '<div class="lp-count"><b>' . $this->plain((string)$this->get($s, 'prefix')) . (float)$this->get($s, 'ending_number') . $this->plain((string)$this->get($s, 'suffix')) . '</b><span>' . $this->plain($this->text($id . '.title', $s, 'title')) . '</span></div>';
				break;

			case 'testimonial':
				$inner = '<blockquote class="lp-quote">' . $this->html($this->text($id . '.testimonial_content', $s, 'testimonial_content')) . '<footer>' . $this->plain($this->text($id . '.testimonial_name', $s, 'testimonial_name')) . '</footer></blockquote>';
				break;

			case 'price-list':
				$rows = '';

				foreach (isset($s['price_list']) ? (array)$s['price_list'] : array() as $item) {
					$rows .= '<li><span>' . $this->plain(isset($item['title']) ? $item['title'] : '') . '</span><b>' . $this->plain(isset($item['price']) ? $item['price'] : '') . '</b></li>';
				}

				$inner = '<ul class="lp-prices">' . $rows . '</ul>';
				break;

			case 'theme-site-logo':
				$inner = $this->ctx['logo'] ? '<img src="' . $this->attr($this->ctx['logo']) . '" alt="' . $this->attr($this->ctx['store_name']) . '" class="lp-logo" />' : '';
				break;

			case 'woocommerce-product-title':
				$this->color($sel . ' .lp-h', $s, 'title_color', 'color');
				$this->type($sel . ' .lp-h', $s, 'typography');
				$inner = '<h1 class="lp-h">' . $this->attr($this->ctx['product_name']) . '</h1>';
				break;

			case 'woocommerce-product-price':
				$this->color($sel . ' .lp-price', $s, 'price_color', 'color');
				$this->type($sel . ' .lp-price', $s, 'typography');
				$inner = '<p class="lp-price">' . $this->ctx['product_price'] . '</p>';
				break;

			case 'woocommerce-product-images':
				$slides = '';

				foreach ($this->ctx['images'] ?: array() as $url) {
					$slides .= '<div class="lp-slide"><img src="' . $this->attr($url) . '" alt="" loading="lazy" /></div>';
				}

				$this->rule($sel . ' .lp-slide', array('flex' => '0 0 100%'));
				$inner = '<div class="lp-carousel" tabindex="0" aria-label="Product pictures">' . $slides . '</div>';
				break;

			case 'wc-add-to-cart':
			case 'woocommerce-product-add-to-cart':
				$inner = '<a href="#lp-order" class="lp-btn">' . $this->plain($this->text($id . '.text', $s, 'text', 'অর্ডার করুন')) . '</a>';
				break;

			// the template's own checkout, cart or order form: the store's order form goes here instead
			case 'woocommerce-checkout-page':
			case 'woocommerce-cart':
			case 'wcf-checkout-form':
			case 'form':
			case 'checkout-form':
				if ($this->has_form) {
					return ''; // one order form per page
				}

				$this->has_form = true;
				$inner = $this->ctx['order_form'];
				break;

			case 'order-details-form':
				$inner = $this->ctx['order_details'];
				break;

			default:
				return ''; // social icons, maps, raw HTML, comments: not shown
		}

		return '<div class="lp-w lp-' . $w . ' ' . $cls . $this->anim($sel, $s, '_') . '">' . $inner . '</div>';
	}

	// ---------- animations ----------

	// Elementor entrance animations the page has keyframes for (catalog/view/theme/journal2/template/information/landing.twig)
	private static $entrances = array('fadeIn', 'fadeInDown', 'fadeInUp', 'fadeInLeft', 'fadeInRight', 'zoomIn', 'zoomInDown', 'zoomInUp', 'zoomInLeft', 'zoomInRight',
		'bounceIn', 'bounceInDown', 'bounceInUp', 'bounceInLeft', 'bounceInRight', 'slideInDown', 'slideInUp', 'slideInLeft', 'slideInRight',
		'bounce', 'flash', 'pulse', 'rubberBand', 'shake', 'headShake', 'swing', 'tada', 'wobble', 'jello', 'lightSpeedIn', 'rotateIn', 'rollIn');

	// Elementor hover animations for buttons
	private static $hovers = array('grow', 'shrink', 'pulse', 'pulse-grow', 'pulse-shrink', 'push', 'pop', 'bounce-in', 'bounce-out', 'rotate', 'grow-rotate', 'float', 'sink', 'bob', 'hang', 'skew', 'skew-forward', 'skew-backward', 'wobble-vertical', 'wobble-horizontal', 'wobble-to-bottom-right', 'wobble-to-top-right', 'wobble-top', 'wobble-bottom', 'wobble-skew', 'buzz', 'buzz-out');

	// entrance animation of a block: ' lp-anim' class (the page plays it when the block scrolls into view) + its CSS
	// $p '' for sections / columns / containers ("animation"), '_' for widgets ("_animation")
	private function anim($sel, $s, $p) {
		$name = (string)$this->get($s, $p . 'animation');

		if (!in_array($name, self::$entrances, true)) {
			return '';
		}

		$speed = array('slow' => '2s', 'fast' => '.75s');
		$duration = isset($speed[$this->get($s, 'animation_duration')]) ? $speed[$this->get($s, 'animation_duration')] : '1.25s';
		$delay = $this->get($s, $p . 'animation_delay');

		$this->rule($sel . '.lp-in', array('animation' => $name . ' ' . $duration . ' both', 'animation-delay' => is_numeric($delay) && $delay > 0 ? min(10000, (int)$delay) . 'ms' : null));

		return ' lp-anim';
	}

	// hover animation class for a button (' lp-hv-NAME'), '' when none / unknown
	private function hover($s) {
		$name = (string)$this->get($s, 'hover_animation');

		return in_array($name, self::$hovers, true) ? ' lp-hv-' . $name : '';
	}

	// ---------- texts and pictures ----------

	private function text($key, $s, $field, $default = '') {
		if (isset($this->ctx['texts'][$key]) && $this->ctx['texts'][$key] !== '') {
			return $this->ctx['texts'][$key];
		}

		return isset($s[$field]) && is_string($s[$field]) ? $s[$field] : $default;
	}

	private function picture($key, $alt) {
		if (!empty($this->ctx['pictures'][$key])) {
			$url = $this->ctx['pictures'][$key];
		} elseif ($this->ctx['images']) {
			$url = $this->ctx['images'][$this->image_no++ % count($this->ctx['images'])];
		} else {
			return '';
		}

		return '<img src="' . $this->attr($url) . '" alt="' . $this->attr(strip_tags($alt)) . '" loading="lazy" />';
	}

	private function img_style($sel, $s) {
		$this->boxes($sel, $s, array('image_border_radius' => 'border-radius'));
		$this->border($sel, $s, 'image_');
	}

	private function icon($icon) {
		$value = is_array($icon) && isset($icon['value']) && is_string($icon['value']) ? $icon['value'] : '';

		if (!preg_match('/fa-([a-z0-9-]+)/', $value, $m)) {
			return '';
		}

		$name = isset(self::$fa[$m[1]]) ? self::$fa[$m[1]] : $m[1];

		if (strpos($value, 'far ') === 0 && in_array($name, array('check-circle', 'circle', 'star', 'heart', 'clock', 'calendar', 'envelope', 'thumbs-up', 'smile'))) {
			$name .= '-o';
		}

		return '<i class="lp-icon fa fa-' . $name . '" aria-hidden="true"></i>';
	}

	// template / admin text with placeholders, then only safe tags and styles
	private function html($html) {
		$html = $this->placeholders(html_entity_decode((string)$html, ENT_QUOTES, 'UTF-8'));

		if (strpos($html, '<') === false) {
			return nl2br(htmlspecialchars($html, ENT_QUOTES, 'UTF-8'));
		}

		$doc = new DOMDocument();
		libxml_use_internal_errors(true);
		$doc->loadHTML('<?xml encoding="UTF-8"><div id="lp-root">' . $html . '</div>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
		libxml_clear_errors();

		$root = $doc->getElementById('lp-root');

		return $root ? $this->clean($root) : '';
	}

	private function clean(DOMNode $node) {
		static $keep = array('p', 'br', 'b', 'strong', 'i', 'em', 'u', 's', 'del', 'span', 'a', 'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'h5', 'h6', 'small', 'sup', 'sub', 'mark', 'div', 'blockquote');
		static $drop = array('script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'select', 'textarea', 'svg', 'template', 'noscript');
		$out = '';

		foreach ($node->childNodes as $child) {
			if ($child->nodeType == XML_TEXT_NODE) {
				$out .= htmlspecialchars($child->nodeValue, ENT_QUOTES, 'UTF-8');

				continue;
			}

			if ($child->nodeType != XML_ELEMENT_NODE) {
				continue;
			}

			$tag = strtolower($child->nodeName);

			if (in_array($tag, $drop)) {
				continue;
			}

			$inner = $this->clean($child);

			if (!in_array($tag, $keep)) {
				$out .= $inner;

				continue;
			}

			$attrs = '';

			if ($tag == 'a') {
				$href = trim($child->getAttribute('href'));

				if (preg_match('#^(https?://|tel:|mailto:|\#)#i', $href)) {
					$attrs .= ' href="' . htmlspecialchars(strpos($href, '#') === 0 ? '#lp-order' : $href, ENT_QUOTES, 'UTF-8') . '"' . (preg_match('#^https?://#i', $href) ? ' rel="nofollow noopener" target="_blank"' : '');
				}
			}

			$style = $this->inline_style($child->getAttribute('style'));

			if ($style !== '') {
				$attrs .= ' style="' . htmlspecialchars($style, ENT_QUOTES, 'UTF-8') . '"';
			}

			$out .= $tag == 'br' ? '<br />' : '<' . $tag . $attrs . '>' . $inner . '</' . $tag . '>';
		}

		return $out;
	}

	// inline styles inside template texts: colours, weight, size, decoration only
	private function inline_style($style) {
		$out = array();

		foreach (explode(';', (string)$style) as $decl) {
			$parts = explode(':', $decl, 2);

			if (count($parts) != 2) {
				continue;
			}

			$prop = strtolower(trim($parts[0]));
			$value = trim($parts[1]);

			if (in_array($prop, array('color', 'background-color')) && $this->colour($value)) {
				$out[] = $prop . ':' . $this->colour($value);
			} elseif ($prop == 'font-weight' && preg_match('/^(normal|bold|[1-9]00)$/', $value)) {
				$out[] = $prop . ':' . $value;
			} elseif ($prop == 'font-size' && preg_match('/^\d{1,3}(\.\d+)?(px|em|rem|%)$/', $value)) {
				$out[] = $prop . ':' . $value;
			} elseif (in_array($prop, array('text-decoration', 'text-decoration-line')) && preg_match('/^(none|underline|line-through)$/', $value)) {
				$out[] = $prop . ':' . $value;
			} elseif ($prop == 'font-style' && preg_match('/^(normal|italic)$/', $value)) {
				$out[] = $prop . ':' . $value;
			}
		}

		return implode(';', $out);
	}

	private function plain($text) {
		return htmlspecialchars(strip_tags($this->placeholders(html_entity_decode((string)$text, ENT_QUOTES, 'UTF-8'))), ENT_QUOTES, 'UTF-8');
	}

	private function placeholders($text) {
		return str_replace(array('{store_phone}', '{store_copyright}', '{store_name}'), array($this->ctx['store_phone'], $this->ctx['store_copyright'], $this->ctx['store_name']), $text);
	}

	private function attr($value) {
		return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
	}

	// ---------- CSS ----------

	private function get($s, $key, $sub = null) {
		if (!isset($s[$key])) {
			return null;
		}

		return $sub === null ? $s[$key] : (is_array($s[$key]) && isset($s[$key][$sub]) ? $s[$key][$sub] : null);
	}

	private function rule($sel, $props, $device = 'all') {
		foreach ($props as $prop => $value) {
			if ($value !== null && $value !== '') {
				$this->css[$device][$sel][$prop] = $value;
			}
		}
	}

	private function flush($device) {
		$out = '';

		foreach ($this->css[$device] as $sel => $props) {
			$decls = array();

			foreach ($props as $prop => $value) {
				$decls[] = $prop . ':' . $value;
			}

			$out .= '.lp-page ' . $sel . '{' . implode(';', $decls) . '}';
		}

		return $out;
	}

	// a {unit, size} setting as CSS, '' if unusable
	private function unit($v) {
		if (is_array($v) && isset($v['size']) && is_numeric($v['size'])) {
			$unit = isset($v['unit']) && in_array($v['unit'], array('px', '%', 'em', 'rem', 'vw', 'vh')) ? $v['unit'] : 'px';

			return (float)$v['size'] . $unit;
		}

		return is_numeric($v) ? (float)$v . 'px' : '';
	}

	// setting, setting_tablet, setting_mobile -> one CSS property per device
	private function resp($sel, $prop, $s, $key, $kind) {
		foreach (array('' => 'all', '_tablet' => 'tablet', '_mobile' => 'mobile') as $suffix => $device) {
			$value = $kind == 'unit' ? $this->unit($this->get($s, $key . $suffix)) : $this->get($s, $key . $suffix);

			if ($value !== '' && $value !== null) {
				$this->rule($sel, array($prop => $value), $device);
			}
		}
	}

	// {top, right, bottom, left, unit} -> "1px 2px 3px 4px"
	private function four($v) {
		if (!is_array($v)) {
			return '';
		}

		$unit = isset($v['unit']) && in_array($v['unit'], array('px', '%', 'em', 'rem', 'vw', 'vh')) ? $v['unit'] : 'px';
		$sides = array();
		$any = false;

		foreach (array('top', 'right', 'bottom', 'left') as $side) {
			$n = isset($v[$side]) ? $v[$side] : '';

			if (is_numeric($n)) {
				$any = true;
				$sides[] = (float)$n . ($n == 0 ? '' : $unit);
			} else {
				$sides[] = '0';
			}
		}

		return $any ? implode(' ', $sides) : '';
	}

	private function boxes($sel, $s, $map) {
		foreach ($map as $key => $prop) {
			foreach (array('' => 'all', '_tablet' => 'tablet', '_mobile' => 'mobile') as $suffix => $device) {
				$value = $this->four($this->get($s, $key . $suffix));

				if ($value !== '') {
					$this->rule($sel, array($prop => $value), $device);
				}
			}
		}
	}

	private function border($sel, $s, $prefix) {
		$style = $this->get($s, $prefix . 'border_border');

		if (in_array($style, array('solid', 'double', 'dotted', 'dashed', 'groove'))) {
			$this->rule($sel, array('border-style' => $style, 'border-color' => $this->colour($this->get($s, $prefix . 'border_color')) ?: '#000'));
			$this->boxes($sel, $s, array($prefix . 'border_width' => 'border-width'));

			if (!$this->four($this->get($s, $prefix . 'border_width'))) {
				$this->rule($sel, array('border-width' => $style == 'double' ? '3px' : '1px'));
			}
		} elseif ($style == 'none') {
			$this->rule($sel, array('border' => '0'));
		}
	}

	// margin, padding, background, border, radius of a section / column / container ($p '') or widget ($p '_')
	private function box($sel, $s, $p) {
		$this->boxes($sel, $s, array($p . 'margin' => 'margin', $p . 'padding' => 'padding', $p . 'border_radius' => 'border-radius'));
		$this->border($sel, $s, $p);

		$bg = $this->get($s, $p . 'background_background');

		if ($bg == 'gradient') {
			$a = $this->colour($this->get($s, $p . 'background_color')) ?: 'transparent';
			$b = $this->colour($this->get($s, $p . 'background_color_b')) ?: '#ffffff';
			$angle = is_numeric($this->get($s, $p . 'background_gradient_angle', 'size')) ? (float)$this->get($s, $p . 'background_gradient_angle', 'size') : 180;
			$this->rule($sel, array('background' => 'linear-gradient(' . $angle . 'deg,' . $a . ',' . $b . ')'));
		} elseif ($bg == 'classic' || $this->get($s, $p . 'background_color')) {
			$this->color($sel, $s, $p . 'background_color', 'background-color');
		}
	}

	private function color($sel, $s, $key, $prop) {
		$value = $this->colour($this->get($s, $key));

		if (!$value && isset($s['__globals__'][$key]) && preg_match('/id=([a-z]+)$/', (string)$s['__globals__'][$key], $m) && isset(self::$kit[$m[1]])) {
			$value = $this->colour(self::$kit[$m[1]]);
		}

		if ($value) {
			$this->rule($sel, array($prop => $value));
		}
	}

	// a safe CSS colour, swapped for the admin's choice when the page changes that colour ('' if unusable)
	private function colour($c) {
		$c = trim((string)$c);

		// hex, rgb(a) or a colour name (letters only)
		if (!preg_match('/^(#[0-9a-f]{3,8}|rgba?\(\s*[\d.]+%?\s*,\s*[\d.]+%?\s*,\s*[\d.]+%?\s*(,\s*[\d.]+\s*)?\)|[a-z]{3,20})$/i', $c)) {
			return '';
		}

		$hex = self::hex($c);

		if ($hex && !empty($this->ctx['colors'][$hex[0]])) {
			return $this->ctx['colors'][$hex[0]] . $hex[1]; // keep the original transparency
		}

		return $c;
	}

	// '#abc' / '#AABBCC' / '#AABBCC80' -> array('#AABBCC', alpha suffix or ''); null for other colour forms
	public static function hex($c) {
		$c = strtoupper(trim((string)$c));

		if (preg_match('/^#([0-9A-F])([0-9A-F])([0-9A-F])$/', $c, $m)) {
			return array('#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3], '');
		}

		if (preg_match('/^#([0-9A-F]{6})([0-9A-F]{2})?$/', $c, $m)) {
			return array('#' . $m[1], isset($m[2]) ? $m[2] : '');
		}

		return null;
	}

	// every hex colour a design uses (settings and colours inside its texts), most used first: '#AABBCC' => uses
	public static function colors(array $tree) {
		$count = array();

		$walk = function ($value, $key) use (&$walk, &$count) {
			if (is_array($value)) {
				foreach ($value as $k => $v) {
					$walk($v, is_string($k) ? $k : $key);
				}

				return;
			}

			if (!is_string($value)) {
				return;
			}

			$found = array();

			if (stripos($key, 'color') !== false) {
				$found[] = $value;
			}

			if (preg_match_all('/color\s*:\s*(#[0-9a-f]{3,8})/i', $value, $m)) {
				$found = array_merge($found, $m[1]);
			}

			// Elementor's default kit colours, used through __globals__
			if (preg_match('#globals/colors\?id=([a-z]+)$#', $value, $m) && isset(self::$kit[$m[1]])) {
				$found[] = self::$kit[$m[1]];
			}

			foreach ($found as $c) {
				if ($hex = self::hex($c)) {
					$count[$hex[0]] = (isset($count[$hex[0]]) ? $count[$hex[0]] : 0) + 1;
				}
			}
		};

		$walk($tree, '');
		arsort($count);

		return $count;
	}

	// typography group: family, size, weight, line height, letter spacing, transform, style
	private function type($sel, $s, $p) {
		$family = $this->get($s, $p . '_font_family');

		if (is_string($family) && preg_match('/^[A-Za-z0-9 ]{2,40}$/', $family)) {
			$this->rule($sel, array('font-family' => "'" . $family . "',sans-serif"));
			$this->fonts[$family] = true;
		}

		$weight = (string)$this->get($s, $p . '_font_weight');

		if (preg_match('/^([1-9]00|normal|bold)$/', $weight)) {
			$this->rule($sel, array('font-weight' => $weight));
		}

		$this->resp($sel, 'font-size', $s, $p . '_font_size', 'unit');
		$this->resp($sel, 'line-height', $s, $p . '_line_height', 'unit');
		$this->resp($sel, 'letter-spacing', $s, $p . '_letter_spacing', 'unit');

		if (in_array($this->get($s, $p . '_text_transform'), array('uppercase', 'lowercase', 'capitalize', 'none'))) {
			$this->rule($sel, array('text-transform' => $this->get($s, $p . '_text_transform')));
		}

		if (in_array($this->get($s, $p . '_font_style'), array('italic', 'normal'))) {
			$this->rule($sel, array('font-style' => $this->get($s, $p . '_font_style')));
		}
	}
}
