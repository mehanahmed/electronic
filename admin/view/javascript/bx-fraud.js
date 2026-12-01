// Fraud checker box: courier delivery history for a phone number (styles: view/stylesheet/bx-fraud.css).
// Data from ControllerSaleOrder::fraudCheck() (BD Courier, answers saved on the server).
// bxFraud(element, phone, userToken) fills the element (automatic: each number is asked once, then the saved answer is shown).
function bxFraud(el, phone, token) {
	var $el = $(el);
	var RISK = {
		low: ['bx-fr-low', 'Good customer', 'Delivers reliably. Safe to ship.'],
		medium: ['bx-fr-medium', 'Check before shipping', 'Some parcels were cancelled. Consider a call or an advance.'],
		high: ['bx-fr-high', 'High risk', 'Many cancelled parcels or fraud reports. Confirm by phone or take an advance.'],
		'new': ['bx-fr-new', 'New customer', 'No courier history yet.']
	};

	function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
	function bar(ratio) { return '<span class="bx-fr-bar" aria-hidden="true"><span style="width:' + Math.max(0, Math.min(100, +ratio || 0)) + '%"></span></span>'; }

	$el.addClass('bx-fr').html('<p class="bx-fr-muted"><i class="fa fa-circle-o-notch fa-spin" aria-hidden="true"></i> Checking courier history&hellip;</p>');

	return $.getJSON('index.php?route=sale/order/fraudCheck&user_token=' + token + '&phone=' + encodeURIComponent(phone || '')).done(function(j) {
		var html = '';

		if (j.error === 'no_key') {
			html = '<p class="bx-fr-muted">Fraud checker is off. <a href="' + esc(j.settings) + '">Add your BD Courier API key in Settings</a>.</p>';
		} else if (j.error) {
			html = '<p class="bx-fr-err">' + esc(j.error) + '</p>';
		} else if (!j.found) {
			html = '<div class="bx-fr-head"><span class="bx-fr-pill bx-fr-new">New customer</span></div><p class="bx-fr-muted">No courier has a record of ' + esc(j.phone) + ' yet.</p>';
		} else {
			var r = RISK[j.risk] || RISK.medium;
			html = '<div class="bx-fr-head"><span class="bx-fr-pill ' + r[0] + '">' + r[1] + '</span><strong class="bx-fr-ratio">' + j.ratio + '%</strong></div>'
				+ bar(j.ratio)
				+ '<p class="bx-fr-line">Delivered <b>' + j.success + '</b> of ' + j.total + ' parcels &middot; cancelled <b>' + j.cancelled + '</b></p>'
				+ '<p class="bx-fr-muted">' + r[2] + '</p>';

			var used = $.grep(j.couriers, function(c) { return c.total > 0; });

			if (used.length) {
				html += '<ul class="bx-fr-list">' + $.map(used, function(c) {
					return '<li><span class="bx-fr-name">' + esc(c.name) + '</span>'
						+ '<span class="bx-fr-nums">' + c.success + '/' + c.total + '</span>' + bar(c.ratio) + '<span class="bx-fr-pct">' + c.ratio + '%</span></li>';
				}).join('') + '</ul>';
			}

			if (j.reports.length) {
				html += '<div class="bx-fr-reports"><strong><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> ' + j.reports.length + ' fraud report' + (j.reports.length == 1 ? '' : 's') + '</strong>' + $.map(j.reports, function(rep) {
					return '<p>' + esc(rep.details || 'Reported') + '<small>' + esc([rep.courier, rep.name, rep.date].filter(Boolean).join(' · ')) + '</small></p>';
				}).join('') + '</div>';
			}
		}

		$el.html(html);
	}).fail(function() {
		$el.html('<p class="bx-fr-err">Could not load the fraud check. Reload the page.</p>');
	});
}

// Full report for the Orders list popup: overall gauge + courier breakdown table + fraud reports + how the rate is worked out.
// bxFraudReport(element, phone, userToken); the admin's own check: asks BD Courier again, at most once a day per number.
function bxFraudReport(el, phone, token) {
	var $el = $(el);

	function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
	function pct(n) { return (Math.round((+n || 0) * 10) / 10) + '%'; }
	function foot(j) {
		return '<div class="bx-frr-foot"><span>' + (j.checked ? 'Checked ' + esc(j.checked) + (j.cached ? ' (saved, next check tomorrow)' : '') : '') + '</span></div>';
	}

	$el.html('<p class="bx-fr-muted bx-frr-loading"><i class="fa fa-circle-o-notch fa-spin" aria-hidden="true"></i> Checking ' + esc(phone) + '&hellip;</p>');

	return $.getJSON('index.php?route=sale/order/fraudCheck&refresh=1&user_token=' + token + '&phone=' + encodeURIComponent(phone || '')).done(function(j) {
		var html;

		if (j.error === 'no_key') {
			html = '<p class="bx-frr-msg">Fraud checker is off. <a href="' + esc(j.settings) + '">Add your BD Courier API key in Settings</a>.</p>';
		} else if (j.error) {
			html = '<p class="bx-frr-msg bx-fr-err">' + esc(j.error) + '</p>';
		} else if (!j.found) {
			html = '<p class="bx-frr-msg"><span class="bx-fr-pill bx-fr-new">New customer</span> No courier has a record of ' + esc(j.phone) + ' yet.</p>' + foot(j);
		} else {
			var ratio = Math.max(0, Math.min(100, +j.ratio || 0));
			var cancelPct = j.total ? j.cancelled / j.total * 100 : 0;
			var tone = j.risk === 'high' ? 'bad' : (j.risk === 'medium' ? 'mid' : 'good');

			// semicircle: grey track, red for the cancelled share, green for delivered (pathLength 100 = percent)
			var arc = 'M12 62 A50 50 0 0 1 112 62';
			var gauge = '<svg class="bx-frr-gauge" viewBox="0 0 124 70" aria-hidden="true">'
				+ '<path d="' + arc + '" pathLength="100" class="bx-frr-track" />'
				+ (j.total ? '<path d="' + arc + '" pathLength="100" class="bx-frr-red" />' : '')
				+ (ratio ? '<path d="' + arc + '" pathLength="100" class="bx-frr-green" stroke-dasharray="' + ratio + ' 100" />' : '')
				+ '</svg>';

			html = '<div class="bx-frr-grid">'
				+ '<section><h3 class="bx-frr-kicker">Overall</h3><div class="bx-frr-card bx-frr-overall">'
				+ '<div class="bx-frr-gauge-wrap">' + gauge + '<div class="bx-frr-gauge-val bx-frr-' + tone + '"><strong>' + pct(ratio) + '</strong><span>Delivered</span></div></div>'
				+ '<p class="bx-frr-big bx-frr-green-t"><b>' + pct(ratio) + '</b> Delivered</p>'
				+ '<p class="bx-frr-big bx-frr-red-t"><b>' + pct(cancelPct) + '</b> Cancelled</p>'
				+ '<p class="bx-frr-counts">' + j.total + ' orders &middot; ' + j.success + ' delivered &middot; ' + j.cancelled + ' cancelled</p>'
				+ '<div class="bx-frr-stat' + (j.reports.length ? ' is-bad' : '') + '"><span><i class="fa fa-shield" aria-hidden="true"></i> Fraud reports</span><b>' + j.reports.length + '</b></div>'
				+ '</div></section>'
				+ '<section><h3 class="bx-frr-kicker">Courier breakdown</h3><div class="bx-frr-card bx-frr-table-wrap"><table class="bx-frr-table">'
				+ '<thead><tr><th>Courier</th><th>Total</th><th>Success</th><th>Cancel</th><th>Rate</th></tr></thead><tbody>'
				+ $.map(j.couriers, function(c) {
					var logo = c.logo ? '<img src="' + esc(c.logo) + '" alt="' + esc(c.name) + '" loading="lazy" referrerpolicy="no-referrer" onerror="this.replaceWith(document.createTextNode(this.alt))" />' : esc(c.name);
					return '<tr><td><span class="bx-frr-logo">' + logo + '</span></td><td>' + c.total + '</td><td class="bx-frr-green-t">' + c.success + '</td><td class="bx-frr-red-t">' + c.cancelled + '</td><td><b>' + (c.total ? pct(c.ratio) : '&mdash;') + '</b></td></tr>';
				}).join('')
				+ '</tbody><tfoot><tr><td>Total</td><td>' + j.total + '</td><td class="bx-frr-green-t">' + j.success + '</td><td class="bx-frr-red-t">' + j.cancelled + '</td><td>' + (j.total ? pct(ratio) : '&mdash;') + '</td></tr></tfoot></table></div></section>'
				+ '</div>';

			if (j.reports.length) {
				html += '<div class="bx-frr-card bx-frr-reports"><h3><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Fraud reports</h3>' + $.map(j.reports, function(rep) {
					return '<p>' + esc(rep.details || 'Reported') + '<small>' + esc([rep.courier, rep.name, rep.date].filter(Boolean).join(' · ')) + '</small></p>';
				}).join('') + '</div>';
			}

			html += foot(j);
		}

		$el.html(html);
	}).fail(function() {
		$el.html('<p class="bx-frr-msg bx-fr-err">Could not load the fraud check. Try again.</p>');
	});
}
