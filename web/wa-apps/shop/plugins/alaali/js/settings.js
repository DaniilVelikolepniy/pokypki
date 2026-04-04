$.settings = $.settings || {};

$.settings.alaalifeatures=function(){
    $.shop.trace('alaali plugin features page init called', null);
};

$.settings.alaalifeaturesPreLoad = function () {
    var self = this;
    $("#s-settings-content").html('Загрузка...<i class="icon16 loading"><i>');
    $("#s-settings-content").load('?plugin=alaali&action=features', function(html){
        $.shop.trace('alaali plugin featues page content loaded', null);
        $("#s-settings-content").on('click', 'a.js-action', function () {
            return self.click($(this));
        });

    });
    return true;
};

$.settings.alaaliservices=function(){
    $.shop.trace('alaali plugin services page init called', null);
};

$.settings.alaaliservicesPreLoad = function () {
    var self = this;
    $("#s-settings-content").html('Загрузка...<i class="icon16 loading"><i>');
    $("#s-settings-content").load('?plugin=alaali&action=services', function(html){
        $.shop.trace('alaali plugin services page content loaded', null);
        $("#s-settings-content").on('click', 'a.js-action', function () {
            return self.click($(this));
        });

    });
    return true;
};