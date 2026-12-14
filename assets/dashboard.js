jQuery(function ($) {
	$(document).on('change', '.sscw-switch input', function () {
		var $i = $(this), on = $i.is(':checked');
		$i.prop('disabled', true);
		$.post(SSCW_DASH.ajax, { action: 'apsc_toggle_status', nonce: SSCW_DASH.nonce, id: $i.data('id'), on: on ? 1 : 0 })
			.done(function (r) { if (!r || !r.success) { $i.prop('checked', !on); } })
			.fail(function () { $i.prop('checked', !on); })
			.always(function () { $i.prop('disabled', false); });
	});
});
