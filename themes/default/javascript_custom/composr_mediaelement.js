// Load the unmodified vendor files once, outside the Tempcode/minification pipeline.
(function () {
    'use strict';
    var assets;

    function load(url, stylesheet) {
        return new Promise(function (resolve, reject) {
            var tag = document.createElement(stylesheet ? 'link' : 'script');
            tag.onload = resolve;
            tag.onerror = reject;
            if (stylesheet) {
                tag.rel = 'stylesheet';
                tag.href = url;
            } else {
                tag.src = url;
            }
            document.head.appendChild(tag);
        });
    }

    function prepare(base) {
        if (!assets) {
            var script = load(base + 'mediaelement.js');
            if (/^es(-|$)/i.test(document.documentElement.lang)) {
                script = script.then(function () {
                    return load(base + 'es.js').then(function () {
                        window.mejs.i18n.language('es');
                    }, function () {}); // Keep the default labels if the locale is missing.
                });
            }
            assets = Promise.all([script, load(base + 'mediaelementplayer.css')]);
        }
        return assets;
    }

    function bindEvents(node, track) {
        if (track) node.addEventListener('play', track);
        if (!document.getElementById('next_slide')) return;

        var advancing = false;
        node.loop = false;
        node.addEventListener('playing', function () {
            if (typeof window.stop_slideshow_timer === 'function') window.stop_slideshow_timer();
        });
        node.addEventListener('ended', function () {
            if (!advancing && typeof window.player_stopped === 'function') {
                advancing = true;
                window.player_stopped();
            }
        });

        // Request autoplay once. A denied request must leave controls and the timer usable.
        node.preload = 'auto';
        var attempt = node.play();
        if (attempt && attempt.catch) attempt.catch(function () {});
    }

    window.composrMediaPlayer = function (node, base, track) {
        if (!node || node.getAttribute('data-composr-player')) return;
        node.setAttribute('data-composr-player', '1');
        if (!window.Promise) {
            bindEvents(node, track);
            return;
        }
        prepare(base).then(function () {
            if (!document.documentElement.contains(node) || !node.paused || node.currentTime) return;
            var container = node.parentNode;
            var original = node.cloneNode(true);
            try {
                new window.MediaElementPlayer(node, {
                    renderers: ['html5'],
                    iconSprite: base + 'mejs-controls.svg',
                    audioWidth: '100%',
                    stretching: 'responsive',
                    enableKeyboard: true
                });
            } catch (error) {
                // The wrapper belongs to this instance only.
                while (container.firstChild) container.removeChild(container.firstChild);
                container.appendChild(original);
                node = original;
            }
        }, function () {
            // Missing script or stylesheet. Leave the native controls in place.
        }).then(function () {
            bindEvents(node, track);
        });
    };
}());
