(function($) {
	$('#seopage-create-collection').click(function(e) {
		var products = $.product_list.getSelectedProducts(true);
		if(!products.count)
			alert($_('Please select at least one product'));
		else {
			$.post('?plugin=seopage&module=collections&action=dialog', products.serialized, function(data) {
				$.seoPage.dialog('seopage-create-collection-dialog', {
					content: data,
					buttons: $('<div/>').append($('<input type="submit" class="button green" value="Сохранить">').click(function() {
						var dat = $(this);
						var f = $('#seopage-collections-dialog-form');
						
						if(!dat.hasClass('loading')) {
							dat.addClass('loading');
							
							var post_params = f.serializeArray().concat(products.serialized);
							
							$.post('?plugin=seopage&module=collections&action=create', post_params, function(r) {
								dat.removeClass('loading');
								
								if(r.status == 'ok') {
									location.hash = '/seopage/collections/';
								} else
									alert(r.errors[0][0]);

							}, 'json');
						}
					})).append(' или ').append($('<a href="javascript: //">отмена</a>').click(function() { $.wa.dialogHide(); })).append(' <div class="error" style="display: none;"><i class="icon16 no"></i><span></span></div>'),
					classes: 'width600px height300px'
				});
			});
		}
		
		e.preventDefault();
	});
})(jQuery);