(function($) {
	$.products.seopageAction = function(data) {
		this.load('?plugin=seopage&' + data, function () {
			$("#s-sidebar li.selected").removeClass('selected');
			$("#s-seopage").addClass('selected');
		});
	};
	$.products.seopagePublishedAction = function(data) {
		this.load('?plugin=seopage&status=1&' + data, function () {
			$("#s-sidebar li.selected").removeClass('selected');
			$("#s-seopage").addClass('selected');
		});
	};
	$.products.seopageDraftsAction = function(data) {
		this.load('?plugin=seopage&status=0&' + data, function () {
			$("#s-sidebar li.selected").removeClass('selected');
			$("#s-seopage").addClass('selected');
		});
	};
	
	$.products.seopageNewAction = function() {
		this.load('?plugin=seopage&action=new', function () {
			$("#s-sidebar li.selected").removeClass('selected');
			$("#s-seopage").addClass('selected');
		});
	};
	$.products.seopageEditAction = function(data) {
		this.load('?plugin=seopage&module=page&action=edit&id=' + data, function () {
			$("#s-sidebar li.selected").removeClass('selected');
			$("#s-seopage").addClass('selected');
		});
	};
	
	$.products.seopageCollectionsAction = function(data, id) {
		if(data) {
			switch(data) {
				case 'new':
					data = '&action=' + data;
					break;
				case 'edit':
					data = '&action=edit&id=' + id;
					break;
				default:
					data = '&id=' + data;
					break;
			}
		} else
			data = '';
		
		this.load('?plugin=seopage&module=collections' + data, function () {
			$("#s-sidebar li.selected").removeClass('selected');
			$("#s-seopage").addClass('selected');
		});
	};
})(jQuery);