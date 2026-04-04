jQuery(document).ready(function ($) {
    $.tinycompress = {
        init: function () {
            $(":submit", '#tinycompress-form').click(function () {
                var btn = $(this);
                if (!btn.next("i").length) {
                    btn.after("<i class='icon16 loading'></i>");
                    $.post("?plugin=tinycompress&module=settings&action=save", btn.closest("form").serializeArray(), function (response) {
                        if (response.status == 'ok') {
                            location.reload();
                        } else {
                            btn.next("i").removeClass("loading").addClass("cross");
                        }
                    });
                }
                return false;
            });

            $(document).on('click', '#s-compress-button', function () {
                var dialog = $('#s-compress-images-dialog');
                var pull = [];
                var pullScan = [];
                var stopScanning = false;
                var stopCompressing = false;
                var protectCompress = $("#protect-compressed-images");
                $("#tinycompress-form .errormsg").text('');
                dialog.waDialog({
                    onLoad: function () {
                        var scanProgressbar = $('#s-scanning-progressbar');

                        if (scanProgressbar.hasClass("finished") || $("#s-compress-progressbar").hasClass("finished")) {
                            return false;
                        }

                        $("#s-scanning-report").html('').hide();
                        $("#s-compress-report").hide();
                        scanProgressbar.show();
                        scanProgressbar.find('.progressbar .progressbar-inner').css('width', '0%');
                        scanProgressbar.find('.progressbar-description').text('0.000%');
                        scanProgressbar.find('.progressbar').show();

                        var processScanId;
                        var url = "?plugin=tinycompress&action=countThumbs";

                        var cleanup = function () {
                            $.post(url, {processId: processScanId, cleanup: 1}, function (r) {
                                scanProgressbar.addClass("finished").hide();
                                $("#s-compress-images-dialog .is-scanning").hide();
                                if (r && r.thumbs_count) {
                                    $("#s-scanning-report").find(".s-image-thumbs").text(r.thumbs_count);
                                }
                                if (r.report) {
                                    $("#s-scanning-report").append(r.report).show();
                                    $("#s-compress-images-dialog form :submit").prop("disabled", false);
                                }
                                $("#s-scanning-report").find(".temp-loader").remove();
                            }, 'json');
                        };

                        var step = function (delay) {
                            delay = delay || 2000;
                            if (stopScanning)
                                return false;
                            var timer_id_scan = setTimeout(function () {
                                $.post(url, {processId: processScanId}, function (r) {
                                    if (!r) {
                                        step(3000);
                                    } else if (r && r.ready) {
                                        scanProgressbar.find('.progressbar .progressbar-inner').css({
                                            width: '100%'
                                        });
                                        scanProgressbar.find('.progressbar-description').text('100%');
                                        cleanup();
                                    } else if (r && r.error) {
                                        scanProgressbar.find('.errormsg').text(r.error);
                                    } else {
                                        if (r && r.thumbs_count) {
                                            $("#s-scanning-report").find(".s-image-thumbs").text(r.thumbs_count);
                                        }
                                        if (r && r.progress) {
                                            var progress = parseFloat(r.progress.replace(/,/, '.'));
                                            scanProgressbar.find('.progressbar .progressbar-inner').animate({
                                                'width': progress + '%'
                                            });
                                            scanProgressbar.find('.progressbar-description').text(r.progress);
                                        }
                                        if (r && r.warning) {
                                            scanProgressbar.find('.progressbar-description').append('<i class="icon16 exclamation"></i><p>' + r.warning + '</p>');
                                        }
                                        step();
                                    }
                                }, 'json').error(function () {
                                    step(3000);
                                });
                            }, delay);
                            pullScan.push(timer_id_scan);
                        };

                        $.post(url, {protect: +protectCompress.is(":checked"), all: 1}, function (r) {
                            if (r && r.processId) {
                                processScanId = r.processId;
                                step(1000);   // invoke Runner
                                step();         // invoke Messenger
                                $("#s-scanning-report").show().append($_("Number of product images") + ': <span class="tinycompress-digit">' + r.original_total_count + '</span><br><br>' + $_("Number of image thumbs (need to compress)") + ': <span class="tinycompress-digit s-image-thumbs">' + r.thumbs_count + '</span><i class="icon16 loading temp-loader"></i>');
                                $('<a href="javascript:void(0)" title="' + $_('Skip scanning') + '">' + $_('Skip scanning') + '</a>').click(function () {
                                    scanProgressbar.hide();
                                    stopScanning = true;
                                    var timer_id_scan = pullScan.pop();
                                    while (timer_id_scan) {
                                        clearTimeout(timer_id_scan);
                                        timer_id_scan = pullScan.pop();
                                    }
                                    $("#s-compress-images-dialog form :submit").prop("disabled", false);
                                    $("#s-scanning-report").find(".temp-loader").remove();
                                }).appendTo($("#s-compress-images-dialog .is-scanning"));
                            } else if (r && r.error) {
                                scanProgressbar.find('.errormsg').text(r.error);
                            } else {
                                scanProgressbar.find('.errormsg').text($_('Server error'));
                            }
                        }, 'json').error(function () {
                            scanProgressbar.find('.errormsg').text($_('Server error'));
                        });
                    },
                    onSubmit: function (d) {
                        d.find('.dialog-buttons').hide();

                        var form = $("#s-compress-progressbar");

                        if (form.hasClass("finished")) {
                            return false;
                        }

                        var showError = function (error) {
                            form.find('.errormsg').show().find("span").text(error);
                        };

                        protectCompress.prop('disabled', true);
                        $("#s-compress-images-dialog form :submit").prop("disabled", true);

                        $('#s-scanning-progressbar').hide();

                        $('#s-compress-progressbar').show();
                        form.find('.progressbar .progressbar-inner').css('width', '0%');
                        form.find('.progressbar-description').text('0.000%');
                        form.find('.progressbar').show();
                        $("#s-compress-report").hide();

                        var url = $(this).attr('action');
                        var processId;

                        var cleanup = function () {
                            $.post(url, {processId: processId, cleanup: 1}, function (r) {
                                form.addClass("finished").hide();
                                if (r.report) {
                                    $("#s-compress-report").append(r.report).show();
                                    $("#s-compress-images-dialog .dialog-buttons").hide();
                                    $("#s-compress-report").find('.close').click(function () {
                                        dialog.trigger('close');
                                    });
                                }
                            }, 'json');
                        };

                        var step = function (delay) {
                            delay = delay || 2000;
                            if (stopCompressing)
                                return false;
                            var timer_id = setTimeout(function () {
                                $.post(url, {processId: processId, all: 1}, function (r) {
                                    if (!r) {
                                        step(3000);
                                    } else {
                                        if (r && r.error_message) {
                                            showError(r.error_message);
                                            return false;
                                        }
                                        if (r && r.results) {
                                            if (!$("#s-compress-report tr.offset-" + r.offset).length) {
                                                $("#s-compress-report").show().find("table tbody").append(r.results);
                                            }
                                        }
                                        if (r && r.ready) {
                                            form.find('.progressbar .progressbar-inner').css({
                                                width: '100%'
                                            });
                                            form.find('.progressbar-description').text('100%');
                                            cleanup();
                                        } else if (r && r.error) {
                                            showError(r.error);
                                        } else {
                                            if (r && r.progress) {
                                                var progress = parseFloat(r.progress.replace(/,/, '.'));
                                                form.find('.progressbar .progressbar-inner').animate({
                                                    'width': progress + '%'
                                                });
                                                form.find('.progressbar-description').text(r.progress);
                                            }
                                            if (r && r.warning) {
                                                form.find('.progressbar-description').append('<i class="icon16 exclamation"></i><p>' + r.warning + '</p>');
                                            }
                                            step();
                                        }
                                    }
                                }, 'json').error(function () {
                                    step(3000);
                                });
                            }, delay);
                            pull.push(timer_id);
                        };
                        $.post(url, {protect: +protectCompress.is(":checked"), logging: +$("#tinycompress-logging").is(":checked"), all: 1}, function (r) {
                            if (r && r.processId) {
                                if (r && r.error_message) {
                                    showError(r.error_message);
                                    return false;
                                }
                                processId = r.processId;
                                step(1000);   // invoke Runner
                                step();         // invoke Messenger
                            } else if (r && r.error) {
                                showError(r.error);
                            } else {
                                showError($_('Server error'));
                            }
                        }, 'json').error(function () {
                            showError($_('Server error'));
                        });

                        return false;
                    },
                    onClose: function () {
                        var timer_id_scan = pullScan.pop();
                        while (timer_id_scan) {
                            clearTimeout(timer_id_scan);
                            timer_id_scan = pullScan.pop();
                        }

                        var timer_id = pull.pop();
                        while (timer_id) {
                            clearTimeout(timer_id);
                            timer_id = pull.pop();
                        }
                        $("#s-compress-images-dialog .is-scanning").find("a").remove();
                        protectCompress.prop("disabled", false);
                        $('#s-compress-progressbar').hide();

                        $("#s-compress-images-dialog").find('.dialog-buttons').show();
                        $("#s-compress-progressbar .errormsg").hide();
                        stopScanning = true;
                        stopCompressing = true;
                    }
                });
                return false;
            });

            this.connect();
        },
        product_images: {
            init: function () {
                // Активация / деактивация режима оптимизации
                $("#s-enable-tinycompress-mode").click(function () {
                    var that = $(this);
                    if (!that.hasClass("inited")) {
                        var productId = $.product.getId();
                        $("#s-product-image-list li").each(function () {
                            var optimized = $.tinycompress.product_images.images[productId] !== undefined && $.tinycompress.product_images.images[productId][$(this).data("image-id")] !== undefined;
                            $(".s-image", $(this)).prepend("<div class=\"tinycompress-holder" + (optimized ? " optimized" : "") + "\"><input type=\"checkbox\" class=\"checker\"><a href=\"javascript:void(0)\">" + (optimized ? "<i class=\"icon16 yes\"></i> " + $_('Re-optimize') : $_("Optimize")) + "</a>");
                        });
                        that.addClass("inited");
                    }
                    if (that.hasClass("disabled")) {
                        that.attr("title", $_("Disable optimization mode")).addClass("enabled").removeClass("disabled").find("span").text($_("Disable optimization mode"));
                        $("#s-product-image-list .tinycompress-holder").show();
                        $("#s-tinycompress-optimize-block .optimise-mode").show();
                    } else {
                        that.attr("title", $_("Enable optimization mode")).addClass("disabled").removeClass("enabled").find("span").text($_("Enable optimization mode"));
                        $("#s-product-image-list .tinycompress-holder").hide();
                        $("#s-product-image-list li").removeClass("selected").find(":checkbox").prop("checked", false);
                        $("#s-tinycompress-optimize-block .indicator").text("");
                        $("#s-tinycompress-optimize-block .optimise-mode").hide();
                    }
                });
                // Индикатор
                $(document).on("change", ".tinycompress-holder input.checker", function () {
                    $(this).closest("li").toggleClass("selected");
                    var count = $(".tinycompress-holder input:checked").length;
                    $("#s-tinycompress-optimize-block .indicator").text(count !== 0 ? count : "");
                });
                // Оптимизация изображения
                $(document).on("click", ".tinycompress-holder a", function () {
                    var that = $(this);
                    if (that.parent().hasClass("optimized") && !confirm($_("Image has been optimized. Do you really want to optimize it one more time?"))) {
                        return false;
                    }
                    $.tinycompress.imageCompressDialog({image_ids: [that.closest("li").data("image-id")], protect: 0});
                });
                // Оптимизация выбранных изображений
                $("#s-tinycompress-optimize-images").click(function () {
                    if (!$(".tinycompress-holder input:checked").length) {
                        alert($_("Select at least one image"));
                        return false;
                    }
                    var imageIds = [];
                    $(".tinycompress-holder input:checked").each(function () {
                        imageIds.push($(this).closest("li").data("image-id"));
                    });
                    $.tinycompress.imageCompressDialog({image_ids: imageIds});
                });
            },
            // Массив обработанных изображений
            images: {}
        },
        connect: function () {
            var field = $("#tinycompress-form .status-value");
            $.post("?plugin=tinycompress&action=handler", function (response) {
                if (response.status == 'ok') {
                    if (response.data.status) {
                        field.html("<i class='icon16 yes'></i> " + response.data.message);
                    } else {
                        field.html("<i class='icon16 cross'></i> " + response.data.message);
                    }
                } else if (response.errors) {
                    field.html("<i class='icon16 cross'></i> " + response.errors);
                }
            });
        },
        catalogCompressAction: function () {
            var products = $.product_list.getSelectedProducts(true);
            if (!products.count) {
                return false;
            }
            this.imageCompressDialog({serialized: products.serialized});
        },
        imageCompressDialog: function (data) {
            var showDialog = function () {
                var pull = [];
                var pullScan = [];
                var stopScanning = false;
                var stopCompressing = false;
                $('#s-tinycompress-catalog').waDialog({
                    disableButtonsOnSubmit: true,
                    onLoad: function () {
                        $("#s-tinycompress-catalog form :submit").prop("disabled", true);

                        var scanProgressbar = $('#s-scanning-progressbar');
                        scanProgressbar.show();
                        scanProgressbar.find('.progressbar .progressbar-inner').css('width', '0%');
                        scanProgressbar.find('.progressbar-description').text('0.000%');
                        scanProgressbar.find('.progressbar').show();

                        var scanReportBlock = $("#s-scanning-report");

                        var processScanId;
                        var url = "?plugin=tinycompress&action=countThumbs";
                        var cleanup = function () {
                            $.post(url, {processId: processScanId, cleanup: 1}, function (r) {
                                scanProgressbar.hide();
                                if (r && r.thumbs_count) {
                                    scanReportBlock.find(".s-image-thumbs").text(r.thumbs_count);
                                }
                                if (r.report) {
                                    scanReportBlock.append(r.report).show();
                                    $("#s-tinycompress-catalog form :submit").prop("disabled", false);
                                }
                                scanReportBlock.find(".temp-loader").remove();
                            }, 'json');
                        };

                        var step = function (delay) {
                            delay = delay || 2000;
                            if (stopScanning)
                                return false;
                            var timer_id_scan = setTimeout(function () {
                                $.post(url, {processId: processScanId}, function (r) {
                                    if (!r) {
                                        step(3000);
                                    } else if (r && r.ready) {
                                        scanProgressbar.find('.progressbar .progressbar-inner').css({
                                            width: '100%'
                                        });
                                        scanProgressbar.find('.progressbar-description').text('100%');
                                        cleanup();
                                    } else if (r && r.error) {
                                        scanProgressbar.find('.errormsg').text(r.error);
                                    } else {
                                        if (r && r.thumbs_count) {
                                            scanReportBlock.find(".s-image-thumbs").text(r.thumbs_count);
                                        }
                                        if (r && r.progress) {
                                            var progress = parseFloat(r.progress.replace(/,/, '.'));
                                            scanProgressbar.find('.progressbar .progressbar-inner').animate({
                                                'width': progress + '%'
                                            });
                                            scanProgressbar.find('.progressbar-description').text(r.progress);
                                        }
                                        if (r && r.warning) {
                                            scanProgressbar.find('.progressbar-description').append('<i class="icon16 exclamation"></i><p>' + r.warning + '</p>');
                                        }
                                        step();
                                    }
                                }, 'json').error(function () {
                                    step(3000);
                                });
                            }, delay);
                            pullScan.push(timer_id_scan);
                        };

                        $.post(url, data, function (r) {
                            if (r && r.processId) {
                                processScanId = r.processId;
                                step(1000);   // invoke Runner
                                step();         // invoke Messenger
                                scanReportBlock.show().append($_("Number of image thumbs (need to compress)") + ': <span class="tinycompress-digit s-image-thumbs">' + r.thumbs_count + '</span><i class="icon16 loading temp-loader"></i>');
                                $('<a href="javascript:void(0)" title="' + $_('Skip scanning') + '">' + $_('Skip scanning') + '</a>').click(function () {
                                    scanProgressbar.hide();
                                    stopScanning = true;
                                    var timer_id_scan = pullScan.pop();
                                    while (timer_id_scan) {
                                        clearTimeout(timer_id_scan);
                                        timer_id_scan = pullScan.pop();
                                    }
                                    $("#s-tinycompress-catalog form :submit").prop("disabled", false);
                                    scanReportBlock.find(".temp-loader").remove();
                                }).appendTo($("#s-tinycompress-catalog .is-scanning"));
                            } else if (r && r.error) {
                                scanProgressbar.find('.errormsg').text(r.error);
                            } else {
                                scanProgressbar.find('.errormsg').text($_('Server error'));
                            }
                        }, 'json').error(function () {
                            scanProgressbar.find('.errormsg').text($_('Server error'));
                        });
                    },
                    onSubmit: function (d) {
                        d.find('.dialog-buttons').hide();

                        var form = $("#s-compress-progressbar");

                        var showError = function (error) {
                            form.find('.errormsg').show().find("span").text(error);
                        };

                        $("#s-tinycompress-catalog form :submit").prop("disabled", true);

                        $('#s-scanning-progressbar').hide();

                        $('#s-compress-progressbar').show();
                        form.find('.progressbar .progressbar-inner').css('width', '0%');
                        form.find('.progressbar-description').text('0.000%');
                        form.find('.progressbar').show();
                        $("#s-compress-report").hide();

                        var url = $(this).attr('action');
                        var processId;

                        var cleanup = function () {
                            $.post(url, {processId: processId, cleanup: 1}, function (r) {
                                form.addClass("finished").hide();
                                if (r.report) {
                                    $("#s-compress-report").append(r.report).show();
                                    $("#s-tinycompress-catalog .dialog-buttons").hide();
                                    $("#s-compress-report").find('.close').click(function () {
                                        d.trigger('close');
                                    });
                                }
                            }, 'json');
                        };

                        var step = function (delay) {
                            delay = delay || 2000;
                            if (stopCompressing)
                                return false;
                            var timer_id = setTimeout(function () {
                                $.post(url, {processId: processId}, function (r) {
                                    if (!r) {
                                        step(3000);
                                    } else {
                                        if (r && r.error_message) {
                                            showError(r.error_message);
                                            return false;
                                        }
                                        if (r && r.results) {
                                            if (!$("#s-compress-report tr.offset-" + r.offset).length) {
                                                $("#s-compress-report").show().find("table tbody").append(r.results);
                                            }
                                        }
                                        if (r && r.ready) {
                                            form.find('.progressbar .progressbar-inner').css({
                                                width: '100%'
                                            });
                                            form.find('.progressbar-description').text('100%');
                                            cleanup();
                                        } else if (r && r.error) {
                                            showError(r.error);
                                        } else {
                                            if (r && r.progress) {
                                                var progress = parseFloat(r.progress.replace(/,/, '.'));
                                                form.find('.progressbar .progressbar-inner').animate({
                                                    'width': progress + '%'
                                                });
                                                form.find('.progressbar-description').text(r.progress);
                                            }
                                            if (r && r.warning) {
                                                form.find('.progressbar-description').append('<i class="icon16 exclamation"></i><p>' + r.warning + '</p>');
                                            }
                                            step();
                                        }
                                    }
                                }, 'json').error(function () {
                                    step(3000);
                                });
                            }, delay);
                            pull.push(timer_id);
                        };
                        $.post(url, data, function (r) {
                            if (r && r.processId) {
                                if (r && r.error_message) {
                                    showError(r.error_message);
                                    return false;
                                }
                                processId = r.processId;
                                step(1000);   // invoke Runner
                                step();         // invoke Messenger
                            } else if (r && r.error) {
                                showError(r.error);
                            } else {
                                showError($_('Server error'));
                            }
                        }, 'json').error(function () {
                            showError($_('Server error'));
                        });

                        return false;
                    },
                    onClose: function () {
                        var timer_id_scan = pullScan.pop();
                        while (timer_id_scan) {
                            clearTimeout(timer_id_scan);
                            timer_id_scan = pullScan.pop();
                        }

                        var timer_id = pull.pop();
                        while (timer_id) {
                            clearTimeout(timer_id);
                            timer_id = pull.pop();
                        }
                        stopScanning = true;
                        stopCompressing = true;
                    }
                });

                return false;
            };
            var d = $('#s-tinycompress-catalog');
            if (d.length) {
                d.parent().remove();
            }

            var p = $('<div></div>').appendTo('body');
            p.load('?plugin=tinycompress&module=dialog&action=catalog', showDialog);
            return false;
        }
    };
});