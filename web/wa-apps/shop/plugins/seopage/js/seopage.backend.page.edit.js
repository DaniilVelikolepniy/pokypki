$.seoPagePageEdit = {
	saveRulesCallback: function(r, save) {
		if(r.status == 'ok') {
			var data = r.data;
			var id = data.id;
			var output = data.output;
			
			$('.seopage-page-rule-input').val(id);
			$('.seopage-page-rule-output').html(output);
			$('.seopage-rules-link .label').html('Редактировать правила');

			$.wa.dialogHide();
		} else {
			if(typeof r == 'string' && r.indexOf('Parse error') != -1)
				r = {
					status: 'fail',
					errors: [[r.substr(r.indexOf(':') + 1, r.substr(r.indexOf(':') + 1).indexOf(' in <b>')).trim(), 'syntax-error']]
				};

			if(typeof r == 'string' && r.indexOf('Fatal error') != -1)
				r = {
					status: 'fail',
					errors: [[r.substr(r.indexOf(':') + 1, r.substr(r.indexOf(':') + 1).indexOf(' in <b>')).trim(), 'fatal-error']]
				}

			var error_str = r.errors[0][0];
			var error_params = r.errors[0][1].indexOf(':') != -1 ? r.errors[0][1].split(':') : r.errors[0][1];
			var error_key = r.errors[0][1].indexOf(':') != -1 ? error_params[0] : error_params;

			switch(error_key) {
				case 'field-is-empty':
				case 'field-can-only-be-integer':
				case 'field-smarty-compiler-error':
				case 'compare-style-is-not-correct':
					var field = $('[name$="[' + error_params[1] + '][' + error_params[2] + ']"]');
					if(field.hasClass('selectized')) {
						var selectize = field[0].selectize;
						selectize.$wrapper.addClass('error');
						selectize.on('focus', function() {
							$(this)[0].$wrapper.removeClass('error');
						});
					} else
						field.focus();
					break;
			}

			save.find('.error').show().find('span').html(error_str);
		}
	}
};

(function($) {	
	$('#seopage-advanced-params-link').click(function(e) {
		$('#seopage-advanced-params').show();
		$(this).hide();
		
		e.preventDefault();
	});
	
	$('#seopage-content').waEditor({
		lang: "ru",
		smarty_wysiwyg_msg: "Визуальный редактор выключен, потому что код страницы содержит теги кода Smarty.",
		modification_wysiwyg_msg: "Визуальный редактор может изменить ваш HTML-код. Это нужно для правильного форматирования текста. Код Smarty может быть испорчен, а устаревшие HTML-теги — заменены на современные. Переключиться на визуальный редактор?",
		upload_img_dialog: '#seopage-upload-dialog',
		saveButton: $('#seopage-save-button'),
		callbacks: {
			change: function() {
				$('#seopage-save-button').addClass('yellow');
				$('#seopage-content').waEditor('sync');
			},
		}
	});
	
	var url_input = $('.seopage-page-url-input');
	url_input.keyup(function() {
		var val = url_input.val().replace(/(\/+)$/, '');
		$('.seopage-page-url-part').text(val + '/');
	});
	
	$("#seopage-v").iButton({
		labelOn: "",
		labelOff: "",
		classContainer: 'ibutton-container mini'
	});
	
	$('.seopage-sitemap-input').change(function() {
		$('.seopage-sitemap-lastmod, .seopage-sitemap-frequency, .seopage-sitemap-priority')[$(this).is(':checked') ? 'show' : 'hide']();
	});
	
	$('.seopage-page-priority').each(function() {
		var item = $(this).hide();
		var id = item.attr('id');
		var slider = $('<div class="seopage-page-priority-slider"></div>').insertAfter(item);
		slider.after($('<div class="s-search-weight-value"/>').append($('<strong class="weight-value"/>')).append('%'));
		var span = item.parent().find('.weight-value').html(item.val());
		
		slider.slider({
			min: 0,
			max: 100,
			step: 5,
			slide: function(event, ui) {
				span.html(ui.value);
			},
			change: function(event, ui) {
				item.val(ui.value).trigger('change');
			},
			value: item.val()
		}).parent().css({paddingTop: '10px'});
	});
	
	$('.seopage-rules-link').click(function(e) {
		var r = $(this).closest('.seopage-rules');
		
		if(!r.hasClass('loading')) {
			r.addClass('loading');
			
			var selected = $('.seopage-page-rule-input').val();
			
			$.get('?plugin=seopage&action=rulesDialog&selected=' + selected, function(data) {
				r.removeClass('loading');
				
				$.seoPage.dialog('seopage-rules', {
					content: data,
					buttons: $('<div/>').append($('<input type="submit" class="button green" value="Сохранить правила">').click(function() {
						var dat = $(this);
						var save = dat.closest('.dialog-buttons');
						save.find('.error').hide().find('span').html('');
						
						if(!dat.hasClass('loading')) {
							dat.addClass('loading');

							if($('.seopage-rule-action').val() == 'new') {
								var f = $('#s-new-rule');
								$.post(f.attr('action'), f.serialize(), function(r) {
									dat.removeClass('loading');

									$.seoPagePageEdit.saveRulesCallback(r, save);
								}, 'json');
							} else if($('.seopage-rule-action').val() == 'edit') {
								dat.addClass('loading');
								
								var f = $('#s-new-rule');
								var f_data = f.serializeArray();
								
								for(key in f_data) {
									if($('[name="' + f_data[key]['name'] + '"]', f).closest('.condition').hasClass('removed')) {
										delete f_data[key];
									}
								}
								
								$.post('?plugin=seopage&module=rule&action=edit', f_data, function(r) {
									$.seoPagePageEdit.saveRulesCallback(r, save);
								});
								
								dat.removeClass('loading');
							} else {
								if(!$('.seopage-rule-action').val()) {
									save.find('.error').show().find('span').html('Выберите правило или создайте новое');
									dat.removeClass('loading');
								} else {
									var id = $('.seopage-rule-action').val();
									
									$.get('?plugin=seopage&module=rule&action=view&id=' + id, function(data) {
										$('.seopage-page-rule-input').val(id);
										$('.seopage-page-rule-output').html(data);
										$('.seopage-rules-link .label').html('Редактировать правила');
										
										$.wa.dialogHide();
									});
								}
							}
						}
					})).append(' или ').append($('<a href="javascript: //">отмена</a>').click(function() { $.wa.dialogHide(); })).append(' <div class="error" style="display: none;"><i class="icon16 no"></i><span></span></div>'),
				});
			});
		}
		
		e.preventDefault();
	});
	
	$('#seopage-page-form').submit(function() {
		if($.seoPagePageEdit.saveTimeout)
			clearTimeout($.seoPagePageEdit.saveTimeout);
		
		var f = $(this);
		
		if($('#seopage-save-button').hasClass('loading') || $('#seopage-save-button').hasClass('disabled'))
			return false;
		
		$('#seopage-save-button').addClass('loading')
		
		var save = $('#seopage-save-message');
		save.hide().find('span').removeClass('successmsg errormsg').html('');
		
		$.post(f.attr('action'), f.serialize(), function(r) {
			$('#seopage-save-button').removeClass('loading')
			
			if(r.status == 'ok') {
				save.show().find('span').addClass('successmsg').html('<i class="icon16 yes"></i> Сохранено');
				$('#seopage-save-button').removeClass('yellow');
				
				if(f.data('form-action') == 'new') {
					setTimeout(function() {
						location.hash = '#/seopage/';
					}, 500);
				} else {
					setTimeout(function() {
						save.fadeOut(1000);
					}, 2000);
				}
			} else {
				switch(r.errors[0][1]) {
					case 'no-backend-name':
						$('input[name="backend_name"]').focus();
						break;
					case 'name':
						$('input[name="name"]').focus();
						break;
					case 'url':
						$('input[name="url"]').focus();
						break;
				}
				
				save.show().find('span').addClass('errormsg').html('<i class="icon16 no"></i> ' + r.errors[0][0]);
				$.seoPagePageEdit.saveTimeout = setTimeout(function() {
					save.fadeOut(1000);
				}, 2000);
			}
		}, 'json');
		
		return false;
	});
	
	$('#seopage-editor-help-link').click(function(e) {
		if($('#seopage-editor-help').is(':visible')) {
			$('#seopage-editor-help').hide();
		} else {
			$('#seopage-editor-help').load('?plugin=seopage&module=page&action=help', function () {
				$(this).show();
				var f = function (e) {
					if($(e.target).attr('id') == 'seopage-editor-help' || $(e.target).parents('#seopage-editor-help').length) {
						$(document).one('click', f);
					} else {
						$('#seopage-editor-help').hide();
					}
				}
				
				$(document).one('click', f);
			});
		}
		
		e.preventDefault();
	});
	
	$('#seopage-editor-help').on('click', 'div.fields a.inline-link', function(e) {
		if(document.createRange) {
			var rng = document.createRange();
			rng.selectNode(this);
			var sel = window.getSelection();
			sel.removeAllRanges();
			sel.addRange(rng);
		} else {
			var rng = document.body.createTextRange();
			rng.moveToElementText(this);
			rng.select();
		}
		
		e.preventDefault();
	});
})(jQuery);