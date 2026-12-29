(function () {
    'use strict';

    let registered = false;

    function register() {
        const base = window.elementor?.modules.elements.types.NestedElementBase;
        if (registered || typeof base !== 'function') {
            return;
        }

        class NestedCarousel extends base {
            getType() {
                return 'elementskey_nested_carousel';
            }
        }

        window.elementor.elementsManager.registerElementType(new NestedCarousel());
        registered = true;
    }

    window.elementorCommon.elements.$window.on('elementor/nested-element-type-loaded', register);
    register();
})();
