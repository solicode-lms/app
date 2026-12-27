<?php

namespace App\Helpers;

use DOMDocument;
use Illuminate\Support\Str;

class TextHelper
{
    public static function formatHtmlWithLineBreaks($html, $lineLength = 80)
    {
        // Supprimer temporairement les balises HTML pour compter les caractères
        $textOnly = strip_tags($html);

        // Ajouter un saut de ligne tous les 80 caractères sans couper les mots
        $wrappedText = preg_replace('/(.{'.$lineLength.',}?\s)/u', "$1\n", $textOnly);

        // Réinsérer le HTML d'origine et les sauts de ligne sous forme de <br>
        return nl2br($wrappedText);
    }


     /**
     * Nettoyer un contenu HTML avant de l'injecter dans un <textarea>.
     *
     * - Empêche la fermeture accidentelle du <textarea>
     * - Neutralise les délimiteurs Blade dans le texte
     */
    public static function sanitizeTextarea($html)
    {
        $html ??= '';

        // 1) Empêcher la fermeture du textarea
        $html = preg_replace('~</textarea~i', '&lt;/textarea', $html);

        // 2) Empêcher d’éventuels délimiteurs Blade dans le texte d’exemple
        $html = str_replace(['{!!', '!!}'], ['&#123;!!', '!!&#125;'], $html);
        $html = str_replace(['{{', '}}'], ['&#123;&#123;', '&#125;&#125;'], $html);

        return $html;
    }

    /**
     * Convertit un contenu Markdown en HTML riche sauf s'il est vide ou déjà structuré en HTML.
     */
    public static function markdownToRichHtml(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return $value;
        }

        if (preg_match('/<\s*(p|div|ul|ol|li|h[1-6]|table|thead|tbody|tr|td|th|blockquote|pre|br|hr|strong|b|em|i|u|a)\b[^>]*>/i', $value) === 1) {
            return $value;
        }

        $normalized = str_replace(["\r\n", "\r"], "\n", $value);

        $html = Str::markdown($normalized, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'renderer' => [
                'soft_break' => "<br>\n",
            ],
        ]);

        return trim($html);
    }
}
