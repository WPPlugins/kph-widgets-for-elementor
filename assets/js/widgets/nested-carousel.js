(function () {
    'use strict';

    const selector = '.elementskey-nested-carousel';
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let registered = false;

    function initialize(carousel) {
        if (carousel.hasAttribute('data-ready')) {
            return;
        }

        const track = carousel.querySelector(':scope > .elementskey-nested-carousel-track');
        const slides = Array.from(track.children);
        const controls = carousel.querySelector(':scope > .elementskey-nested-carousel-controls');
        const previous = controls?.querySelector('.elementskey-nested-carousel-previous');
        const next = controls?.querySelector('.elementskey-nested-carousel-next');
        const dots = controls?.querySelector('.elementskey-nested-carousel-dots');
        const play = carousel.querySelector(':scope > .elementskey-nested-carousel-play');
        const status = carousel.querySelector(':scope > .elementskey-nested-carousel-position');
        const delay = Number(carousel.dataset.delay);
        const rtl = getComputedStyle(track).direction === 'rtl';
        let playing = delay > 0 && !reduceMotion.matches;
        let focusSuspended = false;
        let hovering = false;
        let inView = true;
        let active = 0;
        let end = 0;
        let shown = 1;
        let dotButtons = [];
        let rotationTimer;
        let settleTimer;
        let announce = false;

        carousel.setAttribute('data-ready', '');

        function scheduleRotation() {
            window.clearTimeout(rotationTimer);
            if (playing && !focusSuspended && end > 0 && inView && !hovering && !document.hidden && carousel.isConnected) {
                rotationTimer = window.setTimeout(function () {
                    move(active < end ? active + 1 : 0);
                }, delay);
            }
        }

        function updatePlayButton() {
            if (!play) {
                return;
            }
            play.hidden = end === 0;
            play.textContent = playing ? carousel.dataset.pauseText : carousel.dataset.playText;
            play.setAttribute('aria-label', playing ? carousel.dataset.pauseLabel : carousel.dataset.playLabel);
        }

        function offset(slide) {
            const viewport = track.getBoundingClientRect();
            const bounds = slide.getBoundingClientRect();
            return rtl ? bounds.right - viewport.right : bounds.left - viewport.left;
        }

        function update() {
            if (track.clientWidth === 0) {
                return;
            }

            shown = Number(getComputedStyle(track).getPropertyValue('--ek-slide-count')) || 1;
            end = Math.max(0, slides.length - shown);
            active = slides.slice(0, end + 1).reduce(function (nearest, slide, index) {
                return Math.abs(offset(slide)) < Math.abs(offset(slides[nearest])) ? index : nearest;
            }, 0);

            if (controls) {
                controls.hidden = end === 0;
            }
            previous?.setAttribute('aria-disabled', String(active === 0));
            next?.setAttribute('aria-disabled', String(active === end));
            if (dots && dotButtons.length !== end + 1) {
                dotButtons = Array.from({ length: end + 1 }, function (_, index) {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'elementskey-nested-carousel-dot';
                    button.setAttribute('aria-label', carousel.dataset.goTo.replace('%d', index + 1));
                    button.addEventListener('click', function () { move(index, true); });
                    return button;
                });
                dots.replaceChildren(...dotButtons);
            }
            dotButtons.forEach(function (button, index) {
                if (index === active) {
                    button.setAttribute('aria-current', 'true');
                } else {
                    button.removeAttribute('aria-current');
                }
            });

            slides.forEach(function (slide, index) {
                const visible = index >= active && index < active + shown;
                if (!visible && slide.contains(document.activeElement)) {
                    track.focus({ preventScroll: true });
                }
                slide.toggleAttribute('inert', !visible);
            });
            if (announce) {
                status.textContent = carousel.dataset.position.replace('%1$d', active + 1).replace('%2$d', slides.length);
                announce = false;
            }
            updatePlayButton();
            scheduleRotation();
        }

        function move(index, manual = false) {
            const destination = Math.min(end, Math.max(0, index));
            if (destination === active) {
                scheduleRotation();
                return;
            }

            announce = manual;
            track.scrollBy({ left: offset(slides[destination]), behavior: reduceMotion.matches ? 'instant' : 'smooth' });
        }

        track.addEventListener('scroll', function () {
            window.clearTimeout(settleTimer);
            window.clearTimeout(rotationTimer);
            settleTimer = window.setTimeout(update, 120);
        }, { passive: true });

        track.addEventListener('keydown', function (event) {
            if (event.target !== track || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey || end === 0) {
                return;
            }
            const forward = rtl ? 'ArrowLeft' : 'ArrowRight';
            const back = rtl ? 'ArrowRight' : 'ArrowLeft';
            const targetByKey = { [forward]: active + 1, [back]: active - 1, Home: 0, End: end };
            if (!Object.hasOwn(targetByKey, event.key)) {
                return;
            }
            event.preventDefault();
            move(targetByKey[event.key], true);
        });
        previous?.addEventListener('click', function () { move(active - 1, true); });
        next?.addEventListener('click', function () { move(active + 1, true); });

        if (play) {
            play.addEventListener('click', function () {
                playing = !playing;
                focusSuspended = false;
                updatePlayButton();
                scheduleRotation();
            });
            carousel.addEventListener('focusin', function (event) {
                if (event.target === play) {
                    focusSuspended = true;
                } else {
                    focusSuspended = false;
                    playing = false;
                }
                updatePlayButton();
                scheduleRotation();
            });
            carousel.addEventListener('focusout', function (event) {
                if (focusSuspended && !carousel.contains(event.relatedTarget)) {
                    focusSuspended = false;
                    playing = false;
                    updatePlayButton();
                    scheduleRotation();
                }
            });
            carousel.addEventListener('pointerenter', function (event) {
                hovering = event.pointerType !== 'touch';
                scheduleRotation();
            });
            carousel.addEventListener('pointerleave', function () {
                hovering = false;
                scheduleRotation();
            });
            document.addEventListener('visibilitychange', scheduleRotation);
            reduceMotion.addEventListener('change', function () {
                if (reduceMotion.matches) {
                    playing = false;
                    updatePlayButton();
                    scheduleRotation();
                }
            });
            if ('IntersectionObserver' in window) {
                new IntersectionObserver(function ([entry]) {
                    inView = entry.isIntersecting;
                    scheduleRotation();
                }).observe(carousel);
            }
        }

        if ('ResizeObserver' in window) {
            new ResizeObserver(update).observe(track);
        } else {
            window.addEventListener('resize', update);
        }
        update();
    }

    function find(scope = document) {
        if (window.elementorFrontend?.isEditMode()) {
            return;
        }
        scope.querySelectorAll(selector).forEach(initialize);
    }

    function register() {
        if (registered || !window.elementorFrontend?.hooks) {
            return;
        }
        registered = true;
        window.elementorFrontend.hooks.addAction('frontend/element_ready/elementskey_nested_carousel.default', function ($scope) {
            find($scope[0]);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { find(); });
    } else {
        find();
    }
    window.jQuery(window).on('elementor/frontend/init', register);
    register();
})();
