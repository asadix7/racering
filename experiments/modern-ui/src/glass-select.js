import TomSelect from 'tom-select';

export function registerGlassSelect(Alpine) {
    Alpine.data('glassSelect', () => {
        let instance;
        return {
            init() {
                const select = this.$refs.select;
                if (!select || select.tomselect) return;
                const compact = this.$el.dataset.display === 'compact';
                const summaryMode = compact && select.multiple;
                try {
                    instance = new TomSelect(select, {
                        create: false,
                        plugins: select.multiple && !summaryMode ? { remove_button: { title: 'حذف گزینه', label: '×' }, clear_button: { title: 'پاک کردن همه گزینه‌ها', html: (data) => '<button type="button" class="' + data.className + '" aria-label="پاک کردن همه گزینه‌ها" title="پاک کردن همه گزینه‌ها">×</button>' } } : {},
                        allowEmptyOption: true,
                        maxItems: select.multiple ? (Number(select.dataset.maxItems) || null) : 1,
                        closeAfterSelect: !select.multiple,
                        hideSelected: select.multiple && !summaryMode,
                        searchField: select.dataset.searchable === 'false' ? [] : ['text'],
                        controlInput: select.dataset.searchable === 'false' ? null : '<input type="text" autocomplete="off" size="1" />',
                        render: {
                            no_results: () => '<div class="no-results">گزینه‌ای پیدا نشد.</div>',
                        },
                    });
                    instance.focus_node.setAttribute('aria-label', select.getAttribute('aria-label') || 'انتخاب');
                    if (summaryMode) {
                        const summary = document.createElement('span');
                        summary.className = 'gf-selection-summary';
                        summary.setAttribute('aria-hidden', 'true');
                        instance.control.prepend(summary);
                        const clear = document.createElement('button');
                        clear.type = 'button';
                        clear.className = 'gf-summary-clear';
                        clear.textContent = 'پاک کردن انتخاب‌ها';
                        clear.addEventListener('click', event => {
                            event.preventDefault();
                            event.stopPropagation();
                            instance.clear();
                            instance.refreshOptions(false);
                            instance.focus();
                        });
                        clear.addEventListener('mousedown', event => event.stopPropagation());
                        instance.dropdown.append(clear);
                        const update = () => {
                            const names = instance.items.map(value => instance.options[value]?.text ?? value);
                            summary.textContent = names.length > 1 ? names.length.toLocaleString('fa-IR') + ' گزینه منتخب' : names[0] ?? '';
                            summary.title = names.join('، ');
                            clear.hidden = !names.length;
                            instance.focus_node.setAttribute('aria-label', [select.getAttribute('aria-label'), summary.title].filter(Boolean).join(': '));
                        };
                        const originalSelect = instance.onOptionSelect.bind(instance);
                        instance.onOptionSelect = (event, option) => {
                            const value = option?.dataset.value;
                            if (value !== undefined && instance.items.includes(value)) {
                                event.preventDefault();
                                instance.removeItem(value);
                                instance.refreshOptions(false);
                                return;
                            }
                            return originalSelect(event, option);
                        };
                        instance.on('change', update);
                        instance.on('item_add', update);
                        instance.on('item_remove', update);
                        instance.on('clear', update);
                        instance.on('dropdown_open', update);
                        instance.on('dropdown_close', update);
                        update();
                    }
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
