$.seoPage = {
	dialog: function(id, p) {
		var title = p.title || '';
		var content = p.content || '';
		var url = p.url || null;
		var buttons = p.buttons;
		var classes = p.classes || '';
		
		var params = {
			content: typeof content == 'object' ? content : ((title ? ('<h1>' + title + '</h1>') : '') + content),
			url: url,
			buttons: buttons
		};
		
		var dialog = $.wa.dialogCreate(id, params).addClass('seopage ' + classes);
		
		$.wa.waCenterDialog(dialog);
		
		return dialog;
	}
};