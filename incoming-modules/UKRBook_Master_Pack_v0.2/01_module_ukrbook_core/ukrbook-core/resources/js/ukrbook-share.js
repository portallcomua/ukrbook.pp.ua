(function () {
    'use strict';

    function popup(url) {
        window.open(url, 'ukrbook-share', 'width=720,height=620,noopener,noreferrer');
    }

    function copyText(text) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            return navigator.clipboard.writeText(text);
        }

        var area = document.createElement('textarea');
        area.value = text;
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.focus();
        area.select();
        document.execCommand('copy');
        document.body.removeChild(area);
        return Promise.resolve();
    }

    function fallbackMenu(url) {
        var old = document.getElementById('ukrbook-share-menu');
        if (old) old.remove();

        var overlay = document.createElement('div');
        overlay.id = 'ukrbook-share-menu';
        overlay.className = 'ukrbook-share-overlay';
        overlay.innerHTML =
            '<div class="ukrbook-share-card" role="dialog" aria-modal="true">' +
                '<div class="ukrbook-share-head">' +
                    '<strong>Поділитися дописом</strong>' +
                    '<button type="button" class="ukrbook-share-close" aria-label="Закрити">×</button>' +
                '</div>' +
                '<a target="_blank" rel="noopener noreferrer" href="https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(url) + '">Facebook</a>' +
                '<a target="_blank" rel="noopener noreferrer" href="https://t.me/share/url?url=' + encodeURIComponent(url) + '">Telegram</a>' +
                '<a target="_blank" rel="noopener noreferrer" href="https://twitter.com/intent/tweet?url=' + encodeURIComponent(url) + '">X (Twitter)</a>' +
                '<button type="button" class="ukrbook-copy-link">Копіювати посилання</button>' +
            '</div>';

        document.body.appendChild(overlay);

        function close() { overlay.remove(); }
        overlay.querySelector('.ukrbook-share-close').addEventListener('click', close);
        overlay.addEventListener('click', function (e) {
            if (e.target === overlay) close();
        });

        overlay.querySelector('.ukrbook-copy-link').addEventListener('click', function () {
            copyText(url).then(function () {
                this.textContent = 'Посилання скопійовано';
                setTimeout(close, 800);
            }.bind(this));
        });
    }

    document.addEventListener('click', function (event) {
        var link = event.target.closest('.ukrbook-share-link');
        if (!link) return;

        event.preventDefault();
        var url = link.getAttribute('data-url');
        var title = link.getAttribute('data-title') || document.title;

        if (navigator.share) {
            navigator.share({ title: title, url: url }).catch(function () {});
            return;
        }

        fallbackMenu(url);
    });
})();
