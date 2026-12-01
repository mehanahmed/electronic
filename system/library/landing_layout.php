<?php
// Layout-only import (admin Design › Landing Pages › Import design › link to a web page).
// Reads only the page's STRUCTURE: which sections it has, in which order, what kind each is (banner, list of benefits,
// pictures, video, price, reviews, questions, order form) and how many items. Nothing of the page itself is kept:
// no texts, pictures, colours, fonts, links or brand. The result is a fresh design in the store's colours with
// placeholder texts the admin replaces, the product's pictures, and the store's order form.
class LandingLayout {
	const MAX_SECTIONS = 14;

	private $id = 0;

	// array('name' => ..., 'page' => tree, 'thankyou' => array(), 'sections' => list of section types found)
	public function fromHtml($html, $name = '') {
		$doc = new DOMDocument();

		libxml_use_internal_errors(true);
		$doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
		libxml_clear_errors();

		$xpath = new DOMXPath($doc);

		// site chrome is not part of the landing content
		foreach (array('//script', '//style', '//noscript', '//template', '//svg', '//header', '//nav', '//footer', '//aside', '//*[@role="navigation"]', '//*[@role="banner"]', '//*[@role="contentinfo"]') as $query) {
			foreach (iterator_to_array($xpath->query($query)) as $node) {
				$node->parentNode->removeChild($node);
			}
		}

		$root = $xpath->query('//main')->item(0) ?: $xpath->query('//article')->item(0) ?: $xpath->query('//body')->item(0);

		if (!$root) {
			throw new Exception('Nothing could be read from that page.');
		}

		$types = array();

		foreach ($this->blocks($root, $xpath) as $block) {
			$type = $this->kind($block, $xpath, !$types);

			if ($type) {
				$types[] = $type;
			}
		}

		// one order form, at the end if the page had none; never two in a row of the same kind
		$types = array_values(array_filter($types, function ($t) { return $t['type'] != 'order'; }));
		$clean = array();

		foreach ($types as $t) {
			if (!$clean || $clean[count($clean) - 1]['type'] != $t['type'] || in_array($t['type'], array('text'))) {
				$clean[] = $t;
			}
		}

		$clean = array_slice($clean, 0, self::MAX_SECTIONS);

		if (!$clean || $clean[0]['type'] != 'hero') {
			array_unshift($clean, array('type' => 'hero', 'count' => 0));
		}

		$clean[] = array('type' => 'order', 'count' => 0);

		$page = array($this->logo());

		foreach ($clean as $i => $t) {
			$page[] = $this->section($t['type'], $t['count'], $i);
		}

		return array(
			'name'     => trim($name) !== '' ? trim($name) : 'Layout (' . count($clean) . ' sections)',
			'page'     => $page,
			'thankyou' => array(),
			'sections' => array_column($clean, 'type')
		);
	}

	// the page's top-level content blocks: page-builder sections / <section> elements, else the parts between big headings
	private function blocks(DOMNode $root, DOMXPath $xpath) {
		$marks = '(contains(concat(" ", normalize-space(@class), " "), " elementor-section ") or contains(concat(" ", normalize-space(@class), " "), " e-con ") or contains(concat(" ", normalize-space(@class), " "), " shopify-section ") or contains(concat(" ", normalize-space(@class), " "), " wp-block-group ") or contains(concat(" ", normalize-space(@class), " "), " wp-block-cover ") or contains(@class, "gp-section") or contains(@class, "pf-section") or self::section)';
		$found = array();

		foreach ($xpath->query('.//*[' . $marks . ']', $root) as $node) {
			// top-most only: a block inside another block belongs to it
			for ($p = $node->parentNode; $p && $p !== $root; $p = $p->parentNode) {
				if ($p instanceof DOMElement && in_array($p, $found, true)) {
					continue 2;
				}
			}

			$found[] = $node;
		}

		if (count($found) >= 2) {
			return $found;
		}

		// no builder markup: go down through single wrappers, then each child element is a block
		$node = $root;

		while (true) {
			$children = array();

			foreach ($node->childNodes as $child) {
				if ($child instanceof DOMElement && trim($child->textContent . $child->getElementsByTagName('img')->length) !== '0') {
					$children[] = $child;
				}
			}

			if (count($children) == 1) {
				$node = $children[0];

				continue;
			}

			return $children ?: array($root);
		}
	}

	// what a block is (from its structure and class names only); null for empty blocks
	private function kind(DOMNode $block, DOMXPath $xpath, $first) {
		$count = function ($query) use ($xpath, $block) { return $xpath->query($query, $block)->length; };
		$text = trim(preg_replace('/\s+/u', ' ', $block->textContent));
		$class = strtolower($block instanceof DOMElement ? $block->getAttribute('class') . ' ' . $block->getAttribute('id') : '');
		$inner = strtolower(implode(' ', array_map(function ($n) { return $n->nodeValue; }, iterator_to_array($xpath->query('.//@class', $block)))));

		$headings = $count('.//h1|.//h2|.//h3|.//h4');
		$images = $count('.//img');
		$items = $count('.//li');
		$questions = preg_match_all('/\?|？|কি\s|কেন|কিভাবে/u', implode(' ', array_map(function ($n) { return $n->textContent; }, iterator_to_array($xpath->query('.//h3|.//h4|.//h5|.//summary|.//*[contains(@class,"accordion") or contains(@class,"toggle") or contains(@class,"faq")]', $block)))));

		if ($text === '' && !$images && !$count('.//iframe|.//video')) {
			return null;
		}

		if ($count('.//form|.//input[@type="tel"]|.//input[@name="billing_phone"]') || preg_match('/checkout|order-form|cartflows|wcf-/', $class . ' ' . $inner)) {
			return array('type' => 'order', 'count' => 0);
		}

		if ($first || $count('.//h1')) {
			return array('type' => 'hero', 'count' => 0);
		}

		if ($count('.//iframe[contains(@src,"youtube") or contains(@src,"youtu.be") or contains(@src,"vimeo")]|.//video') || strpos($inner, 'elementor-widget-video') !== false) {
			return array('type' => 'video', 'count' => 1);
		}

		if (preg_match('/countdown/', $class . ' ' . $inner)) {
			return array('type' => 'countdown', 'count' => 1);
		}

		if ($count('.//details') >= 2 || preg_match('/faq|accordion|toggle/', $class . ' ' . $inner) || $questions >= 3) {
			// collapsible items when the page has them, else the headings that read as questions
			return array('type' => 'faq', 'count' => max(3, min(8, $count('.//details') ?: $questions)));
		}

		if (preg_match('/review|testimonial|rating|feedback|রিভিউ/u', $class . ' ' . $inner) || $count('.//blockquote') >= 1) {
			return array('type' => 'reviews', 'count' => max(2, min(3, $count('.//blockquote') ?: $images ?: 3)));
		}

		if (preg_match('/(৳|tk\.?|bdt|টাকা|price|মূল্য|দাম)\s*[0-9০-৯]|[0-9০-৯][0-9০-৯,]*\s*(৳|tk|টাকা|\/=)/iu', $text) && mb_strlen($text) < 400) {
			return array('type' => 'price', 'count' => 0);
		}

		if ($items >= 3) {
			return array('type' => 'list', 'count' => min(10, $items));
		}

		if ($images >= 3) {
			return array('type' => 'gallery', 'count' => min(6, $images));
		}

		if ($images >= 1 && mb_strlen($text) > 40) {
			return array('type' => 'media', 'count' => 0);
		}

		if ($images >= 1) {
			return array('type' => 'gallery', 'count' => 1);
		}

		return array('type' => 'text', 'count' => max(1, min(3, $count('.//p'))));
	}

	// ---------- building the fresh design (store colours, Hind Siliguri, placeholder texts) ----------

	private function section($type, $count, $no) {
		$bg = $no % 2 ? '#F1F5F9' : '#FFFFFF';
		$w = array();

		switch ($type) {
			case 'hero':
				$bg = '#1E293B';
				$w[] = $this->heading('আপনার পণ্যের শিরোনাম এখানে লিখুন', 'h1', 40, 26, '#FFFFFF');
				$w[] = $this->text('পণ্যের সবচেয়ে বড় সুবিধাটি এক বা দুই লাইনে লিখুন।', '#E2E8F0', 18);
				$w[] = $this->image(60);
				$w[] = $this->widget('woocommerce-product-price', array('align' => 'center', 'price_color' => '#38BDF8', 'typography_typography' => 'custom', 'typography_font_family' => 'Hind Siliguri', 'typography_font_size' => $this->px(30)));
				$w[] = $this->button();
				break;

			case 'list':
				$w[] = $this->heading('কেন এই পণ্যটি কিনবেন?', 'h2', 30, 22);
				$list = array();

				for ($i = 1; $i <= max(3, $count); $i++) {
					$list[] = array('text' => 'সুবিধা ' . $this->bn($i) . ' লিখুন', 'selected_icon' => array('value' => 'fas fa-check-circle', 'library' => 'fa-solid'), '_id' => $this->id());
				}

				$w[] = $this->widget('icon-list', array('icon_list' => $list, 'icon_color' => '#38BDF8', 'text_color' => '#1E293B', 'icon_size' => $this->px(22), 'space_between' => $this->px(12), 'icon_typography_typography' => 'custom', 'icon_typography_font_family' => 'Hind Siliguri', 'icon_typography_font_size' => $this->px(20), 'icon_typography_font_weight' => '600'));
				$w[] = $this->button();
				break;

			case 'gallery':
				$w[] = $this->heading('পণ্যের ছবি', 'h2', 30, 22);
				$columns = array();

				for ($i = 0; $i < max(1, min(3, $count)); $i++) {
					$columns[] = $this->column(100 / max(1, min(3, $count)), array($this->image()));
				}

				return $this->wrap($bg, array($this->column(100, $w)), $columns);

			case 'media':
				return $this->wrap($bg, array(
					$this->column(50, array($this->image())),
					$this->column(50, array($this->heading('শিরোনাম লিখুন', 'h2', 28, 22, '#1E293B', 'left'), $this->text('এখানে পণ্যের বিস্তারিত লিখুন: কী আছে, কীভাবে কাজ করে, কেন ভালো।', '#334155', 17, 'left'), $this->button('left')))
				));

			case 'video':
				// no heading: the whole section stays empty (hidden) until a YouTube link is added in "Texts & pictures"
				$w[] = $this->widget('video', array());

				return $this->wrap($bg, array($this->column(100, $w)));

			case 'price':
				$w[] = $this->heading('আজকের অফার মূল্য', 'h2', 30, 22);
				$w[] = $this->widget('woocommerce-product-price', array('align' => 'center', 'price_color' => '#DC2626', 'typography_typography' => 'custom', 'typography_font_family' => 'Hind Siliguri', 'typography_font_size' => $this->px(36), 'typography_font_weight' => '700'));
				$w[] = $this->button();
				break;

			case 'countdown':
				$w[] = $this->heading('অফার শেষ হতে বাকি', 'h2', 28, 22);
				$w[] = $this->widget('countdown', array('countdown_type' => 'evergreen', 'evergreen_counter_hours' => 24, 'box_background_color' => '#1E293B', 'digits_color' => '#FFFFFF'));
				break;

			case 'reviews':
				$w[] = $this->heading('কাস্টমারদের মতামত', 'h2', 30, 22);
				$columns = array();

				for ($i = 1; $i <= max(2, min(3, $count)); $i++) {
					$columns[] = $this->column(100 / max(2, min(3, $count)), array($this->widget('testimonial', array('testimonial_content' => 'কাস্টমারের রিভিউ এখানে লিখুন।', 'testimonial_name' => 'কাস্টমারের নাম')), $this->widget('star-rating', array('rating' => 5, 'stars_color' => '#F59E0B'))));
				}

				return $this->wrap($bg, array($this->column(100, $w)), $columns);

			case 'faq':
				$w[] = $this->heading('সাধারণ জিজ্ঞাসা', 'h2', 30, 22);
				$tabs = array();

				for ($i = 1; $i <= $count; $i++) {
					$tabs[] = array('tab_title' => 'প্রশ্ন ' . $this->bn($i) . ' লিখুন', 'tab_content' => 'উত্তর লিখুন।', '_id' => $this->id());
				}

				$w[] = $this->widget('accordion', array('tabs' => $tabs, 'title_color' => '#1E293B', 'title_typography_typography' => 'custom', 'title_typography_font_family' => 'Hind Siliguri', 'title_typography_font_size' => $this->px(18)));
				break;

			case 'order':
				$bg = '#F1F5F9';
				$w[] = $this->heading('অর্ডার করতে নিচের ফর্মটি পূরণ করুন', 'h2', 28, 22);
				$w[] = $this->widget('checkout-form', array());
				break;

			default: // text
				$w[] = $this->heading('শিরোনাম লিখুন', 'h2', 28, 22);

				for ($i = 1; $i <= $count; $i++) {
					$w[] = $this->text('এখানে বিস্তারিত লিখুন।', '#334155', 17);
				}

				$w[] = $this->button();
		}

		return $this->wrap($bg, array($this->column(100, $w)));
	}

	// a section of $columns; with $row, the first column's widgets sit above a row of the $row columns (heading + grid)
	private function wrap($bg, $columns, $row = array()) {
		if ($row) {
			$widgets = $columns[0]['c'];
			$widgets[] = array('id' => $this->id(), 'el' => 'section', 'inner' => 1, 's' => array('layout' => 'full_width'), 'c' => $row);
			$columns = array($this->column(100, $widgets));
		}

		return array('id' => $this->id(), 'el' => 'section', 's' => array('background_background' => 'classic', 'background_color' => $bg, 'content_width' => $this->px(980), 'padding' => $this->box(50, 15), 'padding_mobile' => $this->box(30, 10)), 'c' => $columns);
	}

	private function column($size, $widgets) {
		return array('id' => $this->id(), 'el' => 'column', 's' => array('_column_size' => round($size, 3)), 'c' => $widgets);
	}

	private function widget($type, $settings) {
		// a gentle entrance for headings, pictures and buttons
		if (in_array($type, array('heading', 'image', 'button')) && !isset($settings['_animation'])) {
			$settings['_animation'] = 'fadeInUp';
		}

		return array('id' => $this->id(), 'el' => 'widget', 'w' => $type, 's' => $settings);
	}

	private function heading($text, $tag, $size, $mobile, $color = '#1E293B', $align = 'center') {
		return $this->widget('heading', array('title' => $text, 'header_size' => $tag, 'align' => $align, 'title_color' => $color, 'typography_typography' => 'custom', 'typography_font_family' => 'Hind Siliguri', 'typography_font_weight' => '700', 'typography_font_size' => $this->px($size), 'typography_font_size_mobile' => $this->px($mobile), '_margin' => $this->box(0, 0, 14)));
	}

	private function text($text, $color = '#334155', $size = 17, $align = 'center') {
		return $this->widget('text-editor', array('editor' => '<p>' . $text . '</p>', 'align' => $align, 'text_color' => $color, 'typography_typography' => 'custom', 'typography_font_family' => 'Hind Siliguri', 'typography_font_size' => $this->px($size)));
	}

	private function button($align = 'center') {
		return $this->widget('button', array('text' => 'অর্ডার করতে চাই', 'align' => $align, 'align_mobile' => 'justify', 'background_color' => '#38BDF8', 'button_text_color' => '#1E293B', 'hover_animation' => 'grow', 'border_radius' => $this->box(8, 8), 'selected_icon' => array('value' => 'fas fa-shopping-cart', 'library' => 'fa-solid'), 'typography_typography' => 'custom', 'typography_font_family' => 'Hind Siliguri', 'typography_font_size' => $this->px(20), 'typography_font_weight' => '700', '_margin' => $this->box(20, 0, 0)));
	}

	private function image($width = 0) {
		$settings = array('image_border_radius' => $this->box(12, 12), '_margin' => $this->box(10, 0, 10), 'align' => 'center');

		// a single picture in a full-width column: not wider than 60% on big screens
		if ($width) {
			$settings['width'] = array('unit' => '%', 'size' => $width, 'sizes' => array());
			$settings['width_mobile'] = array('unit' => '%', 'size' => 100, 'sizes' => array());
		}

		return $this->widget('image', $settings);
	}

	// small picture at the top: the renderer shows the store logo there
	private function logo() {
		return array('id' => $this->id(), 'el' => 'section', 's' => array('background_background' => 'classic', 'background_color' => '#FFFFFF', 'padding' => $this->box(12, 10)), 'c' => array($this->column(100, array($this->widget('image', array('width' => $this->px(140)))))));
	}

	private function px($size) {
		return array('unit' => 'px', 'size' => $size, 'sizes' => array());
	}

	// box: top / right / bottom / left (bottom defaults to top, sides to $side)
	private function box($top, $side, $bottom = null) {
		return array('unit' => 'px', 'top' => (string)$top, 'right' => (string)$side, 'bottom' => (string)($bottom === null ? $top : $bottom), 'left' => (string)$side, 'isLinked' => false);
	}

	private function id() {
		return 'll' . dechex(++$this->id) . substr(md5(uniqid('', true)), 0, 4);
	}

	private function bn($n) {
		return strtr((string)$n, array('0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯'));
	}
}
