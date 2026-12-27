/**
 * Convertisseur léger Markdown -> HTML riche pour l'éditeur ActiveUI (ESM pur sans dépendance externe).
 */
export class MarkdownConverter {
    static hasHtmlMarkup(value) {
        if (value === null || value === undefined) return false;
        return /<\s*\/?\s*(p|div|ul|ol|li|h[1-6]|table|thead|tbody|tr|td|th|blockquote|pre|br|hr|strong|b|em|i|u|s|del|code|a)\b[^>]*>/i.test(String(value));
    }

    static looksLikeMarkdown(value) {
        if (value === null || value === undefined) return false;
        const normalized = String(value).replace(/\r\n|\r/g, '\n');
        if (!normalized.trim()) return false;

        if (normalized.includes('\n')) return true;

        return /^\s{0,3}#{1,6}\s+\S/.test(normalized)
            || /^\s{0,3}[-*+]\s+\S/.test(normalized)
            || /^\s{0,3}\d+\.\s+\S/.test(normalized)
            || /^\s{0,3}>\s+\S/.test(normalized)
            || /^\s{0,3}(-{3,}|\*{3,}|_{3,})\s*$/.test(normalized)
            || /\*\*[^\s*](?:[^*\n]*[^\s*])?\*\*|__[^\s_](?:[^_\n]*[^\s_])?__/.test(normalized)
            || /(^|[^\w*])\*[^\s*](?:[^*\n]*[^\s*])?\*(?=[^\w*]|$)/.test(normalized)
            || /~~[^\s~](?:[^~\n]*[^\s~])?~~/.test(normalized)
            || /`[^`\n]+`|```[\s\S]*```/.test(normalized)
            || /\[[^\]]+\]\((https?:\/\/|mailto:|\/)[^)\s]+\)/i.test(normalized);
    }

    static escapeHtml(text) {
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    static formatInlineStyles(escapedText) {
        return escapedText
            .replace(/\*\*([^\s*](?:[^*\n]*[^\s*])?)\*\*/g, '<strong>$1</strong>')
            .replace(/__([^\s_](?:[^_\n]*[^\s_])?)__/g, '<strong>$1</strong>')
            .replace(/~~([^\s~](?:[^~\n]*[^\s~])?)~~/g, '<del>$1</del>')
            .replace(/(^|[^\w*])\*([^\s*](?:[^*\n]*[^\s*])?)\*(?=[^\w*]|$)/g, '$1<em>$2</em>');
    }

    static formatInline(rawText) {
        let text = String(rawText ?? '').replace(/\u0000/g, '');
        const tokens = [];

        const pushToken = (html) => {
            const index = tokens.length;
            tokens.push(html);
            return `\u0000T${index}\u0000`;
        };

        // 1. Protéger le code inline
        text = text.replace(/`([^`\n]+)`/g, (_, code) => {
            return pushToken(`<code>${MarkdownConverter.escapeHtml(code)}</code>`);
        });

        // 2. Convertir les liens sûrs [label](url)
        text = text.replace(/\[([^\]\n]+)\]\(([^)\s]+)\)/g, (full, label, url) => {
            const trimmedUrl = url.trim();
            if (!/^(https?:\/\/|mailto:|\/)/i.test(trimmedUrl)) {
                return full;
            }
            const safeUrl = MarkdownConverter.escapeHtml(trimmedUrl);
            const safeLabel = MarkdownConverter.formatInlineStyles(MarkdownConverter.escapeHtml(label));
            return pushToken(`<a href="${safeUrl}" target="_blank" rel="noopener noreferrer">${safeLabel}</a>`);
        });

        // 3. Échapper le HTML brut restant puis appliquer les styles inline
        text = MarkdownConverter.escapeHtml(text);
        text = MarkdownConverter.formatInlineStyles(text);

        // 4. Restaurer les jetons protégés
        return text.replace(/\u0000T(\d+)\u0000/g, (_, idx) => tokens[Number(idx)] ?? '');
    }

    static toHtml(value) {
        if (value === null || value === undefined) return '';
        const normalized = String(value).replace(/\r\n|\r/g, '\n');
        if (!normalized.trim()) return '';

        const lines = normalized.split('\n');
        const blocks = [];

        let inCodeBlock = false;
        let codeLines = [];
        let listType = null;
        let listItems = [];
        let quoteLines = [];
        let paragraphLines = [];

        const flushParagraph = () => {
            if (paragraphLines.length === 0) return;
            const content = paragraphLines
                .map((line) => MarkdownConverter.formatInline(line.trimEnd()))
                .join('<br>\n');
            blocks.push(`<p>${content}</p>`);
            paragraphLines = [];
        };

        const flushList = () => {
            if (!listType || listItems.length === 0) return;
            const itemsHtml = listItems
                .map((item) => `<li>${MarkdownConverter.formatInline(item)}</li>`)
                .join('');
            blocks.push(`<${listType}>${itemsHtml}</${listType}>`);
            listType = null;
            listItems = [];
        };

        const flushQuote = () => {
            if (quoteLines.length === 0) return;
            const content = quoteLines
                .map((line) => MarkdownConverter.formatInline(line.trimEnd()))
                .join('<br>\n');
            blocks.push(`<blockquote>${content}</blockquote>`);
            quoteLines = [];
        };

        const flushAll = () => {
            flushParagraph();
            flushList();
            flushQuote();
        };

        for (const line of lines) {
            if (inCodeBlock) {
                if (/^\s{0,3}```\s*$/.test(line)) {
                    blocks.push(`<pre><code>${MarkdownConverter.escapeHtml(codeLines.join('\n'))}</code></pre>`);
                    inCodeBlock = false;
                    codeLines = [];
                } else {
                    codeLines.push(line);
                }
                continue;
            }

            if (/^\s{0,3}```[\w-]*\s*$/.test(line)) {
                flushAll();
                inCodeBlock = true;
                codeLines = [];
                continue;
            }

            if (/^\s*$/.test(line)) {
                flushAll();
                continue;
            }

            const headingMatch = line.match(/^\s{0,3}(#{1,6})\s+(.+?)\s*#*\s*$/);
            if (headingMatch) {
                flushAll();
                const level = headingMatch[1].length;
                blocks.push(`<h${level}>${MarkdownConverter.formatInline(headingMatch[2])}</h${level}>`);
                continue;
            }

            if (/^\s{0,3}(-{3,}|\*{3,}|_{3,})\s*$/.test(line)) {
                flushAll();
                blocks.push('<hr>');
                continue;
            }

            const quoteMatch = line.match(/^\s{0,3}>\s?(.*)$/);
            if (quoteMatch) {
                flushParagraph();
                flushList();
                quoteLines.push(quoteMatch[1]);
                continue;
            }

            const ulMatch = line.match(/^\s{0,3}[-*+]\s+(.+)$/);
            if (ulMatch) {
                flushParagraph();
                flushQuote();
                if (listType && listType !== 'ul') {
                    flushList();
                }
                listType = 'ul';
                listItems.push(ulMatch[1]);
                continue;
            }

            const olMatch = line.match(/^\s{0,3}\d+\.\s+(.+)$/);
            if (olMatch) {
                flushParagraph();
                flushQuote();
                if (listType && listType !== 'ol') {
                    flushList();
                }
                listType = 'ol';
                listItems.push(olMatch[1]);
                continue;
            }

            flushList();
            flushQuote();
            paragraphLines.push(line);
        }

        if (inCodeBlock) {
            blocks.push(`<pre><code>${MarkdownConverter.escapeHtml(codeLines.join('\n'))}</code></pre>`);
        }
        flushAll();

        return blocks.join('\n');
    }

    static normalizeForRichText(value) {
        if (value === null || value === undefined) {
            return { html: '', converted: false };
        }
        const raw = String(value);
        if (!raw.trim()) {
            return { html: raw, converted: false };
        }
        if (MarkdownConverter.hasHtmlMarkup(raw) || !MarkdownConverter.looksLikeMarkdown(raw)) {
            return { html: raw, converted: false };
        }
        return {
            html: MarkdownConverter.toHtml(raw),
            converted: true,
        };
    }
}
