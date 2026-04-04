(function (w) {
    "use strict";
    w.KmNYbaloons = function (sound, keys, urls, bounce_random) {
        var file = sound + "js/ny.mp4" + "?nc=" + (new Date().getTime()),
            play = !!sound;

        var getrand = function (max, int) {
            int = !!int;
            var rand = Math.random()*(max-1);
            if (int) {
                rand = Math.floor(rand);
            }
            return rand;
        };

        var d = function (rate) {
            if (!sound || !play) {
                return;
            }
            var audioElement = document.createElement('audio');
            audioElement.setAttribute('src', file);
            $("body").append(audioElement);
            rate = rate / 10;
            audioElement.playbackRate = rate < 0.5 ? 0.5 : (rate > 3 ? 3 : rate);
            audioElement.volume = getrand(2);
            audioElement.play();
            audioElement.addEventListener('ended', function() {
                this.parentNode.removeChild(this);
            });
        };

        $(document)
            .on('mouseenter swiperight bounce.kmnybaloons', '.b-ball_bounce',function () {
                b(this);
                m(this);
            })
            .on('mouseenter swipeleft bounce.kmnybaloons', '.b-ball_bounce .b-ball__right', function (i) {
                i.stopPropagation();
                b(this);
                m(this);
            });

        $.fn.random = function() {
            return this.eq(getrand(this.length, true));
        };

        if (bounce_random) {
            setInterval(function () {
                $("#kmnybaloons .b-ball_bounce").random().trigger('bounce.kmnybaloons');
            }, 20000 + getrand(10000, true));
        }

        if (sound) {
            $('[data-kmnybaloons-action="mute"]').on('click', function (e) {
                e.preventDefault();
                $(this).find('.b-ball__i').html(play ? '&#128263;' : '&#128264;');
                play = !play;
            });
        }

        $(document).on('click', '.b-ball_bounce', function (e) {
            e.preventDefault();
            if ($(this).data('kmnybaloons-action')) {
                return;
            }
            var rand = getrand(urls.length, true);
            if (urls.length && urls[rand] !== undefined) {
                w.location = urls[rand];
            }
        });

        var g = 36;
        if (keys) {
            $(document).on('keyup', function (j) {
                var i = $(j.target);
                if (!i.is("input")) {
                    d(getrand(3))
                }
            });
        }

        function b(n) {
            if (n.className.indexOf("b-ball__right") > -1) {
                n = n.parentNode
            }
            var i = /b-ball_n(\d+)/.exec(n.className);
            var j = /b-head-decor__inner_n(\d+)/.exec(n.parentNode.className);
            if (i && j) {
                i = parseInt(i[1], 10) - 1;
                j = parseInt(j[1], 10) - 1;
                d((i + j * 9) % g)
            }
        }

        function m(j) {
            var i = $(j);
            if (j.className.indexOf(" bounce") > -1) {
                return
            }
            i.addClass("bounce");

            function n() {
                i.removeClass("bounce").addClass("bounce1");

                function o() {
                    i.removeClass("bounce1").addClass("bounce2");

                    function p() {
                        i.removeClass("bounce2").addClass("bounce3");

                        function q() {
                            i.removeClass("bounce3")
                        }

                        setTimeout(q, 300)
                    }

                    setTimeout(p, 300)
                }

                setTimeout(o, 300)
            }

            setTimeout(n, 300)
        }
    };
}(window));