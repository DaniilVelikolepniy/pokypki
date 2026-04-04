var filter = {
    init: function (){
        var _this = this;

        _this.openOptions();
        _this.openCloseMobFilter();
        _this.send();
        _this.rangeOption($('.js-filters .js-filter-range'));
        _this.showMoreOptions();
        _this.smartfilterRefreshHideParams();
        _this.clearSelectedFilter();
        _this.initFilterSubcategory();
    },
    openOptions: function(){
        var _this = this;

        var title = $('.js-filter-title');

        title.on("click", function (){
            var filterItem = $(this).closest('.js-filter-item'),
                options = filterItem.find('.js-filter-options');

            if(!options.is(':visible')){
                options.slideDown();
                filterItem.removeClass('close');
            }else{
                options.slideUp();
                filterItem.addClass('close');
            }
        });
    },
    openCloseMobFilter: function(){
        var _this = this,
            filterHead = $('.js-mobile-filter-head'),
            filterBody = $('.js-mobile-filter-body');

        filterHead.on('click', function(){
            filterBody.toggle();
            if(filterHead.hasClass('filter-open')){
                filterHead.removeClass('filter-open');
            }else{
                filterHead.addClass('filter-open');
            }
        });
    },
    send: function (){
        $('.js-filters.js-ajax form input').change(function () {
            var form = $(this).closest('form');
            productList.ajaxUpdateListFormFields(form.serializeArray());
        });
        $('.js-filters.js-ajax form').submit(function () {
            var form = $(this);
            productList.ajaxUpdateListFormFields(form.serializeArray());
            return false;
        });
    },
    rangeOption: function (fields){
        fields.each(function () {
            if (!$(this).find('.js-slider-range').length) {
                $(this).append('<div class="js-slider-range"></div>');
            } else {
                return;
            }
            var min = $(this).find('.js-min');
            var max = $(this).find('.js-max');
            var min_value = parseFloat(min.attr('placeholder'));
            var max_value = parseFloat(max.attr('placeholder'));
            var step = 1;
            var slider = $(this).find('.js-slider-range');
            if (slider.data('step')) {
                step = parseFloat(slider.data('step'));
            } else {
                var diff = max_value - min_value;
                if (Math.round(min_value) != min_value || Math.round(max_value) != max_value) {
                    step = diff / 10;
                    var tmp = 0;
                    while (step < 1) {
                        step *= 10;
                        tmp += 1;
                    }
                    step = Math.pow(10, -tmp);
                    tmp = Math.round(100000 * Math.abs(Math.round(min_value) - min_value)) / 100000;
                    if (tmp && tmp < step) {
                        step = tmp;
                    }
                    tmp = Math.round(100000 * Math.abs(Math.round(max_value) - max_value)) / 100000;
                    if (tmp && tmp < step) {
                        step = tmp;
                    }
                }
            }
            slider.slider({
                range: true,
                min: parseFloat(min.attr('placeholder')),
                max: parseFloat(max.attr('placeholder')),
                step: step,
                values: [parseFloat(min.val().length ? min.val() : min.attr('placeholder')),
                         parseFloat(max.val().length ? max.val() : max.attr('placeholder'))],
                slide: function( event, ui ) {
                    var v = ui.values[0] == $(this).slider('option', 'min') ? '' : ui.values[0];
                    min.val(v);
                    v = ui.values[1] == $(this).slider('option', 'max') ? '' : ui.values[1];
                    max.val(v);
                },
                stop: function (event, ui) {
                    min.change();
                }
            });
            min.add(max).change(function () {
                var v_min =  min.val() === '' ? slider.slider('option', 'min') : parseFloat(min.val());
                var v_max = max.val() === '' ? slider.slider('option', 'max') : parseFloat(max.val());
                if (v_max >= v_min) {
                    slider.slider('option', 'values', [v_min, v_max]);
                }
            });
        });
    },
    showMoreOptions: function (){
        var btn = $('.js-filter-options-show-all');

        btn.click(function (event){
            event.preventDefault();

            var $this = $(this),
                optionsList = $this.closest(".js-filter-options"),
                optionsEls = optionsList.find('.js-filter-options-el');

            if(optionsEls.is(":hidden")){
                optionsEls.removeClass("hide");
                $this.addClass("open");
            }else{
                optionsEls.addClass("hide");
                $this.removeClass("open");
            }
        });
    },
    smartfilterRefreshHideParams: function (){
        if(typeof $.smartfiltersTheme !== 'undefined') {
            setTimeout(function (){
                var btnShowMore = $('.js-filter-options-show-all'),
                    isHideDisabledFilters = $('.js-filters').data('smartfilters-hide-option');

                if(isHideDisabledFilters){
                    btnShowMore.each(function (){
                        var thisBtn = $(this),
                            isOpenAllParams = thisBtn.hasClass('open'),
                            maxParams = parseInt(thisBtn.data('max-show-params')),
                            params = thisBtn.closest('.js-filter-item').find('label'),
                            indexVisibleParam = 0;

                        if(maxParams){
                            thisBtn.hide();
                            params.each(function (){
                                var thisParam = $(this);

                                thisParam.removeClass('js-filter-options-el').removeClass('hide');
                                var isHiddenThisParam =  thisParam.hasClass('sf-label-disabled') && thisParam.is(':hidden');

                                if(!isHiddenThisParam){
                                    indexVisibleParam++;
                                }

                                if(indexVisibleParam > maxParams){
                                    thisBtn.show();
                                    thisParam.addClass('js-filter-options-el');
                                    if(!isOpenAllParams){
                                        thisParam.addClass('hide');
                                    }
                                }
                            });
                        }
                    });
                }
                $('.js-filter-body').find('input[type="checkbox"], input[type="radio"], .js-select').trigger('refresh');

            }, 500);
        }
    },
    clearSelectedFilter: function (){
        var _this = this;

        $('body').on("click", ".js-filter-selected-remove", function (){
            var code = $(this).data('code');

            if($('.js-filters').length){
                _this.clearFilterItem(code);

                productList.ajaxUpdateListFormFields($('.js-filters form').serializeArray());
            }
        });
    },
    clearFilterItem: function (code){
        var _this = this;

        var item = $('.js-filters').find(".js-filter-item[data-code='"+code+"']");
        item.find('input[type="checkbox"], input[type="radio"]').prop( "checked", false ).trigger('refresh');
        item.find('input[type="text"]').val("");

        /* range options refresh */
        $('.js-filters .js-slider-range').remove();
        _this.rangeOption($('.js-filters .js-filter-range'));
    },
    addFilterSubcategory: function(fields){
        var _this = this,
            subcategoriesWrap = $('.js-category-subcategories'),
            isSaveFilters = subcategoriesWrap.data('save-filters'),
            saveFiltersAliases = subcategoriesWrap.data('save-filters-aliases'),
            saveFields = fields,
            subcategiesLink = subcategoriesWrap.find('.js-category-link');

        if(isSaveFilters){
            if(saveFiltersAliases){
                saveFiltersAliases = saveFiltersAliases.split(',');

                if(saveFiltersAliases.length > 0){
                    saveFields = [];
                    fields.forEach(function(field) {
                        if(saveFiltersAliases.indexOf(field.name.replace("[]", "")) >= 0){
                            saveFields.push(field);
                        }
                    });
                }
            }

            if(saveFields.length){
                var url = filter.buildUrl(saveFields);

                if(subcategiesLink.length){
                    if(url.length < 2){
                        url = "";
                    }
                    subcategiesLink.each(function(){
                        var href = $(this).attr("href");
                        href = href.split("?")[0];
                        $(this).attr("href", href + url);
                    });
                }
            }else{
                subcategiesLink.each(function(){
                    var href = $(this).attr("href");
                    href = href.split("?")[0];
                    $(this).attr("href", href);
                });
            }
        }
    },
    initFilterSubcategory: function(){
        var _this = this,
            form = $('.js-filters form');

        if(form.length){
            _this.addFilterSubcategory(form.serializeArray());
        }
    },
    buildUrl: function (fields){
        var params = [];

        for (var i = 0; i < fields.length; i++) {
            if (fields[i].value !== '') {
                params.push(fields[i].name + '=' + fields[i].value);
            }
        }
        var url = '?' + params.join('&');

        return url;
    },
};

var productList = {
    init: function (){
        var _this = this;

        _this.switchProductListView();
        _this.setCountPerPageProducts();
        _this.pagination();
        _this.paginationPageAjax();

        window.addEventListener('popstate', function(event) {
            location.reload();
        });
    },
    switchProductListView: function(){
        var _this = this,
            cookieOptions = {expires: 7, path: '/'},
            switchBtn = $('.js-switch-pr-view');

        $('body').on('click', '.js-switch-pr-view', function(){
            var $this = $(this),
                type = $this.data('view');

            if(type){
                $.cookie('CategoryProductsView', type, cookieOptions);
            }

            var form = $('.js-filters.js-ajax form');

            _this.ajaxUpdateList(window.location.search);

            switchBtn.removeClass('selected');
            $this.addClass('selected');
        });


    },
    setCountPerPageProducts: function () {
        var _this = this,
            select = $('#set-per-page');

        select.change(function () {
            var $this = $(this),
                count = $this.val(),
                cookieOptions = {expires: 7, path: '/'};

            $.cookie('products_per_page', count, cookieOptions);
            var href = window.location.href.replace(/(page=)\w+/g, 'page=1');
            window.location.href = href;
        });

    },
    pagination: function (){
        var _this = this,
            isPagingLazyload = $('.js-paging-nav[data-lazyload="1"]').length,
            isButtonElse = ($('.js-paging-load-else').length && $('.js-paging-load-else').is(":visible"));

        _this.pagingElse();
        if(isPagingLazyload && !isButtonElse){
            _this.lazyloading();
        }
    },
    paginationPageAjax: function (){
        var _this = this;

        $("body").on("click", '.js-pagination-ajax a', function (event){
            var productListWrap = $('.js-product-list-ajax .js-category-list');

            if(productListWrap.length){
                event.preventDefault();

                var href = $(this).attr("href"),
                    productListWrapTop = productListWrap.offset().top - 90;

                _this.ajaxUpdateList(href, true);

                $('html,body').animate({
                    scrollTop: productListWrapTop
                }, 500);
            }
        });
    },
    lazyloading: function (){
        var _this = this;

        if ($.fn.lazyLoad) {
            var paging = $('.js-paging-nav[data-lazyload="1"]');
            if (!paging.length) {
                return;
            }

            var current = paging.find('li.selected'),
                next = current.next(),
                win = $(window);

            win.lazyLoad('stop');
            if (next.length) {

                win.lazyLoad({
                    container: '.js-product-list-ajax .js-category-list',
                    load: function () {
                        win.lazyLoad('sleep');

                        var paging = $('.js-paging-nav[data-lazyload="1"]'),
                            current = paging.find('li.selected'),
                            next = current.next(),
                            url = next.find('a').attr('href');

                        if (!url) {
                            win.lazyLoad('stop');
                            return;
                        }

                        var product_list = $('.js-product-list-ajax .js-category-list'),
                            loading = paging.parent().find('.loading');

                        if (!loading.length) {
                            loading = $('<div class="lazyloading-paging-loader"><i class="icon32 loading"></i></div>').insertAfter('.js-product-list-ajax');
                        }

                        var buttonElse = $('.js-paging-load-else');
                        buttonElse.hide();

                        var pagingPages = $('.js-pagination');
                        pagingPages.hide();

                        loading.show();
                        $.get(url + "&_=" + (new Date().getTime()) + Math.random(), function (html) {
                            var tmp = $('<div></div>').html(html);
                            productsPreviewList.images(tmp.find('.js-preview-products'));
                            product_list.append(tmp.find('.js-product-list-ajax .js-category-list').children());

                            var tmp_paging = tmp.find('.js-paging-nav[data-lazyload="1"]');
                            paging.replaceWith(tmp_paging);
                            paging = tmp_paging;

                            var current = paging.find('li.selected'),
                                next = current.next();

                            if (!!(history.pushState && history.state !== undefined)){
                                window.history.pushState({}, '', url);
                            }

                            if (next.length) {
                                win.lazyLoad('wake');
                            } else {
                                win.lazyLoad('stop');
                            }

                            productTile.init();
                            if (typeof $.autobadgeFrontend !== 'undefined') {
                                $.autobadgeFrontend.reinit();
                            }
                            if (typeof $.pluginprotilegallery !== 'undefined') {
                                $.pluginprotilegallery.lazyload();
                            }
                            var buttonElse = paging.find('.js-paging-load-else');
                            buttonElse.hide();

                            var pagingPages = paging.find('.js-pagination');
                            pagingPages.hide();

                            loading.hide();
                            tmp.remove();
                        });
                    }
                });
            }
        }
    },
    pagingElse: function (isLazyLoad){
        var _this = this;

        $('body').on("click", ".js-paging-load-else", function(){
            var buttonElse = $(this),
                isLazyLoad = buttonElse.data("after-lazyload"),
                paginationWrap = buttonElse.closest('.js-paging-nav'),
                currentPage = paginationWrap.find('.js-pagination .selected'),
                nextPage = currentPage.next(),
                nextPageUrl = nextPage.find('a').attr("href"),
                productsList = buttonElse.closest('.js-product-list-ajax').find('.js-category-list');

            buttonElse.addClass("loading");
            if(nextPageUrl){
                $(window).lazyLoad && $(window).lazyLoad('sleep');
                $.get(nextPageUrl + "&_=" + (new Date().getTime()) + Math.random(), function(html) {
                    var tmp = $('<div></div>').html(html);
                    productsPreviewList.images(tmp.find('.js-preview-products'));
                    productsList.append(tmp.find('.js-product-list-ajax .js-category-list').children());
                    paginationWrap.html(tmp.find('.js-paging-nav').html());
                    buttonElse.removeClass("loading");

                    if(isLazyLoad){
                        _this.lazyloading();
                    }

                    if (!!(history.pushState && history.state !== undefined)){
                        window.history.pushState({}, '', nextPageUrl);
                    }

                    if (typeof $.autobadgeFrontend !== 'undefined') {
                        $.autobadgeFrontend.reinit();
                    }
                });
            }
        });
    },
    ajaxUpdateListFormFields: function(fields){
        var _this = this,
            url = filter.buildUrl(fields);

        _this.ajaxUpdateList(url, true);
        filter.addFilterSubcategory(fields);
    },
    ajaxUpdateList: function(url, $isPushState){
        var _this = this;
        var productList = $('.js-product-list-ajax');
        var loader = $('.js-product-list-ajax-loader');

        $(window).lazyLoad && $(window).lazyLoad('sleep');
        productList.html("");
        loader.show();
        var getUrl = (url.indexOf('?') < 0) ? url+'?_' : url;
        getUrl += '&_=_'+ (new Date().getTime()) + Math.random();
        $.get(getUrl, function(html) {
            var tmp = $('<div></div>').html(html);
            productList.html(tmp.find('.js-product-list-ajax').html());
            productsPreviewList.images(productList.find('.js-preview-products'));
            loader.hide();

            if (!!(history.pushState && history.state !== undefined) && $isPushState) {
                if(url == "?") url = window.location.pathname;
                window.history.pushState({}, '', url);
            }

            $(window).lazyLoad && $(window).lazyLoad('reload');

            productTile.init();

            if (typeof $.autobadgeFrontend !== 'undefined') {
                $.autobadgeFrontend.reinit();
            }
            if (typeof $.pluginprotilegallery !== 'undefined') {
                $.pluginprotilegallery.lazyload();
            }

            filter.smartfilterRefreshHideParams();
        });
    }
};

var countdown = {
    init: function (){
        $(".js-promo-countdown").each(function(){
            var $this = $(this),
                dateEnd = $this.data("end"),
                dayText = $this.data("day-text"),
                isWrap = $this.data("wrap");

            $this.countdown(dateEnd, function(event) {
                if(isWrap){
                    $this.find('.js-countdown-days').html(event.strftime('%D'));
                    $this.find('.js-countdown-hours').html(event.strftime('%H'));
                    $this.find('.js-countdown-minutes').html(event.strftime('%M'));
                    $this.find('.js-countdown-seconds').html(event.strftime('%S'));
                }else{
                    $this.text(event.strftime('%D ' + dayText + ' %H:%M:%S'));
                }
            });
        });
    }
};

var brandsCarousel = {
    brandsWrap: $('.js-brands-carousel'),
    init: function (){
        var _this = this;

        if(!_this.brandsWrap.length){
            return false;
        }

        _this.prepareBrandsCarousels();
        _this.carouselInteraction();

        $(window).one('resize',  _this.brandsCarousel);
    },
    prepareBrandsCarousels: function (){
        var _this = this,
            carousel = _this.brandsWrap.find('.owl-carousel'),
            carouselWidth = carousel.outerWidth(true),
            itemCarousel = _this.brandsWrap.find(".js-brands-mainpage-el"),
            countItems = itemCarousel.length,
            widthItem = itemCarousel.first().outerWidth(true),
            widthAllItems = widthItem * countItems,
            isButtons = widthAllItems > carouselWidth;

        if(isButtons){
            var wrapButtons = _this.brandsWrap.find(".js-brands-mainpage-direction");
            wrapButtons.append('<button data-index="prev" class="js-carousel-brands-on-initialized owl-prev disabled"></button>');
            wrapButtons.append('<button data-index="next" class="js-carousel-brands-on-initialized owl-next"></button>');
        }

        var carouselOffsetRight = carousel.offset().left + carousel.outerWidth();
        itemCarousel.slice(0,6).each(function (){
            var itemOffsetLeft = $(this).offset().left;

            if (itemOffsetLeft < carouselOffsetRight) {
                $(this).find(".owl-lazy").Lazy({
                    afterLoad: function(element) {
                        element.removeClass("owl-lazy");
                    },
                });
            }
        });
    },
    carouselInteraction: function (){
        var _this = this,
            brandsCarouselNav = $('.js-carousel-brands-on-initialized');

        brandsCarouselNav.on("click", function (){
            _this.brandsCarousel($(this).data("index"));
        });

        if(is_touch_device()){
            _this.brandsWrap.find('.owl-carousel').swipe( {
                allowPageScroll:"auto",
                threshold: 20,
                swipe:function(event, direction, distance, duration, fingerCount, fingerData) {
                    if(direction == 'left'){
                        brandsCarousel.brandsCarousel("next");
                    }
                    else if(direction == 'right') {
                        brandsCarousel.brandsCarousel("prev");
                    }
                }
            });
        }
    },
    brandsCarousel: function (goToSlide){
        var _this = this;

        if(brandsCarousel.brandsWrap.hasClass("carousel-init")){
            return false;
        }

        var carousel = brandsCarousel.brandsWrap.find('.owl-carousel'),
            nav = brandsCarousel.brandsWrap.find('.js-brands-mainpage-direction');

        carousel.owlCarousel({
            loop:false,
            margin: 0,
            nav: true,
            navContainer: nav,
            navText: ["",""],
            lazyLoad:true,
            dots: false,
            responsive: {
                0: {
                    items: 1
                },
                401: {
                    items: 2
                },
                801: {
                    items: 3
                },
                1001: {
                    items: 4
                },
                1201: {
                    items: 5
                }
            },
            onInitialize: function (event){
                brandsCarousel.brandsWrap.find(".js-carousel-brands-on-initialized").remove();
            },
            onInitialized: function (event){
                brandsCarousel.brandsWrap.addClass("carousel-init");
            },
        });

        if(goToSlide){
            if(goToSlide == "prev") {
                carousel.trigger("prev.owl.carousel");
            }else if(goToSlide == "next"){
                carousel.trigger("next.owl.carousel");
            }
        }
    },
};

var categories = {
    init: function (){
        var _this = this;

        _this.sidebar();
        _this.sidebarCategoriesImages();
    },
    sidebar: function (){
        var _this = this;

         _this.sidebarInit();

        var openBtn = $('.js-subcat-open');

        openBtn.click(function(){
            var $this = $(this), subs = $($this.parent().find('.js-subcat')[0]);

            if(!subs.is(':visible')){
                subs.slideDown();
                $this.addClass('selected');
            }else{
                subs.slideUp();
                $this.removeClass('selected');
            }
        });
    },
    sidebarInit: function (){
        var treeCats = $('.js-sidebar-cats'),
            currentCat = treeCats.find('[data-is-open]'),
            outWrap = currentCat.parents(".js-subcat");

        outWrap.removeClass('hide');
        outWrap.each(function(){
            $(this).parent().find('.js-subcat-open').first().addClass('selected');
        });
    },
    sidebarCategoriesImages: function (){
        var menu = $('.js-sidebar-cats'),
            isLazyImages = menu.data("lazy"),
            isRetinaImages = menu.data("retina");

        if(isLazyImages){
            categoriesImages.lazyImages(menu.find('.js-sidebar-cat-image'), isRetinaImages);
        }else if(isRetinaImages){
            categoriesImages.retinaImages(menu.find('.js-sidebar-cat-image'));
        }
    }
};

var categoryText = {
    readMore: function (){
        var wrapOuter = $(".js-category-text-wrap"),
            maxHeight = wrapOuter.data("max-height"),
            wrap = $(".js-category-text"),
            linkMore = $('.js-category-text-more-wrap');

        linkMore.remove();
        wrapOuter.removeClass("close");
        if (wrapOuter.length && maxHeight){
            wrapOuter.css("max-height", maxHeight + "px");
        }
        if(wrapOuter.length && wrap.length && wrapOuter.outerHeight() < wrap.outerHeight()){
            var textMore = wrapOuter.data("text-more"),
                textHide = wrapOuter.data("text-hide");

            wrapOuter.addClass("close");
            wrapOuter.after("<div class='js-category-text-more-wrap category-text-more-wrap'><span class='js-category-text-more category-text-more sd-color link-half'>"+textMore+"</span></div>");

            $('.js-category-text-more').on("click", function(){
                var $this = $(this);

                if($this.hasClass("open")){
                    $this.removeClass("open");
                    wrapOuter.addClass("close");
                    $this.text(textMore);
                    wrapOuter.animate({maxHeight: maxHeight}, 500);
                }else{
                    wrapOuter.animate({maxHeight: wrap.outerHeight() + "px"}, 500);
                    $this.addClass("open");
                    wrapOuter.removeClass("close");
                    $this.text(textHide);
                }

            });
        }else{
            wrapOuter.removeAttr("style");
        }
    }
};


var reviews = {
    reviewsWrap: $('.js-reviews-carousel'),
    init: function (){
        var _this = this;

        if(!_this.reviewsWrap.length){
            return false;
        }

        _this.prepareReviewsCarousels();
        _this.carouselInteraction();

        $(window).one('resize', reviews.reviewsCarousel);
    },
    prepareReviewsCarousels: function (){
        var _this = this,
            carousel = _this.reviewsWrap.find('.owl-carousel'),
            carouselWidth = carousel.outerWidth(),
            itemCarousel = _this.reviewsWrap.find(".js-home-reviews-item"),
            countItems = itemCarousel.length,
            widthItem = itemCarousel.first().outerWidth(true),
            widthAllItems = widthItem * countItems,
            isButtons = widthAllItems > carouselWidth + 20;


        if(isButtons){
            var wrapButtons = _this.reviewsWrap.find(".js-reviews-carousel-direction");

            wrapButtons.append('<button data-index="prev" class="js-carousel-reviews-on-initialized owl-prev disabled"></button>');
            wrapButtons.append('<button data-index="next" class="js-carousel-reviews-on-initialized owl-next"></button>');
        }

        var carouselOffsetRight = carousel.offset().left + carousel.outerWidth();
        itemCarousel.slice(0,2).each(function (){
            var itemOffsetLeft = $(this).offset().left;

            if (itemOffsetLeft < carouselOffsetRight) {
                $(this).find(".owl-lazy").Lazy({
                    afterLoad: function(element) {
                        element.removeClass("owl-lazy");
                    },
                });
            }
        });
    },
    carouselInteraction: function (){
        var _this = this,
            reviewsCarouselNav = $('.js-carousel-reviews-on-initialized');

        reviewsCarouselNav.on("click", function (){
            _this.reviewsCarousel($(this).data("index"));
        });

        if(is_touch_device()){
            _this.reviewsWrap.find('.owl-carousel').swipe( {
                allowPageScroll:"auto",
                threshold: 20,
                swipe:function(event, direction, distance, duration, fingerCount, fingerData) {
                    if(direction == 'left'){
                        reviews.reviewsCarousel("next");
                    }
                    else if(direction == 'right') {
                        reviews.reviewsCarousel("prev");
                    }
                }
            });
        }
    },
    reviewsCarousel: function (goToSlide){
        if(reviews.reviewsWrap.hasClass("carousel-init")){
            return false;
        }

        var carousel = reviews.reviewsWrap.find('.owl-carousel'),
            nav = reviews.reviewsWrap.find('.js-reviews-carousel-direction');

        carousel.owlCarousel({
            loop:false,
            margin: 20,
            nav: true,
            dots: false,
            navText: ['',''],
            navElement: "div",
            navContainer: nav,
            responsive: {
                0: {
                    items: 1
                },
                901: {
                    items: 2
                },
                1201: {
                    items: 3
                }
            },
            autoHeight: true,
            lazyLoad: true,
            onInitialize: function (event){
                reviews.reviewsWrap.find(".js-carousel-reviews-on-initialized").remove();
            },
            onInitialized: function (event){
                reviews.reviewsWrap.addClass("carousel-init");
            },
            onLoadedLazy: function(event){
                var reviews = $(event.currentTarget);
                if (reviews.length && $.Retina) {
                    reviews.find(".owl-item.active .owl-lazy").retina();
                }
            }
        });

        if(goToSlide){
            if(goToSlide == "prev") {
                carousel.trigger("prev.owl.carousel");
            }else if(goToSlide == "next"){
                carousel.trigger("next.owl.carousel");
            }
        }
    }
};


$(document).ready(function() {
    filter.init();
    productList.init();
    countdown.init();
    brandsCarousel.init();
    categories.init();
    categoryText.readMore();
    reviews.init();
});

$(function(){
    if(typeof window.seofilterOnFilterSuccessCallbacks === 'undefined'){
        window.seofilterOnFilterSuccessCallbacks = []
    }
    window.seofilterOnFilterSuccessCallbacks.push(
        function(){
            $('.js-filter-body').find('input[type="checkbox"], input[type="radio"], .js-select').trigger('refresh');
            categoryText.readMore();
        }
    )
});