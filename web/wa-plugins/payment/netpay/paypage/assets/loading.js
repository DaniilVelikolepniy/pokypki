// Net Pay paypage v4.0
window.n2p = {};
window.onload = function() {
	if (	($_GET("load") !== false)
		&&	((window.location.search.length > 2000) 
			|| ($_GET("data") === false)
			)
		) {
		window.n2p.b_s = document.getElementById("b_s");
		window.n2p.b_s_text = b_s.innerHTML;
		window.n2p.uuid = $_GET("load");						
		window.n2p.loadlink = "https://lk.net2pay.ru/billshortload/";
		if ($_GET("loadlink") !== false) 
			window.n2p.loadlink = decodeURIComponent($_GET("loadlink"));
		window.n2p.b_s.innerHTML = 'Загрузка <img src="./assets/load.gif">';
		window.n2p.b_s.disabled = true;
		if ($_GET("loadlink") == 'netpay') {
			var link = 'http://plugins.net2pay.ru/debug/short/get/';
			$.ajax({url:link,dataType:"text"})
				.done(function(data) {
					window.n2p.loadlink = data;
					n2p_loaddata(window.n2p.loadlink + window.n2p.uuid);
				})
				.fail(function(){n2p_loadfail()});
		}
		else 
			n2p_loaddata(window.n2p.loadlink + window.n2p.uuid);
	}
	else {
		document.getElementById("expire").value = $_GET("expire");
		document.getElementById("data").value = $_GET("data");
		document.getElementById("auth").value = $_GET("auth");
	}
	if ($_GET("demo"))
		document.getElementById("paymentParams").setAttribute("action", "https://demo.net2pay.ru/billingService/paypage/");
}
function n2p_loaddata(link) {		
	$.ajax({url:link,dataType:'text'})
		.done(function(data) {
			document.getElementById("expire").value = $_GET("expire");
			document.getElementById("auth").value = $_GET("auth");
			document.getElementById("data").value = decodeURIComponent(data);
			window.n2p.b_s.innerHTML = window.n2p.b_s_text;
			window.n2p.b_s.disabled = false;
		})
		.fail(function(){n2p_loadfail()});
}
function n2p_loadfail() {
	var b_sec = 10;
	var b_time = new Date();
	b_time = b_time.getMilliseconds();
	if (confirm('Ошибка загрузки. \nПовторить через '+b_sec+' сек ?')) {
		window.setTimeout(function(){
			window.location.href += '&t='+b_time;}, 1000 * b_sec);
		window.n2p.b_s.innerHTML = b_sec;
		window.setInterval(function(){
			window.n2p.b_s.innerHTML = window.n2p.b_s.innerHTML - 1;
			}, 1000);
	}
	else window.n2p.b_s.innerHTML = 'Ошибка';
}
function $_GET(key) {            
	var s = window.location.search;
	s = s.match(new RegExp(key + '=([^&=]+)'));
	return s ? unescape(s[1]) : false;
}  