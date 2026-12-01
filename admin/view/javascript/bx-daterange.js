// Date range picker shared by the dashboard and the order list (styles: view/stylesheet/bx-daterange.css).
// A copy of Motion Box's DateRangePicker: preset menu + "Custom Range" submenu with a two-month range calendar.
// bxDateRange(el, { presets: ['all', 'today', ...], from: 'YYYY-MM-DD', to: 'YYYY-MM-DD', preset: 'last30Days', onChange: function(from, to, preset) {} })
// from/to are '' for the 'all' preset. Returns { from: fn, to: fn } giving the current range as YYYY-MM-DD.
function bxDateRange(el, opts) {
	var LABELS = { all: 'All Time', today: 'Today', yesterday: 'Yesterday', last7Days: 'Last 7 Days', last30Days: 'Last 30 Days', thisMonth: 'This Month', lastMonth: 'Last Month', thisYear: 'This Year', lastYear: 'Last Year' };
	var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
	var presets = opts.presets || ['today', 'yesterday', 'last7Days', 'last30Days', 'thisMonth', 'lastMonth', 'thisYear', 'lastYear'];
	var ico = '<svg class="bx-drp-ico" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">';

	el.innerHTML = '<button type="button" class="bx-drp-btn" aria-haspopup="menu" aria-expanded="false">' + ico + '<path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/><path d="M8 14h.01"/><path d="M12 14h.01"/><path d="M16 14h.01"/><path d="M8 18h.01"/><path d="M12 18h.01"/><path d="M16 18h.01"/></svg><span class="bx-drp-label"></span>' + ico.replace('bx-drp-ico', 'bx-drp-ico bx-drp-chev') + '<path d="m6 9 6 6 6-6"/></svg></button>' +
		'<div class="bx-drp-menu" role="menu" hidden><div class="bx-drp-heading">Filter by Date</div><div class="bx-drp-sep"></div>' +
		$.map(presets, function(p) { return '<button type="button" class="bx-drp-item" role="menuitem" data-preset="' + p + '">' + LABELS[p] + '</button>'; }).join('') +
		'<div class="bx-drp-sep"></div><div class="bx-drp-sub"><button type="button" class="bx-drp-item bx-drp-subtrigger" role="menuitem" aria-haspopup="true" aria-expanded="false">Custom Range' + ico.replace('bx-drp-ico', 'bx-drp-ico bx-drp-subchev') + '<path d="m9 18 6-6-6-6"/></svg></button>' +
		'<div class="bx-drp-subcontent" hidden><div class="bx-cal"></div><div class="bx-cal-foot"><button type="button" class="bx-cal-apply">Apply</button></div></div></div></div>';

	var $drp = $(el), $btn = $drp.find('.bx-drp-btn'), $menu = $drp.find('.bx-drp-menu');
	var $sub = $drp.find('.bx-drp-subcontent'), $subTrigger = $drp.find('.bx-drp-subtrigger'), $cal = $drp.find('.bx-cal');
	var range = null, predefined = '', viewMonth = null;

	function day(d) { return new Date(d.getFullYear(), d.getMonth(), d.getDate()); }
	function same(a, b) { return a && b && a.getTime() === b.getTime(); }
	function ymd(d) { return d ? d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2) : ''; }
	function parse(s) { var p = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s || ''); return p ? new Date(p[1], p[2] - 1, p[3]) : null; }
	function fmt(d, withYear) { return MONTHS[d.getMonth()].slice(0, 3) + ' ' + ('0' + d.getDate()).slice(-2) + (withYear ? ', ' + d.getFullYear() : ''); }
	function presetRange(value) {
		var now = day(new Date()), y = now.getFullYear(), m = now.getMonth(), d = now.getDate();
		switch (value) {
			case 'all': return null;
			case 'today': return { from: now, to: now };
			case 'yesterday': return { from: new Date(y, m, d - 1), to: new Date(y, m, d - 1) };
			case 'last7Days': return { from: new Date(y, m, d - 6), to: now };
			case 'last30Days': return { from: new Date(y, m, d - 29), to: now };
			case 'thisMonth': return { from: new Date(y, m, 1), to: new Date(y, m + 1, 0) };
			case 'lastMonth': return { from: new Date(y, m - 1, 1), to: new Date(y, m, 0) };
			case 'thisYear': return { from: new Date(y, 0, 1), to: new Date(y, 11, 31) };
			case 'lastYear': return { from: new Date(y - 1, 0, 1), to: new Date(y - 1, 11, 31) };
		}
	}
	function label() {
		if (predefined !== 'custom') return LABELS[predefined] || 'Select Date';
		if (!range || !range.from) return 'Select Date';
		if (!range.to || same(range.from, range.to)) return fmt(range.from, true);
		var year = new Date().getFullYear();
		if (range.from.getFullYear() === range.to.getFullYear() && range.from.getFullYear() === year) return fmt(range.from) + ' - ' + fmt(range.to, true);
		return fmt(range.from, true) + ' - ' + fmt(range.to, true);
	}
	function refresh() {
		$drp.find('.bx-drp-label').text(label());
		$drp.find('[data-preset]').each(function() { $(this).toggleClass('bx-on', $(this).data('preset') === predefined); });
		$subTrigger.toggleClass('bx-on', predefined === 'custom');
	}

	// ----- calendar: two months, range selection like react-day-picker -----
	function renderCalendar() {
		var html = '', today = day(new Date());
		for (var k = 0; k < 2; k++) {
			var first = new Date(viewMonth.getFullYear(), viewMonth.getMonth() + k, 1), month = first.getMonth();
			html += '<div class="bx-cal-month"><div class="bx-cal-caption">' + (k === 0 ? '<button type="button" class="bx-cal-nav bx-cal-prev" aria-label="Go to previous month"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg></button>' : '') +
				'<span>' + MONTHS[month] + ' ' + first.getFullYear() + '</span>' +
				(k === 1 ? '<button type="button" class="bx-cal-nav bx-cal-next" aria-label="Go to next month"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg></button>' : '') + '</div>';
			html += '<div class="bx-cal-head">' + $.map(['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'], function(w) { return '<span>' + w + '</span>'; }).join('') + '</div>';
			var cursor = new Date(first.getFullYear(), month, 1 - first.getDay());
			for (var w = 0; w < 6; w++) {
				if (w > 0 && cursor.getMonth() !== month) break;
				html += '<div class="bx-cal-row">';
				for (var i = 0; i < 7; i++) {
					var d = new Date(cursor), cls = ['bx-cal-day'], from = range && range.from, to = range && range.to;
					var selected = from && (to ? d >= from && d <= to : same(d, from)), outside = d.getMonth() !== month;
					if (outside) cls.push('bx-out');
					if (same(d, today)) cls.push('bx-today');
					if (selected) cls.push(same(d, from) || same(d, to) ? 'bx-sel' : 'bx-mid');
					if (selected && same(d, from)) cls.push('bx-start');
					if (selected && (same(d, to) || (!to && same(d, from)))) cls.push('bx-end');
					html += '<div class="bx-cal-cell' + (selected ? ' bx-in' : '') + '"><button type="button" class="' + cls.join(' ') + '" data-date="' + ymd(d) + '"' + (selected ? ' aria-selected="true"' : '') + '>' + d.getDate() + '</button></div>';
					cursor.setDate(cursor.getDate() + 1);
				}
				html += '</div>';
			}
			html += '</div>';
		}
		$cal.html(html);
	}
	$cal.on('click', '.bx-cal-prev, .bx-cal-next', function() {
		viewMonth = new Date(viewMonth.getFullYear(), viewMonth.getMonth() + ($(this).hasClass('bx-cal-next') ? 1 : -1), 1);
		renderCalendar();
	}).on('click', '.bx-cal-day', function() {
		var d = parse($(this).data('date'));
		if (!range || !range.from || range.to) range = { from: d, to: null };
		else if (d < range.from) range = { from: d, to: range.from };
		else range = { from: range.from, to: d };
		predefined = 'custom';
		refresh();
		renderCalendar();
	});

	// ----- menu open / close (Radix-like: outside click and Escape close it) -----
	function openSub(open) {
		if (open === !$sub.prop('hidden')) return;
		$sub.prop('hidden', !open);
		$subTrigger.attr('aria-expanded', open ? 'true' : 'false');
		if (!open) return;
		viewMonth = range && range.from ? new Date(range.from.getFullYear(), range.from.getMonth(), 1) : new Date(new Date().getFullYear(), new Date().getMonth(), 1);
		renderCalendar();
		// side="right" with collision flip: open to the left when there is no room on the right
		$sub.removeClass('bx-left').css('top', '');
		var rect = $sub[0].getBoundingClientRect();
		if (rect.right > window.innerWidth - 8) $sub.addClass('bx-left');
		if (rect.bottom > window.innerHeight - 8 && window.innerWidth >= 640) $sub.css('top', -5 - Math.min(rect.bottom - window.innerHeight + 8, rect.top - 8)); // shift up to stay on screen
	}
	function openMenu(open) {
		$menu.prop('hidden', !open);
		$btn.attr('aria-expanded', open ? 'true' : 'false');
		if (!open) openSub(false);
	}
	$btn.on('click', function() { openMenu($menu.prop('hidden')); });
	$(document).on('mousedown touchstart', function(e) { if (!$(e.target).closest(el).length) openMenu(false); })
		.on('keydown', function(e) { if (e.key === 'Escape' && !$menu.prop('hidden')) { openMenu(false); $btn.focus(); } });
	$subTrigger.on('click mouseenter', function() { openSub(true); });
	$drp.on('mouseenter', '[data-preset]', function() { openSub(false); });

	function changed() { if (opts.onChange) opts.onChange(ymd(range && range.from), ymd(range && (range.to || range.from)), predefined); }
	$drp.on('click', '[data-preset]', function() {
		predefined = $(this).data('preset');
		range = presetRange(predefined);
		refresh();
		openMenu(false);
		changed();
	});
	$drp.find('.bx-cal-apply').on('click', function() {
		if (!range || !range.from) return;
		if (!range.to) range.to = range.from;
		openMenu(false);
		refresh();
		changed();
	});

	// start: a given from/to (named after a preset when it matches one), else the given preset
	var from = parse(opts.from), to = parse(opts.to) || from;
	if (from) {
		range = { from: from, to: to };
		predefined = 'custom';
		$.each(presets, function(i, p) { var r = presetRange(p); if (r && same(r.from, from) && same(r.to, to)) { predefined = p; return false; } });
	} else {
		predefined = opts.preset || presets[0];
		range = presetRange(predefined);
	}
	refresh();

	return { from: function() { return ymd(range && range.from); }, to: function() { return ymd(range && (range.to || range.from)); } };
}
