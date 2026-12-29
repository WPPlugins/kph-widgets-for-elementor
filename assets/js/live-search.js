(function () {
    'use strict';

    const initialized = new WeakSet();

    function init(root) {
        if (initialized.has(root)) {
            return;
        }
        const form = root.querySelector('.elementskey-search-form');
        const input = root.querySelector('.elementskey-search-field');
        const panel = root.querySelector('.elementskey-search-suggestions');
        const list = panel && panel.querySelector('[role="listbox"]');
        const feedback = panel && panel.querySelector('.elementskey-search-feedback');
        const status = root.querySelector('.elementskey-search-status');
        if (!form || !input || !list || !feedback || !status) {
            return;
        }

        initialized.add(root);
        let timer;
        let controller;
        let options = [];
        let active = -1;

        function close() {
            window.clearTimeout(timer);
            timer = null;
            if (controller) {
                controller.abort();
                controller = null;
            }
            options = [];
            active = -1;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            panel.hidden = true;
            list.hidden = true;
            feedback.hidden = true;
            list.replaceChildren();
            status.textContent = '';
        }

        function showFeedback(message) {
            panel.hidden = false;
            feedback.textContent = message;
            feedback.hidden = false;
            status.textContent = message;
        }

        async function fetchResults(term) {
            const request = new AbortController();
            controller = request;
            const url = new URL(form.action, window.location.href);
            url.searchParams.set('s', term);
            url.searchParams.set('kph_live_search', '1');
            url.searchParams.set('kph_search_limit', root.dataset.kphLiveSearch);

            try {
                const response = await fetch(url, {
                    credentials: 'same-origin',
                    signal: request.signal,
                    headers: { Accept: 'application/json' },
                });
                const body = await response.json();
                if (controller !== request) {
                    return;
                }
                if (!response.ok || !body.success || !Array.isArray(body.data)) {
                    throw new Error('Invalid search response');
                }

                body.data.forEach(function (result) {
                    if (!result || typeof result.url !== 'string' || !/^https?:\/\//i.test(result.url) || typeof result.title !== 'string') {
                        return;
                    }
                    const row = document.createElement('li');
                    row.setAttribute('role', 'presentation');
                    const link = document.createElement('a');
                    link.id = list.id + '-option-' + options.length;
                    link.href = result.url;
                    link.tabIndex = -1;
                    link.textContent = result.title;
                    link.setAttribute('role', 'option');
                    link.setAttribute('aria-selected', 'false');
                    options.push(link);
                    row.appendChild(link);
                    list.appendChild(row);
                });

                if (options.length) {
                    list.hidden = false;
                    panel.hidden = false;
                    input.setAttribute('aria-expanded', 'true');
                    status.textContent = root.dataset.kphSearchReady;
                } else {
                    showFeedback(root.dataset.kphSearchEmpty);
                }
            } catch (error) {
                if (controller === request && error.name !== 'AbortError') {
                    showFeedback(root.dataset.kphSearchError);
                }
            } finally {
                if (controller === request) {
                    controller = null;
                }
            }
        }

        function schedule(event) {
            close();
            if (event.isComposing) {
                return;
            }
            const term = input.value.trim();
            const length = Array.from(term).length;
            if (length >= 2 && length <= 100) {
                timer = window.setTimeout(function () {
                    timer = null;
                    fetchResults(term);
                }, 250);
            }
        }

        input.addEventListener('input', schedule);
        input.addEventListener('compositionend', schedule);
        input.addEventListener('keydown', function (event) {
            if (event.isComposing) {
                return;
            }
            if (event.key === 'Escape' && (!panel.hidden || timer || controller)) {
                event.preventDefault();
                event.stopPropagation();
                close();
            } else if (event.key === 'Enter' && active !== -1) {
                event.preventDefault();
                window.location.assign(options[active].href);
            } else if (options.length && (event.key === 'ArrowDown' || event.key === 'ArrowUp')) {
                event.preventDefault();
                if (active !== -1) {
                    options[active].setAttribute('aria-selected', 'false');
                }
                active = event.key === 'ArrowDown'
                    ? (active + 1) % options.length
                    : (active <= 0 ? options.length - 1 : active - 1);
                options[active].setAttribute('aria-selected', 'true');
                input.setAttribute('aria-activedescendant', options[active].id);
                options[active].scrollIntoView({ block: 'nearest' });
            }
        });

        list.addEventListener('mousedown', function (event) {
            if (event.target.closest('a[role="option"]')) {
                event.preventDefault();
            }
        });
        root.addEventListener('focusout', function (event) {
            if (!root.contains(event.relatedTarget)) {
                close();
            }
        });
        form.addEventListener('submit', close);
    }

    function initWidgets(scope) {
        scope.querySelectorAll('[data-kph-live-search]').forEach(init);
    }

    initWidgets(document);
    document.addEventListener('elementskey:loop-updated', function (event) {
        initWidgets(event.target);
    });
    if (window.jQuery) {
        window.jQuery(window).on('elementor/frontend/init', function () {
            if (window.elementorFrontend && window.elementorFrontend.hooks) {
                window.elementorFrontend.hooks.addAction('frontend/element_ready/elementskey_search.default', function (scope) {
                    initWidgets(scope[0]);
                });
            }
        });
    }
})();
