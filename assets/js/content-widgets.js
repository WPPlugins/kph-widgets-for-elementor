(function () {
    'use strict';

    /* ---------- Portfolio filter ---------- */
    function initPortfolioFilter(widget) {
        if (!widget || widget.dataset.elementskeyPortfolioInit === 'yes') {
            return;
        }

        var grid = widget.querySelector('.elementskey-portfolio-grid');
        if (!grid) {
            return;
        }

        var cards = grid.querySelectorAll('.elementskey-portfolio-card');
        var buttons = widget.querySelectorAll('.elementskey-portfolio-filter-btn');

        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var filter = this.getAttribute('data-filter');

                buttons.forEach(function (b) {
                    b.classList.remove('is-active');
                });
                this.classList.add('is-active');

                cards.forEach(function (card) {
                    var terms = (card.getAttribute('data-terms') || '').split(' ');
                    var show = (filter === '*') || terms.indexOf(filter) !== -1;
                    card.style.display = show ? '' : 'none';
                });
            });
        });

        widget.dataset.elementskeyPortfolioInit = 'yes';
    }

    /* ---------- Off-Canvas ---------- */
    function initOffCanvas(widget) {
        if (!widget || widget.dataset.elementskeyOffCanvasInit === 'yes') {
            return;
        }

        var trigger = widget.querySelector('.elementskey-off-canvas-trigger');
        var closeBtn = widget.querySelector('.elementskey-off-canvas-close');
        var overlay = widget.querySelector('.elementskey-off-canvas-overlay');
        var panel = widget.querySelector('.elementskey-off-canvas-panel');

        if (!trigger || !panel) {
            return;
        }

        var closeOverlay = widget.getAttribute('data-close-overlay') !== 'no';
        var closeEsc = widget.getAttribute('data-close-esc') !== 'no';

        function openPanel() {
            widget.classList.add('is-open');
            document.body.style.overflow = 'hidden';
            panel.setAttribute('aria-hidden', 'false');
        }

        function closePanel() {
            widget.classList.remove('is-open');
            document.body.style.overflow = '';
            panel.setAttribute('aria-hidden', 'true');
        }

        trigger.addEventListener('click', openPanel);

        if (closeBtn) {
            closeBtn.addEventListener('click', closePanel);
        }

        if (overlay && closeOverlay) {
            overlay.addEventListener('click', closePanel);
        }

        if (closeEsc) {
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && widget.classList.contains('is-open')) {
                    closePanel();
                }
            });
        }

        widget.dataset.elementskeyOffCanvasInit = 'yes';
    }

    /* ---------- Counter ---------- */
    function initCounter(widget) {
        if (!widget || widget.dataset.elementskeyCounterInit === 'yes') {
            return;
        }

        var valueEl = widget.querySelector('.elementskey-counter-value');
        if (!valueEl) {
            return;
        }

        var target = parseFloat(valueEl.getAttribute('data-target')) || 0;
        var data = {};
        try {
            data = JSON.parse(widget.getAttribute('data-settings') || '{}');
        } catch (err) {
            data = {};
        }
        var duration = data.duration || 2000;

        var prefixEl = widget.querySelector('.elementskey-counter-prefix');
        var suffixEl = widget.querySelector('.elementskey-counter-suffix');
        var prefix = prefixEl ? prefixEl.textContent : '';
        var suffix = suffixEl ? suffixEl.textContent : '';

        function format(value) {
            var decimals = (String(target).split('.')[1] || '').length;
            return Number(value).toFixed(decimals);
        }

        function run() {
            var startTime = null;

            function step(ts) {
                if (!startTime) {
                    startTime = ts;
                }
                var progress = Math.min((ts - startTime) / duration, 1);
                var eased = 1 - Math.pow(1 - progress, 3);
                valueEl.textContent = format(target * eased);
                if (progress < 1) {
                    requestAnimationFrame(step);
                }
            }

            requestAnimationFrame(step);
        }

        if ('IntersectionObserver' in window) {
            var observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        run();
                        observer.disconnect();
                    }
                });
            }, { threshold: 0.3 });
            observer.observe(widget);
        } else {
            run();
        }

        widget.dataset.elementskeyCounterInit = 'yes';
    }

    /* ---------- Tabs ---------- */
    function initTabs(widget) {
        if (!widget || widget.dataset.elementskeyTabsInit === 'yes') {
            return;
        }

        var tabs = widget.querySelectorAll('.elementskey-tab-item');
        var panes = widget.querySelectorAll('.elementskey-tab-pane');
        if (!tabs.length || !panes.length) {
            return;
        }

        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                var index = this.getAttribute('data-tab');

                tabs.forEach(function (t) {
                    t.classList.remove('is-active');
                    t.setAttribute('aria-selected', 'false');
                });
                panes.forEach(function (p) {
                    p.classList.remove('is-active');
                });

                this.classList.add('is-active');
                this.setAttribute('aria-selected', 'true');

                panes.forEach(function (p) {
                    if (p.getAttribute('data-pane') === index) {
                        p.classList.add('is-active');
                    }
                });
            });
        });

        widget.dataset.elementskeyTabsInit = 'yes';
    }

    /* ---------- Tabs Responsive Position ---------- */
    function initTabsPosition(widget) {
        if (!widget || widget.dataset.elementskeyTabsPosInit === 'yes') {
            return;
        }

        var valid = ['top', 'left', 'right'];

        var getValue = function (key, fallback) {
            var value = widget.getAttribute(key) || '';
            return valid.indexOf(value) !== -1 ? value : fallback;
        };

        var desk = getValue('data-pos-desk', 'top');
        var tablet = getValue('data-pos-tablet', desk);
        var mobile = getValue('data-pos-mobile', tablet);

        var getBreakpoints = function () {
            var bp = { tablet: 1024, mobile: 767 };
            var responsive = window.elementorFrontend &&
                window.elementorFrontend.config &&
                window.elementorFrontend.config.responsive;
            if (responsive && responsive.breakpoints) {
                var b = responsive.breakpoints;
                if (b.md && b.md.value !== undefined) { bp.tablet = parseInt(b.md.value, 10); }
                if (b.sm && b.sm.value !== undefined) { bp.mobile = parseInt(b.sm.value, 10); }
            }
            return bp;
        };

        var applyPosition = function () {
            var width = window.innerWidth;
            var bp = getBreakpoints();
            var position;

            if (width <= bp.mobile) {
                position = mobile;
            } else if (width <= bp.tablet) {
                position = tablet;
            } else {
                position = desk;
            }

            valid.forEach(function (pos) {
                widget.classList.remove('elementskey-tabs-pos-' + pos);
            });
            widget.classList.add('elementskey-tabs-pos-' + position);
        };

        applyPosition();

        if (window.jQuery) {
            window.jQuery(window).on('resize.elementskeyTabsPos', applyPosition);
        } else {
            window.addEventListener('resize', applyPosition);
        }

        widget.dataset.elementskeyTabsPosInit = 'yes';
    }

    /* ---------- Accordion ---------- */
    function initAccordion(widget) {
        if (!widget || widget.dataset.elementskeyAccordionInit === 'yes') {
            return;
        }

        var items = widget.querySelectorAll('.elementskey-accordion-item');
        if (!items.length) {
            return;
        }

        items.forEach(function (item) {
            var header = item.querySelector('.elementskey-accordion-header');
            var body = item.querySelector('.elementskey-accordion-body');
            if (!header || !body) {
                return;
            }

            var content = item.querySelector('.elementskey-accordion-content');
            if (item.classList.contains('is-active')) {
                body.style.maxHeight = (content ? content.scrollHeight : 0) + 'px';
            }

            function toggle() {
                var isOpen = item.classList.contains('is-active');

                items.forEach(function (other) {
                    var otherBody = other.querySelector('.elementskey-accordion-body');
                    other.classList.remove('is-active');
                    if (otherBody) {
                        otherBody.style.maxHeight = '';
                    }
                    var otherHeader = other.querySelector('.elementskey-accordion-header');
                    if (otherHeader) {
                        otherHeader.setAttribute('aria-expanded', 'false');
                    }
                });

                if (!isOpen) {
                    item.classList.add('is-active');
                    header.setAttribute('aria-expanded', 'true');
                    var height = content ? content.scrollHeight : 0;
                    body.style.maxHeight = height + 'px';
                } else {
                    header.setAttribute('aria-expanded', 'false');
                }
            }

            header.addEventListener('click', toggle);
            header.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    toggle();
                }
            });
        });

        widget.dataset.elementskeyAccordionInit = 'yes';
    }

    function initSwiperWidgets(scope) {
        var root = scope && scope.querySelectorAll ? scope : document;

        var selectors = ['.elementskey-slides', '.elementskey-media-carousel', '.elementskey-testimonial-carousel'];

        selectors.forEach(function (selector) {
            root.querySelectorAll(selector).forEach(function (el) {
                if (typeof Swiper === 'undefined' || el.dataset.elementskeySwiperInit === 'yes') {
                    return;
                }

                var data = {};
                try {
                    data = JSON.parse(el.getAttribute('data-settings') || '{}');
                } catch (err) {
                    data = {};
                }

                var options = {
                    speed: 600,
                    loop: true,
                    slidesPerView: data.slidesDesktop || data.slides || 1,
                    spaceBetween: 20,
                    breakpoints: {
                        0: {
                            slidesPerView: data.slidesMobile || 1,
                            spaceBetween: 14
                        },
                        768: {
                            slidesPerView: data.slidesTablet || (data.slides > 1 ? 2 : 1),
                            spaceBetween: 20
                        },
                        1024: {
                            slidesPerView: data.slidesDesktop || data.slides || 1,
                            spaceBetween: 20
                        }
                    }
                };

                if (data.arrows) {
    options.navigation = {
        nextEl: el.parentNode.querySelector('.swiper-button-next'),
        prevEl: el.parentNode.querySelector('.swiper-button-prev')
    };
}

                if (data.dots) {
                    options.pagination = {
                        el: el.parentNode.querySelector('.swiper-pagination'),
                        clickable: true
                    };
                }

                if (data.autoplay) {
                    options.autoplay = {
                        delay: 4000,
                        disableOnInteraction: false
                    };
                }

                new Swiper(el, options);
                el.dataset.elementskeySwiperInit = 'yes';

            });
        });
    }

    function initAnimatedHeadline(scope) {
        var root = scope && scope.querySelectorAll ? scope : document;

        root.querySelectorAll('.elementskey-headline-words').forEach(function (el) {
            if (el.dataset.elementskeyHeadlineInit === 'yes') {
                return;
            }

            var words = el.querySelectorAll('.elementskey-headline-word');
            if (words.length < 2) {
                return;
            }

            var speed = parseInt(el.getAttribute('data-speed'), 10) || 2500;
            var index = 0;

            setInterval(function () {
                words[index].classList.remove('is-active');
                index = (index + 1) % words.length;
                words[index].classList.add('is-active');
            }, speed);

            el.dataset.elementskeyHeadlineInit = 'yes';
        });
    }

    function initCountdown(scope) {
        var root = scope && scope.querySelectorAll ? scope : document;

        root.querySelectorAll('.elementskey-countdown').forEach(function (el) {
            if (el.dataset.elementskeyCountdownInit === 'yes') {
                return;
            }

            var dateAttr = el.getAttribute('data-date');
            if (!dateAttr) {
                return;
            }

            var target = new Date(dateAttr.replace(' ', 'T'));
            if (isNaN(target.getTime())) {
                return;
            }

            var dayEl  = el.querySelector('[data-unit="days"] .elementskey-countdown-number') || el.querySelector('[data-unit="days"]');
            var hourEl = el.querySelector('[data-unit="hours"] .elementskey-countdown-number') || el.querySelector('[data-unit="hours"]');
            var minEl  = el.querySelector('[data-unit="minutes"] .elementskey-countdown-number') || el.querySelector('[data-unit="minutes"]');
            var secEl  = el.querySelector('[data-unit="seconds"] .elementskey-countdown-number') || el.querySelector('[data-unit="seconds"]');

            function pad(n) {
                return n < 10 ? '0' + n : String(n);
            }

            function tick() {
                var diff = target.getTime() - Date.now();
                if (diff <= 0) {
                    if (dayEl) dayEl.textContent = '00';
                    if (hourEl) hourEl.textContent = '00';
                    if (minEl) minEl.textContent = '00';
                    if (secEl) secEl.textContent = '00';
                    clearInterval(timer);
                    return;
                }

                var seconds = Math.floor(diff / 1000);
                var days = Math.floor(seconds / 86400);
                seconds -= days * 86400;
                var hours = Math.floor(seconds / 3600);
                seconds -= hours * 3600;
                var minutes = Math.floor(seconds / 60);
                seconds -= minutes * 60;

                if (dayEl) dayEl.textContent = pad(days);
                if (hourEl) hourEl.textContent = pad(hours);
                if (minEl) minEl.textContent = pad(minutes);
                if (secEl) secEl.textContent = pad(seconds);
            }

            tick();
            var timer = setInterval(tick, 1000);
            el.dataset.elementskeyCountdownInit = 'yes';
        });
    }

    function initTableOfContent(scope) {
        var root = scope && scope.querySelectorAll ? scope : document;

        root.querySelectorAll('.elementskey-toc').forEach(function (toc) {
            if (toc.dataset.elementskeyTocInit === 'yes') {
                return;
            }

            var list = toc.querySelector('.elementskey-toc-list');
            if (!list) {
                return;
            }

            var tagsAttr = toc.getAttribute('data-headings') || 'h2';
            var tags = tagsAttr.split(',').map(function (t) {
                return t.trim().toLowerCase();
            }).filter(Boolean);

            var headings = [];
            document.querySelectorAll('h1, h2, h3, h4, h5, h6').forEach(function (h) {
                if (tags.indexOf(h.tagName.toLowerCase()) !== -1 && !h.closest('.elementskey-toc')) {
                    headings.push(h);
                }
            });

            if (!headings.length) {
                return;
            }

            headings.forEach(function (h, i) {
                if (!h.id) {
                    h.id = 'elementskey-toc-heading-' + i;
                }
                var li = document.createElement('li');
                var a = document.createElement('a');
                a.href = '#' + h.id;
                a.textContent = h.textContent;
                li.appendChild(a);
                list.appendChild(li);
            });

            list.querySelectorAll('a').forEach(function (a) {
                a.addEventListener('click', function (e) {
                    var target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        e.preventDefault();
                        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                });
            });

            toc.dataset.elementskeyTocInit = 'yes';
        });
    }

    function initProgressTracker(scope) {
        var root = scope && scope.querySelectorAll ? scope : document;

        root.querySelectorAll('.elementskey-progress-tracker-fill').forEach(function (el) {
            var track = el.closest('.elementskey-progress-tracker');
            var width = track ? track.getAttribute('data-width') : null;
            var animVariant = track ? (track.getAttribute('data-anim') || 'default') : 'default';
            if (width === null) {
                return;
            }

            function fillTracker() {
                if (el.dataset.elementskeyTrackerInit === 'yes') {
                    return;
                }
                el.dataset.elementskeyTrackerInit = 'yes';

                if (animVariant === 'bounce') {
                    el.style.transition = 'width 1.2s cubic-bezier(0.34, 1.56, 0.64, 1)';
                }

                el.style.width = width + '%';

                if (animVariant !== 'default') {
                    el.classList.add('elementskey-anim-' + animVariant);
                }
            }

            if ('IntersectionObserver' in window) {
                var observer = new IntersectionObserver(function (entries) {
                    entries.forEach(function (entry) {
                        if (entry.isIntersecting) {
                            fillTracker();
                            observer.disconnect();
                        }
                    });
                }, { threshold: 0.3 });
                observer.observe(el);
            } else {
                fillTracker();
            }
        });
    }

    function initVideoPlaylist(scope) {
        var root = scope && scope.querySelectorAll ? scope : document;

        root.querySelectorAll('.elementskey-video-playlist-widget').forEach(function (widget) {
            if (widget.dataset.elementskeyPlaylistInit === 'yes') {
                return;
            }

            var player = widget.querySelector('.elementskey-video-player iframe');
            var items = widget.querySelectorAll('.elementskey-playlist-item');

            if (!player || !items.length) {
                return;
            }

            items.forEach(function (item) {
                item.addEventListener('click', function () {
                    var src = item.getAttribute('data-src');
                    if (!src) {
                        return;
                    }
                    player.setAttribute('src', src);
                    items.forEach(function (i) {
                        i.classList.remove('is-active');
                    });
                    item.classList.add('is-active');
                });
                item.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        item.click();
                    }
                });
            });

            widget.dataset.elementskeyPlaylistInit = 'yes';
        });
    }

    var elementskeyLottieLibPromise = null;

    function loadLottieLib() {
        if (window.lottie) {
            return Promise.resolve(window.lottie);
        }

        if (elementskeyLottieLibPromise) {
            return elementskeyLottieLibPromise;
        }

        elementskeyLottieLibPromise = new Promise(function (resolve, reject) {
            var config = window.elementskeyLottie || {};
            var src = config.url || '';

            if (!src) {
                reject(new Error('Lottie library URL is not available.'));
                return;
            }

            var script = document.createElement('script');
            script.src = src;
            script.async = true;
            script.onload = function () {
                if (window.lottie) {
                    resolve(window.lottie);
                } else {
                    reject(new Error('Lottie library did not expose a global.'));
                }
            };
            script.onerror = reject;
            document.head.appendChild(script);
        });

        return elementskeyLottieLibPromise;
    }

    function initLottieWidgets(scope) {
        var root = scope && scope.querySelectorAll ? scope : document;

        root.querySelectorAll('.elementskey-lottie').forEach(function (el) {
            if (el.dataset.elementskeyLottieInit) {
                return;
            }

            var data = {};
            try {
                data = JSON.parse(el.getAttribute('data-settings') || '{}');
            } catch (err) {
                data = {};
            }

            if (!data.src) {
                return;
            }

            el.dataset.elementskeyLottieInit = 'loading';
            loadLottieLib().then(function (lottie) {
                var animation = lottie.loadAnimation({
                    container: el,
                    renderer: 'svg',
                    rendererSettings: { runExpressions: false },
                    loop: !!data.loop,
                    autoplay: !!data.autoplay,
                    path: data.src
                });
                animation.setSpeed(data.speed || 1);
                el.dataset.elementskeyLottieInit = 'yes';
            }).catch(function () {
                delete el.dataset.elementskeyLottieInit;
                el.textContent = 'Lottie animation could not be loaded.';
            });
        });
    }

    function initForms(scope) {
        var root = scope && scope.querySelectorAll ? scope : document;
        root.querySelectorAll('.elementskey-form').forEach(function (form) {
            if (form.dataset.elementskeyFormInit !== 'yes') {
                setupForm(form);
                form.dataset.elementskeyFormInit = 'yes';
            }
        });
    }

    function setupForm(form) {
        var message = form.querySelector('.elementskey-form-message');
        var submit = form.querySelector('.elementskey-form-submit');
        var next = form.querySelector('[data-form-next]');
        var previous = form.querySelector('[data-form-previous]');
        var progress = form.querySelector('.elementskey-form-progress');
        var steps = Array.from(form.querySelectorAll('.elementskey-form-step'));
        var fields = Array.from(form.querySelectorAll('[data-form-field]')).map(function (row) {
            return {
                row: row,
                input: row.querySelector('.elementskey-form-control'),
                rule: row.dataset.formCondition ? JSON.parse(row.dataset.formCondition) : null
            };
        });
        var multistep = steps.length > 1;
        var active = steps[0];
        var busy = false;

        function normalize(value) {
            return value.replace(/\r\n?/g, '\n').replace(/^[ \t\n\v\r\0]+|[ \t\n\v\r\0]+$/g, '');
        }

        function matches(rule, values) {
            if (!rule) {
                return true;
            }
            if (!values.has(rule.field)) {
                return false;
            }
            var value = values.get(rule.field);
            switch (rule.operator) {
                case 'empty':
                    return value === '';
                case 'not_empty':
                    return value !== '';
                case 'not_equals':
                    return value !== normalize(rule.value);
                default:
                    return value === normalize(rule.value);
            }
        }

        function visibleSteps() {
            return steps.filter(function (step) {
                return step.querySelector('[data-form-field]:not([hidden])');
            });
        }

        function showStep(step, focus) {
            var available = visibleSteps();
            active = available.includes(step) ? step : available[0];
            var current = available.indexOf(active);
            steps.forEach(function (item, index) {
                item.hidden = item !== active;
                var marker = progress.children[index];
                var position = available.indexOf(item);
                marker.hidden = position < 0;
                if (position >= 0) {
                    marker.firstElementChild.textContent = position + 1;
                }
                if (item === active) {
                    marker.setAttribute('aria-current', 'step');
                } else {
                    marker.removeAttribute('aria-current');
                }
            });
            previous.hidden = current <= 0;
            next.hidden = current === available.length - 1;
            submit.hidden = !next.hidden;
            if (focus && active) {
                active.querySelector('legend').focus();
            }
        }

        function refresh() {
            var values = new Map();
            fields.forEach(function (field) {
                var visible = matches(field.rule, values);
                field.row.hidden = !visible;
                field.input.disabled = !visible;
                field.input.required = visible && field.row.dataset.formRequired === 'yes';
                if (visible) {
                    var value = field.input.type === 'file' ? (field.input.files[0]?.name || '') : field.input.value;
                    values.set(field.row.dataset.formField, normalize(value));
                }
            });
            if (multistep) {
                showStep(active, false);
            }
        }

        function reportInvalid(scope) {
            var controls = Array.from(scope.querySelectorAll('.elementskey-form-control'));
            var invalid = controls.find(function (input) {
                return input.willValidate && !input.validity.valid;
            });
            if (!invalid) {
                return false;
            }
            if (multistep) {
                showStep(invalid.closest('.elementskey-form-step'), false);
            }
            invalid.reportValidity();
            return true;
        }

        function move(offset) {
            refresh();
            var available = visibleSteps();
            var target = available[available.indexOf(active) + offset];
            if (target && (offset < 0 || !reportInvalid(active))) {
                showStep(target, true);
            }
        }

        if (multistep) {
            form.noValidate = true;
            progress.hidden = false;
            next.addEventListener('click', function () { move(1); });
            previous.addEventListener('click', function () { move(-1); });
        }
        form.addEventListener('input', refresh);
        form.addEventListener('change', refresh);
        refresh();

        form.addEventListener('submit', async function (event) {
            event.preventDefault();
            if (busy || !message || !submit) {
                return;
            }
            refresh();
            if (multistep && !next.hidden) {
                move(1);
                return;
            }
            if (reportInvalid(form)) {
                return;
            }

            busy = true;
            var label = submit.textContent;
            var error = form.dataset.error || 'Sorry, your message could not be sent. Please try again.';
            submit.disabled = true;
            if (previous) {
                previous.disabled = true;
            }
            submit.textContent = form.dataset.sending || 'Sending…';
            message.className = 'elementskey-form-message';
            message.textContent = '';

            try {
                var response = await fetch(form.getAttribute('action'), {
                    method: 'POST',
                    body: new FormData(form),
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                var json = await response.json();
                var data = json.data || {};
                if (json.success) {
                    if (data.redirect) {
                        window.location.assign(data.redirect);
                        return;
                    }
                    form.reset();
                    active = steps[0];
                    refresh();
                    message.classList.add('is-success');
                    message.textContent = form.dataset.success || 'Thank you! Your message has been sent.';
                    if (data.popup && (data.popup.open || data.popup.close)) {
                        form.dispatchEvent(new CustomEvent('elementskey:form-submitted', { bubbles: true, detail: { popup: data.popup } }));
                    }
                } else {
                    message.classList.add('is-error');
                    message.textContent = data.message || error;
                    var field = fields.find(function (entry) {
                        return entry.row.dataset.formField === data.field;
                    });
                    if (field && !field.input.disabled) {
                        if (multistep) {
                            showStep(field.row.closest('.elementskey-form-step'), false);
                        }
                        field.input.focus();
                    }
                }
            } catch (err) {
                message.classList.add('is-error');
                message.textContent = error;
            } finally {
                busy = false;
                submit.disabled = false;
                if (previous) {
                    previous.disabled = false;
                }
                submit.textContent = label;
            }
        });
    }

    /* ---------- Loop Grid pagination (load more / infinite scroll) ---------- */
    function initLoopPagination(scope) {
        var root = scope && scope.querySelectorAll ? scope : document;

        root.querySelectorAll('.elementskey-loop-pagination[data-elementskey-ajax]').forEach(function (nav) {
            if (nav.dataset.elementskeyLoopPaginationInit === 'yes') {
                return;
            }

            var widgetEl = nav.closest('.elementor-widget-elementskey_loop_grid');
            var grid = widgetEl ? widgetEl.querySelector('.elementskey-loop-grid') : nav.parentElement.querySelector('.elementskey-loop-grid');
            if (!grid) {
                return;
            }

            var type = nav.getAttribute('data-elementskey-ajax');
            var button = nav.querySelector('.elementskey-loop-load-more');
            var loading = nav.querySelector('.elementskey-loop-loading');
            var page = parseInt(nav.getAttribute('data-elementskey-page'), 10) || 1;
            var max = parseInt(nav.getAttribute('data-elementskey-max'), 10) || 1;
            var settings = nav.getAttribute('data-elementskey-settings') || '{}';
            var nonce = nav.getAttribute('data-elementskey-nonce') || '';
            var ajaxUrl = nav.getAttribute('data-elementskey-ajaxurl') || window.ajaxurl || '';
            var loadingFlag = false;
            var observer = null;
            var finished = false;
            var originalLabel = button ? button.textContent.trim() : '';

            function setLoading(on) {
                if (button) {
                    button.disabled = on;
                }
                if (loading) {
                    loading.hidden = !on;
                }
            }

            function loadPage() {
                if (loadingFlag || finished || page >= max) {
                    return;
                }
                loadingFlag = true;
                setLoading(true);
                if (observer) {
                    observer.unobserve(nav);
                }
                if (button) {
                    button.textContent = originalLabel;
                }

                var body = new FormData();
                body.append('action', 'elementskey_loop_load');
                body.append('nonce', nonce);
                body.append('page', page + 1);
                body.append('settings', settings);

                fetch(ajaxUrl, {
                    method: 'POST',
                    body: body,
                    credentials: 'same-origin'
                }).then(function (response) {
                    return response.json().catch(function () {
                        throw new Error('bad-response');
                    });
                }).then(function (json) {
                    if (!json || !json.success || !json.data) {
                        throw new Error('bad-response');
                    }
                    page += 1;
                    nav.setAttribute('data-elementskey-page', page);
                    var previousItem = grid.lastElementChild;
                    grid.insertAdjacentHTML('beforeend', json.data.html || '');
                    initAll(grid);

                    var handler = window.elementorFrontend && window.elementorFrontend.elementsHandler;
                    if (handler && typeof handler.runReadyTrigger === 'function') {
                        var item = previousItem ? previousItem.nextElementSibling : grid.firstElementChild;
                        for (; item; item = item.nextElementSibling) {
                            if (item.matches('.elementor-element')) {
                                handler.runReadyTrigger(item);
                            }
                            item.querySelectorAll('.elementor-element').forEach(function (element) {
                                handler.runReadyTrigger(element);
                            });
                        }
                    }

                    finished = !json.data.has_more || page >= max;
                    if (finished) {
                        nav.classList.add('is-finished');
                    }
                    if (button) {
                        button.hidden = finished || Boolean(observer);
                    }
                    if (observer && !finished) {
                        observer.observe(nav);
                    }
                }).catch(function () {
                    if (button) {
                        button.textContent = 'Try Again';
                        button.hidden = false;
                    }
                }).then(function () {
                    loadingFlag = false;
                    setLoading(false);
                });
            }

            if (button) {
                button.addEventListener('click', loadPage);
            }

            if (type === 'infinite_scroll') {
                if ('IntersectionObserver' in window) {
                    if (button) {
                        button.hidden = true;
                    }
                    observer = new IntersectionObserver(function (entries) {
                        entries.forEach(function (entry) {
                            if (entry.isIntersecting) {
                                loadPage();
                            }
                        });
                    }, { rootMargin: '200px' });
                    observer.observe(nav);
                } else {
                    window.addEventListener('scroll', function () {
                        var rect = nav.getBoundingClientRect();
                        if (rect.top < window.innerHeight + 200) {
                            loadPage();
                        }
                    });
                }
            }

            nav.dataset.elementskeyLoopPaginationInit = 'yes';
        });
    }

    /* ---------- Loop Grid: create template from editor ---------- */
    function initCreateLoopTemplate(scope) {
        var root = scope && scope.querySelectorAll ? scope : document;

        root.querySelectorAll('.elementskey-create-loop-template').forEach(function (btn) {
            if (btn.dataset.elementskeyCreateInit === 'yes') {
                return;
            }

            var wrap = btn.closest('.elementskey-loop-template-prompt');
            var originalLabel = btn.textContent.trim();

            btn.addEventListener('click', function () {
                if (!wrap) {
                    return;
                }

                btn.disabled = true;
                btn.textContent = 'Creating...';

                var body = new FormData();
                body.append('action', 'elementskey_create_loop_template');
                body.append('nonce', wrap.getAttribute('data-elementskey-nonce'));

                fetch(wrap.getAttribute('data-elementskey-ajaxurl'), {
                    method: 'POST',
                    body: body,
                    credentials: 'same-origin'
                }).then(function (response) {
                    return response.json().catch(function () {
                        throw new Error('bad-response');
                    });
                }).then(function (json) {
                    if (json && json.success && json.data && json.data.edit_url) {
                        try {
                            if (window.top && window.top !== window) {
                                window.top.location.href = json.data.edit_url;
                                return;
                            }
                        } catch (err) {
                            /* cross-origin top window - fall through */
                        }
                        window.location.href = json.data.edit_url;
                    } else {
                        btn.disabled = false;
                        btn.textContent = originalLabel;
                    }
                }).catch(function () {
                    btn.disabled = false;
                    btn.textContent = 'Try Again';
                });
            });

            btn.dataset.elementskeyCreateInit = 'yes';
        });
    }

    function initCodeCopy(scope) {
        var root = scope && scope.querySelectorAll ? scope : document;

        root.querySelectorAll('.elementskey-code-copy').forEach(function (btn) {
            if (btn.dataset.elementskeyCopyInit === 'yes') {
                return;
            }

            btn.addEventListener('click', function () {
                var code = btn.closest('.elementskey-code-highlight').querySelector('code');
                if (!code) {
                    return;
                }
                var text = code.textContent;
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(function () {
                        btn.textContent = 'Copied!';
                        setTimeout(function () {
                            btn.textContent = 'Copy';
                        }, 1800);
                    });
                } else {
                    var ta = document.createElement('textarea');
                    ta.value = text;
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    document.body.removeChild(ta);
                    btn.textContent = 'Copied!';
                    setTimeout(function () {
                        btn.textContent = 'Copy';
                    }, 1800);
                }
            });

            btn.dataset.elementskeyCopyInit = 'yes';
        });
    }

    /* ---------- Gallery: filters, layouts and lightbox ---------- */
    function initGalleryWidget(wrapper) {
        if (!wrapper || wrapper.dataset.elementskeyGalleryInit === 'yes') {
            return;
        }

        var grid = wrapper.querySelector('.elementskey-gallery-grid');
        if (!grid) {
            return;
        }

        wrapper.dataset.elementskeyGalleryInit = 'yes';

        var items = Array.prototype.slice.call(grid.querySelectorAll('.elementskey-gallery-item'));
        var layout = grid.getAttribute('data-layout') || 'grid';
        var lastRow = grid.getAttribute('data-last-row') || 'justify';
        var frame = null;

        function visibleItems() {
            return items.filter(function (item) {
                return !item.classList.contains('is-filtered-out');
            });
        }

        function getColumns() {
            var value = window.getComputedStyle(grid).getPropertyValue('--elementskey-gallery-cols');
            var columns = parseInt(value, 10);
            return columns > 0 ? columns : 3;
        }

        function getGap() {
            var styles = window.getComputedStyle(grid);
            var gap = parseFloat(styles.columnGap || styles.gap);
            return isNaN(gap) ? 0 : gap;
        }

        function getRowHeight() {
            var value = parseFloat(window.getComputedStyle(grid).getPropertyValue('--elementskey-gallery-row-height'));
            return value > 0 ? value : 220;
        }

        function getRatio(item) {
            var ratio = parseFloat(item.getAttribute('data-ratio'));
            if (ratio > 0) {
                return ratio;
            }

            var image = item.querySelector('img');
            if (!image) {
                return 1;
            }

            var width = parseFloat(image.getAttribute('width'));
            var height = parseFloat(image.getAttribute('height'));

            if (width > 0 && height > 0) {
                return width / height;
            }

            if (image.naturalWidth > 0 && image.naturalHeight > 0) {
                return image.naturalWidth / image.naturalHeight;
            }

            return 1;
        }

        function clearLayoutStyles() {
            grid.classList.remove('is-masonry-ready', 'is-justified-ready');
            grid.style.height = '';
            grid.style.justifyContent = '';

            items.forEach(function (item) {
                var image = item.querySelector('img');

                item.style.position = '';
                item.style.width = '';
                item.style.height = '';
                item.style.transform = '';

                if (image) {
                    image.style.height = '';
                    image.style.width = '';
                }
            });
        }

        function layoutMasonry() {
            var list = visibleItems();
            var width = grid.clientWidth;

            if (!width || !list.length) {
                grid.style.height = '0px';
                return;
            }

            var columns = getColumns();
            var gap = getGap();
            var columnWidth = (width - gap * (columns - 1)) / columns;
            var heights = [];
            var index;

            for (index = 0; index < columns; index++) {
                heights.push(0);
            }

            grid.classList.add('is-masonry-ready');
            grid.style.height = '';

            list.forEach(function (item) {
                item.style.position = 'absolute';
                item.style.width = columnWidth + 'px';
                item.style.transform = 'none';
            });

            list.forEach(function (item) {
                var height = item.offsetHeight;
                var column = 0;
                var current;

                for (current = 1; current < columns; current++) {
                    if (heights[current] < heights[column]) {
                        column = current;
                    }
                }

                var left = column * (columnWidth + gap);
                var top = heights[column];

                item.style.transform = 'translate(' + left.toFixed(2) + 'px,' + top.toFixed(2) + 'px)';
                heights[column] = top + height + gap;
            });

            grid.style.height = Math.max(0, Math.max.apply(null, heights) - gap) + 'px';
        }

        function layoutJustified() {
            var list = visibleItems();
            var width = grid.clientWidth;

            if (!width || !list.length) {
                grid.style.height = '0px';
                return;
            }

            var gap = getGap();
            var target = getRowHeight();
            var rows = [];
            var index = 0;

            grid.classList.add('is-justified-ready');
            grid.style.height = '';
            grid.style.justifyContent = lastRow === 'center' ? 'center' : 'flex-start';

            items.forEach(function (item) {
                var image = item.querySelector('img');

                item.style.width = '';
                item.style.height = '';

                if (image) {
                    image.style.height = '';
                    image.style.width = '';
                }
            });

            while (index < list.length) {
                var row = [];
                var ratio = 0;

                while (index < list.length) {
                    var itemRatio = getRatio(list[index]);
                    row.push({ item: list[index], ratio: itemRatio });
                    ratio += itemRatio;
                    index++;

                    if (ratio * target + gap * (row.length - 1) >= width) {
                        break;
                    }
                }

                rows.push({ items: row, ratio: ratio });
            }

            rows.forEach(function (row, rowIndex) {
                var available = width - gap * (row.items.length - 1);
                var height = available / row.ratio;
                var isLast = rowIndex === rows.length - 1;

                if (isLast && lastRow !== 'justify') {
                    height = target;
                }

                height = Math.floor(height * 100) / 100;

                row.items.forEach(function (cell) {
                    var image = cell.item.querySelector('img');

                    cell.item.style.width = Math.floor(cell.ratio * height * 100) / 100 + 'px';
                    cell.item.style.height = '';

                    if (image) {
                        image.style.height = height + 'px';
                        image.style.width = '100%';
                    }
                });
            });
        }

        function refreshLayout() {
            if (frame) {
                window.cancelAnimationFrame(frame);
            }

            frame = window.requestAnimationFrame(function () {
                frame = null;

                if (layout === 'masonry') {
                    layoutMasonry();
                } else if (layout === 'justified') {
                    layoutJustified();
                } else {
                    clearLayoutStyles();
                }
            });
        }

        function applyFilter(filter) {
            items.forEach(function (item) {
                var groups = (item.getAttribute('data-groups') || '').split(/\s+/).filter(Boolean);
                var show = filter === '*' || groups.indexOf(filter) !== -1;

                item.classList.toggle('is-filtered-out', !show);
            });

            refreshLayout();
        }

        var filterButtons = wrapper.querySelectorAll('.elementskey-gallery-filter-btn');

        if (filterButtons.length) {
            Array.prototype.forEach.call(filterButtons, function (button) {
                button.addEventListener('click', function () {
                    Array.prototype.forEach.call(filterButtons, function (other) {
                        var active = other === button;

                        other.classList.toggle('is-active', active);
                        other.setAttribute('aria-pressed', active ? 'true' : 'false');
                    });

                    applyFilter(button.getAttribute('data-filter') || '*');
                });
            });
        }

        var resizeTimer = null;

        window.addEventListener('resize', function () {
            if (resizeTimer) {
                window.clearTimeout(resizeTimer);
            }

            resizeTimer = window.setTimeout(refreshLayout, 150);
        });

        items.forEach(function (item) {
            var image = item.querySelector('img');

            if (image && !image.complete) {
                image.addEventListener('load', refreshLayout);
            }
        });

        refreshLayout();

        initGalleryLightbox(wrapper, grid);
    }

    function initGalleryLightbox(wrapper, grid) {
        var links = Array.prototype.slice.call(grid.querySelectorAll('.elementskey-gallery-lightbox-link'));

        if (!links.length) {
            return;
        }

        var overlay = null;
        var imageElement = null;
        var titleElement = null;
        var captionElement = null;
        var counterElement = null;
        var closeButton = null;
        var prevButton = null;
        var nextButton = null;
        var currentLink = null;
        var previousFocus = null;
        var touchStartX = 0;
        var touchStartY = 0;
        var trackingTouch = false;

        function visibleLinks() {
            return links.filter(function (link) {
                var item = link.closest('.elementskey-gallery-item');
                return !item || !item.classList.contains('is-filtered-out');
            });
        }

        function showLink(link) {
            var list = visibleLinks();

            if (!list.length) {
                return;
            }

            if (!link || list.indexOf(link) === -1) {
                link = list[0];
            }

            currentLink = link;
            imageElement.setAttribute('src', link.getAttribute('href'));
            imageElement.setAttribute('alt', link.getAttribute('data-title') || link.getAttribute('data-caption') || '');
            titleElement.textContent = link.getAttribute('data-title') || '';
            captionElement.textContent = link.getAttribute('data-caption') || '';
            counterElement.textContent = (list.indexOf(link) + 1) + ' / ' + list.length;
            prevButton.style.display = list.length > 1 ? '' : 'none';
            nextButton.style.display = list.length > 1 ? '' : 'none';
        }

        function navigate(step) {
            var list = visibleLinks();

            if (!list.length) {
                return;
            }

            var index = list.indexOf(currentLink);
            index = index === -1 ? 0 : (index + step + list.length) % list.length;
            showLink(list[index]);
        }

        function closeLightbox() {
            if (!overlay) {
                return;
            }

            overlay.classList.remove('is-open');
            overlay.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('elementskey-lightbox-open');
            imageElement.setAttribute('src', '');
            currentLink = null;

            if (previousFocus && previousFocus.focus) {
                previousFocus.focus();
            }
        }

        function handleKeydown(event) {
            if (!overlay.classList.contains('is-open')) {
                return;
            }

            if (event.key === 'Escape') {
                event.preventDefault();
                closeLightbox();
                return;
            }

            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                navigate(-1);
                return;
            }

            if (event.key === 'ArrowRight') {
                event.preventDefault();
                navigate(1);
                return;
            }

            if (event.key === 'Tab') {
                var focusable = [closeButton, prevButton, nextButton].filter(function (button) {
                    return button && button.style.display !== 'none';
                });
                var first = focusable[0];
                var last = focusable[focusable.length - 1];

                if (!overlay.contains(document.activeElement)) {
                    event.preventDefault();
                    first.focus();
                } else if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }
        }

        function ensureOverlay() {
            if (overlay) {
                return;
            }

            overlay = document.createElement('div');
            overlay.className = 'elementskey-lightbox';
            overlay.setAttribute('role', 'dialog');
            overlay.setAttribute('aria-modal', 'true');
            overlay.setAttribute('aria-label', 'Image lightbox');
            overlay.setAttribute('aria-hidden', 'true');
            overlay.innerHTML =
                '<button type="button" class="elementskey-lightbox-btn elementskey-lightbox-close" aria-label="Close">&times;</button>' +
                '<button type="button" class="elementskey-lightbox-btn elementskey-lightbox-prev" aria-label="Previous image">&#10094;</button>' +
                '<button type="button" class="elementskey-lightbox-btn elementskey-lightbox-next" aria-label="Next image">&#10095;</button>' +
                '<figure class="elementskey-lightbox-content">' +
                    '<img class="elementskey-lightbox-img" src="" alt="">' +
                    '<figcaption class="elementskey-lightbox-info">' +
                        '<span class="elementskey-lightbox-title"></span>' +
                        '<span class="elementskey-lightbox-caption"></span>' +
                        '<span class="elementskey-lightbox-counter"></span>' +
                    '</figcaption>' +
                '</figure>';
            document.body.appendChild(overlay);

            imageElement = overlay.querySelector('.elementskey-lightbox-img');
            titleElement = overlay.querySelector('.elementskey-lightbox-title');
            captionElement = overlay.querySelector('.elementskey-lightbox-caption');
            counterElement = overlay.querySelector('.elementskey-lightbox-counter');
            closeButton = overlay.querySelector('.elementskey-lightbox-close');
            prevButton = overlay.querySelector('.elementskey-lightbox-prev');
            nextButton = overlay.querySelector('.elementskey-lightbox-next');

            closeButton.addEventListener('click', closeLightbox);
            prevButton.addEventListener('click', function () {
                navigate(-1);
            });
            nextButton.addEventListener('click', function () {
                navigate(1);
            });

            overlay.addEventListener('click', function (event) {
                if (event.target === overlay) {
                    closeLightbox();
                }
            });

            overlay.addEventListener('touchstart', function (event) {
                if (event.touches.length !== 1) {
                    return;
                }

                trackingTouch = true;
                touchStartX = event.touches[0].clientX;
                touchStartY = event.touches[0].clientY;
            }, { passive: true });

            overlay.addEventListener('touchend', function (event) {
                if (!trackingTouch) {
                    return;
                }

                trackingTouch = false;

                var touch = event.changedTouches[0];
                var deltaX = touch.clientX - touchStartX;
                var deltaY = touch.clientY - touchStartY;

                if (Math.abs(deltaX) > 40 && Math.abs(deltaX) > Math.abs(deltaY)) {
                    navigate(deltaX < 0 ? 1 : -1);
                }
            }, { passive: true });

            document.addEventListener('keydown', handleKeydown);
        }

        function openLightbox(link) {
            ensureOverlay();
            previousFocus = document.activeElement;
            showLink(link);
            overlay.classList.add('is-open');
            overlay.setAttribute('aria-hidden', 'false');
            document.body.classList.add('elementskey-lightbox-open');

            window.requestAnimationFrame(function () {
                closeButton.focus();
            });
        }

        links.forEach(function (link) {
            link.addEventListener('click', function (event) {
                event.preventDefault();
                openLightbox(link);
            });
        });
    }

    function initMenus(widget) {
        if (!widget || widget.dataset.elementskeyMenuInit === 'yes') {
            return;
        }

        var toggle = widget.querySelector('.elementskey-menu-toggle');
        var container = widget.querySelector('.elementskey-menu-container');
        var breakpoint = parseInt(widget.getAttribute('data-menu-breakpoint'), 10) || 767;

        if (!container) {
            return;
        }

        var list = container.querySelector('ul.elementskey-menu, ul.elementskey-wp-menu');
        var mql = window.matchMedia('(max-width: ' + breakpoint + 'px)');
        var panelMode = widget.getAttribute('data-menu-panel') || 'full';
        var panelAlign = widget.getAttribute('data-menu-panel-align') || 'left';
        var trigger = widget.getAttribute('data-menu-trigger') || 'hover';

        var getSectionAnchor = function () {
            var best = widget;
            var bestWidth = 0;
            var el = widget.parentElement;

            while (el && el !== document.documentElement && el !== document.body) {
                if (el.matches && el.matches('.elementor-section, .e-con')) {
                    var width = el.getBoundingClientRect().width;
                    if (width > bestWidth) {
                        best = el;
                        bestWidth = width;
                    }
                }
                el = el.parentElement;
            }

            return best;
        };

        function applyMobileClass() {
            if (mql.matches) {
                widget.classList.add('is-mobile');
            } else {
                widget.classList.remove('is-mobile');
                widget.classList.remove('is-open');
                if (toggle) {
                    toggle.setAttribute('aria-expanded', 'false');
                }
            }
        }

        applyMobileClass();
        if (mql.addEventListener) {
            mql.addEventListener('change', applyMobileClass);
        } else if (mql.addListener) {
            mql.addListener(applyMobileClass);
        }

        var isMobile = function () {
            return mql.matches;
        };

        var positionMobilePanel = function () {
            if (!isMobile() || !widget.classList.contains('is-open')) {
                container.style.position = '';
                container.style.top = '';
                container.style.left = '';
                container.style.right = '';
                container.style.width = '';
                container.style.maxHeight = '';
                return;
            }

            var anchorRect = getSectionAnchor().getBoundingClientRect();
            var top = toggle ? toggle.getBoundingClientRect().bottom : anchorRect.bottom;

            container.style.position = 'fixed';
            container.style.top = top + 'px';
            container.style.maxHeight = 'calc(100vh - ' + top + 'px)';

            if (panelMode === 'full') {
                container.style.left = anchorRect.left + 'px';
                container.style.right = (window.innerWidth - anchorRect.right) + 'px';
                container.style.width = 'auto';
            } else if (panelAlign === 'right') {
                container.style.left = 'auto';
                container.style.right = (window.innerWidth - anchorRect.right) + 'px';
                container.style.width = '';
            } else {
                container.style.left = anchorRect.left + 'px';
                container.style.right = 'auto';
                container.style.width = '';
            }
        };

        var closeMenuContainer = function () {
            widget.classList.remove('is-open');
            if (toggle) {
                toggle.setAttribute('aria-expanded', 'false');
            }
            positionMobilePanel();
        };

        if (toggle) {
            toggle.addEventListener('click', function () {
                var open = widget.classList.toggle('is-open');
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                positionMobilePanel();
            });
        }

        window.addEventListener('scroll', positionMobilePanel);
        window.addEventListener('resize', positionMobilePanel);

        var megaPanels = widget.querySelectorAll('.elementskey-mega-menu-sub');
        var fitMegaPanels = function () {
            var viewport = document.documentElement.clientWidth;
            megaPanels.forEach(function (panel) {
                panel.style.translate = '';
                panel.style.maxWidth = '';
                if (isMobile()) {
                    return;
                }
                if (panel.offsetWidth > viewport) {
                    panel.style.maxWidth = viewport + 'px';
                }
                var rect = panel.getBoundingClientRect();
                var shift = rect.right > viewport ? Math.max(viewport - rect.right, -rect.left) : Math.max(0, -rect.left);
                if (shift) {
                    panel.style.translate = shift + 'px 0';
                }
            });
        };

        if (megaPanels.length) {
            fitMegaPanels();
            window.addEventListener('load', fitMegaPanels);
            window.addEventListener('resize', fitMegaPanels);
        }

        if (trigger === 'click') {
            document.addEventListener('click', function (e) {
                if (!widget.contains(e.target) && list) {
                    list.querySelectorAll('.menu-item-has-children.is-open').forEach(function (item) {
                        item.classList.remove('is-open');
                        var link = item.querySelector(':scope > a');
                        if (link) {
                            link.setAttribute('aria-expanded', 'false');
                        }
                    });
                }
            });
        }

        if (list) {
            container.addEventListener('click', function (e) {
                var link = e.target && e.target.closest ? e.target.closest('a') : null;
                if (!link || !isMobile()) {
                    return;
                }

                var item = link.closest('li');
                var isParent = item && item.classList.contains('menu-item-has-children');
                var isDropdown = item && item.closest('.sub-menu');

                if (isParent || isDropdown) {
                    return;
                }

                closeMenuContainer();
            });

            // Tap/touch devices: first tap opens the submenu, second tap navigates.
            if ('ontouchstart' in window || navigator.maxTouchPoints > 0 || trigger === 'click') {
                list.querySelectorAll('.menu-item-has-children > a').forEach(function (link) {
                    link.addEventListener('click', function (e) {
                        var item = link.parentElement;

                        if (!item) {
                            return;
                        }

                        var alreadyOpen = item.classList.contains('is-open');

                        list.querySelectorAll('.menu-item-has-children.is-open').forEach(function (other) {
                            if (other !== item) {
                                other.classList.remove('is-open');
                                var otherLink = other.querySelector(':scope > a');
                                if (otherLink) {
                                    otherLink.setAttribute('aria-expanded', 'false');
                                }
                            }
                        });

                        if (alreadyOpen) {
                            item.classList.remove('is-open');
                            link.setAttribute('aria-expanded', 'false');
                            return;
                        }

                        item.classList.add('is-open');
                        link.setAttribute('aria-expanded', 'true');

                        if (isMobile() || trigger === 'click') {
                            e.preventDefault();
                        }
                    });
                });
            }
        }

        widget.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape') {
                return;
            }
            closeMenuContainer();
            if (list) {
                list.querySelectorAll('.menu-item-has-children.is-open').forEach(function (item) {
                    item.classList.remove('is-open');
                    var link = item.querySelector(':scope > a');
                    if (link) {
                        link.setAttribute('aria-expanded', 'false');
                    }
                });
            }
            if (toggle) {
                toggle.focus();
            }
        });

        widget.dataset.elementskeyMenuInit = 'yes';
    }

    function hideMegaSourceSections() {
        document.querySelectorAll('nav.elementskey-mega-menu-widget[data-hide-sections]').forEach(function (nav) {
            var ids = (nav.getAttribute('data-hide-sections') || '').split(',');
            ids.forEach(function (id) {
                id = (id || '').trim();
                if (!id) {
                    return;
                }
                document.querySelectorAll('[data-id="' + id + '"]').forEach(function (el) {
                    if (el.closest('nav.elementskey-mega-menu-widget')) {
                        return;
                    }
                    el.style.display = 'none';
                });
            });
        });
    }

    function initAll(scope) {
        var root = scope && scope.querySelectorAll ? scope : document;
        root.querySelectorAll('.elementskey-portfolio-widget').forEach(initPortfolioFilter);
        root.querySelectorAll('.elementskey-off-canvas-widget').forEach(initOffCanvas);
        root.querySelectorAll('.elementskey-counter-widget').forEach(initCounter);
        root.querySelectorAll('.elementskey-tabs-widget').forEach(initTabs);
        root.querySelectorAll('.elementskey-tabs-widget').forEach(initTabsPosition);
        root.querySelectorAll('.elementskey-accordion-widget').forEach(initAccordion);
        initSwiperWidgets(root);
        initAnimatedHeadline(root);
        initCountdown(root);
        initTableOfContent(root);
        initProgressTracker(root);
        initVideoPlaylist(root);
        initLottieWidgets(root);
        initForms(root);
        initLoopPagination(root);
        initCreateLoopTemplate(root);
        initCodeCopy(root);
        root.querySelectorAll('.elementskey-gallery-widget').forEach(initGalleryWidget);
        root.querySelectorAll('.elementskey-menu-widget').forEach(initMenus);
        hideMegaSourceSections();
    }

    function boot() {
        initAll(document);

        if (window.jQuery) {
            window.jQuery(window).on('elementor/frontend/init', function () {
                if (window.elementorFrontend && window.elementorFrontend.hooks) {
                    initAll(document);
                }
            });
        }
    }

    document.addEventListener('elementskey:loop-updated', function (event) {
        initAll(event.target);
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }

    if (window.jQuery) {
        window.jQuery(window).on('elementor/frontend/init', function () {
            if (window.elementorFrontend && window.elementorFrontend.hooks) {
                var addReadyHook = function (widgetName) {
                    window.elementorFrontend.hooks.addAction(
                        'frontend/element_ready/' + widgetName + '.default',
                        function (scope) {
                            var root = scope && scope[0] ? scope[0] : document;
                            initAll(root);
                        }
                    );
                };

                [
                    'elementskey_portfolio',
                    'elementskey_off_canvas',
                    'elementskey_counter',
                    'elementskey_tabs',
                    'elementskey_accordion',
                    'elementskey_slides',
                    'elementskey_media_carousel',
                    'elementskey_testimonial_carousel',
                    'elementskey_animated_headline',
                    'elementskey_countdown',
                    'elementskey_table_of_content',
                    'elementskey_progress_tracker',
                    'elementskey_video_playlist',
                    'elementskey_lottie',
                    'elementskey_form',
                    'elementskey_code_highlight',
                    'elementskey_loop_grid',
                    'elementskey_basic_gallery',
                    'elementskey_menu',
                    'elementskey_mega_menu',
                    'elementskey_wp_menu'
                ].forEach(addReadyHook);
            }
        });
    }
}());
