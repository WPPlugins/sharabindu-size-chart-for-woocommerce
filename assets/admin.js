jQuery(function ($) {
	// Table editor.
	var $json = $('#apsc_table_json');
	if (!$json.length) { return; }
	var data;
	try { data = JSON.parse($json.val()); } catch (e) { data = []; }
	if (!Array.isArray(data) || !data.length || !Array.isArray(data[0])) { data = [['', '', ''], ['', '', '']]; }
	var $grid = $('#sscw-grid');

	// "<", ">" and "%" are written as \u escapes, so the server can sanitize the whole string safely.
	function enc(v) { return JSON.stringify(v).replace(/</g, '\\u003c').replace(/>/g, '\\u003e').replace(/%/g, '\\u0025'); }
	function sync() { $json.val(enc(data)); }
	function blank(n) { var a = [], i; for (i = 0; i < n; i++) { a.push(''); } return a; }
	function btn(cls, txt, t, i, del) {
		return $('<button type="button" class="sscw-mini"/>').addClass(cls).text(txt).attr('data-t', t).attr('data-i', i).attr('data-del', del ? 1 : 0);
	}
	function render() {
		var cols = data[0].length, $t = $('<table class="sscw-grid-table"/>'), $h = $('<tr class="sscw-ctl-row"/>'), r, c;
		for (c = 0; c < cols; c++) {
			$h.append($('<th/>').append(btn('sscw-add', '+', 'col', c, false), btn('sscw-del', '\u2212', 'col', c, true)));
		}
		$h.append('<th/>');
		$t.append($h);
		for (r = 0; r < data.length; r++) {
			var $tr = $('<tr/>');
			for (c = 0; c < cols; c++) {
				$tr.append($('<td/>').toggleClass('sscw-head-cell', r === 0).append($('<input type="text"/>').val(data[r][c]).attr('data-r', r).attr('data-c', c)));
			}
			$tr.append($('<td class="sscw-ctl-cell"/>').append(btn('sscw-add', '+', 'row', r, false), btn('sscw-del', '\u2212', 'row', r, true)));
			$t.append($tr);
		}
		$grid.empty().append($t);
		sync();
	}

	$grid.on('input', 'input[type=text]', function () {
		data[$(this).attr('data-r')][$(this).attr('data-c')] = this.value;
		sync();
	});
	$grid.on('click', '.sscw-mini', function () {
		var t = $(this).attr('data-t'), i = parseInt($(this).attr('data-i'), 10), del = $(this).attr('data-del') === '1', cols = data[0].length, r;
		if (t === 'row') {
			if (del) { if (data.length > 1) { data.splice(i, 1); } } else { data.splice(i + 1, 0, blank(cols)); }
		} else {
			for (r = 0; r < data.length; r++) {
				if (del) { if (cols > 1) { data[r].splice(i, 1); } } else { data[r].splice(i + 1, 0, ''); }
			}
		}
		render();
	});
	$('.sscw-batch-btn').on('click', function () {
		var t = $(this).data('t'), del = $(this).data('op') === 'del', n = Math.max(1, parseInt($('#sscw-' + t + '-count').val(), 10) || 1), r, k;
		for (k = 0; k < n; k++) {
			if (t === 'row') {
				if (del) { if (data.length > 1) { data.pop(); } } else { data.push(blank(data[0].length)); }
			} else {
				for (r = 0; r < data.length; r++) {
					if (del) { if (data[0].length > 1) { data[r].pop(); } } else { data[r].push(''); }
				}
			}
		}
		render();
	});

	// Preview – exact front-end markup rendered by the server.
	$('#sscw-preview-btn').on('click', function () {
		var $b = $(this), label = $b.text();
		$b.prop('disabled', true).text(SSCW_ADMIN.busy);
		$.post(SSCW_ADMIN.ajax, $('[name^="apsc_settings"]').serialize() + '&' + $.param({
			action: 'apsc_preview', _wpnonce: SSCW_ADMIN.nonce, post_id: SSCW_ADMIN.post,
			title: $('#title').val(), apsc_table: enc(data)
		})).done(function (res) {
			if (!res || !res.success) { window.alert(SSCW_ADMIN.fail); return; }
			$('#sscw-pv-root').remove();
			$('body').append(res.data.html).addClass('sscw-lock');
			if (window.sscwInit) { window.sscwInit(); }
		}).fail(function () { window.alert(SSCW_ADMIN.fail); }).always(function () { $b.prop('disabled', false).text(label); });
	});
	$(document).on('click', '[data-sscw-pv-close]', function () { $('#sscw-pv-root').remove(); $('body').removeClass('sscw-lock'); });
	$(document).on('keydown', function (e) { if (e.key === 'Escape') { $('#sscw-pv-root').remove(); $('body').removeClass('sscw-lock'); } });

	$('#post').on('submit', sync);
	render();
});

jQuery(function($){
	$(document).on('click','.sscw-code',function(){
		var b=$(this),t=b.data('sscw-copy');
		var done=function(){b.addClass('is-copied');setTimeout(function(){b.removeClass('is-copied');},1600);};
		if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(t).then(done);}
		else{var i=$('<input>').val(t).appendTo('body').select();document.execCommand('copy');i.remove();done();}
	});
});

jQuery(function ($) {
	var $f = $('.sscw-form');
	if (!$f.length) { return; }
	var order = ['table', 'display', 'style'], tabs = {};
	$f.find('tr.sscw-sec').each(function () {
		tabs[$(this).data('sscw-tab')] = { icon: $(this).find('.sscw-sec-i').text(), label: $(this).find('.sscw-sec-t').text() };
	});
	var $nav = $('<div class="sscw-tabnav" role="tablist"></div>');
	$.each(order, function (_, k) {
		if (!tabs[k]) { return; }
		$('<button type="button" role="tab"></button>').attr('data-tab', k).append($('<i></i>').text(tabs[k].icon)).append(document.createTextNode(tabs[k].label)).appendTo($nav);
	});
	$f.before($nav);
	function show(k) {
		$f.find('tr[data-sscw-tab]').addClass('sscw-tab-off').filter('[data-sscw-tab="' + k + '"]').removeClass('sscw-tab-off');
		$nav.find('button').removeClass('is-active').filter('[data-tab="' + k + '"]').addClass('is-active');
		try { window.localStorage.setItem('apsc_tab', k); } catch (e) { /* ignore */ }
	}
	$nav.on('click', 'button', function () { show($(this).data('tab')); });
	var start = 'table';
	try { start = window.localStorage.getItem('apsc_tab') || 'table'; } catch (e) { /* ignore */ }
	show(tabs[start] ? start : 'table');
});
