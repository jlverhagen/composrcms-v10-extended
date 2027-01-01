(function () {
    'use strict';
    var box = document.currentScript.previousElementSibling;
    if (!box || !box.classList.contains('extended-peertube') || !window.fetch) return;
    var button = box.querySelector('button'), link = box.querySelector('a');
    var status = box.querySelector('[role="status"]');
    function unavailable() {
        button.hidden = true;
        status.textContent = ' ' + box.dataset.error;
    }
    function check(activate) {
        var policy = new URL(box.dataset.policy, location.href);
        if (policy.origin !== location.origin) return unavailable();
        policy.searchParams.set('video', link.href);
        fetch(policy.href, {cache: 'no-store', credentials: 'same-origin', redirect: 'error'})
            .then(function (response) {
                if (!response.ok) throw new Error();
                return response.json();
            }).then(function (result) {
                if (!result.embed || result.embed !== link.href.replace('/videos/watch/', '/videos/embed/') + '?p2p=0') {
                    return unavailable();
                }
                if (!activate) {
                    button.hidden = false;
                    return;
                }
                var frame = document.createElement('iframe');
                frame.title = box.dataset.title;
                frame.referrerPolicy = 'no-referrer';
                frame.allowFullscreen = true;
                frame.style.cssText = 'display:block;width:100%;aspect-ratio:16/9;height:auto;border:0';
                frame.src = result.embed;
                button.replaceWith(frame);
                frame.focus();
            }).catch(unavailable);
    }
    button.addEventListener('click', function () {
        if (button.disabled) return;
        button.disabled = true;
        check(true);
    });
    check(false);
}());
