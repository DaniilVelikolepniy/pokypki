$(document).ready(function () {
    $('#setbc-fast-edit').select2({
        'width': '50%',
        'margin-bottom': '5px',
        placeholder: 'Выберите правило для быстрого перехода',
        allowClear: true,
    });

    $('#setbc-fast-edit').on('select2:select', function (e) {
        var rule_link = $('#setbc-rules').find('a[rule_id="' + e.params.data.id + '"]');
        $(rule_link).trigger('click');
    });

    $('#setbc-rules').on('click', '.setbc-grouprules-a', function () {
        $('.setbc-rule-checkbox').hide();
        $('.setbc-rule-selection').attr('status', 'unvisible');
        var li = $(this).closest('li');
        var lis = $('li.setbc-group-rules, li.setbc-group-rules-null');
        var hasClass = $(li).hasClass('selected');
        $(li).find('.setbc-progressbar').hide();
        $(lis).removeClass('selected');
        $(lis).find('i.darr').toggleClass('rarr darr');
        $('div.setbc-group-rules').hide(500);
        if (!hasClass) {
            $(li).addClass('selected');
            $(li).find('i.rarr:first').toggleClass('rarr darr');
            $(li).find('div.setbc-group-rules').show(500);
        }
        return false;
    });

    $('#setbc-rules').on('click', '.setbc-cron-info', function () {
        var code = document.querySelector('#setbc-cron-info-'+$(this).attr('group-id'));
        var range = document.createRange();
        range.selectNode(code);
        window.getSelection().addRange(range);
        document.execCommand('copy');
        window.getSelection().removeAllRanges();
        return false;
    });

    $('.setbc-group-del').on('click', function () {
        var li = $(this).closest('li.setbc-group-rules');
        $.post('?plugin=setbc&action=deleteGroup', {'group_id': $(this).attr('group-id')}, function (r) {
            if (r.status == 'ok') {
                if (r.data.count == undefined) {
                    $(li).remove();
                } else {
                    $(r.data.dialog).waDialog({
                        'height': '100px',
                        'width': '730px',
                        'onClose': function () {
                            $(this).remove();
                        },
                        'onSubmit': function (d) {
                            var form = $('#setbc_form_group_delete');
                            $.post('?plugin=setbc&action=deleteGroup', form.serialize(), function (r) {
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
                }
            } else {
                $.settings.setbcSetError(r.errors);
            }
        }, 'json');
        return false;
    });

    $('.setbc-rule-a-select-all').on('click', function () {
        var status = $(this).attr('status');
        var li = $(this).closest('li');
        if (status == 'on') {
            $(li).find('input[type="checkbox"]').attr('checked', false);
            $(this).attr('status', 'off');
        } else {
            $(li).find('input[type="checkbox"]').attr('checked', true);
            $(this).attr('status', 'on');
        }
        return false;
    });

    $('.setbc-rule-selection').on('click', function () {
        var status = $(this).attr('status');
        var li = $(this).closest('li');
        if (status == 'unvisible') {
            $(li).find('.setbc-rule-checkbox').show();
            $(this).attr('status', 'visible');
        } else {
            $(li).find('.setbc-rule-checkbox').hide();
            $(this).attr('status', 'unvisible');
        }
        return false;
    });

    $('.setbc-group-selection-action').on('click', function () {
        var action = $(this).attr('action');
        var li = $(this).closest('li');
        var checks = $(li).find('input.setbc-rule-checkbox:checkbox:checked');
        if (checks.length == 0) {
            return false;
        }
        var ids = [];
        checks.each(function () {
            ids.push($(this).val());
        })
        if (action == 'delete') {
            $.post('?plugin=setbc&action=delrule', {'rule_id': ids}, function (r) {
                if (r.status != 'ok') {
                    $.settings.setbcSetError(r.errors);
                } else {
                    location.reload();
                }
            }, 'json');
        } else {
            $.post('?plugin=setbc&action=dialogMoveRule', {'rule_ids': ids, 'group_id': $(li).val()}, function (r) {
                if (r.status != 'ok') {
                    $.settings.setbcSetError(r.errors);
                } else {
                    $(r.data).waDialog({
                        'height': '100px',
                        'width': '650px',
                        'onClose': function () {
                            $(this).remove();
                        },
                        'onSubmit': function (d) {
                            var form = $('#setbc_form_rules_move');
                            $.post('?plugin=setbc&action=moveRules', form.serialize(), function (r) {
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
                    return false;
                }
            }, 'json');
        }
        return false;
    });

    $(window).resize(function () {
        $('#setbc-rules').css('height', $(window).height() - 350);
    })
    $('#setbc-rules').css('height', $(window).height() - 350);

    $('.setbc-groups-rules').sortable({
        axis: 'y',
        delay: 150,
        items: ">li.setbc-group-rules",
        update: function () {
            var sorted = $('.setbc-groups-rules').find('li.setbc-group-rules');
            var sdata = [];
            sorted.each(function () {
                sdata.push($(this).val());
            });
            $.post('?plugin=setbc&action=sortGroup', {'sorted': sdata}, function (data) {
                if (data.status == 'fail') {
                    $.settings.setbcSetError(data.errors);
                }
            });
        },
    });

    $('.setbc-ul-rules').sortable({
        axis: 'y',
        delay: 150,
        update: function () {
            var we = $(this);
            var sorted = $(this).find('li');
            var sdata = [];
            sorted.each(function () {
                sdata.push($(this).val());
            });
            $.post('?plugin=setbc&action=sortRule', {'sorted': sdata}, function (data) {
                if (data.status == 'fail') {
                    $.settings.setbcSetError(data.errors);
                }
            });
        },
    });
});