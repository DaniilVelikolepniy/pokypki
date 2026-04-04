(function($) {
	var f = $('#seopage-collection-form');
	var action = f.data('action');
	var collection_id = f.data('id');
	
	var save = function(type, params) {
		$('#seopage-save-message span').html('');
		$('#seopage-save-button').addClass('loading');
		
		params.id = collection_id;
		$.post('?plugin=seopage&module=collections&action=' + action + '&type=' + type, params, function(r) {
			$('#seopage-save-button').removeClass('loading');
			
			if(r.status == 'ok') {
				$('#seopage-save-message span').html('<i class="icon16 yes"></i>').show();
				
				if(type == 'main') {
					setTimeout(function() {
						location.hash = '/seopage/collections/';
					}, 500);
				} else {
					setTimeout(function() {
						$('#seopage-save-message span').fadeOut(1000);
					}, 2000);
				}
			} else
				$('#seopage-save-message span').html('<i class="icon16 no"></i> <span class="errormsg" style="display: inline;">' + r.errors[0][0] + '</span>').show();
		}, 'json');
	}
	
	f.submit(function() {
		save('main', f.serializeArray());
		
		return false;
	});
	
	$(document).off('click', '.seopage-collection-delete-product').on('click', '.seopage-collection-delete-product', function(e) {
		$('#seopage-save-message span').html('');
		
		var id = $(this).data('id');
		$(this).closest('tr').remove();
		
		if(action == 'save')
			save('delete', {
				product_id: id
			});
		
		e.preventDefault();
	});
	
	var autocomplete = function(elem) {
		if(!elem)
			elem = '.product-autocomplete';
		
		var autocompletes = $(elem).autocomplete({
			source: '?action=autocomplete',
			minLength: 3,
			delay: 300,
			select: function(event, ui) {
				$('#seopage-save-message span').html('');
				
				if($('input[name="product_id[]"][value="' + ui.item.id + '"]').length) {
					$(this).focus();
				} else {
					var tr = $('<tr/>');
					tr.append($('<td/>').html(ui.item.value));
					tr.append($('<td align="right"/>').html('<input type="hidden" name="product_id[]" value="' + ui.item.id + '"/><a data-id="' + ui.item.id + '" href="#" class="seopage-collection-delete-product"><i class="icon16 delete"></i></a>'));
					tr.insertBefore($(this).closest('tr'));

					if(action == 'save')
						save('add', {
							product_id: ui.item.id
						});
				}

				var autocomplete = $(this).data('autocomplete');
				autocomplete.do_not_close_autocomplete = 1;
				window.setTimeout(function() {
					autocomplete.do_not_close_autocomplete = false;
					autocomplete.menu.element.position($.extend({
						of: autocomplete.element
					}, autocomplete.options.position || { my: "left top", at: "left bottom", collision: "none" }));
				}, 0);

				return false;
			}
		});

		autocompletes.each(function() {
			var autocomplete = $(this).data('autocomplete');
			var oldClose = autocomplete.close;
			autocomplete.close = function(e) {
				if(this.do_not_close_autocomplete) {
					return false;
				}
				oldClose.apply(this, arguments);
			};
		});
	}
	
	autocomplete();
})(jQuery);