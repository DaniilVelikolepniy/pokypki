(function($) {
	$('.seopage-collection-delete-link').click(function(e) {
		var dat = $(this);
		var id = dat.data('id');
		
		if(confirm('Вы уверены, что хотите удалить этот список товаров? Убедитесь в том, что он не фигурирует ни в одном действующем для SEO-страниц правиле.'))
			$.post('?plugin=seopage&module=collections&action=delete', {
				id: id
			}, function(data) {
				$('#seopage-collection-' + id).remove();
			});
		
		e.preventDefault();
	});
})(jQuery);