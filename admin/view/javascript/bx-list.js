// Shared list page behaviour (Manufacturers, Reviews, Information), loaded with document->addScript.
// Same behaviour as the Categories page: tick rows, delete, narrow rows on this page, and an Add / Edit modal.

// ctList('#form-x'): row ticks, Delete button, per-row delete and the page search. Runs again after the card reloads.
function ctList(form, confirmText) {
	var $form = $(form), $boxes = $form.find('input[name="selected[]"]'), $all = $('#ct-all'), $del = $('#ct-delete');

	function sync() {
		var n = $boxes.filter(':checked').length, $shown = $boxes.filter(function() { return !$(this).closest('.ct-row').prop('hidden'); }), on = $shown.filter(':checked').length;
		$boxes.each(function() { $(this).closest('.ct-row').toggleClass('is-selected', this.checked); });
		$del.prop('hidden', !n);
		$('#ct-sel').text(n ? '(' + n + ')' : '');
		$all.prop('checked', $shown.length > 0 && on === $shown.length).prop('indeterminate', on > 0 && on < $shown.length);
	}
	// handlers are namespaced and reset, so ctList() can run again after the table is refreshed in place
	$boxes.on('change', sync);
	$all.off('.ctl').on('change.ctl', function() { var c = this.checked; $boxes.each(function() { if (!$(this).closest('.ct-row').prop('hidden')) this.checked = c; }); sync(); });

	// posts the ticked rows to the page's delete route, as before
	$del.off('.ctl').on('click.ctl', function() { if (confirm(confirmText)) $(form).submit(); });
	$form.off('.ctl').on('click.ctl', '[data-delete-one]', function() {
		if (!confirm(confirmText)) return;
		$boxes.prop('checked', false);
		$(this).closest('.ct-row').find('input[name="selected[]"]').prop('checked', true);
		$form.submit();
	});

	// search only narrows the rows already on this page (pagination is unchanged)
	$('#ct-filter').off('.ctl').on('input.ctl', function() {
		var q = this.value.trim().toLowerCase(), visible = 0;
		$form.find('.ct-row').each(function() { var hit = !q || this.getAttribute('data-name').indexOf(q) !== -1; this.hidden = !hit; visible += hit ? 1 : 0; });
		$form.find('.ct-nomatch').prop('hidden', visible > 0);
		sync();
	});
	sync();
}

// ctModalForm({route: 'catalog/manufacturer', id: 'manufacturer_id', form: '#form-manufacturer-edit', token, titleAdd, titleEdit, onReload})
// The form comes from <route>/form, saves through <route>/save (JSON), then the .ct-card reloads in place.
function ctModalForm(o) {
	var token = '&user_token=' + o.token, $modal = $('#ct-modal'), $body = $modal.find('.modal-body'), $save = $('#ct-save'), editing = 0, idRe = new RegExp('[?&]' + o.id + '=(\\d+)'), idStrip = new RegExp('&' + o.id + '=\\d+');

	function open(id) {
		editing = id;
		$('#ct-modal-title').text(id ? o.titleEdit : o.titleAdd);
		$save.prop('disabled', true);
		$body.html('<p class="ct-loading">Loading&hellip;</p>');
		$modal.modal('show');
		$body.load('index.php?route=' + o.route + '/form' + token + (id ? '&' + o.id + '=' + id : ''), function(response, status) {
			// a failed request, or a sign-in page after the session expired
			if (status !== 'success' || !$body.find(o.form).length) { $body.html('<p class="ct-loading">Could not load the form. Please reload the page.</p>'); return; }
			$save.prop('disabled', false);
		});
	}

	function reloadList() {
		var url = location.href.replace(/&dialog=\w+/, '').replace(idStrip, '');
		return $.get(url, function(html) {
			// the first card is the list; pages may have more cards below it
			var $card = $(html).find('.ct-card').first();
			if ($card.length) { $('.ct-card').first().replaceWith($card); o.onReload(); }
		});
	}

	function showErrors(errors) {
		var $f = $(o.form), first = null;
		(function walk(obj, key) {
			$.each(obj, function(k, v) {
				var path = key ? key + '.' + k : k;
				if (typeof v === 'object') { walk(v, path); return; }
				if (path === 'warning') return;
				var $slot = $f.find('[data-err="' + path + '"]');
				if ($slot.length) { $slot.text(v); first = first || $slot; }
			});
		})(errors, '');
		$f.find('.ct-form-alert').text(errors.warning || 'Please check the form.').prop('hidden', false);
		if (first) {
			// open every tab (outer and language) that holds the first error, then focus its field
			var $pane = first.closest('.tab-pane');
			$pane.parents('.tab-pane').addBack().add($pane).each(function() { $('a[href="#' + this.id + '"]').tab('show'); });
			setTimeout(function() { first.prevAll().find('input, textarea, select').addBack('input, textarea, select').last().trigger('focus'); }, 150);
		} else {
			$f.find('.ct-form-alert').trigger('focus');
		}
	}

	$save.on('click', function() {
		var $f = $(o.form);
		if (!$f.length) return;
		$f.find('[data-toggle="summernote"]').each(function() { if ($(this).next('.note-editor').length) $(this).val($(this).summernote('code')); });
		$f.find('.ct-err').text('');
		$f.find('.ct-form-alert').prop('hidden', true);
		$save.prop('disabled', true).find('.ct-spin').prop('hidden', false);
		$.post('index.php?route=' + o.route + '/save' + token + (editing ? '&' + o.id + '=' + editing : ''), $f.serialize(), null, 'json').done(function(json) {
			if (!json.success) { showErrors(json.error || {}); return; }
			$modal.modal('hide');
			bxToast(json.success);
			reloadList();
		}).fail(function() {
			$f.find('.ct-form-alert').text('Could not save. Please try again.').prop('hidden', false);
		}).always(function() { $save.prop('disabled', false).find('.ct-spin').prop('hidden', true); });
	});

	// Enter in a one-line field saves
	$body.on('keydown', 'input[type=text]', function(e) { if (e.which === 13 && !$(this).siblings('.dropdown-menu:visible').length) { e.preventDefault(); $save.trigger('click'); } });

	$modal.on('hidden.bs.modal', function() {
		$('a[data-toggle="image"]').popover('destroy');
		$body.find('[data-toggle="summernote"]').each(function() { if ($(this).next('.note-editor').length) $(this).summernote('destroy'); });
		$body.empty();
	});

	// Add and every Edit link open the modal
	$(document).on('click', 'a[href*="route=' + o.route + '/add"], a[href*="route=' + o.route + '/edit"]', function(e) {
		e.preventDefault();
		$(this).tooltip('hide');
		var m = this.href.match(idRe);
		open(m ? +m[1] : 0);
	});

	$modal.appendTo('body'); // above the sidebar
	// old links and bookmarks to the form page arrive with &dialog=add or &dialog=edit&<id>=N
	if (getURLVar('dialog')) {
		var id = getURLVar('dialog') === 'edit' ? +getURLVar(o.id) : 0;
		history.replaceState(null, '', location.href.replace(/&dialog=\w+/, '').replace(idStrip, ''));
		open(id);
	}
}
