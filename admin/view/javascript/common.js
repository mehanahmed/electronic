function getURLVar(key) {
	var value = [];

	var query = String(document.location).split('?');

	if (query[1]) {
		var part = query[1].split('&');

		for (i = 0; i < part.length; i++) {
			var data = part[i].split('=');

			if (data[0] && data[1]) {
				value[data[0]] = data[1];
			}
		}

		if (value[key]) {
			return value[key];
		} else {
			return '';
		}
	}
}

$(document).ready(function() {
	//Form Submit for IE Browser
	// not for the popup dialogs (.bx-pf): their Save must not also submit the page's own form (e.g. a list's delete form)
	$('button[type=\'submit\']').not('.bx-pf button').on('click', function() {
		$("form[id*='form-']").submit();
	});

	// Highlight any found errors
	$('.text-danger').each(function() {
		var element = $(this).parent().parent();

		if (element.hasClass('form-group')) {
			element.addClass('has-error');
		}
	});

	// tooltips on hover
	$('[data-toggle=\'tooltip\']').tooltip({container: 'body', html: true});

	// Makes tooltips work on ajax generated content
	$(document).ajaxStop(function() {
		$('[data-toggle=\'tooltip\']').tooltip({container: 'body'});
	});

	// https://github.com/opencart/opencart/issues/2595
	$.event.special.remove = {
		remove: function(o) {
			if (o.handler) {
				o.handler.apply(this, arguments);
			}
		}
	}
	
	// tooltip remove
	$('[data-toggle=\'tooltip\']').on('remove', function() {
		$(this).tooltip('destroy');
	});

	// Tooltip remove fixed
	$(document).on('click', '[data-toggle=\'tooltip\']', function(e) {
		$('body > .tooltip').remove();
	});
	
	// Sidebar (styles: stylesheet/bx-sidebar.css). Desktop collapses to an icon rail, remembered in localStorage;
	// in the rail, parents open as flyouts and items show a tooltip. Phones keep the slide-in menu (#button-menu).
	function bxDesktop() {
		return window.matchMedia('(min-width: 768px)').matches;
	}

	function bxCollapsed() {
		return bxDesktop() && $('html').hasClass('bx-menu-collapsed');
	}

	var $bxTip = $('<div id="bx-tip" role="tooltip"></div>').appendTo('body');

	function bxClosePops() {
		$('#menu > li.bx-open').removeClass('bx-open');
		$('#bx-user').removeClass('bx-open').find('.bx-user-toggle').attr('aria-expanded', 'false');
		$bxTip.hide();
	}

	function bxToggleCollapse() {
		var collapsed = $('html').toggleClass('bx-menu-collapsed').hasClass('bx-menu-collapsed');

		try { localStorage.setItem('bx-menu', collapsed ? 'collapsed' : 'open'); } catch (err) {}

		bxClosePops();
	}

	$('#button-menu').on('click', function(e) {
		e.preventDefault();

		if (bxDesktop()) {
			bxToggleCollapse();
		} else {
			$('#column-left').toggleClass('active');
		}
	});

	$('#bx-menu-toggle').on('click', bxToggleCollapse);

	// rail flyout; stopPropagation keeps Bootstrap's collapse (delegated on document) from also firing
	$('#menu > li > a.parent').on('click', function(e) {
		if (!bxCollapsed()) return;

		e.preventDefault();
		e.stopPropagation();

		var $li = $(this).parent();
		var open = $li.hasClass('bx-open');

		bxClosePops();

		if (open) return;

		$li.children('ul').attr('data-title', $.trim($(this).text()));
		$li.addClass('bx-open');

		bxPlaceFlyout($li);
	});

	// next to its icon, moved up when tall, scrolling inside when taller than the screen
	function bxPlaceFlyout($li) {
		var $ul = $li.children('ul');
		var item = $li.children('a')[0].getBoundingClientRect();
		var rail = document.getElementById('column-left').getBoundingClientRect();
		var height = Math.min($ul.css({ maxHeight: 'none', top: 0 })[0].scrollHeight + 2, window.innerHeight - 16);
		var top = Math.max(8, Math.min(item.top, window.innerHeight - height - 8));

		$ul.css({ top: top, left: rail.right + 8, maxHeight: window.innerHeight - top - 8 });
	}

	// one submenu open per level: opening one closes its open siblings
	$('#menu').on('show.bs.collapse', function(e) {
		$(e.target).parent().siblings().children('ul.in').collapse('hide').siblings('a.parent').addClass('collapsed');
	});

	// a nested group opened or closed inside the flyout changes its height
	$('#menu').on('shown.bs.collapse hidden.bs.collapse', function(e) {
		var $li = $(e.target).closest('#menu > li.bx-open');

		if ($li.length) bxPlaceFlyout($li);
	});

	$('#bx-user .bx-user-toggle').on('click', function(e) {
		e.stopPropagation();

		var $user = $('#bx-user');
		var open = $user.hasClass('bx-open');

		bxClosePops();

		if (open) return;

		$user.addClass('bx-open');
		$(this).attr('aria-expanded', 'true');

		var button = this.getBoundingClientRect();
		var rail = document.getElementById('column-left').getBoundingClientRect();
		var $menu = $user.find('.bx-user-menu');

		if (bxCollapsed()) {
			$menu.css({ left: rail.right + 8, bottom: window.innerHeight - button.bottom, width: '' });
		} else {
			$menu.css({ left: button.left, bottom: window.innerHeight - button.top + 6, width: button.width });
		}
	});

	$('#column-left').on('mouseenter', '#menu > li > a', function() {
		if (!bxCollapsed() || $(this).parent().hasClass('bx-open')) return;

		var item = this.getBoundingClientRect();

		$bxTip.text($.trim($(this).text())).css({ top: item.top + item.height / 2, left: item.right + 18 }).show();
	}).on('mouseleave click', '#menu > li > a', function() {
		$bxTip.hide();
	});

	$(document).on('click', function(e) {
		if (!$(e.target).closest('#menu > li.bx-open > ul, .bx-user-menu').length) bxClosePops();
	}).on('keydown', function(e) {
		if (e.key === 'Escape') bxClosePops();
	});

	$(window).on('resize', bxClosePops);
	$('#menu').on('scroll', bxClosePops);

	// Set last page opened on the menu
	$('#menu a[href]').on('click', function() {
		sessionStorage.setItem('menu', $(this).attr('href'));
	});

	if (!sessionStorage.getItem('menu')) {
		$('#menu #dashboard').addClass('active');
	} else {
		// Sets active and open to selected page in the left column menu.
		$('#menu a[href=\'' + sessionStorage.getItem('menu') + '\']').parent().addClass('active');
	}
	
	$('#menu a[href=\'' + sessionStorage.getItem('menu') + '\']').parents('li > a').removeClass('collapsed');
	
	$('#menu a[href=\'' + sessionStorage.getItem('menu') + '\']').parents('ul').addClass('in');
	
	$('#menu a[href=\'' + sessionStorage.getItem('menu') + '\']').parents('li').addClass('active');
	
	// Image Manager
	// click the picture: pick a photo on the computer and upload it (no popover, the image library is turned off)
	$(document).on('click', 'a[data-toggle=\'image\']', function(e) {
		var $element = $(this);

		e.preventDefault();

		bxPickImage(function(file) {
			$element.parent().find('input').val(file.path).trigger('change');
			$element.find('img').attr('src', file.url);
		});
	});

	// × in the corner removes the picture; shown on hover once a picture is set (gallery tiles have their own remove)
	$(document).on('mouseenter focusin', 'a[data-toggle=\'image\']', function() {
		var $element = $(this);

		if ($element.closest('.pd-tile').length) return;

		if (!$element.children('.bx-img-clear').length) {
			$element.append('<span class="bx-img-clear" role="button" tabindex="0" title="Remove image" aria-label="Remove image">&times;</span>');
		}

		$element.children('.bx-img-clear').prop('hidden', !$element.parent().find('input').val());
	});

	$(document).on('click keydown', '.bx-img-clear', function(e) {
		if (e.type === 'keydown' && e.which !== 13 && e.which !== 32) return;

		var $element = $(this).closest('a[data-toggle=\'image\']');

		e.preventDefault();
		e.stopPropagation();

		$element.find('img').attr('src', $element.find('img').attr('data-placeholder'));
		$element.parent().find('input').val('').trigger('change');
	});
});

// Autocomplete */
(function($) {
	$.fn.autocomplete = function(option) {
		return this.each(function() {
			var $this = $(this);
			var $dropdown = $('<ul class="dropdown-menu" />');

			this.timer = null;
			this.items = [];

			$.extend(this, option);

			$this.attr('autocomplete', 'off');

			// Focus
			$this.on('focus', function() {
				this.request();
			});

			// Blur
			$this.on('blur', function() {
				setTimeout(function(object) {
					object.hide();
				}, 200, this);
			});

			// Keydown
			$this.on('keydown', function(event) {
				switch(event.keyCode) {
					case 27: // escape
						this.hide();
						break;
					default:
						this.request();
						break;
				}
			});

			// Click
			this.click = function(event) {
				event.preventDefault();

				// closest(): an item's label can hold markup (e.g. a thumbnail), so the click target may be a child of <a>
				var value = $(event.target).closest('li').attr('data-value');

				if (value && this.items[value]) {
					this.select(this.items[value]);
				}
			}

			// Show
			this.show = function() {
				var pos = $this.position();

				// stay inside a scrolling popup body (or the window): cap the height, open upwards when there is more room above
				var box = $this.closest('.modal-body')[0], r = $this[0].getBoundingClientRect(), lim = box ? box.getBoundingClientRect() : { top: 0, bottom: window.innerHeight };
				var below = lim.bottom - r.bottom - 8, above = r.top - lim.top - 8, up = below < 220 && above > below;

				$dropdown.css({
					top: up ? 'auto' : pos.top + $this.outerHeight(),
					bottom: up ? $this.offsetParent().innerHeight() - pos.top : 'auto',
					left: pos.left,
					maxHeight: Math.max(120, up ? above : below),
					overflowY: 'auto'
				});

				$dropdown.show();
			}

			// Hide
			this.hide = function() {
				$dropdown.hide();
			}

			// Request
			this.request = function() {
				clearTimeout(this.timer);

				this.timer = setTimeout(function(object) {
					object.source($(object).val(), $.proxy(object.response, object));
				}, 200, this);
			}

			// Response
			this.response = function(json) {
				var html = '';
				var category = {};
				var name;
				var i = 0, j = 0;

				if (json.length) {
					for (i = 0; i < json.length; i++) {
						// update element items
						this.items[json[i]['value']] = json[i];

						if (!json[i]['category']) {
							// ungrouped items
							html += '<li data-value="' + json[i]['value'] + '"><a href="#">' + json[i]['label'] + '</a></li>';
						} else {
							// grouped items
							name = json[i]['category'];
							if (!category[name]) {
								category[name] = [];
							}

							category[name].push(json[i]);
						}
					}

					for (name in category) {
						html += '<li class="dropdown-header">' + name + '</li>';

						for (j = 0; j < category[name].length; j++) {
							html += '<li data-value="' + category[name][j]['value'] + '"><a href="#">&nbsp;&nbsp;&nbsp;' + category[name][j]['label'] + '</a></li>';
						}
					}
				}

				if (html) {
					this.show();
				} else {
					this.hide();
				}

				$dropdown.html(html);
			}

			$dropdown.on('click', '> li > a', $.proxy(this.click, this));
			$this.after($dropdown);
		});
	}
})(window.jQuery);

// ---------- shared dialog helper (bx-pf styles in bx-sidebar.css) ----------
// Used by the profile dialog (header.twig) and the user dialog (user/user_list.twig).
// Moves the dialog to <body>, makes the page behind inert, closes on Esc / [data-pf-close],
// wires show-password buttons (.bx-pf-eye) and photo buttons ([data-photo-target], [data-photo-clear]).
function bxToast(msg, isError) {
	var t = document.createElement('div');
	t.className = 'bx-toast';
	t.setAttribute('role', 'status');
	if (!isError) t.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
	t.appendChild(document.createElement('span')).textContent = msg;
	document.body.appendChild(t);
	setTimeout(function() { t.remove(); }, 3500);
}

// Image upload used everywhere an image is picked (the image library is turned off).
// Opens the file chooser, uploads to image/catalog under a unique name (the server saves JPG/PNG as webp)
// and calls done({path, url}) for each file: path for the form field, url to show or insert.
function bxPickImage(done, multiple) {
	var input = document.createElement('input');

	input.type = 'file';
	input.accept = 'image/jpeg,image/png,image/gif,image/webp';
	input.multiple = !!multiple;

	input.addEventListener('change', function() {
		$.each(input.files, function(i, file) {
			bxUploadImage(file).done(done);
		});
	});

	input.click();
}

function bxUploadImage(file, name) {
	var data = new FormData(), dot = file.name.lastIndexOf('.');

	if (!name) {
		name = (dot > 0 ? file.name.slice(0, dot) : file.name).toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 40) || 'photo';
		name += '-' + Date.now().toString(36) + Math.random().toString(36).slice(2, 6) + (dot > 0 ? file.name.slice(dot).toLowerCase() : '.jpg');
	}

	data.append('file[]', file, name);

	return $.ajax({
		url: 'index.php?route=common/filemanager/upload&user_token=' + getURLVar('user_token') + '&directory=catalog',
		type: 'post',
		data: data,
		dataType: 'json',
		cache: false,
		contentType: false,
		processData: false
	}).then(function(json) {
		if (json.error || !json.files || !json.files.length) {
			bxToast(file.name + ': ' + (json.error || 'upload failed.'), true);
			return $.Deferred().reject(json.error);
		}

		return json.files[0];
	}, function() {
		bxToast(file.name + ': upload failed.', true);
	});
}

function bxDialog(dlg) {
	var page = document.getElementById('container'), form = dlg.querySelector('form'), alertBox = dlg.querySelector('.bx-pf-alert'), lastFocus = null;

	document.body.appendChild(dlg);

	function close() {
		if (dlg.hidden) return;
		dlg.hidden = true;
		document.documentElement.classList.remove('bx-pf-open');
		if (page) page.inert = false;
		if (lastFocus) lastFocus.focus();
	}

	function clearErrors() {
		alertBox.hidden = true;
		alertBox.textContent = '';
		form.querySelectorAll('[data-err]').forEach(function(el) { el.textContent = ''; });
		form.querySelectorAll('[aria-invalid]').forEach(function(el) { el.removeAttribute('aria-invalid'); el.removeAttribute('aria-describedby'); });
	}

	dlg.addEventListener('click', function(e) {
		var eye = e.target.closest('.bx-pf-eye'), photo = e.target.closest('[data-photo-target]'), clear = e.target.closest('[data-photo-clear]');

		if (e.target.closest('[data-pf-close]')) close();

		if (eye) {
			var input = document.getElementById(eye.getAttribute('data-target')), show = input.type === 'password';
			input.type = show ? 'text' : 'password';
			eye.setAttribute('aria-pressed', show);
			eye.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
		}

		// upload a photo from the computer; its path goes into the target input and the picture into the thumb's <img>
		if (photo) {
			bxPickImage(function(file) {
				document.getElementById(photo.getAttribute('data-photo-target')).value = file.path;
				document.querySelector('#' + photo.getAttribute('data-photo-thumb') + ' img').src = file.url;
			});
		}

		if (clear) {
			var img = document.querySelector('#' + clear.getAttribute('data-photo-thumb') + ' img');
			img.src = img.getAttribute('data-placeholder');
			document.getElementById(clear.getAttribute('data-photo-target')).value = '';
		}
	});

	document.addEventListener('keydown', function(e) {
		// Esc closes, unless the image manager (a Bootstrap modal on top) is open
		if (e.key === 'Escape' && !dlg.hidden && !$('#modal-image').hasClass('in')) close();
	});

	return {
		form: form,
		close: close,
		clearErrors: clearErrors,
		open: function() {
			lastFocus = document.activeElement;
			dlg.hidden = false;
			document.documentElement.classList.add('bx-pf-open');
			if (page) page.inert = true;
			var first = form.querySelector('input:not([type=hidden]), select');
			if (first) first.focus();
		},
		// errors: {field: message, warning: message} from the controller's validateForm()
		showErrors: function(errors) {
			var first = null;
			Object.keys(errors).forEach(function(k) {
				var slot = form.querySelector('[data-err="' + k + '"]'), input = form.elements[k];
				if (!slot || !input) return;
				slot.textContent = errors[k];
				slot.id = dlg.id + '-err-' + k;
				input.setAttribute('aria-invalid', 'true');
				input.setAttribute('aria-describedby', slot.id);
				first = first || input;
			});
			if (errors.warning) { alertBox.textContent = errors.warning; alertBox.hidden = false; }
			(first || alertBox).focus();
		},
		fail: function() {
			alertBox.textContent = 'Could not save. Check your connection and try again.';
			alertBox.hidden = false;
			alertBox.focus();
		}
	};
}