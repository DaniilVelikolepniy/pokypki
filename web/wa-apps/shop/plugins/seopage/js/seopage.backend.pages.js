(function($) {
	$.fn.assignButton = function(options) {
		$(this).iButton({
			labelOn: '',
			labelOff: '',
			classContainer: 'ibutton-container mini'
		}).change(function() {
			if($(this).hasClass('disabled'))
				return false;
			
			var id = $(this).closest('tr.page').data('id');
			
			$.post('?plugin=seopage&module=page&action=toggleStatus', {
				id: id,
				status: this.checked ? 1 : 0
			}, function(r) {
				if(r.status == 'fail') {
					alert('Невозможно опубликовать страницу, поскольку правило показа не найдено.');
				}
			});
			
			$(this).closest('div.s-ibutton-checkbox').find('span.status')
				.html(this.checked ? $_('On') : $_('Off')).toggleClass('s-off');
			$(this).closest('tr.page')[this.checked ? 'removeClass' : 'addClass']('hide');
		});
	}
	
	$('.i-button-mini').assignButton();
	
	$('.seopage-page-delete-link').click(function(e) {
		var id = $(this).data('id');
		
		if(confirm('Страница будет удалена без возможности восстановления. Вы уверены, что хотите это сделать?'))
			$.post('?plugin=seopage&module=page&action=delete', {
				id: id
			}, function(r) {
				if(r.status == 'ok')
					$('#seopage-page-' + id).remove();
				else
					alert(r.errors[0][0]);
			});
		
		e.preventDefault();
	});
	
	$('.seopage-sort-pages-link').click(function(e) {
		var dat = $(this);
		var i = dat.find('i.icon16');
		
		if(!i.hasClass('loading')) {
			i.addClass('loading').removeClass('sort');
			$.get('?plugin=seopage&action=sortDialog', function(data) {
				i.removeClass('loading').addClass('sort');
				$.seoPage.dialog('seopage-sort', {
					content: data,
					buttons: $('<div/>').append($('<input type="submit" class="button green" value="Сохранить">').click(function() {
						var det = $(this);
						det.addClass('loading');
						$.post('?plugin=seopage&module=page&action=saveSort', $('#seopage-sort-form').serialize(), function(r) {
							det.removeClass('loading');
							
							if(r.status == 'ok') {
								$.wa.dialogHide();
							} else {
								alert(r.errors[0][0]);
							}
						}, 'json');
					})).append(' или ').append($('<a href="javascript: //">отмена</a>').click(function() { $.wa.dialogHide(); })),
				});
			});
		}
		
		e.preventDefault();
	});
})(jQuery);