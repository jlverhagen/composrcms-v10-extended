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
            assets = Promise.all([script, load(base + 'mediaelementplayer.css', true)]);
        }
        return assets;
    }

    function bindSlideshow(node) {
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
        if (!node.paused || node.currentTime || node.ended) return;
        var attempt = node.play();
        if (attempt && attempt.catch) attempt.catch(function () {});
    }

    window.composrMediaPlayer = function (node, base, track) {
        if (!node || node.getAttribute('data-composr-player')) return;
        node.setAttribute('data-composr-player', '1');
        if (track) node.addEventListener('play', track);
        var source = node.querySelector('source');
        if (source && source.type && !node.canPlayType(source.type)) {
            // Preserve access to older formats the native renderer cannot decode.
            var link = node.querySelector('a');
            if (link) node.parentNode.appendChild(link);
            return;
        }
        if (!window.Promise) {
            bindSlideshow(node);
            return;
        }
        prepare(base).then(function () {
            if (!document.documentElement.contains(node) || !node.paused || node.currentTime) return;
            var container = node.parentNode;
            var original = node.cloneNode(true);
            var video = node.tagName === 'VIDEO';
            if (video && node.width && node.height) {
                container.style.aspectRatio = node.width + ' / ' + node.height;
            }
            try {
                var player = new window.MediaElementPlayer(node, {
                    renderers: ['html5'],
                    iconSprite: base + 'mejs-controls.svg',
                    audioWidth: '100%',
                    audioHeight: 40,
                    videoWidth: '100%',
                    videoHeight: '100%',
                    stretching: 'none',
                    enableKeyboard: true
                });
                if (video) {
                    node.style.width = '100%';
                    node.style.height = '100%';
                    // The vendor restores pixel dimensions on exit, including the
                    // fullscreen size in some browsers. Return to the bounded wrapper.
                    container.addEventListener('exitedfullscreen', function () {
                        player.setPlayerSize('100%', '100%');
                        node.style.width = '100%';
                        node.style.height = '100%';
                        player.setControlsSize();
                    }, true);
                }
            } catch (error) {
                container.style.aspectRatio = '';
                // The wrapper belongs to this instance only.
                while (container.firstChild) container.removeChild(container.firstChild);
                container.appendChild(original);
                node = original;
                if (track) node.addEventListener('play', track);
            }
        }, function () {
            // Missing script or stylesheet. Leave the native controls in place.
        }).then(function () {
            bindSlideshow(node);
        });
    };
}());
