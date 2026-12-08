/* Jona Radio admin helpers: media pickers and schedule form toggles. */
(function ($) {
	'use strict';

	$(document).on('click', '.jona-media__pick', function (e) {
		e.preventDefault();
		var $box = $(this).closest('.jona-media');
		var multiple = $box.data('multiple') === 1 || $box.data('multiple') === '1';
		var frame = wp.media({
			title: (window.JonaAdmin && JonaAdmin.title) || '',
			button: { text: (window.JonaAdmin && JonaAdmin.pick) || 'OK' },
			library: { type: 'image' },
			multiple: multiple ? 'add' : false
		});
		frame.on('open', function () {
			var ids = String($box.find('input[type=hidden]').val() || '').split(',').filter(Boolean);
			var selection = frame.state().get('selection');
			ids.forEach(function (id) {
				var att = wp.media.attachment(id);
				att.fetch();
				selection.add(att);
			});
		});
		frame.on('select', function () {
			var models = frame.state().get('selection').toJSON();
			var ids = models.map(function (m) { return m.id; });
			$box.find('input[type=hidden]').val(ids.join(','));
			var $preview = $box.find('.jona-media__preview').empty();
			models.forEach(function (m) {
				var url = (m.sizes && m.sizes.thumbnail) ? m.sizes.thumbnail.url : m.url;
				$('<img>', { src: url, alt: m.alt || '', width: 80, height: 80 }).appendTo($preview);
			});
		});
		frame.open();
	});

	$(document).on('click', '.jona-media__clear', function (e) {
		e.preventDefault();
		var $box = $(this).closest('.jona-media');
		$box.find('input[type=hidden]').val('');
		$box.find('.jona-media__preview').empty();
	});

	// Schedule: show only the fields that apply to the selected slot type.
	function toggleSlotFields() {
		var $type = $('#jona_field_slot_type');
		if (!$type.length) { return; }
		var override = $type.val() === 'override';
		$('.jona-field--weekday, .jona-field--from, .jona-field--until').toggle(!override);
		$('.jona-field--date').toggle(override);
	}
	$(document).on('change', '#jona_field_slot_type', toggleSlotFields);
	$(toggleSlotFields);
})(jQuery);
