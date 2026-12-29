(function () {
    'use strict';

    const scope = 'elementskey:popup:' + (window.elementskeyPopupSettings?.site || 1) + ':';

    function readStorage(storage, key) {
        try {
            return window[storage].getItem(key);
        } catch (error) {
            return null;
        }
    }

    function writeStorage(storage, key, value) {
        try {
            window[storage].setItem(key, value);
        } catch (error) {
            return;
        }
    }

    function trafficSource(previousSource) {
        const params = new URLSearchParams(window.location.search);
        const medium = (params.get('utm_medium') || '').toLowerCase();
        if (params.has('gclid') || params.has('msclkid') || ['cpc', 'ppc', 'cpm', 'paid', 'paidsearch', 'paid_search', 'paid_social'].includes(medium)) {
            return 'paid';
        }
        if (['social', 'social-media', 'social_media', 'sm'].includes(medium)) {
            return 'social';
        }
        if (medium === 'organic') {
            return 'organic';
        }

        if (!document.referrer) {
            return previousSource || 'direct';
        }
        const referrer = new URL(document.referrer);
        if (referrer.origin === window.location.origin) {
            return previousSource || 'direct';
        }
        if (/(^|\.)(google\.(com|[a-z]{2}|(?:co|com)\.[a-z]{2})|bing\.com|duckduckgo\.com|search\.yahoo\.com|search\.brave\.com|baidu\.com|yandex\.(com|ru))$/i.test(referrer.hostname)) {
            return 'organic';
        }
        if (/(^|\.)(facebook\.com|instagram\.com|linkedin\.com|reddit\.com|tiktok\.com|twitter\.com|x\.com|t\.co|pinterest\.com|youtube\.com|youtu\.be|threads\.net)$/i.test(referrer.hostname)) {
            return 'social';
        }
        return 'referral';
    }

    function getVisit() {
        const key = scope + 'visit';
        let previous;
        try {
            previous = JSON.parse(readStorage('sessionStorage', key));
        } catch (error) {
            previous = null;
        }
        const now = Date.now();
        if (!previous || now - previous.time >= 30 * 60 * 1000) {
            previous = { id: String(now), source: '', views: 0 };
        }
        const visit = {
            id: previous.id,
            source: trafficSource(previous.source),
            views: Math.min((Number(previous.views) || 0) + 1, 1000),
            time: now
        };
        writeStorage('sessionStorage', key, JSON.stringify(visit));
        return visit;
    }

    const visit = getVisit();
    const dialogs = Array.from(document.querySelectorAll('dialog.elementskey-popup'));
    if (!dialogs.length || typeof dialogs[0].showModal !== 'function') {
        return;
    }

    const opened = new Set();
    const impressions = new Map();
    const triggers = new WeakMap();
    const scrollPopups = [];
    const exitPopups = [];

    function today() {
        const date = new Date();
        return [date.getFullYear(), date.getMonth() + 1, date.getDate()].join('-');
    }

    function popupKey(dialog, rule) {
        return scope + dialog.id + ':' + rule;
    }

    function matchesFrequency(dialog, frequency) {
        if (frequency === 'once_per_visit') {
            return !(impressions.get(dialog)?.visit === visit.id || readStorage('sessionStorage', popupKey(dialog, 'visit')) === visit.id);
        }
        if (frequency === 'once_per_day') {
            const day = today();
            return !(impressions.get(dialog)?.day === day || readStorage('localStorage', popupKey(dialog, 'day')) === day);
        }
        return true;
    }

    function matchesRules(dialog, frequency, pageViews, source) {
        return matchesFrequency(dialog, frequency) && visit.views >= (Number(pageViews) || 1) && (!source || source === visit.source);
    }

    function eligible(dialog, mode) {
        if (mode === 'click') {
            return true;
        }
        const frequency = dialog.dataset.frequency;
        if (mode === 'auto' && (opened.has(dialog) || (!frequency && dialog.dataset.once === 'yes' && readStorage('sessionStorage', dialog.id) === 'seen'))) {
            return false;
        }
        return matchesRules(dialog, frequency, dialog.dataset.pageViews, dialog.dataset.visitorSource);
    }

    function openPopup(dialog, trigger, mode = 'auto') {
        if (document.querySelector('dialog[open]') || !eligible(dialog, mode)) {
            return false;
        }
        if (trigger) {
            triggers.set(dialog, trigger);
        }
        dialog.showModal();
        document.documentElement.classList.add('elementskey-popup-open');
        opened.add(dialog);
        const day = today();
        impressions.set(dialog, { visit: visit.id, day: day });
        writeStorage('sessionStorage', popupKey(dialog, 'visit'), visit.id);
        writeStorage('localStorage', popupKey(dialog, 'day'), day);
        if (!dialog.dataset.frequency && dialog.dataset.once === 'yes') {
            writeStorage('sessionStorage', dialog.id, 'seen');
        }
        return true;
    }

    dialogs.forEach(function (dialog) {
        const closeButton = dialog.querySelector('.elementskey-popup-close');
        closeButton.addEventListener('click', function () {
            dialog.close();
        });
        dialog.addEventListener('close', function () {
            const trigger = triggers.get(dialog);
            if (!dialog.open) {
                triggers.delete(dialog);
            }
            if (!document.querySelector('dialog.elementskey-popup[open]')) {
                document.documentElement.classList.remove('elementskey-popup-open');
            }
            if (trigger?.isConnected && !trigger.closest('dialog:not([open])') && !document.querySelector('dialog[open]')) {
                trigger.focus({ preventScroll: true });
            }
        });

        if (dialog.dataset.overlayClose === 'yes') {
            let startedOutside = false;
            dialog.addEventListener('pointerdown', function (event) {
                startedOutside = event.target === dialog;
            });
            dialog.addEventListener('click', function (event) {
                if (startedOutside && event.target === dialog) {
                    dialog.close();
                }
                startedOutside = false;
            });
        }

        if (!eligible(dialog, 'auto')) {
            return;
        }
        if (dialog.dataset.trigger === 'delay') {
            window.setTimeout(function () {
                openPopup(dialog);
            }, Number(dialog.dataset.delay) * 1000);
        } else if (dialog.dataset.trigger === 'scroll') {
            scrollPopups.push(dialog);
        } else if (dialog.dataset.trigger === 'exit') {
            exitPopups.push(dialog);
        }
    });

    document.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) {
            return;
        }

        const link = event.target.closest('a[href^="#kph-popup-"]');
        if (!link) {
            return;
        }
        const dialog = document.getElementById(link.getAttribute('href').slice(1));
        if (dialogs.includes(dialog)) {
            event.preventDefault();
            openPopup(dialog, link, 'click');
        }
    }, true);

    document.addEventListener('elementskey:form-submitted', function (event) {
        const form = event.target;
        const action = event.detail?.popup;
        if (!action || !(form instanceof HTMLFormElement) || !form.matches('.elementskey-form')) {
            return;
        }
        const current = form.closest('dialog.elementskey-popup[open]');
        const trigger = current ? triggers.get(current) : form.querySelector('.elementskey-form-submit');
        if (action.close && current) {
            current.close();
        }

        const target = action.open && document.getElementById('kph-popup-' + action.open);
        const threshold = action.rule === 'page_view_threshold' ? action.threshold : 1;
        const source = action.rule === 'visitor_source' ? action.source : '';
        if (dialogs.includes(target) && matchesRules(target, action.rule, threshold, source)) {
            openPopup(target, trigger, 'form');
        }
    });

    function checkScroll() {
        const page = document.scrollingElement;
        const scrollable = page.scrollHeight - page.clientHeight;
        if (scrollable <= 0) {
            return;
        }

        const depth = (page.scrollTop / scrollable) * 100;
        scrollPopups.some(function (dialog) {
            return depth >= Number(dialog.dataset.scroll) && openPopup(dialog);
        });
    }

    if (scrollPopups.length) {
        window.addEventListener('scroll', checkScroll, { passive: true });
        checkScroll();
    }

    if (exitPopups.length && window.matchMedia('(any-hover: hover) and (any-pointer: fine)').matches) {
        document.documentElement.addEventListener('mouseleave', function (event) {
            if (event.clientY <= 0 && !event.relatedTarget) {
                exitPopups.some(function (dialog) {
                    return openPopup(dialog);
                });
            }
        });
    }
})();
