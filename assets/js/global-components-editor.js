(function () {
    'use strict';

    const config = window.elementskeyGlobalComponents;
    const selector = '.elementor-control-elementskey_template_unlink button';
    const widgetName = 'elementskey_template';
    const settingKeys = [
        'elementskey_template_overrides',
        'elementskey_template_override_title',
        'elementskey_template_override_image',
        'elementskey_template_override_link',
    ];

    function notify(button, message) {
        const control = button.closest('.elementor-control');
        let status = control.querySelector('[data-elementskey-copy-status]');
        if (!status) {
            status = document.createElement('p');
            status.dataset.elementskeyCopyStatus = '';
            status.setAttribute('role', 'status');
            control.appendChild(status);
        }
        status.textContent = message;
    }

    function instanceSettings(container) {
        const settings = container.settings.toJSON();
        const overrides = {};
        for (const key of settingKeys) {
            overrides[key] = settings[key];
        }
        return {
            source: String(settings.template_id || ''),
            linked: settings.elementskey_template_global === 'yes',
            overrides: JSON.stringify(overrides),
        };
    }

    function insertCopy(container, parent, elements) {
        const index = parent.view.collection.indexOf(container.model);
        if (index < 0 || !elements.every(model => parent.model.isValidChild(new window.Backbone.Model(model)))) {
            throw new Error(config.layout);
        }

        const commands = window.$e;
        const history = commands.internal('document/history/start-log', { type: 'add', title: config.label });
        const inserted = [];
        try {
            for (const [offset, model] of elements.entries()) {
                const copy = commands.run('document/elements/create', {
                    container: parent,
                    model,
                    options: { at: index + offset, clone: true, edit: false },
                });
                if (!copy || !copy.model) {
                    throw new Error(config.layout);
                }
                inserted.push(copy);
            }
            commands.run('document/elements/delete', { container });
        } catch (error) {
            for (const copy of inserted) {
                commands.run('document/elements/delete', { container: copy });
            }
            commands.internal('document/history/delete-log', { id: history });
            throw error;
        }
        commands.internal('document/history/end-log', { id: history });
    }

    if (!config) {
        return;
    }

    document.addEventListener('click', async event => {
        const button = event.target.closest(selector);
        const editor = window.elementor;
        if (!button || button.disabled || !editor || !window.$e) {
            return;
        }
        event.preventDefault();

        const view = editor.getPanelView().getCurrentPageView().getOption('editedElementView');
        const container = view && !view.isDestroyed && view.getContainer();
        if (!container || container.model.get('widgetType') !== widgetName || !container.parent || container.isLocked()) {
            return;
        }
        const settings = instanceSettings(container);
        if (!settings.source || !settings.linked) {
            return;
        }

        const id = editor.documents.getCurrentId();
        const parent = container.parent;
        button.disabled = true;
        notify(button, '');
        try {
            const response = await fetch(config.ajaxUrl, {
                method: 'POST',
                body: new URLSearchParams({
                    action: config.action,
                    nonce: config.nonce,
                    document_id: id,
                    template_id: settings.source,
                    overrides: settings.overrides,
                }),
            });
            const result = await response.json();
            if (!result.success || !Array.isArray(result.data?.elements) || !result.data.elements.length) {
                throw new Error(result.data?.message || config.error);
            }

            const current = instanceSettings(container);
            if (view.isDestroyed || !button.isConnected || container.parent !== parent || editor.documents.getCurrentId() !== id ||
                !current.linked || current.source !== settings.source || current.overrides !== settings.overrides) {
                return;
            }
            insertCopy(container, parent, result.data.elements);
        } catch (error) {
            notify(button, error.message || config.error);
        } finally {
            button.disabled = false;
        }
    });
}());
