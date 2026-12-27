/* PDF Invoices admin screens: tabs, live preview, number example, logo picker. Every screen also works without it. */
(function ($) {
	'use strict';
	var cfg = window.algWcPdfInvoicing || {};
	var text = cfg.text || {};

	// Switch state text follows the checkbox.
	$(document).on('change', '.wpf-pdi-switch input', function () {
		$(this).closest('.wpf-pdi-switch').find('.state').text(this.checked ? (text.on || 'On') : (text.off || 'Off'));
	});

	// Colour text fields: the swatch follows the value.
	$(document).on('input change', '.wpf-pdi-color', function () {
		$(this).siblings('.wpf-pdi-swatch').css('background', this.value);
	});

	// Document editor tabs without a reload.
	var $form = $('#wpf-pdi-doc-form');
	$('.wpf-pdi-subtabs').on('click', 'a[data-tab]', function (e) {
		if (!$form.length) {
			return;
		}
		e.preventDefault();
		var tab = $(this).data('tab');
		$('.wpf-pdi-subtabs a').removeClass('on').attr('aria-selected', 'false');
		$(this).addClass('on').attr('aria-selected', 'true');
		$('.wpf-pdi-panel').prop('hidden', true).filter('[data-panel="' + tab + '"]').prop('hidden', false);
		$form.find('input[name="tab"]').val(tab);
		if (window.history && window.history.replaceState) {
			var url = new URL(window.location.href);
			url.searchParams.set('tab', tab);
			window.history.replaceState(null, '', url.toString());
		}
	});

	// Template: visual fields or custom HTML fields.
	var $template = $('#wpf-pdi-f-template');
	function toggleTemplate() {
		var html = 'custom_html' === $template.val();
		$('[data-show-for="visual"]').prop('hidden', html);
		$('[data-show-for="custom_html"]').prop('hidden', !html);
	}
	$template.on('change', toggleTemplate);

	// Number example.
	function pad(n, width) {
		n = String(n);
		while (n.length < width) {
			n = '0' + n;
		}
		return n;
	}
	function dateFormat(fmt) {
		var d = new Date();
		var map = {
			Y: d.getFullYear(),
			y: String(d.getFullYear()).slice(-2),
			m: pad(d.getMonth() + 1, 2),
			n: d.getMonth() + 1,
			d: pad(d.getDate(), 2),
			j: d.getDate()
		};
		return String(fmt || 'Y-m-d').replace(/[YymndjJ]/g, function (c) {
			return undefined !== map[c] ? map[c] : c;
		});
	}
	function numberExample() {
		var $out = $('#wpf-pdi-number-example');
		if (!$out.length) {
			return;
		}
		var next = parseInt($('#wpf-pdi-f-counter').val(), 10) || 1;
		var fmt = $('#wpf-pdi-f-number_format').val() || '';
		var out = fmt.replace(/\[(?:[a-z0-9_-]*?)(doc_counter|doc_formatted_date|current_time)([^\]]*)\]/g, function (all, tag, attrs) {
			// Same attributes the engine reads: `format` is a printf pattern, `datetime_format` a date format.
			var m = /(?:^|[^a-z_])format\s*=\s*["']([^"']*)["']/.exec(attrs);
			var f = m ? m[1] : '';
			var dm = /datetime_format\s*=\s*["']([^"']*)["']/.exec(attrs);
			var dtf = dm ? dm[1] : '';
			if ('doc_counter' === tag) {
				var p = /%0?(\d*)d/.exec(f);
				return p ? pad(next, parseInt(p[1] || '0', 10)) : String(next);
			}
			var date = dateFormat(dtf);
			if ('current_time' === tag || '' === f) {
				return date;
			}
			return -1 === f.indexOf('%') ? f : f.replace(/%s/g, date);
		});
		$out.text(out.replace(/<[^>]*>/g, ''));
	}
	$(document).on('input change', '#wpf-pdi-f-number_format, #wpf-pdi-f-counter', numberExample);

	// Lower running number: ask first.
	$(document).on('submit', '.wpf-pdi-form', function () {
		var lower = false;
		$(this).find('input[data-was]').each(function () {
			var was = parseInt($(this).data('was'), 10);
			var now = parseInt($(this).val(), 10);
			if (now && was && now < was) {
				lower = true;
			}
		});
		return !lower || window.confirm(text.lowerNumber || '');
	});

	// Live preview: post the unsaved form into the frame.
	var $frame = $('#wpf-pdi-preview');
	var timer = null;
	function refreshPreview() {
		if (!$frame.length || !$form.length || !cfg.ajax) {
			return;
		}
		var post = $('<form method="post" style="display:none"></form>').attr({ action: cfg.ajax, target: $frame.attr('name') });
		var add = function (name, value) {
			post.append($('<input type="hidden">').attr('name', name).val(value));
		};
		add('action', 'alg_wc_pdf_invoicing_preview');
		add('nonce', cfg.previewNonce);
		add('_wpnonce', cfg.previewNonce);
		add('doc_id', $frame.data('doc'));
		add('order_id', $('#wpf-pdi-preview-order').val() || 0);
		$.each($form.serializeArray(), function (i, f) {
			if (0 === f.name.indexOf('doc[') && 0 !== f.name.indexOf('doc[__')) {
				add('values[' + f.name.slice(4), f.value);
			} else if ('counter' === f.name) {
				add('values[counter]', f.value);
			}
		});
		post.appendTo(document.body).trigger('submit').remove();
		$('.wpf-pdi-preview-state').text(text.unsaved || '');
	}
	if ($frame.length && $form.length) {
		$form.on('input change', ':input', function () {
			clearTimeout(timer);
			timer = setTimeout(refreshPreview, 700);
		});
		$('.wpf-pdi-preview-pick').on('submit', function (e) {
			e.preventDefault();
			refreshPreview();
		});
		$('#wpf-pdi-preview-order').on('change', refreshPreview);
		document.addEventListener('alg_wc_pdf_invoicing_ai_brand', function () {
			toggleTemplate();
			clearTimeout(timer);
			timer = setTimeout(refreshPreview, 300);
		});
	}

	// Tag picker: insert at the cursor.
	$(document).on('click', '.wpf-pdi-tag', function () {
		var target = document.getElementById($(this).closest('.wpf-pdi-tag-list').data('target'));
		if (!target) {
			return;
		}
		var tag = $(this).data('tag');
		var start = target.selectionStart || 0;
		var end = target.selectionEnd || 0;
		target.value = target.value.slice(0, start) + tag + target.value.slice(end);
		target.focus();
		target.selectionStart = target.selectionEnd = start + tag.length;
		$(target).trigger('change');
	});

	// Logo: media library.
	var $logo = $('[data-logo]');
	if ($logo.length && window.wp && wp.media) {
		var $id = $logo.find('[data-logo-id]');
		var $pick = $logo.find('[data-logo-pick]').prop('hidden', false);
		var $remove = $logo.find('[data-logo-remove]');
		var frame = null;
		$pick.on('click', function () {
			if (!frame) {
				frame = wp.media({ title: text.chooseLogo, button: { text: text.useLogo }, library: { type: 'image' }, multiple: false });
				frame.on('select', function () {
					var a = frame.state().get('selection').first().toJSON();
					var url = (a.sizes && a.sizes.medium) ? a.sizes.medium.url : a.url;
					$id.val(a.id);
					$logo.find('.wpf-pdi-logo-preview').empty().append($('<img class="wpf-pdi-logo-img" alt="">').attr('src', url));
					$remove.prop('hidden', false);
				});
			}
			frame.open();
		});
		$remove.on('click', function () {
			$id.val('');
			$logo.find('.wpf-pdi-logo-preview').empty();
			$remove.prop('hidden', true);
		});
	}
})(jQuery);
