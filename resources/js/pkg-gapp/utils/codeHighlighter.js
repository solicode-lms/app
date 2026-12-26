/**
 * Coloration syntaxique légère 100 % locale (PHP / Blade / JS / JSON) sans CDN.
 * Échappe d'abord le HTML puis applique une passe unique de tokens pour prévenir tout XSS.
 */
export function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

const PHP_TOKEN_REGEX = /(\/\/.*$|\/\*.*?\*\/|&#039;(?:\\.|[^&#])*?&#039;|&quot;(?:\\.|[^&])*?&quot;|\$[a-zA-Z_]\w*|\b(?:namespace|use|class|extends|implements|trait|interface|enum|public|protected|private|static|readonly|abstract|final|function|fn|return|if|elseif|else|foreach|for|while|switch|match|case|default|try|catch|finally|throw|new|null|true|false|array|bool|int|string|float|void|mixed|const|self|parent)\b)/g;

const BLADE_TOKEN_REGEX = /(\{\{--.*?--\}\}|&lt;!--.*?--&gt;|@[a-zA-Z_]\w*|\{\{.*?\}\}|\{!!.*?!!\}|&lt;\/?[\w.:-]+|\b(?:x-data|x-show|x-if|x-for|x-text|x-html|x-model|x-cloak|x-bind|x-on)\b|&quot;(?:\\.|[^&])*?&quot;|&#039;(?:\\.|[^&#])*?&#039;|\$[a-zA-Z_]\w*)/g;

function highlightPhpLine(escapedLine) {
    return escapedLine.replace(PHP_TOKEN_REGEX, (match) => {
        if (match.startsWith('//') || match.startsWith('/*')) {
            return `<span class="gapp-code-cmt">${match}</span>`;
        }
        if (match.startsWith('&quot;') || match.startsWith('&#039;')) {
            return `<span class="gapp-code-str">${match}</span>`;
        }
        if (match.startsWith('$')) {
            return `<span class="gapp-code-var">${match}</span>`;
        }
        return `<span class="gapp-code-kw">${match}</span>`;
    });
}

function highlightBladeLine(escapedLine) {
    return escapedLine.replace(BLADE_TOKEN_REGEX, (match) => {
        if (match.startsWith('{{--') || match.startsWith('&lt;!--')) {
            return `<span class="gapp-code-cmt">${match}</span>`;
        }
        if (match.startsWith('@') || match.startsWith('{{') || match.startsWith('{!!')) {
            return `<span class="gapp-code-blade">${match}</span>`;
        }
        if (match.startsWith('&lt;')) {
            return `<span class="gapp-code-kw">${match}</span>`;
        }
        if (match.startsWith('x-')) {
            return `<span class="gapp-code-var">${match}</span>`;
        }
        if (match.startsWith('&quot;') || match.startsWith('&#039;')) {
            return `<span class="gapp-code-str">${match}</span>`;
        }
        if (match.startsWith('$')) {
            return `<span class="gapp-code-var">${match}</span>`;
        }
        return match;
    });
}

/**
 * @param {string} content
 * @param {string} language
 * @returns {Array<{ num: number, html: string }>}
 */
export function highlightCodeLines(content, language = 'text') {
    const raw = String(content ?? '');
    if (raw === '') return [];
    const lines = raw.split('\n');
    const lang = String(language || 'text').toLowerCase();

    return lines.map((line, index) => {
        const escaped = escapeHtml(line);
        let html = escaped;
        if (lang === 'php') {
            html = highlightPhpLine(escaped);
        } else if (lang === 'blade') {
            html = highlightBladeLine(escaped);
        }
        return {
            num: index + 1,
            html: html === '' ? ' ' : html,
        };
    });
}
