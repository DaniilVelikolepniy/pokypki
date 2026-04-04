// Net Pay paypage v6
window.n2p = {};
window.onload = function () {
    if ((n2p_get("auth") === false)
        || (n2p_get("expire") === false)
        || ((n2p_get("data") === false) && (n2p_get("load") === false))
    ) {
        $('.failed').show();
        $('.success').hide();
        if (window.location.search != '') {
            $.ajax({
                url: window.location.protocol + '//plugins.net2pay.ru/pperror/',
                method: 'POST',
                data: {'href': window.location.href}
            })
        }
    } else if ((n2p_get("load") !== false)
        && ((window.location.search.length > 2000)
            || (n2p_get("data") === false)
        )
    ) {
        window.n2p.b_s = document.getElementById("b_s");
        window.n2p.b_s_text = window.n2p.b_s.innerHTML;
        window.n2p.uuid = n2p_get("load");
        window.n2p.loadlink = window.location.protocol + "//lk.net2pay.ru/billshortload/";
        if (n2p_get("loadlink") !== false)
            window.n2p.loadlink = decodeURIComponent(n2p_get("loadlink"));
        window.n2p.b_s.innerHTML = 'Загрузка <img src="./assets/load.gif">';
        window.n2p.b_s.disabled = true;
        if (n2p_get("loadlink") == 'netpay')
        {
            var link = window.location.protocol + '//plugins.net2pay.ru/debug/short/get/';
            $.ajax({url: link, dataType: "text"})
                .done(function (data) {
                    window.n2p.loadlink = data.replace(
                        new RegExp('^https?:'),
                        window.location.protocol
                    );
                    n2p_loaddata(window.n2p.loadlink + window.n2p.uuid);
                })
                .fail(function () {
                    n2p_loadfail()
                });
        } else
            n2p_loaddata(window.n2p.loadlink + window.n2p.uuid);
    } else {
        document.getElementById("expire").value = unescape(n2p_get("expire"));
        document.getElementById("data").value = n2p_get("data");
        document.getElementById("auth").value = n2p_get("auth");
    }
    if (n2p_get("demo"))
        document.getElementById("paymentParams").setAttribute("action", "https://demo.net2pay.ru/billingService/paypage/");
}

function n2p_loaddata(link) {
    $.ajax({url: link, dataType: 'text'})
        .done(function (data) {
            document.getElementById("expire").value = unescape(n2p_get("expire"));
            document.getElementById("auth").value = n2p_get("auth");
            document.getElementById("data").value = decodeURIComponent(data);
            window.n2p.b_s.innerHTML = window.n2p.b_s_text;
            window.n2p.b_s.disabled = false;
        })
        .fail(function () {
            n2p_loadfail()
        });
}

function n2p_loadfail() {
    var b_sec = 5;
    var b_time = new Date();
    b_time = b_time.getMilliseconds();
    if (confirm('Ошибка загрузки. \nПовторить загрузку через ' + b_sec + ' сек ?')) {
        window.setTimeout(function () {
            window.location.href += '&t=' + b_time;
        }, 1000 * b_sec);
        window.n2p.b_s.innerHTML = b_sec;
        window.setInterval(function () {
            window.n2p.b_s.innerHTML = window.n2p.b_s.innerHTML - 1;
        }, 1000);
    } else {
        window.n2p.b_s.innerHTML = 'Ошибка';
        $('.failed P').html('Ошибка загрузки параметров!');
        $('.failed').show();
        $('.success').hide();
    }
}

function n2p_get(key) {
    var s = window.location.search;
    s = s.match(new RegExp(key + '=([^&=]+)'));
    return s ? unescape(s[1]) : false;
}  