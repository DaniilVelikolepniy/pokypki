(function($) {
	$(document).off('click', '.condition-mode a').on('click', '.condition-mode a', function(e) {
		var mode = $(this).data('mode');
		
		$(this).closest('.condition-mode').find('li.selected').removeClass('selected');
		$(this).closest('li').addClass('selected');
		$(this).closest('ul').find('input').val(mode);
		$(this).closest('.condition-group').attr('class', 'condition-group ' + mode);
		
		e.preventDefault();
	});
	
	$(document).off('click', '.add-condition a').on('click', '.add-condition a', function(e) {
		$.seoPageRules.addConditionCallback($(this));
		e.preventDefault();
	});
	
	$(document).off('click', '.condition .remove a').on('click', '.condition .remove a', function(e) {
		$.seoPageRules.removeConditionCallback($(this));
		e.preventDefault();
	});
	
	$(document).off('click', '.seopage-select-rule-link').on('click', '.seopage-select-rule-link', function(e) {
		$(this).closest('.seopage-rules-table').find('.seopage-select-rule-link.selected').removeClass('selected');
		$(this).closest('.seopage-rules-table').find('tr.selected').removeClass('selected');
		$(this).addClass('selected');
		$(this).closest('tr').addClass('selected');
		
		$('.seopage-rule-action').val($(this).data('id'));
		
		e.preventDefault();
	});
	
	$(document).off('click', '.seopage-select-new-rule-link').on('click', '.seopage-select-new-rule-link', function(e) {
		$('.seopage-rules-table').hide();
		$('#s-new-rule').show();
		
		$('.seopage-rule-action').val('new');
		
		e.preventDefault();
	});
	$(document).off('click', '.seopage-select-from-rules-link').on('click', '.seopage-select-from-rules-link', function(e) {
		$('.seopage-rules-table').show();
		$('#s-new-rule').hide();
		
		$('.seopage-rule-action').val('');
		
		e.preventDefault();
	});
	
	$(document).off('click', '.seopage-rule-actions-link').on('click', '.seopage-rule-actions-link', function(e) {
		var dat = $(this);
		var id = dat.closest('tr').data('id');
		var action = dat.data('action');
		
		switch(action) {
			case 'copy':
			case 'edit':
				//if(confirm('Создать новое правило на основе этого?')) {
				dat.find('i.icon10').addClass('loading');
					var f = $('#s-new-rule');
					var r = f.find('.rule-conditions');
					
					$.get('?plugin=seopage&module=rule&action=view&view_type=' + action + '&id=' + id, function(data) {
						r.html(data);
						
						var select = r.find('.selectize.select-control').addClass('select-condition').data('use-as-dat', 1);
						select.selectize();
						
						$.seoPageRules.selectChangeHandler(select, null, null);
						if(r.find('.selectize.feature_key').length)
							$.seoPageRules.selectChangeFeatureKeyHandler(r.find('.selectize.feature_key'));
						
						$.seoPageRules.selectizeAll();
						
						$('.seopage-rule-action').val(action == 'copy' ? 'new' : 'edit');
						
						$('.seopage-rules-table').hide();
						f.show();
						
						dat.find('i.icon10').removeClass('loading');
					});
				//}
				
				break;
			case 'delete':
				if(confirm('Вы уверены, что хотите удалить это правило? Если оно используется какими-либо страницами, то они будут перенесены в черновики.')) {
					dat.find('i.icon10').addClass('loading');
					
					$.post('?plugin=seopage&module=rule&action=delete&id=' + id, function(data) {
						dat.closest('tr').remove();
					}, 'json');
				}
					
				break;
		}
		
		e.preventDefault();
	});
})(jQuery);