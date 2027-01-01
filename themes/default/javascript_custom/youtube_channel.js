// @package youtube_channel_integration_block
(function () {
    'use strict';
    document.addEventListener('click', function (event) {
        var button = event.target.closest && event.target.closest('.youtube_channel_video button[data-youtube-load]');
        if (!button || !event.isTrusted) return;
        var id = button.getAttribute('data-video');
        if (!id || id.length !== 11 || !/^[a-zA-Z0-9_-]+$/.test(id)) return;
        var title = button.getAttribute('data-title');
        var media;
        if (button.getAttribute('data-youtube-load') === 'player') {
            media = document.createElement('iframe');
            media.title = title;
            media.width = button.getAttribute('data-width');
            media.height = button.getAttribute('data-height');
            media.setAttribute('allowfullscreen', '');
            media.referrerPolicy = 'strict-origin-when-cross-origin';
            media.style.border = '0';
            media.src = 'https://www.youtube-nocookie.com/embed/' + id;
        } else {
            var names = ['default','mqdefault','hqdefault','1','2','3','sddefault','maxresdefault'];
            var thumb = names[parseInt(button.getAttribute('data-thumb'), 10)] || 'default';
            media = document.createElement('img');
            media.alt = title;
            media.referrerPolicy = 'no-referrer';
            media.src = 'https://i.ytimg.com/vi/' + id + '/' + thumb + '.jpg';
        }
        media.style.maxWidth = '100%';
        media.tabIndex = 0;
        button.parentNode.replaceChild(media, button);
        media.focus();
    });
}());
