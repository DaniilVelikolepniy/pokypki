(function ($) {
    $(function () {
        var checkbox = $('[name="plugin_categorywithsize[enabled]"]');
        var select = $('[name="plugin_categorywithsize[feature_id]"]');

        function refresh() {
            select.prop('disabled', !checkbox.is(':checked'));
        }

        checkbox.on('change', refresh);
        refresh();
    });
})(jQuery);