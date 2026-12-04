/**
 * Adaptateur générique Summernote pour les champs `.richText` dans les modales gapp-ui.
 * Synchronise bidirectionnellement Summernote avec l'objet `form` d'Alpine.js.
 */
export class RichTextAdapter {
    /**
     * Initialise Summernote sur tous les textarea `.richText` contenus dans `rootEl`.
     * @param {HTMLElement} rootEl
     * @param {(fieldName: string, htmlValue: string) => void} onChange
     */
    static initIn(rootEl, onChange) {
        const $ = window.jQuery;
        if (!$ || !$.fn || typeof $.fn.summernote !== 'function') {
            return;
        }

        const textareas = rootEl.querySelectorAll('textarea.richText');
        textareas.forEach((textarea) => {
            const $textarea = $(textarea);
            const fieldName = textarea.getAttribute('name');
            if (!fieldName) return;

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
     * Pousse les valeurs actuelles de `form` vers les éditeurs Summernote.
     * @param {HTMLElement} rootEl
     * @param {Record<string, any>} form
     */
    static syncFromForm(rootEl, form = {}) {
        const $ = window.jQuery;
        if (!$ || !$.fn || typeof $.fn.summernote !== 'function') {
            return;
        }

        const textareas = rootEl.querySelectorAll('textarea.richText');
        textareas.forEach((textarea) => {
            const $textarea = $(textarea);
            const fieldName = textarea.getAttribute('name');
            if (!fieldName || !$textarea.data('summernote')) return;

            const value = form[fieldName] ?? '';
            textarea.dataset.gappSyncing = '1';
            $textarea.summernote('code', value || '');
            delete textarea.dataset.gappSyncing;
        });
    }

    /**
     * Applique la classe `.richText_is_invalid` sur le conteneur Summernote en cas d'erreur 422.
     * @param {HTMLElement} rootEl
     * @param {Record<string, any>} errors
     */
    static syncErrors(rootEl, errors = {}) {
        const textareas = rootEl.querySelectorAll('textarea.richText');
        textareas.forEach((textarea) => {
            const fieldName = textarea.getAttribute('name');
            const editor = textarea.nextElementSibling;
            if (!fieldName || !editor || !editor.classList.contains('note-editor')) return;

            if (errors[fieldName]) {
                editor.classList.add('richText_is_invalid');
            } else {
                editor.classList.remove('richText_is_invalid');
            }
        });
    }

    static normalizeEmpty(html) {
        if (!html) return '';
        const trimmed = String(html).trim();
        if (trimmed === '<p><br></p>' || trimmed === '<br>') {
            return '';
        }
        return html;
    }
}
