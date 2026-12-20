(function () {
    'use strict';

    var config = window.UKRBOOK_UAPM_ADS || {};
    if (!config.endpoint || !config.project) {
        return;
    }

    function requestAd(placement, onReady) {
        var url = config.endpoint + encodeURIComponent(config.project) + '?placement=' + encodeURIComponent(placement);
        fetch(url, {
            method: 'GET',
            credentials: 'omit',
            cache: 'no-store',
            headers: { 'Accept': 'application/json' }
        })
            .then(function (response) {
                if (!response.ok) {
                    return null;
                }
                return response.json();
            })
            .then(function (data) {
                if (data && data.active && typeof data.html === 'string' && data.html.trim()) {
                    onReady(data.html);
                }
            })
            .catch(function () {
                // Ads are optional: an unavailable UAPM endpoint must not affect the community.
            });
    }

    function insertFooter(html) {
        var slot = document.createElement('section');
        slot.id = 'ukrbook-uapm-ad-footer';
        slot.className = 'ukrbook-uapm-ad ukrbook-uapm-ad-footer';
        slot.setAttribute('aria-label', 'Реклама');
        slot.innerHTML = html;

        var main = document.getElementById('main-content');
        if (main && main.parentNode) {
            main.parentNode.insertBefore(slot, main.nextSibling);
        } else {
            document.body.appendChild(slot);
        }
    }

    function insertRightRail(html) {
        if (window.matchMedia && !window.matchMedia('(min-width: 1440px)').matches) {
            return;
        }

        var slot = document.createElement('aside');
        slot.id = 'ukrbook-uapm-ad-right';
        slot.className = 'ukrbook-uapm-ad ukrbook-uapm-ad-right';
        slot.setAttribute('aria-label', 'Реклама');
        slot.innerHTML = html;
        document.body.appendChild(slot);
    }

    function start() {
        requestAd('footer', insertFooter);
        if (!window.matchMedia || window.matchMedia('(min-width: 1440px)').matches) {
            requestAd('right', insertRightRail);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
