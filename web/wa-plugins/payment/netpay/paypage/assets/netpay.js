// Net Pay paypage v6.1
$.ajax({url:window.location.protocol+'//net2pay.ru/paypage/loading6.js', dataType:'script',cache:true})
	.success(function(){
		var netpayScript = document.createElement('script');
		netpayScript.setAttribute('src', window.location.protocol+'//net2pay.ru/paypage/loading6.js');
		netpayScript.setAttribute('type', 'text/javascript');
		document.getElementsByTagName('head')[0].appendChild(netpayScript);
		setTimeout("window.onload()", 500);
	})
	.fail(function() {
		var netpayScript = document.createElement('script');
		netpayScript.setAttribute('src', './assets/loading6.js');
		netpayScript.setAttribute('type', 'text/javascript');
		document.getElementsByTagName('head')[0].appendChild(netpayScript);
		setTimeout("window.onload()", 500);
	  });

