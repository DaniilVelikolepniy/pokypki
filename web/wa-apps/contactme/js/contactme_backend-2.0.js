(function ($) {
	
	$.contactme = {
		init: function (locale) {
            var that = this;
            that.locale = locale;
			if (typeof($.History) != "undefined") {
				$.History.bind(function (hash) {
					$.contactme.dispatch(hash);
				});
			}			
			$("#profile-add-link").click(function () {
				$.contactme.profileAdd();
				return false;
			})
            
			this.dispatch();
		},
        
        dispatch: function (hash) {
            
			if (hash === undefined) {
				hash = location.hash.replace(/^[^#]*#\/*/, '');
			}			
			if (hash) {
				// clear hash
				hash = hash.replace(/^.*#/, '');
				hash = hash.split('/');
				if (hash[0]) {
					var actionName = "";
					var attrMarker = hash.length;
					for (var i = 0; i < hash.length; i++) {
						var h = hash[i];
						if (i < 2) {
							if (i === 0) {
								actionName = h;
							} else if (parseInt(h, 10) != h) {
								actionName += h.substr(0,1).toUpperCase() + h.substr(1);
							} else {
								attrMarker = i;
								break;
							}
						} else {
							attrMarker = i;
							break;
						}
					}
					var attr = hash.slice(attrMarker);
					// call action if it exists
                    
					if (this[actionName + 'Action']) {
						this.currentAction = actionName;
						this.currentActionAttr = attr;
						this[actionName + 'Action'](attr);
					} else {
						if (console) {
							console.log('Invalid action name:', actionName+'Action');
						}
					}
				} else {
					// call default action
					this.defaultAction();					
				}
			} else {
				// call default action
				this.defaultAction();
			}
		},
		
		defaultAction: function () {
            
            var that = this;
            
            that.messagesAction(1);
			
		},
        
        
        messagesAction: function(params) {
            
            var that = this;
            var page = 1;
            
            if (typeof params != 'undefined' && params.length > 0) {
                page = params[0];
            }
            
            $.post('?action=messages', {page:page}, function (response) {
                
                var html = '<div class="block">' +  
				'</div><div class="block padded">' + response + '</div>';
				$("#content").html(html);
                
                $("ul.profiles-list li").removeClass("selected");
                $("ul.messages li.messages-li").addClass("selected");
                
                $("table.contactme-messages tr.contactme-message-link td:not(:last-child)").click(function(){
                    $link_tr = $(this).closest('tr');
                    var message_id = $link_tr.data("id");
                    
                    $next = $link_tr.next('tr');
                    
                    if (!$next.hasClass('contactme-message-content')) {
                        $.get('?action=message', {message_id:message_id}, function (response) {
                            
            				$link_tr.after(response);
                            $link_tr.removeClass("new");
                            $next = $link_tr.next('tr');
                            
                        });
                    } else {
                        $next.remove();
                    }
                });
                
                $(".contactme-delete-message").click(function(){
                    
                    var message_id = $(this).data("id");
                    
                    $.waDialog.confirm({
                        title: "<i class=\"fas fa-exclamation-triangle smaller state-error\"></i> " + that.locale['messageDelTextMsg'],
                        success_button_title: that.locale['messageDelConfirmMsg'],
                        success_button_class: 'danger',
                        cancel_button_title: that.locale['messageDelCancelMsg'],
                        cancel_button_class: 'light-gray',
                        onSuccess: function(){
                            $.post('?action=messageDelete', {message_id:message_id}, function (response) {
                        
                                that.messagesAction(page);
                                
                            });
                        }
                    });
                    
                });
                
            });
            
        },
        
        messageAction: function(message_id) {
                        
            if (typeof message_id == 'undefined' || message_id<1) {
                message_id = 0;
            }
            
            $.get('?action=message', {message_id:message_id}, function (response) {
                
                var html = '<div class="block">' +  
				'</div><div class="block padded">' + response + '</div>';
				$("#content").html(html);
                
                $("ul.profiles-list li").removeClass("selected");
                $("ul.messages li.messages-li").addClass("selected");
                
            });
            
        },
        
        profileAdd: function () {
			
            $.waDialog({
                html: $("#contactme-profile-add").html(),
                onOpen: function($dialog, dialog_instance) {
                    var $form = $dialog.find("form");
                    $dialog.on("click", ".js-form-submit", function(event) {
                        event.preventDefault();
                        
                        $form.submit();
                    });
                }
            });

		},
        
        profileAction: function (params) {
            
            var that = this;
            var profile_id = params[0];
			$.get('?action=profile', {id: params[0]}, function (response) {
                
				var html = '<div class="block">' +  
				'</div><div class="block padded">' + response + '</div>';
				$("#content").html(html);
                
                $("ul.profiles-list li, ul.messages li").removeClass("selected");
                $("ul.profiles-list li.item-" + profile_id).addClass("selected");
                
                checkplaceholderFields();
                
                var old_value;
                
                $("input[name=placing]").change(function() {
                    var placing_val = $(this).val();
                    if (placing_val == 'top' || placing_val == 'bottom' ){
                        $("#round_div").show();
                        $("#rotate_div").hide();
                    } else if (placing_val == 'left' || placing_val == 'right') {
                        $("#round_div").show();
                        $("#rotate_div").show();
                    } else {
                        $("#round_div").hide();
                        $("#rotate_div").hide();
                    }
                    
                    
                });
                
                $(".field_settings input[type=text]").focus(function() {
                    $(this).removeClass("focusout");
                });

                $(".field_settings input[type=text]").focusout(function() {
                    $(this).addClass("focusout");
                });
                
                
                var new_field_html = "<tr class='profile-field sortable-tr'>" + $("#fields_container table #new-field-tr").html() + "</tr>";
                $("#fields_container table #new-field-tr").closest("tbody").remove();
                
                if ($("#fields_container table tr").length > 1) {
                    $("#fields_container table tr.hidden").removeClass("hidden");
                }
                //ADD FIELD
                
                $("#add_field").click(function(){
                    if ($("#fields_container table tbody.profile-fields").length == 0) {
                        $("#fields_container table").append("<tbody class='profile-fields'></tbody>");
                    }
                    $("#fields_container table tbody:last-child").append(new_field_html);
                    if ($("#fields_container table tr").length > 1) {
                        $("#fields_container table tr.hidden").removeClass("hidden");
                    }
                    
                    $(".field_settings .delete_field").off('click').on('click', function(){
                        $(this).closest("tr").remove();
                    });
                    checkplaceholderFields();
                    $("#fields_container table tr.profile-field select[name='type[]']").off('change').on('change', checkplaceholderFields);
                    
                    $("#fields_container table tbody" ).unbind().sortable({
                        containment: "parent",
                        'axis' : 'y',
                        handle: ".handle",
                        refreshPositions: true,
                        snap: true,
                        items: " tr.sortable-tr",
                    });
                });
                
                $(".field_settings .delete_field").off('click').on('click', function(){
                    $(this).closest("tr").remove();
                });
                
                
                $("#profile-fields-save").submit(function(){
                    
                    var data = {fields:[], profile_id:0};
                    
                    $("#fields_container table tr.profile-field").each(function(i, e){
                        
                        var obj = {};
                        obj.name = $(e).find("input[name='name[]']").val();
                        obj.show = $(e).find("input[name='show[]']").is(":checked")?1:0;
                        obj.required = $(e).find("input[name='required[]']").is(":checked")?1:0;
                        obj.type = $(e).find("select[name='type[]']").val();
                        obj.placeholder = $(e).find("input[name='placeholder[]']").val();
                        obj.default = $(e).find("input[name='default[]']").is(":checked")?1:0;
                        obj.sort = i;
                        data.fields.push(obj);
                    });
                    data['profile_id'] = profile_id;
                    
                    $.post($(this).prop("action"), data, function(response) {
                        
                        if (response.status == 'ok') {
                            $("#fields-save .app-settings-form-status.ok").show();
                        } else {
                            $("#fields-save .app-settings-form-status.err").show();
                        }
                        that.profileAction([profile_id]);
                        
                    }, 'json');
                    
                    return false;
                    
                });
                
                $("#profile-save").submit(function(){
                
                    var data = $(this).serializeArray();
                    
                    $.post($(this).prop("action"), data, function(response) {
                        
                        if (response.status == 'ok') {
                            $("#profile-save .app-settings-form-status.ok").show();
                        } else {
                            $("#profile-save .app-settings-form-status.err").show();
                        }
                        that.profileAction([profile_id]);
                        
                    }, 'json');
                    return false;
                });
                
                $("#fields_container table tr.profile-field select[name='type[]']").off('change').on('change', checkplaceholderFields);
                
                $("#fields_container table tbody" ).unbind().sortable({
                    containment: "parent",
                    'axis' : 'y',
                    handle: ".handle",
                    refreshPositions: true,
                    snap: true,
                    items: " tr.sortable-tr",
                });
                
                $(".contactme-del-profile").click(function(){
                
                           
                    $.waDialog.confirm({
                        title: "<i class=\"fas fa-exclamation-triangle smaller state-error\"></i> " + that.locale['profileDelMsg'],
                        text: that.locale['profileDelTextMsg'],
                        success_button_title: that.locale['profileDelConfirmMsg'],
                        success_button_class: 'danger',
                        cancel_button_title: that.locale['profileDelCancelMsg'],
                        cancel_button_class: 'light-gray',
                        onSuccess: function(){
                            $.post('?action=profileDelete', {profile_id:profile_id}, function(response) {
                                
                                window.location = window.location.origin + window.location.pathname;
                                
                            }, 'json');
                        }
                    });

                    
                    return false;
                });
                
			});
            
            
            function checkplaceholderFields() {
                
                $("#fields_container table tr.profile-field").each(function(i, e){
                    
                    if ($(e).find("select[name='type[]']").val() == "text" || $(e).find("select[name='type[]']").val() == "textarea" || $(e).find("select[name='type[]']").val() == "email" || $(e).find("select[name='type[]']").val() == "tel") {
                        $(e).find("input[name='placeholder[]']").removeClass("hidden");
                        $(e).find("input[name='default[]']").addClass("hidden");
                    } else {
                        $(e).find("input[name='placeholder[]']").addClass("hidden");
                        if ($(e).find("select[name='type[]']").val() == "checkbox") {
                            $(e).find("input[name='default[]']").removeClass("hidden");
                        } else {
                            $(e).find("input[name='default[]']").addClass("hidden");
                        }
                    }
                    
                });
            }
		},

	}
    
})(jQuery);