<?php
class shopExportcustomersPlugin extends shopPlugin

{
    public function backendCustomersListEvent($params)

    {
        $hash = $params['hash'];
        if ($this->getSettings('mode') == 1) {
            $html = <<<HTML
    <script>
    $("#s-exportcustomers-exporttocsv").click(function() {
        $('#s-exportcustomers-exporttocsv').hide();
        $('.s-exportcustomers-buttons').show();
    });
    $(".s-exportcustomers-buttons").click(function(e) {
        $('#s-exportcustomers-loading').show();
        $('.s-exportcustomers-buttons').hide();
        var csrf = $('[name=_csrf]').attr("value");
        var hash = '{$hash}';
        var url = '?plugin=exportcustomers&action=direct';
        var enc = ($(this).attr('id') == "s-exportcustomers-win1251") ? "win1251" : "utf8";
  
        var posting = $.post(url, {_csrf: csrf, hash: hash, enc: enc});
        posting.done(function (response) {
            $('#s-exportcustomers-loading').hide();
            e.preventDefault(); 
            window.location.href = '?plugin=exportcustomers&action=get';
            $('#s-exportcustomers-exporttocsv').show();
        });
    });
        </script>
        <input type="button" id="s-exportcustomers-exporttocsv" value="Экспорт в CSV">
        <input type="button" class="s-exportcustomers-buttons" id="s-exportcustomers-utf8" value="UTF-8" style="display: none;">
        <input type="button" class="s-exportcustomers-buttons" id="s-exportcustomers-win1251" value="WIN-1251" style="display: none;">
        <span id="s-exportcustomers-percent" style="display: none;">0% </span><i class="icon16 loading" id="s-exportcustomers-loading" style="display: none;"></i>
HTML;
        }
        else {
            $html = <<<HTML
    <script>
    $("#s-exportcustomers-exporttocsv").click(function() {
        $('#s-exportcustomers-exporttocsv').hide();
        $('.s-exportcustomers-buttons').show();
    });
    $(".s-exportcustomers-buttons").click(function(e) {
        var csrf = $('[name=_csrf]').attr("value");
        var hash = '{$hash}';
        var url = '?plugin=exportcustomers&action=export';
        var enc = ($(this).attr('id') == "s-exportcustomers-win1251") ? "win1251" : "utf8";
        var posting = $.post(url, {_csrf: csrf, hash: hash, enc: enc});
            posting.done(function (response) {
                processId = response['processId'];
                $('#s-exportcustomers-loading').show();
                $('.s-exportcustomers-buttons').hide();
            });
            var timerId = setInterval(function () {
                var posting = $.post(url, {
                    _csrf: csrf,
                    processId: processId
                });
                posting.done(function (data) {
                    var ready;
                    if (typeof data == 'object') {
                        ready = data['ready'];
                    } else {
                        ready = data.indexOf('"ready":true');
                    }
                    if (ready) {
                        clearInterval(timerId);
                        $('#s-exportcustomers-loading').hide();
                        e.preventDefault(); 
                        window.location.href = '?plugin=exportcustomers&action=get';
                        $('#s-exportcustomers-exporttocsv').show();
                    }
                });
            }, 3500);
    });
    </script>
    <input type="button" id="s-exportcustomers-exporttocsv" value="Экспорт в CSV">
    <input type="button" class="s-exportcustomers-buttons" id="s-exportcustomers-utf8" value="UTF-8" style="display: none;">
    <input type="button" class="s-exportcustomers-buttons" id="s-exportcustomers-win1251" value="WIN-1251" style="display: none;">
    <i class="icon16 loading" id="s-exportcustomers-loading" style="display: none;"></i>
HTML;
        }
        return array(
            'top_li' => $html,
        );
    }
}