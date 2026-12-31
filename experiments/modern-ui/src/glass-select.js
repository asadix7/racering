import TomSelect from 'tom-select/base';

export function registerGlassSelect(Alpine) {
    Alpine.data('glassSelect', () => {
        let instance;
        return {
            init() {
                const select = this.$refs.select;
                if (!select || select.tomselect) return;
                try {
                    instance = new TomSelect(select, {
                        create: false,
                        allowEmptyOption: true,
                        maxItems: select.multiple ? null : 1,
                        closeAfterSelect: !select.multiple,
                        hideSelected: select.multiple,
                        searchField: select.dataset.searchable === 'false' ? [] : ['text'],
                        controlInput: select.dataset.searchable === 'false' ? null : '<input type="text" autocomplete="off" size="1" />',
                        render: {
                            no_results: () => '<div class="no-results">گزینه‌ای پیدا نشد.</div>',
                        },
                    });
                    instance.focus_node.setAttribute('aria-label', select.getAttribute('aria-label') || 'انتخاب');
                    this.$el.classList.add('is-enhanced');
                } catch (error) {
                    select.tomselect?.destroy();
                    instance = undefined;
                    console.warn('Glass select enhancement unavailable', error);
                }
            },
            destroy() {
                instance?.destroy();
                instance = undefined;
            },
        };
    });
}
