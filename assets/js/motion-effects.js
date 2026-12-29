(function () {
    'use strict';

    const selector = '[data-elementskey-motion]';
    const prefix = 'elementskey_motion_';
    const stickyTop = 'elementskey-motion-sticky-top';
    const stickyBottom = 'elementskey-motion-sticky-bottom';
    const move = 'elementskey-motion-move';
    const fade = 'elementskey-motion-fade';
    const offsetProperty = '--elementskey-motion-offset';
    const xProperty = '--elementskey-motion-x';
    const yProperty = '--elementskey-motion-y';
    const opacityProperty = '--elementskey-motion-opacity';
    const defaultBreakpoints = {
        mobile: { value: 767, direction: 'max' },
        tablet: { value: 1024, direction: 'max' }
    };
    const states = new Map();
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');
    const sizeObserver = 'ResizeObserver' in window ? new ResizeObserver(schedule) : null;
    let frame = 0;
    let pointer = null;
    let editorFrontend = null;

    function clamp(value, min, max) {
        return Math.max(min, Math.min(max, value));
    }

    function breakpoints() {
        const frontend = window.elementorFrontend;
        return frontend && frontend.config && frontend.config.responsive && frontend.config.responsive.activeBreakpoints || defaultBreakpoints;
    }

    function viewportDevice(width) {
        const configured = Object.entries(breakpoints());
        const smaller = configured.filter(function (entry) {
            return entry[1].direction === 'max';
        }).sort(function (first, second) {
            return first[1].value - second[1].value;
        });
        const larger = configured.find(function (entry) {
            return entry[1].direction === 'min' && width >= entry[1].value;
        });
        if (larger) {
            return { current: larger[0], offsets: ['desktop', larger[0]] };
        }
        const device = smaller.find(function (entry) {
            return width <= entry[1].value;
        });
        const fallback = ['desktop'].concat(smaller.map(function (entry) { return entry[0]; }).reverse());
        const current = device ? device[0] : 'desktop';
        return { current: current, offsets: fallback.slice(0, fallback.indexOf(current) + 1) };
    }

    function clear(node) {
        node.classList.remove(stickyTop, stickyBottom, move, fade);
        [offsetProperty, xProperty, yProperty, opacityProperty].forEach(function (property) {
            node.style.removeProperty(property);
        });
        if (sizeObserver) {
            sizeObserver.unobserve(node);
        }
        states.delete(node);
    }

    function setMotion(node, motion) {
        if (states.has(node)) {
            clear(node);
        }
        if (!motion || !Object.keys(motion).length) {
            return;
        }
        states.set(node, { motion: motion, y: 0, opacity: null });
        if (sizeObserver && (motion.parallax || motion.mouse || typeof motion.opacity === 'number')) {
            sizeObserver.observe(node);
        }
        schedule();
    }

    function measureMotion(node, state, width, height, device) {
        const motion = state.motion;
        const sticky = motion.sticky && (!motion.devices || motion.devices.includes(device.current)) ? motion.sticky : '';
        const offsets = motion.offsets || {};
        const offset = sticky ? device.offsets.reduce(function (value, key) { return offsets[key] || value; }, '0px') : '';
        const next = { sticky: sticky, offset: offset, x: 0, y: 0, move: false, fade: false };
        if (reducedMotion.matches || (!motion.parallax && !motion.mouse && typeof motion.opacity !== 'number')) {
            return next;
        }

        const rect = node.getBoundingClientRect();
        const top = rect.top - state.y;
        const center = top + rect.height / 2;
        const progress = clamp((height / 2 - center) / Math.max(1, (height + rect.height) / 2), -1, 1);
        const mouse = finePointer.matches && motion.mouse;
        next.move = Boolean(motion.parallax || mouse);
        next.y = progress * (motion.parallax || 0);
        if (mouse && pointer && top < height && top + rect.height > 0) {
            next.x = clamp(pointer.x * 2 / width - 1, -1, 1) * motion.mouse;
            next.y += clamp(pointer.y * 2 / height - 1, -1, 1) * motion.mouse;
        }
        if (typeof motion.opacity === 'number') {
            if (state.opacity === null) {
                state.opacity = Number(window.getComputedStyle(node).opacity);
            }
            next.fade = true;
            next.opacity = state.opacity * (1 - Math.abs(progress) * (1 - motion.opacity));
        }
        return next;
    }

    function renderFrame() {
        frame = 0;
        const width = Math.max(1, window.innerWidth);
        const height = Math.max(1, window.innerHeight);
        const device = viewportDevice(width);
        const changes = [];

        states.forEach(function (state, node) {
            if (node.isConnected) {
                changes.push([node, state, measureMotion(node, state, width, height, device)]);
            } else {
                clear(node);
            }
        });

        changes.forEach(function (change) {
            const [node, state, next] = change;
            const stickyChanged = node.classList.contains(stickyTop) !== (next.sticky === 'top') ||
                node.classList.contains(stickyBottom) !== (next.sticky === 'bottom') ||
                node.style.getPropertyValue(offsetProperty) !== next.offset;
            node.classList.toggle(stickyTop, next.sticky === 'top');
            node.classList.toggle(stickyBottom, next.sticky === 'bottom');
            if (stickyChanged) {
                if (next.offset) {
                    node.style.setProperty(offsetProperty, next.offset);
                } else {
                    node.style.removeProperty(offsetProperty);
                }
                if (state.motion.parallax || typeof state.motion.opacity === 'number') {
                    schedule();
                }
            }
            node.classList.toggle(move, next.move);
            node.classList.toggle(fade, next.fade);
            if (next.move) {
                node.style.setProperty(xProperty, next.x.toFixed(3) + 'px');
                node.style.setProperty(yProperty, next.y.toFixed(3) + 'px');
            } else {
                node.style.removeProperty(xProperty);
                node.style.removeProperty(yProperty);
            }
            state.y = next.move ? next.y : 0;
            if (next.fade) {
                node.style.setProperty(opacityProperty, next.opacity.toFixed(4));
            } else {
                node.style.removeProperty(opacityProperty);
                state.opacity = null;
            }
        });
    }

    function schedule() {
        if (!frame && states.size) {
            frame = window.requestAnimationFrame(renderFrame);
        }
    }

    function refresh() {
        states.forEach(function (state, node) {
            node.classList.remove(fade);
            state.opacity = null;
        });
        schedule();
    }

    function scan(root) {
        if (root.nodeType === 1 && root.matches(selector)) {
            readNode(root);
        }
        if (root.querySelectorAll) {
            root.querySelectorAll(selector).forEach(readNode);
        }
    }

    function readNode(node) {
        if (states.has(node)) {
            return;
        }
        try {
            setMotion(node, JSON.parse(node.getAttribute('data-elementskey-motion')));
        } catch (error) {
            return;
        }
    }

    function slider(value, fallback, maximum) {
        const size = value && value.size;
        return size === '' || size === null || size === undefined || !Number.isFinite(Number(size))
            ? fallback
            : clamp(Number(size), 0, maximum);
    }

    function editorMotion(settings) {
        const motion = {};
        const sticky = settings[prefix + 'sticky'];
        if (sticky === 'top' || sticky === 'bottom') {
            motion.sticky = sticky;
            const devices = settings[prefix + 'sticky_devices'];
            if (Array.isArray(devices) && devices.length) {
                motion.devices = devices;
            }
            motion.offsets = {};
            ['desktop'].concat(Object.keys(breakpoints())).forEach(function (device) {
                const offset = settings[prefix + 'sticky_offset' + (device === 'desktop' ? '' : '_' + device)];
                const unit = offset && offset.unit === '%' ? '%' : 'px';
                const size = slider(offset, null, unit === '%' ? 50 : 500);
                if (size !== null) {
                    motion.offsets[device] = size + unit;
                }
            });
        }
        if (settings[prefix + 'parallax'] === 'yes') {
            motion.parallax = slider(settings[prefix + 'parallax_distance'], 60, 200);
        }
        if (settings[prefix + 'opacity'] === 'yes') {
            motion.opacity = slider(settings[prefix + 'opacity_floor'], 0.3, 1);
        }
        if (settings[prefix + 'mouse'] === 'yes') {
            motion.mouse = slider(settings[prefix + 'mouse_distance'], 20, 100);
        }
        return motion;
    }

    function setupEditor() {
        const frontend = window.elementorFrontend;
        const base = window.elementorModules?.frontend?.handlers?.Base;
        if (!frontend || !frontend.hooks || !frontend.isEditMode() || frontend === editorFrontend || !base) {
            return;
        }
        editorFrontend = frontend;
        const EditorHandler = base.extend({
            onInit: function () {
                base.prototype.onInit.apply(this, arguments);
                this.applyMotion();
            },
            onElementChange: function (name) {
                if (name.indexOf(prefix) === 0) {
                    this.applyMotion();
                }
            },
            applyMotion: function () {
                const model = frontend.config.elements.data[this.getModelCID()];
                if (model) {
                    setMotion(this.$element[0], editorMotion(model.attributes));
                }
            },
            onDestroy: function () {
                clear(this.$element[0]);
                base.prototype.onDestroy.apply(this, arguments);
            }
        });
        frontend.hooks.addAction('frontend/element_ready/global', function ($element) {
            if ($element.data('model-cid')) {
                frontend.elementsHandler.addHandler(EditorHandler, { $element: $element, elementName: 'global' });
            }
        });
    }

    function init() {
        scan(document);
        if ('MutationObserver' in window) {
            const observer = new MutationObserver(function (records) {
                records.forEach(function (record) {
                    record.addedNodes.forEach(scan);
                });
                schedule();
            });
            observer.observe(document.body, { childList: true, subtree: true });
        }
    }

    window.addEventListener('scroll', schedule, { capture: true, passive: true });
    window.addEventListener('resize', refresh);
    window.addEventListener('pointermove', function (event) {
        if (event.pointerType === 'mouse' && finePointer.matches) {
            pointer = { x: event.clientX, y: event.clientY };
            schedule();
        }
    }, { passive: true });
    document.documentElement.addEventListener('pointerleave', function () {
        pointer = null;
        schedule();
    });
    [reducedMotion, finePointer].forEach(function (query) {
        if (query.addEventListener) {
            query.addEventListener('change', refresh);
        } else if (query.addListener) {
            query.addListener(refresh);
        }
    });
    if (window.jQuery) {
        window.jQuery(window).on('elementor/frontend/init', setupEditor);
    }
    setupEditor();
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }
}());
