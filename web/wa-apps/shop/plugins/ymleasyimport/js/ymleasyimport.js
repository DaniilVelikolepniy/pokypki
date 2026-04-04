
$(document).ready(
	function()
	{
		ymleasyimportChangeTabHandlerInit();
	}
);

$.ajaxSetup({
    cache: false
});


$('textarea.editor').each( function(index){
    
	var textarea = $(this);
	var mode = $(this).attr('mode') || "php";
	
	var editDiv = $('<div>', {
		'position'	: 'absolute',
		'class' 	: textarea.attr('class'),
		'style'     : 'min-height:200px;width:100%;'
	}).insertBefore(textarea);
	
	textarea.hide();
	var editor = ace.edit(editDiv[0]);
	
	editor.renderer.setShowGutter(true);
	editor.getSession().setValue(textarea.val());
	editor.getSession().setMode({ path: "ace/mode/" + mode, inline: true });
	
	editor.setAutoScrollEditorIntoView(true);
	editor.setOptions({ maxLines: 15 });
	editor.setTheme("ace/theme/github");
	
	$(this).data('editor', editor);
	editor.getSession().on('change', function () {
		textarea.val(editor.getSession().getValue());
	});
});		

function ymleasyimportChangeTabHandlerInit()
{
	$('.ymleasyimport ul.tabs li').on('click', function(){
		$('.ymleasyimport ul.tabs li').removeClass('selected');
		$('.ymleasyimport .tab-content > div').hide();
		$(this).addClass('selected');
		$($(this).find('a').attr('href')).show();
		return false;
	});
}

function ymleasyimportStopTab(id)
{
	$.get('?plugin=ymleasyimport&action=stoptab&id=' + id, function(data){ 
	    $('.a-tab' + id).html(data.data.name);
	});
	setTimeout( function(){
        $('.tab-field-group' + id).show();
        $('.tab-progressbar-container' + id).hide();
        $('.tab-progressbar' + id).hide();  
        $('.tab-progressbar-inner' + id).css({
             width: '0%'
        });
        $('.show-import-progress' + id).hide();
        $('.stop-import-btn' + id).hide();
        $('.start-import-btn' + id).show();
	}
    ,
    2000);
}

function ymleasyimportCheckStateTab(id)
{
    
	$.get('?plugin=ymleasyimport&action=checkstate&id=' + id, function(data){ 
	    if (data) {
	        
	        data = data.data;
	        $('.show-import-progress' + id).hide();
	        if (data && data.ready == 0) {
	            
                var progress = parseFloat(data.progress.replace(/,/, '.'));

                $('.tab-progressbar-container' + id).show();
                $('.tab-progressbar' + id).show();                        
                $('.tab-progressbar-inner' + id).css({
                    width: progress + '%'
                });                        
                $('.tab-progressbar-description' + id).html(data.progress + '%');
                $('.tab-report' + id).show();
                $('.tab-report' + id).html(data.report);
    	    
    	        setTimeout( function(){ ymleasyimportCheckStateTab(id); } , 3000);
	        } 
	        else 
	        {
                $('.tab-report' + id).show();
                $('.tab-report' + id).html(data.report);	            
	            setTimeout( function(){ ymleasyimportStopTab(id); } , 2000);
	        }
	    }
	});

}

function ymleasyimportShowlogTab(id)
{
    
    // скрываем лог
    if ( $('.tab-log' + id).is(":visible") ) {
        $('.a-show-log' + id).html('Показать лог');
        $('.tab-log' + id).html('');
        $('.tab-log' + id).hide();
    }   
    
    // показываем лог
    else {
        
        $.get('?plugin=ymleasyimport&action=showlog&id=' + id, function(data){         
            
            $('.a-show-log' + id).html('Cкрыть лог');
            $('.tab-log' + id).html(data);
            $('.tab-log' + id).show();
        });
    }    
}

function ymleasyimportDelTab(id)
{
	if(confirm('Удалить текущий прайс?'))
	{
		$.get('?plugin=ymleasyimport&action=deletetab&id=' + id, function(data){
			if(data.data.result === true)
			{
				location.reload();
			}
			else
			{
				alert('Ошибка удаления прайса');
			}
		});
	}
}

function ymleasyimportAddTab()
{
	$.get('?plugin=ymleasyimport&action=addtab', function(data){
		if(data.data.result > 0)
		{
			location.reload();
		}
		else
		{
			alert('Ошибка добавления прайса');
		}
	});
}

function ymleasyimportCalcPrice(id, getdefault = false)
{
    var url = '?plugin=ymleasyimport&action=calcprice&id=' + id;
    if (getdefault === true) { url = url + '&getdefault=1'; }

	$.get(url, function(data){
	    
        if (getdefault === true) {
            
	        var editDiv = $('div.editor.textarea' + id);
	        var editor = ace.edit(editDiv[0]);
	        editor.getSession().setValue(data.data.value);
    		$('.result-check-calcprice' + id).html('<i class="icon16 yes"></i> Установлен текст скрипта по-умолчанию');
    	    setTimeout( function(){ $('.result-check-calcprice' + id).html(''); }, 3000);	        
            
        } else {
            
    		if(data.data.result > 0)
    		{
    			$('.result-check-calcprice' + id).html('<i class="icon16 yes"></i> Проверка успешно завершена, ошибок нет!');
    	        setTimeout( function(){ $('.result-check-calcprice' + id).html(''); }, 3000);
    		}
    		else
    		{
    			$('.result-check-calcprice' + id).html('<i class="icon16 no"></i> Ошибка: ' + data.data.value);
    	        setTimeout( function(){ $('.result-check-calcprice' + id).html(''); }, 3000);
    		}
        }
	    
	});
}


function ymleasyimportProcessTab(funcvalue, id)
{
   $('#func' + id).val(funcvalue); 
}

$(function(){
    
    
    $.importexport.plugins.ymleasyimport = {
       
        form: null,
        ajax_pull: {},
        progress: false,
        id: null,
        debug: {
            'memory': 0.0,
            'memory_avg': 0.0
        },
        date: new Date(),
        validate: false,
        action: function () {
        },
        
        blur: function () {
        },
        
        onInit: function (path) {
            //alert(path);
        },

        ymleasyimportHandler: function (id) {
            
            var self = this;
            self.progress = true;
            var url = '?plugin=ymleasyimport&action=run';
            
            $.ajax({
                url: url,
                data: {
                    'id': id
                },                
                dataType: 'json',
                type: 'post',
                success: function (r) {
                    
                    self.ajax_pull[r.processId] = [];
                    
                    self.ajax_pull[r.processId].push( setTimeout(function () {
                        
                        $.wa.errorHandler = function (xhr) {
                            return !((xhr.status >= 500) || (xhr.status == 0));
                        };
                        self.progressHandler(url, r.processId, r, id);
                        
                    }, 1000));
                    
                    self.ajax_pull[r.processId].push(setTimeout(function () {
                        self.progressHandler(url, r.processId, r, id);
                    }, 2000));
                    
                },
                error: function () {
                }
            });
            return false;
        },


        progressHandler: function (url, processId, r, id) {
            
            var self = $.importexport.plugins.ymleasyimport;
            
            if (r && r.ready) {
                $.wa.errorHandler = null;
                var timer;
                while (timer = self.ajax_pull[processId].pop()) {
                    if (timer) {
                        clearTimeout(timer);
                    }
                }
                
                //работа контроллера завершена
                $('.stop-import-btn' + id).hide();
                $('.start-import-btn' + id).show();
                $('.show-import-progress' + id).hide();

                //устанавливаем индикатор выполнения процесса на значение 100%
                $('.tab-progressbar-inner' + id).css({
                    width: '100%'
                });
                $('.tab-progressbar-description' + id).text('100%');
                
                //показываем отчет пользователю
                $('.tab-report' + id).show();
                $('.tab-report' + id).html(r.report);  
                $('.a-tab' + id).html(r.name);

                //выводим отчет о выполненной работе
                setTimeout(function () {
                    $('.tab-field-group' + id).show();
                    $('.tab-progressbar-container' + id).hide();
                    $('.tab-progressbar' + id).hide();  
                    $('.tab-progressbar-inner' + id).css({
                         width: '0%'
                    });

                }, 2000);

            } else {
                
                
                $('.tab-progressbar-container' + id).show();
                $('.tab-progressbar' + id).show();   
                $('.stop-import-btn' + id).show();
                $('.start-import-btn' + id).hide();
                $('.show-import-progress' + id).hide();

                //если все нормально, обновляем значение индикатора
                if (r && r.progress) {
                    
                    var progress = parseFloat(r.progress.replace(/,/, '.'));
                    $('.tab-progressbar-container' + id).show();
                    $('.tab-progressbar' + id).show();                        
                    $('.tab-progressbar-inner' + id).css({
                        width: progress + '%'
                    });                        
                    $('.tab-progressbar-description' + id).html(r.progress + '%');
                    $('.tab-report' + id).show();
                    $('.tab-report' + id).html(r.report);
                    $('.a-tab' + id).html(r.name + '*');
                }
                
                var ajax_url = url;
                var pid = processId;
                
                self.ajax_pull[pid].push(setTimeout(function () {
                    $.ajax({
                        url: ajax_url + '&t=' + self.date.getTime(),
                        data: {
                            'processId': pid,
                            'id': id
                        },
                        dataType: 'json',
                        type: 'post',
                        success: function (r) {
                            self.progressHandler(url, r ? r.processId || pid : pid, r, id);
                        },
                        error: function () {
                            self.progressHandler(url, pid, null, id);
                        }
                    });
                }, 1000));
            }
        }
    };
    
    $('#s-plugin-ymleasyimport-tab').submit(function(e){
        
        e.preventDefault();
        var m_method=$(this).attr('method');
        var m_data=$(this).serialize();
        var m_action=$(this).attr('action');
        
        $.ajax({
            type: m_method,
            url: m_action,
            data: m_data,
            success: function(data)
		    {
		        $('.form-input-url' + data.data.id).css("background-color", "#ffffff");
		        $('.form-input-type' + data.data.id).css("background-color", "#ffffff");
		        $('.tab-report' + data.data.id).html('');
                
    			if (data.data.result == 1)
			    {
    		        if (data.data.func == 'save') {
        				$('.msg-info' + data.data.id).html('<i class="icon16 yes"></i> Сохранено ');
    				    $('.a-tab' + data.data.id).html(data.data.name);
        			    setTimeout( function(){ $('.msg-info' + data.data.id).html(''); }, 2000);	
    		        }    

    		        if (data.data.func == 'run') {
    		            

                        // если result = 1, но есть ошибки - показываем предупреждения
                        if (data.data.errors) {
                            $.each(data.data.errors, function( key, value ) {
                                if (key == 'info') { 
            				        $('.msg-info' + data.data.id).html('<i class="icon16 lightning"></i> ' + value);
            			            setTimeout( function(){ $('.msg-info' + data.data.id).html(''); }, 2000);                            
    				        }});
                        }    
				        
                        $('.tab-report' + data.data.id).html('');
                        $('.tab-progressbar-description' + data.data.id).html('0%');
				        $('.tab-progressbar-container' + data.data.id).show();
				        $('.tab-progressbar' + data.data.id).show();
				        
                        $('.a-show-log' + data.data.id).html('Показать лог');
                        $('.tab-log' + data.data.id).html('');
                        $('.tab-log' + data.data.id).hide();
                        $('.tab-field-group' + data.data.id).hide();   
                        $('.a-tab' + data.data.id).html(data.data.name + '*');
        
                        $.importexport.plugins.ymleasyimport.ymleasyimportHandler(data.data.id);
    		        }    
			    }
			    else
    			{
				    if (data.data.func == 'run') { 

				        var warning = '';
				        $.each(data.data.errors, function( key, value ) {
                            if (key == 1) { $('.form-input-url' + data.data.id).css("background-color", "#F7AEAE"); }
                            if (key == 2) { $('.form-input-type' + data.data.id).css("background-color", "#F7AEAE"); }
                            if (key == 'info') { warning = ': ' + value; }
				        });

				        $('.msg-info' + data.data.id).html('<i class="icon16 no"></i> Ошибка ' + warning);
        			    setTimeout( function(){ $('.msg-info' + data.data.id).html(''); }, 2000);	
			        }
    			}       
		    },
		    error: function(data)
		    {
    			$('.msg-info').html('<i class="icon16 no"></i> Ошибка ' + JSON.stringify(data));
    			setTimeout( function(){ $('.msg-info').html(''); }, 30000);	
		    },
		    dataType: 'json'
        });
        
    });
        
});


