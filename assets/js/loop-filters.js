(function () {
    'use strict';

    const pending = new WeakMap();
    const rendered = new WeakMap();
    const gridSelector = '[data-kph-loop-grid]';
    const filterSelector = '[data-kph-loop-filter]';
    const resultsSelector = '.elementskey-loop-filter-results';
    const paginationSelector = ':scope > .elementskey-loop-pagination';
    const cardsSelector = ':scope > .elementskey-loop-grid';

    function getGrid(root, id) {
        const grid = root.getElementById('kph-loop-' + id);
        return grid && grid.matches(gridSelector) ? grid : null;
    }

    function gridParams(url, id) {
        const params = new URLSearchParams();
        const filterPrefix = 'kph_filter_' + id + '[';
        const pageKey = 'kph_grid_page_' + id;
        url.searchParams.forEach(function (value, key) {
            if (key === pageKey || key.startsWith(filterPrefix)) {
                params.set(key, value);
            }
        });
        params.sort();
        return params;
    }

    function setHistory(id, url) {
        const current = new URL(window.location.href);
        const previous = gridParams(current, id);
        const next = gridParams(url, id);
        if (previous.toString() === next.toString()) {
            return;
        }
        previous.forEach(function (value, key) {
            current.searchParams.delete(key);
        });
        next.forEach(function (value, key) {
            current.searchParams.set(key, value);
        });
        window.history.pushState(null, '', current.href);
    }

    function syncFilters(fresh, id) {
        const currentFocus = document.activeElement;
        const matchingFilters = Array.from(fresh.querySelectorAll(filterSelector));
        document.querySelectorAll(filterSelector).forEach(function (filter) {
            if (filter.dataset.kphLoopFilter !== id) {
                return;
            }
            const replacement = matchingFilters.find(function (item) {
                return item.dataset.kphLoopFilter === id && item.dataset.kphLoopFilterId === filter.dataset.kphLoopFilterId;
            });
            if (!replacement) {
                return;
            }

            const focused = filter.contains(currentFocus);
            const term = focused ? currentFocus.dataset.kphLoopTerm : undefined;
            filter.replaceChildren(...replacement.children);
            if (focused) {
                const nextFocus = term === undefined
                    ? filter.querySelector('select')
                    : filter.querySelector('[data-kph-loop-term="' + term + '"]');
                if (nextFocus) {
                    nextFocus.focus({ preventScroll: true });
                }
            }
        });
    }

    function initItems(results, added) {
        const handler = window.elementorFrontend && window.elementorFrontend.elementsHandler;
        if (handler && typeof handler.runReadyTrigger === 'function') {
            added.forEach(function (root) {
                root.querySelectorAll('.elementor-element').forEach(function (element) {
                    handler.runReadyTrigger(element);
                });
            });
        }
        results.dispatchEvent(new CustomEvent('elementskey:loop-updated', { bubbles: true }));
    }

    function replaceResults(results, fresh, mode) {
        const focused = results.contains(document.activeElement);
        let added;

        if (mode === 'append') {
            const cards = results.querySelector(cardsSelector);
            const freshCards = fresh.querySelector(cardsSelector);
            added = cards && freshCards ? Array.from(freshCards.children) : [];
            if (added.length) {
                cards.append(...added);
            }

            const nav = results.querySelector(paginationSelector);
            const nextNav = fresh.querySelector(paginationSelector);
            if (nav) {
                nav.replaceWith(...(nextNav ? [nextNav] : []));
            }
        } else {
            added = Array.from(fresh.children);
            results.replaceChildren(...added);
        }

        if (focused) {
            const nextFocus = mode === 'append' && added.length ? added[0].querySelector('a, button, [tabindex="0"]') : null;
            (nextFocus || results).focus({ preventScroll: true });
        }
        initItems(results, added);
    }

    const observer = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            const link = entry.target;
            const grid = link.closest(gridSelector);
            if (entry.isIntersecting && grid && !pending.has(grid)) {
                changePage(grid, link);
            }
        });
    }, { rootMargin: '200px' }) : null;

    function observePagination(grid) {
        const link = grid.querySelector('[data-kph-loop-append="infinite_scroll"]');
        if (observer && link) {
            observer.observe(link);
        }
    }

    async function loadGrid(grid, url, mode) {
        const previous = pending.get(grid);
        if (previous) {
            previous.controller.abort();
        }
        const id = grid.dataset.kphLoopGrid;
        const request = { url, controller: new AbortController() };
        const results = grid.querySelector(resultsSelector);
        const status = grid.querySelector('.elementskey-loop-filter-status');
        const infiniteLink = grid.querySelector('[data-kph-loop-append="infinite_scroll"]');
        if (observer && infiniteLink) {
            observer.unobserve(infiniteLink);
        }
        pending.set(grid, request);
        results.setAttribute('aria-busy', 'true');
        status.classList.add('screen-reader-text');
        status.textContent = '';
        let loaded = false;

        try {
            const response = await fetch(url, { credentials: 'same-origin', signal: request.controller.signal });
            if (!response.ok) {
                throw new Error('Could not fetch grid');
            }
            const fresh = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (pending.get(grid) !== request || !grid.isConnected) {
                return;
            }
            const freshGrid = getGrid(fresh, id);
            const freshResults = freshGrid && freshGrid.querySelector(resultsSelector);
            if (!freshResults) {
                throw new Error('Grid was not present in the response');
            }

            replaceResults(results, freshResults, mode);
            if (mode !== 'append') {
                syncFilters(fresh, id);
                rendered.set(grid, gridParams(url, id).toString());
            }
            if (mode === 'navigate') {
                setHistory(id, url);
            }
            status.textContent = grid.dataset.kphLoopUpdated;
            loaded = true;
        } catch (error) {
            if (pending.get(grid) === request && error.name !== 'AbortError') {
                status.classList.remove('screen-reader-text');
                status.textContent = grid.dataset.kphLoopError;
                document.querySelectorAll(filterSelector).forEach(function (filter) {
                    const select = filter.dataset.kphLoopFilter === id ? filter.querySelector('select') : null;
                    if (select) {
                        select.selectedIndex = Array.from(select.options).findIndex(option => option.defaultSelected);
                    }
                });
            }
        } finally {
            if (pending.get(grid) === request) {
                pending.delete(grid);
                results.removeAttribute('aria-busy');
                if (loaded) {
                    observePagination(grid);
                }
            }
        }
    }

    function changePage(grid, link) {
        if (pending.has(grid)) {
            return;
        }
        const url = new URL(window.location.href);
        const pageKey = 'kph_grid_page_' + grid.dataset.kphLoopGrid;
        const page = new URL(link.getAttribute('href'), url).searchParams.get(pageKey);
        if (page) {
            url.searchParams.set(pageKey, page);
            loadGrid(grid, url, link.dataset.kphLoopAppend ? 'append' : 'navigate');
        }
    }

    function changeFilter(grid, filter, term) {
        const request = pending.get(grid);
        const url = new URL(request ? request.url : window.location.href);
        const id = grid.dataset.kphLoopGrid;
        const key = 'kph_filter_' + id + '[' + filter.dataset.kphLoopTaxonomy + ']';
        let terms = [];

        if (term !== '0') {
            const match = filter.dataset.kphLoopMatch;
            if (match === 'single') {
                terms = [term];
            } else {
                terms = (url.searchParams.get(key) || '').replace(/^and:/, '').split(',').filter(Boolean);
                terms = terms.includes(term) ? terms.filter(id => id !== term) : terms.concat(term);
            }
            if (terms.length) {
                url.searchParams.set(key, (match === 'and' ? 'and:' : '') + terms.slice(0, 50).join(','));
            }
        }
        if (!terms.length) {
            url.searchParams.delete(key);
        }
        url.searchParams.delete('kph_grid_page_' + id);
        loadGrid(grid, url, 'navigate');
    }

    document.addEventListener('click', function (event) {
        const link = event.target.closest('a');
        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }
        const filter = link.closest(filterSelector);
        if (filter && link.dataset.kphLoopTerm !== undefined) {
            const grid = getGrid(document, filter.dataset.kphLoopFilter);
            if (grid) {
                event.preventDefault();
                changeFilter(grid, filter, link.dataset.kphLoopTerm);
            }
            return;
        }
        const grid = link.closest(gridSelector);
        if (grid && link.closest('.elementskey-loop-pagination')) {
            event.preventDefault();
            changePage(grid, link);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === ' ' && event.target.matches('a[role="button"][data-kph-loop-term]')) {
            event.preventDefault();
            event.target.click();
        }
    });

    document.addEventListener('change', function (event) {
        const select = event.target;
        if (!select.matches(filterSelector + ' select')) {
            return;
        }
        const filter = select.closest(filterSelector);
        const grid = getGrid(document, filter.dataset.kphLoopFilter);
        const option = select.selectedOptions[0];
        if (grid && option) {
            changeFilter(grid, filter, option.dataset.kphLoopTerm);
        } else if (option) {
            window.location.assign(option.value);
        }
    });

    window.addEventListener('popstate', function () {
        const url = new URL(window.location.href);
        document.querySelectorAll(gridSelector).forEach(function (grid) {
            if (pending.has(grid) || rendered.get(grid) !== gridParams(url, grid.dataset.kphLoopGrid).toString()) {
                loadGrid(grid, url, 'restore');
            }
        });
    });

    const initialUrl = new URL(window.location.href);
    document.querySelectorAll(gridSelector).forEach(function (grid) {
        rendered.set(grid, gridParams(initialUrl, grid.dataset.kphLoopGrid).toString());
        observePagination(grid);
    });
})();
