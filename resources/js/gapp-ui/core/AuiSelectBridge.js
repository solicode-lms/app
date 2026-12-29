/**
 * Pont vanilla JS ActiveUI remplaçant Select2 sans jQuery sur le layout admin-tw.
 * Wrappe chaque `<select class="select2">` natif avec un menu filtrable (simple/multiple),
 * pastilles couleur (`data-color`), navigation clavier et support des modales empilées.
 */

function normalizeText(value) {
    return String(value ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim();
}

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

export class AuiSelectBridge {
    static _instances = new Set();
    static _globalsBound = false;

    static isActive() {
        return typeof window !== 'undefined'
            && !(window.jQuery && window.jQuery.fn && typeof window.jQuery.fn.select2 === 'function')
            && Boolean(window.Alpine?.store?.('activeUi'));
    }

    static bindGlobalListeners() {
        if (AuiSelectBridge._globalsBound || typeof document === 'undefined') return;
        AuiSelectBridge._globalsBound = true;

        document.addEventListener('mousedown', (event) => {
            AuiSelectBridge._instances.forEach((inst) => {
                if (!inst.isOpen) return;
                if (inst.wrapper.contains(event.target) || inst.panel.contains(event.target)) {
                    return;
                }
                inst.close();
            });
        });

        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') return;
            AuiSelectBridge._instances.forEach((inst) => {
                if (inst.isOpen) {
                    event.stopPropagation();
                    inst.close();
                    inst.trigger.focus();
                }
            });
        }, true);

        window.addEventListener('resize', () => {
            AuiSelectBridge._instances.forEach((inst) => {
                if (inst.isOpen) inst.positionPanel();
            });
        });

        window.addEventListener('scroll', () => {
            AuiSelectBridge._instances.forEach((inst) => {
                if (inst.isOpen) inst.positionPanel();
            });
        }, true);
    }

    static closeAll(rootEl = document) {
        AuiSelectBridge._instances.forEach((inst) => {
            if (inst.isOpen && (!rootEl || rootEl === document || rootEl.contains(inst.selectEl))) {
                inst.close();
            }
        });
    }

    static initIn(rootEl, onChange, resolvedSelector) {
        if (!rootEl || typeof rootEl.querySelectorAll !== 'function') return;
        AuiSelectBridge.bindGlobalListeners();

        rootEl.querySelectorAll(resolvedSelector).forEach((selectEl) => {
            const rawName = selectEl.dataset.gappFilter || selectEl.getAttribute('name') || '';
            const fieldName = rawName.replace(/\[\]$/, '');
            if (!fieldName) return;

            if (selectEl._auiBridge) {
                selectEl._auiBridge.onChange = onChange;
                selectEl._auiBridge.refresh();
                return;
            }

            const instance = new AuiSelectBridgeInstance(selectEl, fieldName, onChange);
            selectEl._auiBridge = instance;
            AuiSelectBridge._instances.add(instance);
        });
    }

    static syncFromForm(rootEl, form = {}, resolvedSelector, labels = {}) {
        if (!rootEl || typeof rootEl.querySelectorAll !== 'function') return;

        rootEl.querySelectorAll(resolvedSelector).forEach((selectEl) => {
            const rawName = selectEl.dataset.gappFilter || selectEl.getAttribute('name') || '';
            const fieldName = rawName.replace(/\[\]$/, '');
            if (!fieldName) return;

            const isMultiple = selectEl.hasAttribute('multiple');
            const rawValue = form[fieldName];
            const targetValue = isMultiple
                ? (Array.isArray(rawValue) ? rawValue.map(String) : [])
                : (rawValue !== null && rawValue !== undefined ? String(rawValue) : '');

            if (!isMultiple && targetValue !== '') {
                const exists = Array.from(selectEl.options).some((opt) => String(opt.value) === targetValue);
                if (!exists) {
                    const dynamicOption = document.createElement('option');
                    dynamicOption.value = targetValue;
                    dynamicOption.textContent = String(labels[fieldName] ?? `#${targetValue}`);
                    selectEl.appendChild(dynamicOption);
                }
            }

            selectEl.dataset.gappSyncing = '1';
            if (isMultiple) {
                const selectedSet = new Set(targetValue);
                Array.from(selectEl.options).forEach((opt) => {
                    opt.selected = selectedSet.has(String(opt.value));
                });
            } else {
                if (targetValue === '') {
                    let emptyOpt = Array.from(selectEl.options).find((opt) => opt.value === '');
                    if (!emptyOpt) {
                        emptyOpt = document.createElement('option');
                        emptyOpt.value = '';
                        emptyOpt.textContent = '';
                        selectEl.insertBefore(emptyOpt, selectEl.firstChild);
                    }
                    Array.from(selectEl.options).forEach((opt) => {
                        opt.removeAttribute('selected');
                        opt.selected = opt.value === '';
                    });
                    selectEl.value = '';
                    selectEl.selectedIndex = Array.from(selectEl.options).indexOf(emptyOpt);
                } else {
                    Array.from(selectEl.options).forEach((opt) => {
                        const isMatch = String(opt.value) === targetValue;
                        opt.selected = isMatch;
                        if (isMatch) {
                            opt.setAttribute('selected', 'selected');
                        } else {
                            opt.removeAttribute('selected');
                        }
                    });
                    selectEl.value = targetValue;
                }
            }
            delete selectEl.dataset.gappSyncing;

            selectEl._auiBridge?.refresh();
        });

        AuiSelectBridge.syncDisabled(rootEl, resolvedSelector);
    }

    static syncDisabled(rootEl, resolvedSelector) {
        if (!rootEl || typeof rootEl.querySelectorAll !== 'function') return;
        rootEl.querySelectorAll(resolvedSelector).forEach((selectEl) => {
            selectEl._auiBridge?.syncDisabled();
        });
    }

    static syncErrors(rootEl, errors = {}, resolvedSelector) {
        if (!rootEl || typeof rootEl.querySelectorAll !== 'function') return;
        rootEl.querySelectorAll(resolvedSelector).forEach((selectEl) => {
            const rawName = selectEl.getAttribute('name') || '';
            const fieldName = rawName.replace(/\[\]$/, '');
            if (!fieldName || !selectEl._auiBridge) return;
            selectEl._auiBridge.setError(Boolean(errors[fieldName]));
        });
    }

    static refresh(selectEl) {
        selectEl?._auiBridge?.refresh();
    }

    static destroy(selectEl) {
        const inst = selectEl?._auiBridge;
        if (!inst) return;
        inst.destroy();
        AuiSelectBridge._instances.delete(inst);
        delete selectEl._auiBridge;
    }
}

class AuiSelectBridgeInstance {
    constructor(selectEl, fieldName, onChange) {
        this.selectEl = selectEl;
        this.fieldName = fieldName;
        this.onChange = onChange;
        this.isMultiple = selectEl.hasAttribute('multiple');
        this.isFilter = selectEl.hasAttribute('data-gapp-filter');
        this.isInline = selectEl.dataset.gappInlineBridge === '1';
        this.allowClear = this.isFilter || (!this.isMultiple && !this.isInline && !selectEl.hasAttribute('required'));
        this.isOpen = false;
        this.searchQuery = '';
        this.highlightedIndex = 0;

        const emptyOption = Array.from(selectEl.options).find((opt) => opt.value === '');
        const emptyLabel = emptyOption?.textContent?.trim() || '';
        this.placeholder = selectEl.dataset.placeholder || emptyLabel || 'Sélectionnez une option...';

        this.mount();
    }

    mount() {
        this.selectEl.dataset.auiSelectBridge = '1';
        this.selectEl.style.display = 'none';

        this.wrapper = document.createElement('div');
        this.wrapper.className = 'aui-select-bridge';

        this.trigger = document.createElement('button');
        this.trigger.type = 'button';
        this.trigger.className = (this.isFilter || this.isInline)
            ? 'aui-select-trigger aui-select-trigger-sm'
            : 'aui-select-trigger';
        this.trigger.setAttribute('aria-haspopup', 'listbox');
        this.trigger.setAttribute('aria-expanded', 'false');

        this.valueContainer = document.createElement('span');
        this.valueContainer.className = 'aui-select-value';

        this.actionsContainer = document.createElement('span');
        this.actionsContainer.className = 'aui-select-actions';

        this.clearBtn = document.createElement('span');
        this.clearBtn.className = 'aui-select-clear';
        this.clearBtn.setAttribute('role', 'button');
        this.clearBtn.setAttribute('title', 'Effacer');
        this.clearBtn.innerHTML = '<i class="fas fa-times"></i>';
        this.clearBtn.addEventListener('mousedown', (e) => {
            e.preventDefault();
            e.stopPropagation();
        });
        this.clearBtn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            this.clearSelection();
        });

        this.chevron = document.createElement('i');
        this.chevron.className = 'fas fa-chevron-down aui-select-chevron';

        this.actionsContainer.appendChild(this.clearBtn);
        this.actionsContainer.appendChild(this.chevron);
        this.trigger.appendChild(this.valueContainer);
        this.trigger.appendChild(this.actionsContainer);
        this.wrapper.appendChild(this.trigger);

        this.selectEl.insertAdjacentElement('afterend', this.wrapper);

        // Panneau téléporté dans body pour ne jamais être coupé par overflow-hidden
        this.panel = document.createElement('div');
        this.panel.className = 'aui-select-panel';
        this.panel.style.display = 'none';

        const searchWrap = document.createElement('div');
        searchWrap.className = 'aui-select-search-wrap';
        this.searchInput = document.createElement('input');
        this.searchInput.type = 'text';
        this.searchInput.className = 'aui-input aui-input-sm';
        this.searchInput.placeholder = 'Filtrer...';
        this.searchInput.autocomplete = 'off';
        searchWrap.appendChild(this.searchInput);

        this.listEl = document.createElement('div');
        this.listEl.className = 'aui-select-list';
        this.listEl.setAttribute('role', 'listbox');

        this.panel.appendChild(searchWrap);
        this.panel.appendChild(this.listEl);
        document.body.appendChild(this.panel);

        this.trigger.addEventListener('click', () => {
            if (this.selectEl.disabled) return;
            this.isOpen ? this.close() : this.open();
        });

        this.trigger.addEventListener('keydown', (e) => {
            if (this.selectEl.disabled) return;
            if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                this.open();
            }
        });

        this.searchInput.addEventListener('input', () => {
            this.searchQuery = this.searchInput.value;
            this.highlightedIndex = 0;
            this.renderOptions();
        });

        this.searchInput.addEventListener('keydown', (e) => {
            const opts = this.getFilteredOptions();
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (opts.length) {
                    this.highlightedIndex = (this.highlightedIndex + 1) % opts.length;
                    this.renderOptions();
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (opts.length) {
                    this.highlightedIndex = (this.highlightedIndex - 1 + opts.length) % opts.length;
                    this.renderOptions();
                }
            } else if (e.key === 'Enter') {
                e.preventDefault();
                const picked = opts[this.highlightedIndex] || opts[0];
                if (picked) this.selectOption(picked.value);
            } else if (e.key === 'Escape') {
                e.preventDefault();
                this.close();
                this.trigger.focus();
            }
        });

        this.refresh();
    }

    getOptions() {
        return Array.from(this.selectEl.options)
            .filter((opt) => opt.value !== '')
            .map((opt) => ({
                value: String(opt.value),
                label: (opt.textContent || '').trim() || String(opt.value),
                color: opt.dataset?.color || opt.getAttribute('data-color') || null,
                syscolor: opt.dataset?.syscolor || opt.getAttribute('data-syscolor') || null,
                selected: opt.selected,
                disabled: opt.disabled,
            }));
    }

    resolveColorVisual(opt) {
        const hasExplicitColor = Boolean(opt?.color || opt?.syscolor);
        const isColorSelect = this.selectEl.classList.contains('select2Color')
            || this.fieldName === 'sys_color_id';

        if (!hasExplicitColor && !isColorSelect) {
            return { hasColor: false, slug: null, rawColor: null };
        }

        const store = window.Alpine?.store?.('activeUi');
        const candidate = opt?.syscolor || opt?.color || (isColorSelect ? opt?.label : '');
        const slug = typeof store?.sysColorSlug === 'function'
            ? store.sysColorSlug(candidate, '')
            : '';

        if (slug) {
            return { hasColor: true, slug, rawColor: opt?.color || null };
        }
        if (opt?.color) {
            return { hasColor: true, slug: null, rawColor: opt.color };
        }
        return { hasColor: false, slug: null, rawColor: null };
    }

    buildColorBadgeOrLabel(opt) {
        const visual = this.resolveColorVisual(opt);
        if (visual.slug) {
            const badge = document.createElement('span');
            badge.className = 'aui-syscolor-badge aui-select-color-badge';
            badge.setAttribute('data-syscolor', visual.slug);
            const txt = document.createElement('span');
            txt.className = 'truncate';
            txt.textContent = opt.label;
            badge.appendChild(txt);
            return badge;
        }
        if (visual.rawColor) {
            const wrap = document.createElement('span');
            wrap.className = 'aui-select-color-custom';
            wrap.style.borderLeftColor = visual.rawColor;
            const dot = document.createElement('span');
            dot.className = 'aui-select-dot';
            dot.style.backgroundColor = visual.rawColor;
            const txt = document.createElement('span');
            txt.className = 'truncate';
            txt.textContent = opt.label;
            wrap.appendChild(dot);
            wrap.appendChild(txt);
            return wrap;
        }
        const text = document.createElement('span');
        text.className = 'truncate';
        text.textContent = opt.label;
        return text;
    }

    destroy() {
        this.close();
        this.wrapper?.remove();
        this.panel?.remove();
        if (this.selectEl) {
            this.selectEl.style.display = '';
            delete this.selectEl.dataset.auiSelectBridge;
        }
    }

    getFilteredOptions() {
        const q = normalizeText(this.searchQuery);
        const all = this.getOptions();
        if (!q) return all;
        return all.filter((opt) => normalizeText(opt.label).includes(q));
    }

    getSelectedValues() {
        if (this.isMultiple) {
            return Array.from(this.selectEl.selectedOptions)
                .map((opt) => String(opt.value))
                .filter((v) => v !== '');
        }
        return this.selectEl.value !== '' ? [String(this.selectEl.value)] : [];
    }

    open() {
        if (this.selectEl.disabled) return;
        AuiSelectBridge.closeAll();
        this.isOpen = true;
        this.searchQuery = '';
        this.searchInput.value = '';
        this.highlightedIndex = 0;

        this.wrapper.classList.add('aui-select-bridge-open');
        this.trigger.setAttribute('aria-expanded', 'true');
        this.panel.style.display = 'block';
        this.renderOptions();
        this.positionPanel();

        window.requestAnimationFrame(() => {
            this.searchInput.focus();
        });
    }

    close() {
        if (!this.isOpen) return;
        this.isOpen = false;
        this.wrapper.classList.remove('aui-select-bridge-open');
        this.trigger.setAttribute('aria-expanded', 'false');
        this.panel.style.display = 'none';
    }

    positionPanel() {
        const rect = this.trigger.getBoundingClientRect();
        const modal = this.selectEl.closest('[data-gapp-modal]');
        let zIndex = 45;
        if (modal) {
            const modalZ = parseInt(window.getComputedStyle(modal).zIndex || '60', 10) || 60;
            zIndex = modalZ + 30;
        }

        const viewportH = window.innerHeight;
        const spaceBelow = viewportH - rect.bottom;
        const spaceAbove = rect.top;
        const panelHeight = Math.min(this.panel.offsetHeight || 260, 290);
        const openUp = spaceBelow < Math.min(220, panelHeight) && spaceAbove > spaceBelow;

        this.panel.style.zIndex = String(zIndex);
        this.panel.style.width = `${Math.max(rect.width, 180)}px`;
        this.panel.style.left = `${Math.max(8, Math.min(rect.left, window.innerWidth - Math.max(rect.width, 180) - 8))}px`;
        if (openUp) {
            this.panel.style.top = `${Math.max(8, rect.top - panelHeight - 4)}px`;
        } else {
            this.panel.style.top = `${Math.min(viewportH - 40, rect.bottom + 4)}px`;
        }
    }

    selectOption(val) {
        if (this.selectEl.disabled) return;
        const key = String(val);

        if (this.isMultiple) {
            const opt = Array.from(this.selectEl.options).find((o) => String(o.value) === key);
            if (opt) opt.selected = !opt.selected;
            this.refresh();
            this.renderOptions();
            this.searchInput.focus();
        } else {
            this.selectEl.value = key;
            this.refresh();
            this.close();
            this.trigger.focus();
        }

        this.emitChange();
    }

    removeValue(val) {
        if (this.selectEl.disabled || !this.isMultiple) return;
        const key = String(val);
        const opt = Array.from(this.selectEl.options).find((o) => String(o.value) === key);
        if (opt) opt.selected = false;
        this.refresh();
        if (this.isOpen) this.renderOptions();
        this.emitChange();
    }

    clearSelection() {
        if (this.selectEl.disabled) return;
        if (this.isMultiple) {
            Array.from(this.selectEl.options).forEach((opt) => {
                opt.selected = false;
            });
        } else {
            Array.from(this.selectEl.options).forEach((opt) => {
                opt.selected = opt.value === '';
            });
            this.selectEl.value = '';
        }
        this.refresh();
        if (this.isOpen) this.close();
        this.emitChange();
    }

    emitChange() {
        if (this.selectEl.dataset.gappSyncing === '1') return;

        this.selectEl.dispatchEvent(new Event('change', { bubbles: true }));

        if (typeof this.onChange !== 'function') return;
        if (this.isMultiple) {
            const vals = this.getSelectedValues().map((v) => (/^\d+$/.test(v) ? Number(v) : v));
            this.onChange(this.fieldName, vals);
        } else {
            const raw = this.selectEl.value;
            const scalar = raw === '' || raw === null || raw === undefined
                ? ''
                : (/^\d+$/.test(String(raw)) ? Number(raw) : raw);
            this.onChange(this.fieldName, scalar);
        }
    }

    refresh() {
        const selectedValues = this.getSelectedValues();
        const options = this.getOptions();
        const selectedMap = new Map(options.map((o) => [o.value, o]));

        this.valueContainer.innerHTML = '';

        if (selectedValues.length === 0) {
            const span = document.createElement('span');
            span.className = 'aui-select-placeholder';
            span.textContent = this.placeholder;
            this.valueContainer.appendChild(span);
        } else if (this.isMultiple) {
            const tagsWrap = document.createElement('span');
            tagsWrap.className = 'aui-select-tags';
            selectedValues.forEach((val) => {
                const opt = selectedMap.get(val) || { value: val, label: val, color: null, syscolor: null };
                const visual = this.resolveColorVisual(opt);
                const badge = document.createElement('span');
                if (visual.slug) {
                    badge.className = 'aui-syscolor-badge aui-select-tag';
                    badge.setAttribute('data-syscolor', visual.slug);
                    badge.innerHTML = `<span>${escapeHtml(opt.label)}</span>`;
                } else {
                    badge.className = 'aui-badge aui-badge-brand aui-select-tag';
                    const dotHtml = visual.rawColor
                        ? `<span class="aui-select-dot" style="background-color:${escapeHtml(visual.rawColor)}"></span>`
                        : '';
                    badge.innerHTML = `${dotHtml}<span>${escapeHtml(opt.label)}</span>`;
                }

                if (!this.selectEl.disabled) {
                    const rm = document.createElement('span');
                    rm.className = 'aui-select-tag-remove';
                    rm.setAttribute('role', 'button');
                    rm.innerHTML = '<i class="fas fa-times"></i>';
                    rm.addEventListener('mousedown', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                    });
                    rm.addEventListener('click', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        this.removeValue(val);
                    });
                    badge.appendChild(rm);
                }
                tagsWrap.appendChild(badge);
            });
            this.valueContainer.appendChild(tagsWrap);
        } else {
            const opt = selectedMap.get(selectedValues[0]) || { label: selectedValues[0], color: null, syscolor: null };
            const singleWrap = document.createElement('span');
            singleWrap.className = 'aui-select-single';
            singleWrap.appendChild(this.buildColorBadgeOrLabel(opt));
            this.valueContainer.appendChild(singleWrap);
        }

        const showClear = this.allowClear && selectedValues.length > 0 && !this.selectEl.disabled;
        this.clearBtn.style.display = showClear ? 'inline-flex' : 'none';
        this.syncDisabled();
        if (this.isOpen) {
            this.renderOptions();
        }
    }

    renderOptions() {
        const opts = this.getFilteredOptions();
        const selectedSet = new Set(this.getSelectedValues());
        this.listEl.innerHTML = '';

        if (opts.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'aui-select-empty';
            empty.textContent = 'Aucun résultat';
            this.listEl.appendChild(empty);
            return;
        }

        opts.forEach((opt, idx) => {
            const isSelected = selectedSet.has(opt.value);
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'aui-select-option';
            if (isSelected) btn.classList.add('is-selected');
            if (idx === this.highlightedIndex) btn.classList.add('is-highlighted');
            if (opt.disabled) btn.disabled = true;

            const left = document.createElement('span');
            left.className = 'aui-select-option-label';
            left.appendChild(this.buildColorBadgeOrLabel(opt));

            btn.appendChild(left);

            if (isSelected) {
                const check = document.createElement('i');
                check.className = 'fas fa-check aui-select-check';
                btn.appendChild(check);
            }

            btn.addEventListener('mouseenter', () => {
                this.highlightedIndex = idx;
            });
            btn.addEventListener('mousedown', (e) => {
                e.preventDefault();
            });
            btn.addEventListener('click', () => {
                this.selectOption(opt.value);
            });

            this.listEl.appendChild(btn);
        });
    }

    syncDisabled() {
        const disabled = Boolean(this.selectEl.disabled);
        this.trigger.disabled = disabled;
        this.trigger.setAttribute('aria-disabled', disabled ? 'true' : 'false');
        this.wrapper.classList.toggle('is-disabled', disabled);
        if (disabled && this.isOpen) {
            this.close();
        }
    }

    setError(hasError) {
        this.trigger.classList.toggle('aui-input-error', Boolean(hasError));
    }
}
