(function () {
    var popups = Array.prototype.slice.call(document.querySelectorAll('[data-pb-popup]'));

    if (popups.length === 0) {
        return;
    }

    function openPopup(popup) {
        popup.hidden = false;
        popup.classList.add('pb-popup--open');

        var closeButton = popup.querySelector('.pb-popup__close');

        if (closeButton && typeof closeButton.focus === 'function') {
            closeButton.focus();
        }
    }

    function closePopup(popup) {
        popup.hidden = true;
        popup.classList.remove('pb-popup--open');
    }

    popups.forEach(function (popup) {
        if (popup.dataset.pbPopupInitialized === '1') {
            return;
        }

        popup.dataset.pbPopupInitialized = '1';

        var trigger = popup.dataset.trigger || 'page_load';
        var value = popup.dataset.triggerValue || '';
        var opened = false;

        function openOnce() {
            if (opened) {
                return;
            }

            opened = true;
            openPopup(popup);
        }

        if (trigger === 'page_load') {
            window.setTimeout(openOnce, 80);
        } else if (trigger === 'delay') {
            var delay = parseInt(value, 10);
            window.setTimeout(openOnce, Number.isFinite(delay) ? Math.max(0, delay) : 1000);
        } else if (trigger === 'scroll') {
            var percent = parseInt(value, 10);
            var target = Number.isFinite(percent) ? Math.max(0, Math.min(100, percent)) : 50;

            var onScroll = function () {
                var max = document.documentElement.scrollHeight - window.innerHeight;
                var current = max <= 0 ? 100 : (window.scrollY / max) * 100;

                if (current >= target) {
                    window.removeEventListener('scroll', onScroll);
                    openOnce();
                }
            };

            window.addEventListener('scroll', onScroll, { passive: true });
        } else if (trigger === 'exit_intent') {
            var onMouseOut = function (event) {
                if (event.clientY <= 0) {
                    document.removeEventListener('mouseout', onMouseOut);
                    openOnce();
                }
            };

            document.addEventListener('mouseout', onMouseOut);
        } else if (trigger === 'click') {
            if (value) {
                var targets = [];

                try {
                    targets = Array.prototype.slice.call(document.querySelectorAll(value));
                } catch (error) {
                    targets = [];
                }

                targets.forEach(function (target) {
                    target.addEventListener('click', function (event) {
                        event.preventDefault();
                        openOnce();
                    });
                });
            }
        }

        popup.querySelectorAll('[data-pb-popup-close]').forEach(function (closer) {
            closer.addEventListener('click', function (event) {
                event.preventDefault();
                closePopup(popup);
            });
        });

        popup.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closePopup(popup);
            }
        });
    });
})();
