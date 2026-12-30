import { MarkdownConverter } from './MarkdownConverter';

/**
 * Adaptateur générique éditeur riche pour les champs `.richText` dans les modales gapp-ui.
 * Utilise Summernote sur admin-v3 (jQuery) et un éditeur natif ActiveUI léger sans jQuery sur admin-tw.
 */
export class RichTextAdapter {
    static _fullscreenStates = new Set();

    static isActiveUiMode() {
        return typeof window !== 'undefined'
            && !(window.jQuery && window.jQuery.fn && typeof window.jQuery.fn.summernote === 'function')
            && Boolean(window.Alpine?.store?.('activeUi'));
    }

    /**
     * Initialise l'éditeur riche sur tous les textarea `.richText` contenus dans `rootEl`.
     * @param {HTMLElement} rootEl
     * @param {(fieldName: string, htmlValue: string) => void} onChange
     */
    static initIn(rootEl, onChange) {
        if (!rootEl || typeof rootEl.querySelectorAll !== 'function') return;

        if (RichTextAdapter.isActiveUiMode()) {
            RichTextAdapter.initActiveUiIn(rootEl, onChange);
            return;
        }

        const $ = window.jQuery;
        if (!$ || !$.fn || typeof $.fn.summernote !== 'function') {
            return;
        }

        const textareas = rootEl.querySelectorAll('textarea.richText');
        textareas.forEach((textarea) => {
            const $textarea = $(textarea);
            const fieldName = textarea.getAttribute('name');
            if (!fieldName) return;

            textarea._summernoteOnChange = onChange;

            if ($textarea.data('summernote')) {
                return;
            }

            $textarea.summernote({
                height: 140,
                lang: 'fr-FR',
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'italic', 'underline', 'clear']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['insert', ['link', 'table']],
                    ['view', ['fullscreen', 'codeview']],
                ],
                callbacks: {
                    onChange: (contents) => {
                        if (textarea.dataset.gappSyncing === '1') {
                            return;
                        }
                        const normalized = RichTextAdapter.normalizeEmpty(contents);
                        onChange(fieldName, normalized);
                    },
                    onBlur: () => {
                        if (textarea.dataset.gappSyncing === '1') {
                            return;
                        }
                        const contents = $textarea.summernote('code');
                        const normalized = RichTextAdapter.normalizeEmpty(contents);
                        onChange(fieldName, normalized);
                    },
                },
            });
        });
    }

    /**
     * Monte un éditeur riche natif ActiveUI (toolbar légère + contenteditable + vue HTML).
     */
    static initActiveUiIn(rootEl, onChange) {
        const actions = [
            { cmd: 'bold', icon: 'fa-bold', title: 'Gras' },
            { cmd: 'italic', icon: 'fa-italic', title: 'Italique' },
            { cmd: 'underline', icon: 'fa-underline', title: 'Souligné' },
            { sep: true },
            { cmd: 'formatBlock', arg: 'H3', icon: 'fa-heading', title: 'Sous-titre' },
            { cmd: 'insertUnorderedList', icon: 'fa-list-ul', title: 'Liste à puces' },
            { cmd: 'insertOrderedList', icon: 'fa-list-ol', title: 'Liste numérotée' },
            { sep: true },
            { cmd: 'createLink', icon: 'fa-link', title: 'Insérer un lien' },
            { cmd: 'removeFormat', icon: 'fa-eraser', title: 'Effacer le format' },
            { sep: true },
            { cmd: 'convertMarkdown', icon: 'fa-wand-magic-sparkles', title: 'Convertir le Markdown en texte riche' },
            { cmd: 'toggleSource', icon: 'fa-code', title: 'Afficher le code HTML' },
            { cmd: 'toggleFullscreen', icon: 'fa-expand', title: 'Éditer en plein écran', className: 'aui-richtext-btn-fullscreen' },
        ];

        rootEl.querySelectorAll('textarea.richText').forEach((textarea) => {
            const fieldName = textarea.getAttribute('name');
            if (!fieldName) return;

            if (textarea._auiRichText) {
                textarea._auiRichText.onChange = onChange;
                return;
            }

            textarea.dataset.auiRichtext = '1';
            textarea.style.display = 'none';

            const wrapper = document.createElement('div');
            wrapper.className = 'aui-richtext';

            const fsHeader = document.createElement('div');
            fsHeader.className = 'aui-richtext-fs-header';

            const fsTitleWrap = document.createElement('div');
            fsTitleWrap.className = 'flex min-w-0 items-center gap-2';
            const fsTitleIcon = document.createElement('i');
            fsTitleIcon.className = 'fas fa-pen-to-square text-xs opacity-70';
            const fsTitle = document.createElement('span');
            fsTitle.className = 'aui-richtext-fs-title truncate text-sm font-semibold';
            const fsHint = document.createElement('span');
            fsHint.className = 'hidden text-[11px] sm:inline';
            fsHint.style.color = 'var(--aui-text-muted)';
            fsHint.textContent = 'Échap pour réduire';
            fsTitleWrap.appendChild(fsTitleIcon);
            fsTitleWrap.appendChild(fsTitle);
            fsTitleWrap.appendChild(fsHint);

            const fsActions = document.createElement('div');
            fsActions.className = 'flex shrink-0 items-center gap-1.5';

            const fsSaveBtn = document.createElement('button');
            fsSaveBtn.type = 'button';
            fsSaveBtn.className = 'aui-btn aui-btn-primary aui-btn-xs';
            fsSaveBtn.title = 'Enregistrer le formulaire (Ctrl+S)';
            fsSaveBtn.innerHTML = '<i class="fas fa-save"></i><span>Enregistrer</span>';

            const fsCloseBtn = document.createElement('button');
            fsCloseBtn.type = 'button';
            fsCloseBtn.className = 'aui-btn aui-btn-soft aui-btn-xs';
            fsCloseBtn.title = 'Quitter le plein écran (Échap)';
            fsCloseBtn.innerHTML = '<i class="fas fa-compress"></i><span>Réduire</span>';

            fsActions.appendChild(fsSaveBtn);
            fsActions.appendChild(fsCloseBtn);
            fsHeader.appendChild(fsTitleWrap);
            fsHeader.appendChild(fsActions);

            const toolbar = document.createElement('div');
            toolbar.className = 'aui-richtext-toolbar';

            const editor = document.createElement('div');
            editor.className = 'aui-richtext-editor';
            editor.contentEditable = 'true';
            editor.setAttribute('role', 'textbox');
            editor.setAttribute('aria-multiline', 'true');
            editor.dataset.placeholder = textarea.getAttribute('placeholder') || 'Saisissez votre contenu...';

            const sourceArea = document.createElement('textarea');
            sourceArea.className = 'aui-richtext-source';
            sourceArea.style.display = 'none';

            const state = {
                textarea,
                parentForm: textarea.closest('form'),
                wrapper,
                fsHeader,
                fsTitle,
                fsSaveBtn,
                fullscreenBtn: null,
                toolbar,
                editor,
                sourceArea,
                sourceMode: false,
                fullscreen: false,
                placeholder: null,
                keydownHandler: null,
                onChange,
            };

            const pushValue = (rawHtml) => {
                if (textarea.dataset.gappSyncing === '1') return;
                const normalized = RichTextAdapter.normalizeEmpty(rawHtml);
                textarea.value = normalized;
                if (typeof state.onChange === 'function') {
                    state.onChange(fieldName, normalized);
                }
            };

            const syncCurrentValue = () => {
                if (state.sourceMode) {
                    editor.innerHTML = sourceArea.value;
                    pushValue(sourceArea.value);
                } else {
                    pushValue(editor.innerHTML);
                }
            };

            const submitParentForm = () => {
                if (textarea.disabled || textarea.readOnly) return;
                syncCurrentValue();
                const parentForm = state.parentForm || textarea.closest('form');
                RichTextAdapter.exitFullscreen(state, textarea);
                if (parentForm && typeof parentForm.requestSubmit === 'function') {
                    parentForm.requestSubmit();
                } else if (parentForm) {
                    parentForm.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
                }
            };

            fsSaveBtn.addEventListener('click', () => submitParentForm());
            fsCloseBtn.addEventListener('click', () => RichTextAdapter.exitFullscreen(state, textarea));

            actions.forEach((item) => {
                if (item.sep) {
                    const sep = document.createElement('span');
                    sep.className = 'aui-richtext-sep';
                    toolbar.appendChild(sep);
                    return;
                }

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = item.className ? `aui-richtext-btn ${item.className}` : 'aui-richtext-btn';
                btn.title = item.title;
                btn.innerHTML = `<i class="fas ${item.icon}"></i>`;
                if (item.cmd === 'toggleFullscreen') {
                    state.fullscreenBtn = btn;
                }
                btn.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                });
                btn.addEventListener('click', () => {
                    if (item.cmd === 'toggleFullscreen') {
                        if (state.fullscreen) {
                            RichTextAdapter.exitFullscreen(state, textarea);
                        } else {
                            RichTextAdapter.enterFullscreen(state, textarea, submitParentForm);
                        }
                        return;
                    }

                    if (textarea.disabled || textarea.readOnly) return;

                    if (item.cmd === 'toggleSource') {
                        state.sourceMode = !state.sourceMode;
                        btn.classList.toggle('is-active', state.sourceMode);
                        if (state.sourceMode) {
                            sourceArea.value = RichTextAdapter.normalizeEmpty(editor.innerHTML);
                            editor.style.display = 'none';
                            sourceArea.style.display = 'block';
                            sourceArea.focus();
                        } else {
                            editor.innerHTML = sourceArea.value;
                            sourceArea.style.display = 'none';
                            editor.style.display = 'block';
                            editor.focus();
                            pushValue(editor.innerHTML);
                        }
                        return;
                    }

                    if (item.cmd === 'convertMarkdown') {
                        if (state.sourceMode) return;
                        const plainText = (editor.innerText || '').replace(/\r\n|\r/g, '\n');
                        if (!plainText.trim()) return;
                        editor.innerHTML = MarkdownConverter.toHtml(plainText);
                        pushValue(editor.innerHTML);
                        return;
                    }

                    if (state.sourceMode) return;
                    editor.focus();

                    if (item.cmd === 'createLink') {
                        const url = window.prompt('URL du lien (https://...) :', 'https://');
                        if (url && /^https?:\/\/|^\/|^mailto:/i.test(url.trim())) {
                            document.execCommand('createLink', false, url.trim());
                        }
                    } else if (item.arg) {
                        document.execCommand(item.cmd, false, item.arg);
                    } else {
                        document.execCommand(item.cmd, false, null);
                    }

                    pushValue(editor.innerHTML);
                });
                toolbar.appendChild(btn);
            });

            editor.addEventListener('input', () => pushValue(editor.innerHTML));
            editor.addEventListener('blur', () => pushValue(editor.innerHTML));
            editor.addEventListener('paste', (e) => {
                if (textarea.disabled || textarea.readOnly || state.sourceMode) return;
                const clipboard = e.clipboardData || window.clipboardData;
                if (!clipboard) return;

                const plain = clipboard.getData('text/plain') || '';
                if (!plain.trim() || MarkdownConverter.hasHtmlMarkup(plain)) return;

                const htmlClip = clipboard.getData('text/html') || '';
                const hasExplicitMarkdown = /(^\s{0,3}(#{1,6}|[-*+]|\d+\.|>)\s+\S)|(\*\*[^\s*](?:[^*\n]*[^\s*])?\*\*)|(__[^\s_](?:[^_\n]*[^\s_])?__)|(~~[^\s~](?:[^~\n]*[^\s~])?~~)|(`[^`\n]+`)|(\[[^\]]+\]\((https?:\/\/|mailto:|\/)[^)\s]+\))/m.test(plain);

                if (!hasExplicitMarkdown && (MarkdownConverter.hasHtmlMarkup(htmlClip) || !MarkdownConverter.looksLikeMarkdown(plain))) {
                    return;
                }

                e.preventDefault();
                const html = MarkdownConverter.toHtml(plain);
                RichTextAdapter.insertHtmlAtCursor(editor, html);
                pushValue(editor.innerHTML);
            });
            sourceArea.addEventListener('input', () => {
                editor.innerHTML = sourceArea.value;
                pushValue(sourceArea.value);
            });

            wrapper.appendChild(fsHeader);
            wrapper.appendChild(toolbar);
            wrapper.appendChild(editor);
            wrapper.appendChild(sourceArea);
            textarea.insertAdjacentElement('afterend', wrapper);
            textarea._auiRichText = state;
        });
    }

    static resolveFieldLabel(textarea) {
        if (!textarea) return 'Éditeur texte riche';
        const id = textarea.getAttribute('id');
        const scope = textarea.closest('form') || document;
        if (id) {
            const labelEl = scope.querySelector(`label[for="${CSS.escape(id)}"]`);
            const text = labelEl?.textContent?.replace(/\*/g, '').replace(/\s+/g, ' ').trim();
            if (text) return text;
        }
        return (
            textarea.getAttribute('aria-label')
            || textarea.getAttribute('placeholder')
            || textarea.getAttribute('name')
            || 'Éditeur texte riche'
        );
    }

    static enterFullscreen(state, textarea, onCtrlSave) {
        if (!state || state.fullscreen) return;

        RichTextAdapter.exitAllFullscreen();

        state.parentForm = state.parentForm || textarea?.closest('form') || null;
        if (state.fsTitle) {
            state.fsTitle.textContent = RichTextAdapter.resolveFieldLabel(textarea);
        }
        if (state.fsSaveBtn) {
            const canSave = Boolean(state.parentForm) && !textarea?.disabled && !textarea?.readOnly;
            state.fsSaveBtn.style.display = canSave ? '' : 'none';
        }

        const parent = state.wrapper.parentNode;
        if (parent) {
            const anchor = document.createComment('aui-richtext-fullscreen-anchor');
            parent.insertBefore(anchor, state.wrapper);
            state.placeholder = anchor;
            document.body.appendChild(state.wrapper);
        }

        state.fullscreen = true;
        state.wrapper.classList.add('is-fullscreen');
        if (state.fullscreenBtn) {
            state.fullscreenBtn.classList.add('is-active');
            state.fullscreenBtn.title = 'Quitter le plein écran (Échap)';
            state.fullscreenBtn.innerHTML = '<i class="fas fa-compress"></i>';
        }

        if (RichTextAdapter._fullscreenStates.size === 0) {
            document.body.dataset.auiRichtextFsPrevOverflow = document.body.style.overflow || '';
            document.body.style.overflow = 'hidden';
        }
        RichTextAdapter._fullscreenStates.add(state);

        state.keydownHandler = (e) => {
            if (!state.fullscreen) return;
            if (e.key === 'Escape') {
                e.preventDefault();
                e.stopImmediatePropagation();
                RichTextAdapter.exitFullscreen(state, textarea);
                return;
            }
            if ((e.ctrlKey || e.metaKey) && String(e.key || '').toLowerCase() === 's') {
                e.preventDefault();
                e.stopImmediatePropagation();
                if (typeof onCtrlSave === 'function') {
                    onCtrlSave();
                }
            }
        };
        window.addEventListener('keydown', state.keydownHandler, true);

        const targetFocus = state.sourceMode ? state.sourceArea : state.editor;
        if (targetFocus && typeof targetFocus.focus === 'function') {
            targetFocus.focus();
        }
    }

    static exitFullscreen(state, textarea) {
        if (!state || !state.fullscreen) return;

        if (state.keydownHandler) {
            window.removeEventListener('keydown', state.keydownHandler, true);
            state.keydownHandler = null;
        }

        state.fullscreen = false;
        state.wrapper.classList.remove('is-fullscreen');
        if (state.fullscreenBtn) {
            state.fullscreenBtn.classList.remove('is-active');
            state.fullscreenBtn.title = 'Éditer en plein écran';
            state.fullscreenBtn.innerHTML = '<i class="fas fa-expand"></i>';
        }

        if (state.placeholder && state.placeholder.parentNode) {
            state.placeholder.parentNode.insertBefore(state.wrapper, state.placeholder);
            state.placeholder.remove();
        }
        state.placeholder = null;

        RichTextAdapter._fullscreenStates.delete(state);
        if (RichTextAdapter._fullscreenStates.size === 0) {
            document.body.style.overflow = document.body.dataset.auiRichtextFsPrevOverflow || '';
            delete document.body.dataset.auiRichtextFsPrevOverflow;
        }

        if (textarea && state.wrapper.isConnected) {
            const targetFocus = state.sourceMode ? state.sourceArea : state.editor;
            if (targetFocus && typeof targetFocus.focus === 'function') {
                targetFocus.focus();
            }
        }
    }

    static exitAllFullscreen() {
        Array.from(RichTextAdapter._fullscreenStates).forEach((state) => {
            RichTextAdapter.exitFullscreen(state, state.textarea);
        });
    }

    /**
     * Initialise automatiquement les champs `textarea.richText` présents dans des formulaires
     * autonomes (hors `entityFormModal`).
     */
    static initStandalone(rootEl = document) {
        if (!rootEl || typeof rootEl.querySelectorAll !== 'function' || !RichTextAdapter.isActiveUiMode()) {
            return;
        }

        rootEl.querySelectorAll('textarea.richText').forEach((textarea) => {
            if (textarea._auiRichText || textarea.closest('[x-data*="entityFormModal"]')) {
                return;
            }
            const container = textarea.parentElement;
            if (!container) return;
            RichTextAdapter.initActiveUiIn(container, () => {});
            if (textarea._auiRichText && textarea.value) {
                textarea._auiRichText.editor.innerHTML = textarea.value;
                textarea._auiRichText.sourceArea.value = textarea.value;
            }
        });
    }

    /**
     * Pousse les valeurs actuelles de `form` vers les éditeurs riches.
     * @param {HTMLElement} rootEl
     * @param {Record<string, any>} form
     */
    static syncFromForm(rootEl, form = {}) {
        if (!rootEl || typeof rootEl.querySelectorAll !== 'function') return;

        if (RichTextAdapter.isActiveUiMode()) {
            rootEl.querySelectorAll('textarea.richText').forEach((textarea) => {
                const fieldName = textarea.getAttribute('name');
                const state = textarea._auiRichText;
                if (!fieldName || !state) return;

                const rawValue = form[fieldName] ?? '';
                const { html: value, converted } = MarkdownConverter.normalizeForRichText(rawValue);
                const isReadOnly = Boolean(textarea.disabled || textarea.readOnly);

                textarea.dataset.gappSyncing = '1';
                textarea.value = value || '';
                state.editor.innerHTML = value || '';
                state.sourceArea.value = value || '';
                state.editor.contentEditable = isReadOnly ? 'false' : 'true';
                state.sourceArea.disabled = isReadOnly;
                state.wrapper.classList.toggle('aui-richtext-disabled', isReadOnly);
                delete textarea.dataset.gappSyncing;

                if (converted && String(rawValue).trim() !== '' && !isReadOnly) {
                    form[fieldName] = value;
                    if (typeof state.onChange === 'function') {
                        state.onChange(fieldName, value);
                    }
                }
            });
            return;
        }

        const $ = window.jQuery;
        if (!$ || !$.fn || typeof $.fn.summernote !== 'function') {
            return;
        }

        const textareas = rootEl.querySelectorAll('textarea.richText');
        textareas.forEach((textarea) => {
            const $textarea = $(textarea);
            const fieldName = textarea.getAttribute('name');
            if (!fieldName || !$textarea.data('summernote')) return;

            const rawValue = form[fieldName] ?? '';
            const { html: value, converted } = MarkdownConverter.normalizeForRichText(rawValue);
            const isReadOnly = Boolean(textarea.disabled || textarea.readOnly);

            textarea.dataset.gappSyncing = '1';
            $textarea.summernote('code', value || '');
            delete textarea.dataset.gappSyncing;

            if (converted && String(rawValue).trim() !== '' && !isReadOnly) {
                form[fieldName] = value;
                if (typeof textarea._summernoteOnChange === 'function') {
                    textarea._summernoteOnChange(fieldName, value);
                }
            }
        });
    }

    /**
     * Applique l'état d'erreur sur le conteneur éditeur en cas d'erreur 422.
     * @param {HTMLElement} rootEl
     * @param {Record<string, any>} errors
     */
    static syncErrors(rootEl, errors = {}) {
        if (!rootEl || typeof rootEl.querySelectorAll !== 'function') return;

        const textareas = rootEl.querySelectorAll('textarea.richText');
        textareas.forEach((textarea) => {
            const fieldName = textarea.getAttribute('name');
            if (!fieldName) return;

            if (textarea._auiRichText?.wrapper) {
                textarea._auiRichText.wrapper.classList.toggle('aui-richtext-error', Boolean(errors[fieldName]));
                return;
            }

            const editor = textarea.nextElementSibling;
            if (!editor || !editor.classList.contains('note-editor')) return;

            if (errors[fieldName]) {
                editor.classList.add('richText_is_invalid');
            } else {
                editor.classList.remove('richText_is_invalid');
            }
        });
    }

    static insertHtmlAtCursor(editor, html) {
        editor.focus();
        if (typeof document.execCommand === 'function') {
            const inserted = document.execCommand('insertHTML', false, html);
            if (inserted) return;
        }

        const selection = window.getSelection();
        if (!selection || selection.rangeCount === 0) {
            editor.insertAdjacentHTML('beforeend', html);
            return;
        }

        const range = selection.getRangeAt(0);
        range.deleteContents();
        const template = document.createElement('template');
        template.innerHTML = html;
        const fragment = template.content;
        const lastNode = fragment.lastChild;
        range.insertNode(fragment);
        if (lastNode) {
            const nextRange = document.createRange();
            nextRange.setStartAfter(lastNode);
            nextRange.collapse(true);
            selection.removeAllRanges();
            selection.addRange(nextRange);
        }
    }

    static normalizeEmpty(html) {
        if (!html) return '';
        const trimmed = String(html).trim();
        if (trimmed === '<p><br></p>' || trimmed === '<br>' || trimmed === '<div><br></div>') {
            return '';
        }
        return html;
    }
}
