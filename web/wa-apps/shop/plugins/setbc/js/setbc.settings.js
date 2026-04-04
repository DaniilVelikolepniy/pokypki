$.settings = $.settings || {};

$.settings.setbcInit = function () {
    $.shop.trace('setbc plugin init called', null);
}

$.settings.setbcPreLoad = function () {
    var self = this;
    document.title = 'Управление товарами';
    $("#s-settings-content").load('?plugin=setbc&action=rulespage', function (html) {
        $.shop.trace('setbc plugin content loaded', null);
        $("#s-settings-content").on('click', 'a.js-action', function () {
            return self.click($(this));
        });
        $("#div-setbc-new-rule").on('change', '.setbc-rule-condition-property', function () {
            $.settings.setbcChangeRuleConditionProperty($(this));
        }).on('change', '.setbc-rule-action-param', function () {
            $.settings.setbcChangeRuleActionParam($(this));
        }).on('change', '.setbc-condition-features-list', function () {
            $.settings.setbcChangeFeatureCondition($(this));
        }).on('click', '.setbc-multivalue-button', function () {
            $.settings.setbcChangeMultiValues($(this));
        }).on('change', '.setbc-rule-condition-cond', function () {
            $.settings.setbcChangeCond($(this));
        }).on('change', '.setbc-action-act', function () {
            $.settings.setbcChangeAct($(this));
        }).on('click', '.units-hint', function () {
            $.settings.setbcNumberControlInfo($(this));
            return false;
        }).on('change', '.setbc-select-price-value', function () {
            $.settings.setbcChangeSelectPrice($(this));
        }).on('change', '.setbc-rule-condition-cond-date', function () {
            $.settings.setbcChangeRuleConditionDate($(this));
        }).on('change', '.setbc-act-plprice-type', function () {
            $.settings.setbcChangeRuleActionPlPrice($(this));
        }).on('change', '.setbc-condition-plprice-markup', function () {
            $.settings.setbcChangeRuleConditionPlPriceMarkup($(this));
        }).on('click', '.prm-cross', function () {
            $(this).parent().hide();
            return false;
        }).on('change', '#setbc-condition-merge', function () {
            var div = $(this).closest('div');
            $(div).find('span').hide();
            if ($(this).val() == 'AND') {
                $(div).find('span[toval="AND"]').show();
            } else {
                $(div).find('span[toval="OR"]').show();
            }
        }).on('click', '.setbc-price-operation', function () {
            $.settings.setbcChangeAddPriceOperation($(this));
            return false;
        }).on('change', '.setbc-condition-pluginfields-list', function () {
            $.settings.setbcChangePluginFieldsCondition($(this));
        }).on('change', '.setbc-image-count', function() {
            $.settings.setbcChangeConditionImage($(this));
        }).on('change', '.setbc-pricex-condition-cond', function() {
            $.settings.setbcChangeConditionPricex($(this));
        }).on('change', '.setbc-pricex-action-act', function() {
            $.settings.setbcChangeActionPricex($(this));
        });
    })
    return true;
};

$.settings.setbcNumberControlInfo = function (e) {
    var RealHint = '#setbc-real-hint';
    $(RealHint).css('top', e.position().top + 5);
    $(RealHint).css('left', e.position().left - 275);
    $(RealHint).show();
    return false;
}

$.settings.setbcSaverule = function () {
    var form = $('#setbc-edit-rule');
    var rule_id = $(form).find('#rule-id').val();
    var isave = $('#setbc-main-div').find('#create-button').find('i.disk');
    var iload = $('#setbc-main-div').find('#create-button').find('i.loading');
    var iyes = $('#setbc-main-div').find('#create-button').find('i.yes');
    $(iload).css('display', 'inline-block');
    $(isave).hide();
    $.post(form.attr('action'), form.serialize(), function (r) {
        if (r.status == 'ok') {
            if (rule_id == 'new') {
                location.reload();
            } else {
                $(iload).hide();
                $(iyes).show();
                setTimeout(function () {
                    $(iyes).hide();
                    $(isave).css('display', 'inline-block');
                }, 1500);
            }
        } else {
            $.settings.setbcSetError(r.errors);
            $(isave).css('display', 'inline-block');
            $(iload).hide();
        }
    });
    return false;
}

$.settings.setbcAddaction = function (el) {
    var count = parseInt($(el).attr("count"));
    var type = $(el).attr('mode');
    $.post('?plugin=setbc&action=addstring', {'count': count, 'type': type}, function (r) {
        if (r.status == 'ok') {
            $('#setbc-rule-' + type + 's').find('ul.setbc-ul-actions').append(r.data);
            $(el).attr('count', count + 1);
        } else {
            $.settings.setbcSetError(r.errors);
        }
    });
    return false;
};

$.settings.setbcAddcondition = function () {
    var count = parseInt($("#a_add_condition").attr("count"));
    $.post('?plugin=setbc&action=addstring', {'count': count, 'type': 'condition'}, function (r) {
        if (r.status == 'ok') {
            $('#setbc-rule-conditions').append(r.data);
            $('#a_add_condition').attr('count', count + 1);
        } else {
            $.settings.setbcSetError(r.errors);
        }
    });
    return false;
};

$.settings.setbcEditrule = function (el) {
    $('#setbc-progressbar').hide();
    $.post('?plugin=setbc&action=editrule', {
        'rule_id': $(el).attr('rule_id'),
        'group_id': $(el).data('group-id')
    }, function (r) {
        if (r.status == 'ok') {
            $('#div-setbc-new-rule').html(r.data);
            $('#setbc-div-list-rules').hide();
            $('#div-setbc-new-rule').show();
            $('#div-setbc-new-rule').find('select.setbc-condition-features-list').select2();
            var selects = $('#div-setbc-new-rule').find('select.setbc-action-features-list');
            jQuery.each(selects, function () {
                $(this).select2();
                if ($(this).css('display') == 'none') {
                    $(this).next('.select2-container').hide();
                }
            });

        } else {
            $.settings.setbcSetError(r.errors);
        }
    });
    return false;
};

$.settings.setbcEditgroup = function (el) {
    $('#setbc-progressbar').hide();
    $.post('?plugin=setbc&action=editGroup', {'group_id': $(el).attr('group-id')}, function (r) {
        if (r.status == 'ok') {
            $(r.data).waDialog({
                'height': '100px',
                'width': '730px',
                'onClose': function () {
                    $(this).remove();
                },
                'onSubmit': function (d) {
                    if (!$.trim($('#setbc_group_edit').find('input[name="name"]').val())) {
                        $('#setbc_group_edit_attention').show(500);
                        setTimeout("$('#setbc_group_edit_attention').hide()", 4000);
                        return false;
                    }
                    $.post('?plugin=setbc&action=saveGroup', $(this).serialize(), function (r) {
                        if (r.status == 'ok') {
                            location.reload();
                        } else {
                            $.settings.setbcSetError(r.errors);
                        }
                    }, 'json');
                    return false;
                },
                'esc': true,
            });
        } else {
            $.settings.setbcSetError(r.errors);
        }
    }, 'json');
    return false;
};

$.settings.setbcRunrule = function (el) {
    var div = $(el).closest('div');
    var setbc_rules_i_play = $(div).find('.setbc-rules-i-play');
    var setbc_rules_loading_img = $(div).find('.setbc-rules-loading-img');
    var setbc_run_info = $(div).find('.setbc-run-info');
    var progressbar = $(div).find('.progressbar');
    var setbc_rules_runner = $('#setbc-main-div').find('a');
    var rule_id = $(el).attr('rule_id');
    var group_id = $(el).attr('group_id');
    var is_group = rule_id == 'group' || rule_id == 'all';
    if (rule_id == 'group') {
        var progressbar_inner = $(div).find('.progressbar .progressbar-inner');

        var setbc_run_percent = $(div).find('.setbc-run-percent');
        $(div).find('.setbc-progressbar').show(200);

        $(progressbar_inner).animate({'width': 0 + '%'});
        $(setbc_rules_i_play).hide();
        $(setbc_rules_loading_img).show();
        $(setbc_run_info).text('Обработка правил...');
        $(setbc_run_info).show();
        $(setbc_rules_runner).css('pointer-events', 'none').css('color', '#888');
        $(progressbar).show();
    } else {
        var setbc_rule_result = $(div).find('.setbc-rule-result');
        $(setbc_rules_i_play).hide();
        $(setbc_rules_loading_img).show();
        $(setbc_rule_result).text('Подождите...');
        $(setbc_rule_result).show();
        $(setbc_rules_runner).css('pointer-events', 'none').css('color', '#888');
    }
    var url = '?plugin=setbc&action=handRuleRunner';
    $.post(url, {'rule_id': rule_id, 'group_id': group_id}, function (data) {
        var procId = data.processId;
        var step = setInterval(function () {
            $.wa.errorHandler = function (xhr) {
                return !((xhr.status >= 500) || (xhr.status == 0));
            };
            $.post(url, {
                processId: procId
            }, function fromstep(r) {
                if (r.ready == true) {
                    clearInterval(step);
                    if (is_group) {
                        $(setbc_run_info).text('Готово!');
                        $(progressbar_inner).animate({'width': '100%'});
                        $(setbc_rules_i_play).show();
                        $(setbc_rules_loading_img).hide();
                        $(setbc_run_percent).text('');
                        $(setbc_rules_runner).css('pointer-events', 'auto').css('color', '');
                        return false;
                    } else {
                        $(setbc_rule_result).text('Готово!').show();
                        $(setbc_rules_loading_img).hide();
                        $(setbc_rules_i_play).show();
                        $(setbc_rules_runner).css('pointer-events', 'auto').css('color', '');
                    }
                } else {
                    $(progressbar_inner).animate({'width': r.progress});
                }
            }, 'json');
        }, 1000);
    }, 'json');
    return false;
}

$.settings.setbcDelrule = function (el) {
    $.post('?plugin=setbc&action=delrule', {'rule_id': $(el).attr('rule_id')}, function (r) {
        if (r.status == 'ok') {
            location.reload();
        } else {
            $.settings.setbcSetError(r.errors);
        }
    });
}

$.settings.setbcCopyrule = function (el) {
    $('#rule-name').val('');
    $('#setbc-last-run-info').html('Информация о запуске правила отсутствует');
    $('#cron-desc').hide();
    $('#create-button').text('Создать');
    $('#rule-links').hide();
    $('#rule-id').val('new');
    return false;
}

$.settings.setbcInforule = function (el) {
    var rule_id = $(el).attr('rule_id');
    var iloading = $(el).closest('span').find('i.loading');
    var iinfo = $(el).closest('span').find('i.info');
    $(iinfo).hide();
    $(iloading).show();
    $.post('?plugin=setbc&action=inforule', {'rule_id': rule_id}, function (r) {
        if (r.status == 'ok') {
            $(r.data).waDialog({
                'height': '500px',
                'width': '450px',
                'onClose': function (f) {
                    $(this).remove();
                },
                'esc': true,
            });
        } else {
            $.settings.setbcSetError(r.errors);
        }
        $(iloading).hide();
        $(iinfo).show();
    });
}


$.settings.setbcChangeRuleConditionProperty = function (el) {
    var count = $(el).attr('count');
    var element_id = '#td-setbc-rule-condition-cond-' + count;
    if (el.val() == 'no_value') {
        $(element_id).empty();
        return;
    }
    $.post('?plugin=setbc&action=property', {'property': $(el).val(), 'count': count}, function (r) {
        if (r.status == 'ok') {
            $(element_id).html(r.data.condition);
            if (r.data.select2 != undefined) {
                $(element_id).find(r.data.select2).select2();
            }
        } else {
            $.settings.setbcSetError(r.errors);
        }
    });
    return false;
}

$.settings.setbcChangeRuleActionParam = function (el) {
    var count = $(el).closest('div.setbc-rule-string').data('count');
    var mode = $(el).closest('div.setbc-rule-string').attr('mode');
    var param = $(el).closest('div.setbc-rule-string').find('select.setbc-rule-action-param').val();
    var subparam = $(el).data('subparam');
    debugger;
    if (subparam) {
        var target = $(el).closest('div.td-setbc-rule-action-value');
    } else {
        var target = $(el).closest('div.setbc-rule-string').find('div.td-setbc-rule-action-value');
    }
    var sp_value = $(el).val();
    if (el.val() == 'no_value') {
        if (subparam) {
            $('#td-setbc-rule-action-value-' + count + ' > .setbc-control').not(el.parent()).remove();
        } else {
            $(target).empty();
        }
        return;
    }
    $.post('?plugin=setbc&action=param', {
        'param': param,
        'count': count,
        'mode': mode,
        'subparam': subparam,
        'sp_value': sp_value
    }, function (r) {
        if (r.status == 'ok') {
            if (subparam) {
                $(target).find('.setbc-control').not(el.parent()).remove();
                $(target).append(r.data.html);
            } else {
                $(target).html(r.data.html);
            }
            if (r.data.select2 != undefined) {
                var select2 = $(target).find(r.data.select2 + ':first');
                $(select2).select2();
                if ($(select2).attr('disabled')) {
                    $(select2).next('.select2-container').hide();
                }
            }
        } else {
            $.settings.setbcSetError(r.errors);
        }
    });
    return false;
}
$.settings.setbcChangeFeatureAction = function (el) {
    var count = $(el).closest('.setbc-rule-string').data('count');
    var feature_id = $(el).val();
    var mode = $(el).closest('div.setbc-rule-string').attr('mode');
    var target = $(el).closest('div.td-setbc-rule-action-value');
    if (feature_id == 'no_value') {
        $('#td-setbc-rule-action-value-' + count + ' > .setbc-control').not(el.parent()).remove();
        return false;
    }
    $.post('?plugin=setbc&action=param', {
        'param': 'fvalues',
        'feature_id': feature_id,
        'count': count,
        'mode': mode
    }, function (r) {
        if (r.status == 'ok') {
            $(target).find('.setbc-control').not(el.parent()).remove();
            $(target).append(r.data.html);
        } else {
            $.settings.setbcSetError(r.errors);
        }
    });
    return false;
}
$.settings.setbcChangeFeatureCondition = function (el) {
    var count = $(el).closest('.setbc-rule-string').attr('count');
    var feature_id = $(el).val();
    if (feature_id == 'no_value') {
        $('#td-setbc-rule-condition-cond-' + count + ' > .setbc-control').not(el.parent()).remove();
        return false;
    }
    $.post('?plugin=setbc&action=property', {
        'property': 'feature',
        'feature_id': feature_id,
        'count': count
    }, function (r) {
        if (r.status == 'ok') {
            $('#td-setbc-rule-condition-cond-' + count + ' > .setbc-control').not(el.parent()).remove();
            $('#td-setbc-rule-condition-cond-' + count).append(r.data.condition);
        } else {
            $.settings.setbcSetError(r.errors);
        }
    });
    return false;
}
$.settings.setbcChangePluginFieldsCondition = function (el) {
    var count = $(el).closest('.setbc-rule-string').attr('count');
    var property = $(el).closest('.setbc-rule-string').find('.setbc-rule-condition-property').val();
    var field = $(el).val();
    if (field == 'no_value') {
        $('#td-setbc-rule-condition-cond-' + count + ' > .setbc-control').not(el.parent()).remove();
        return false;
    }
    $.post('?plugin=setbc&action=property', {
        'property': property,
        'field': field,
        'count': count,
        'is_edit': 1
    }, function (r) {
        if (r.status == 'ok') {
            $('#td-setbc-rule-condition-cond-' + count + ' > .setbc-control').not(el.parent()).remove();
            $('#td-setbc-rule-condition-cond-' + count).append(r.data.condition);
        } else {
            $.settings.setbcSetError(r.errors);
        }
    });
}
$.settings.setbcChangePluginFieldsAction = function (el) {
    var count = $(el).closest('.setbc-rule-string').data('count');
    var field = $(el).val();
    var target = $(el).closest('div.td-setbc-rule-action-value');
    if (field == 'no_value') {
        $('#td-setbc-rule-action-value-' + count + ' > .setbc-control').not(el.parent()).remove();
        return false;
    }
    $.post('?plugin=setbc&action=param', {
        'param': 'pluginFields',
        'field': field,
        'count': count,
        'mode': 'action'
    }, function (r) {
        if (r.status == 'ok') {
            $(target).find('.setbc-control').not(el.parent()).remove();
            $(target).append(r.data.html);
        } else {
            $.settings.setbcSetError(r.errors);
        }
    });
}
$.settings.setbcChangeCond = function (el) {
    var count = $(el).closest('.setbc-rule-string').attr('count');
    var mode = $(el).closest('.setbc-rule-string').attr('mode');
    if ($(el).val() == 'EMPTY' || $(el).val() == 'NOT EMPTY' || $(el).val() == 'NOT PRESENT' || $(el).val() == 'DOUBLE') {
        $.settings.setbcClearMultivalue(mode, count);
        $('#setbc-' + mode + '-multivalue-text-' + count).attr('disabled', 'disabled');
        $('#setbc-' + mode + '-numeric-' + count).attr('disabled', 'disabled');
        $('#setbc-' + mode + '-multivalue-button-' + count).attr('disabled', 'disabled');
        $('#wahtmlcontrol_rule_conditions_' + count + '_value').val('');
        $('#wahtmlcontrol_rule_conditions_' + count + '_value').attr('disabled', 'disabled');
    } else {
        $('#setbc-' + mode + '-multivalue-text-' + count).attr('disabled', false);
        if (!$('#setbc-' + mode + '-numeric-' + count).hasClass('setbc-input-price-value')) {
            $('#setbc-' + mode + '-numeric-' + count).attr('disabled', false);
        }
        $('#setbc-' + mode + '-multivalue-button-' + count).attr('disabled', false);
        $('#wahtmlcontrol_rule_conditions_' + count + '_value').attr('disabled', false);
    }
}
$.settings.setbcChangeAct = function (el) {
    var rdiv = $(el).closest('div.setbc-ac').find('div.setbc-right-box');
    var avalues = $(el).closest('div.setbc-ac').find('div.setbc-action-values').find('input,select');
    var elval = $(el).val();
    var main_div = $(el).closest('div.setbc-ac');
    var select2 = $(main_div).find('select.setbc-action-features-list');
    if (elval == 'set') {
        $(avalues).attr('disabled', false);
        $(rdiv).show().find('input').attr('disabled', false);
    } else if (elval == 'clear' || elval == 'clearValue' || elval == 'delParam') {
        $(avalues).attr('disabled', true);
        $(el).closest('div.setbc-ac').find('div.setbc-action-values').find('input.input').val('');
        $.settings.setbcClearMultivalue($(el).closest('div.setbc-rule-string').attr('mode'), $(el).closest('div.setbc-rule-string').data('count'));
        $(rdiv).hide().find('input').attr('disabled', true);
    } else if (elval == 'setFeatureValue') {
        $(avalues).attr('disabled', true).hide();
        $(el).closest('div.setbc-ac').find('div.setbc-action-values').find('select.setbc-action-features-list').attr('disabled', false).show();
    } else {
        $(avalues).attr('disabled', false);
        $(rdiv).hide().find('input').attr('disabled', true);
    }
    if ($(el).hasClass('setbc-action-act-adv-params')) {
        $(main_div).find('div.setbc-action-values').find('select').attr('disabled', true).hide();
        $(main_div).find('div.setbc-action-values').find('input').val('').attr('disabled', true).hide();
        $(select2).prop('disabled', true);
        $(select2).next('.select2-container').hide();
        if (elval == 'setPriceValue') {
            $(main_div).find('.setbc-action-adv-params-value-price').attr('disabled', false).show();
            $(main_div).find('.setbc-action-adv-params-value-free').attr('disabled', true).hide();
        } else {
            $(main_div).find('.setbc-action-adv-params-value-price').attr('disabled', true).hide();
            if (elval == 'set') {
                $(main_div).find('.setbc-action-adv-params-value-free').attr('disabled', false).show();
            } else if (elval == 'setFeatureValue') {
                $(main_div).find('div.setbc-action-values').find('input,select').attr('disabled', true).hide();
                $(main_div).find('select.setbc-action-feature-list').attr('disabled', false).show();
                $(select2).prop('disabled', false);
                $(select2).next('.select2-container').show();
            } else {
                $(main_div).find('.setbc-action-adv-params-value-free').val('').attr('disabled', true).show();
            }
        }
    }
    if ($(el).hasClass('with-features-action')) {
        debugger;
        if (elval == 'setFeatureValue') {
            $(main_div).find('div.setbc-action-values').find('input,select').attr('disabled', true).hide();
            $(main_div).find('select.setbc-action-features-list').attr('disabled', false).show();
            $(select2).prop('disabled', false);
            $(select2).next('.select2-container').show();
        } else {
            $(select2).next('.select2-container').hide();
            $(main_div).find('div.setbc-action-values').find('input,select').attr('disabled', false).show();
            if (elval == 'clear' || elval == 'clearValue' || elval == 'delParam') {
                $(avalues).attr('disabled', true);
                $(el).closest('div.setbc-ac').find('div.setbc-action-values').find('input.input').val('');
                $.settings.setbcClearMultivalue($(el).closest('div.setbc-rule-string').attr('mode'), $(el).closest('div.setbc-rule-string').data('count'));
                $(rdiv).hide().find('input').attr('disabled', true);
            }
        }
    }
    if ($(el).hasClass('with-prices-action')) {
        if (elval == 'setPriceValue') {
            $(main_div).find('div.setbc-action-values').find('input,select').attr('disabled', true).hide();
            $(main_div).find('select.setbc-action-prices-list').attr('disabled', false).show();
        } else {
            $(main_div).find('select.setbc-action-prices-list').attr('disabled', true).hide();
/*            $(main_div).find('div.setbc-action-values').find('input').attr('disabled', false).show();
            if (elval == 'clear' || elval == 'clearValue' || elval == 'delParam') {
                $(avalues).attr('disabled', true);
                $(el).closest('div.setbc-ac').find('div.setbc-action-values').find('input.input').val('');
                $.settings.setbcClearMultivalue($(el).closest('div.setbc-rule-string').attr('mode'), $(el).closest('div.setbc-rule-string').data('count'));
                $(rdiv).hide().find('input').attr('disabled', true);
            }*/
        }
    }
    if ($(el).hasClass('setbc-action-act-plprice')) {
        $.settings.setbcChangeActPlPrice(el);
    }
}

$.settings.setbcClearMultivalue = function (mode, count) {
    $('#setbc-' + mode + '-multivalue-text-' + count).val("Не выбрано ни одного значения");
    $('#setbc-' + mode + '-multivalue-value-' + count).val('no_value');
    $('#setbc-' + mode + '-multivalue-join-' + count).val('OR');
}

$.settings.setbcChangeMultiValues = function (el) {
    var type_value = $(el).data('type');
    var mode = $(el).data('mode');
    var count = $(el).data('count');
    var value = $('#setbc-' + mode + '-multivalue-value-' + count).val();
    var join = $('#setbc-' + mode + '-multivalue-join-' + count).val();
    var act = $(el).closest('div.setbc-ac').find('select.setbc-action-act').val();
    if (type_value == 'feature') {
        var type_id = $('#wahtmlcontrol_rule_' + mode + 's_' + count + '_feature_id').val();
    } else {
        var type_id = null;
    }
    $.post('?plugin=setbc&action=listvalues', {
        'count': count,
        'type': type_value,
        'type_id': type_id,
        'value': value,
        'join': join,
        'act': act,
        'mode': mode
    }, function (dlg) {
        $(dlg).waDialog({
            'height': '600px',
            'width': '500px',
            'onClose': function (f) {
                $(this).remove();
                return false;
            },
            'onSubmit': function (f) {
                var form = f.find('form');
                $.post('?plugin=setbc&action=setmultivalue', form.serialize(), function (r) {
                    if (r.status == 'ok') {
                        if (mode == 'condition') {
                            $('#setbc-condition-multivalue-text-' + count).val(r.data['value_text']);
                            $('#setbc-condition-multivalue-value-' + count).val(r.data['value']);
                            $('#setbc-condition-multivalue-join-' + count).val(r.data['join']);
                        } else {
                            //Тут для действий
                            $('#setbc-' + mode + '-multivalue-text-' + count).val(r.data['value_text']);
                            $('#setbc-' + mode + '-multivalue-value-' + count).val(r.data['value']);
                        }
                    } else {
                        $.settings.setbcSetError(r.errors);
                    }
                });
                f.trigger('close');
                return false;
            },
            'esc': true,
        });
    });
}

$.settings.setbcChangeConditionImage = function (el) {
    var value = $(el).val();
    var target = $(el).closest('div.setbc-rule-string');
    if (value == 'COUNT') {
        $(target).find('.setbc-image-quantity').attr('disabled', false).show();
    } else {
        $(target).find('.setbc-image-quantity').attr('disabled', true).hide();
    }
}

$.settings.setbcSetError = function (errors) {
    $.post('?plugin=setbc&action=seterror', {'errors': errors}, function (error_dlg) {
        $(error_dlg).waDialog({
            'width': '450px',
            'height': '150px'
        });
    });
}

$.settings.setbcChangeSelectPrice = function (el) {
    var val = $(el).val();
    var count = $(el).closest('.setbc-rule-string').attr('count');
    var mode = $(el).closest('.setbc-rule-string').attr('mode');
    var nip = $('#setbc-' + mode + '-numeric-' + count);
    var nip = $(el).closest('div').next('.setbc-control').find('.SetbcNumber');
    if (val == 'number') {
        $(nip).attr('disabled', false);
        $(nip).show();
    } else {
        $(nip).hide();
        $(nip).val('');
        $(nip).attr('disabled', true);
    }
}

$.settings.setbcChangeRuleConditionDate = function (el) {
    var val = $(el).val();
    var count = $(el).closest('.setbc-rule-string').attr('count');
    var mode = $(el).closest('.setbc-rule-string').attr('mode');
    var el_date_id = '#setbc-condition-date-' + count;
    var el_day_id = '#setbc-condition-day-' + count;
    if (val == 'last' || val == 'before_last' || val == 'within' ||val == 'within_after') {
        var el_hide = el_date_id;
        var el_show = el_day_id;
    } else if (val == 'EMPTY' || val == 'NOT EMPTY') {
        $(el).closest('.setbc-ac').find('.setbc-date-control').attr('disabled', true).hide();
    } else {
        var el_hide = el_day_id;
        var el_show = el_date_id;
    }
    $(el_hide).hide();
    $(el_hide).attr('disabled', true);
    $(el_hide).val('');
    $(el_show).show();
    $(el_show).attr('disabled', false);
    $(el_show).val('');
}

$.settings.setbcChangeAddPriceOperation = function (el) {
    var count = $(el).closest('div.setbc-rule-string').attr('count');
    var operation_count = parseInt($(el).attr('operation-count'));
    var property = $(el).closest('div.setbc-rule-string').find('select.setbc-rule-condition-property').val();
    $.post('?plugin=setbc&action=property', {
        'count': count,
        'operation_count': operation_count,
        'property': property,
        'operation_only': true
    }, function (r) {
        if (r.status == 'ok') {
            var html = r.data.condition;
            $(el).closest('span').prev('.setbc-control').after(html);
            $(el).attr('operation-count', operation_count + 1);
        } else {
            $.settings.setbcSetError(r.errors);
        }
    });
}

$.settings.setbcChangeActPlPrice = function (el) {
    var tr = $(el).closest('.setbc-rule-action');
    if ($(el).val() == 'set') {
        $(tr).find('.setbc-act-plprice-sets').attr('disabled', false).show();
        $.settings.setbcChangeRuleActionPlPrice($(tr).find('.setbc-act-plprice-type'));
    } else {
        $(tr).find('.setbc-act-plprice-sets').attr('disabled', true).hide();
    }
}

$.settings.setbcChangeRuleActionPlPrice = function (el) {
    var tr = $(el).closest('.setbc-rule-action');
    if ($(el).val() === '') {
        $(tr).find('.setbc-act-plprice-currency').attr('disabled', false).show();
        $(tr).find('.setbc-act-plprice-source-price').attr('disabled', true).hide();
    } else {
        $(tr).find('.setbc-act-plprice-currency').attr('disabled', true).hide();
        $(tr).find('.setbc-act-plprice-source-price').attr('disabled', false).show();
    }
}

$.settings.setbcChangeRuleConditionPlPriceMarkup = function (el) {
    var tr = $(el).closest('.setbc-rule-string');
    var val = $(el).val();
    if (val == 'any') {
        $(tr).find('.setbc-condition-plprice-currency').attr('disabled', true).hide();
        $(tr).find('.setbc-condition-plprice-source-price').attr('disabled', true).hide();
    } else if (val == '+' || val == '%') {
        $(tr).find('.setbc-condition-plprice-currency').attr('disabled', true).hide();
        $(tr).find('.setbc-condition-plprice-source-price').attr('disabled', false).show();
    } else {
        $(tr).find('.setbc-condition-plprice-source-price').attr('disabled', true).hide();
        $(tr).find('.setbc-condition-plprice-currency').attr('disabled', false).show();
    }
}

$.settings.setbcChangeConditionPricex = function (el) {
    let valInput = $(el).closest('.setbc-rule-string').find('input.setbc-pricex-condition-value');
    if ($(el).val() === 'empty') $(valInput).hide().val(0);
    else $(valInput).show();
}

$.settings.setbcChangeActionPricex = function (el) {
    let valDiv = $(el).closest('.setbc-ac').find('span.setbc-pricex-action-set');
    if ($(el).val() === 'del') {
        $(valDiv).hide();
        $(valDiv).find('input').val(0);
    }
    else $(valDiv).show();
}

$.settings.setbcDelstr = function (el) {
    $(el).closest(".setbc-rule-string").remove();
    return false;
}

$.settings.setbcCancelrule = function () {
    $('#div-setbc-new-rule').hide();
    $('#setbc-div-list-rules').show();
    return false;
};

$.settings.setbcBlur = function () {
    $('#s-settings-content').off('click', 'a.js-action');
}
