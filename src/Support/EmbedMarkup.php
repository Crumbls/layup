<?php

declare(strict_types=1);

namespace Crumbls\Layup\Support;

use Dom\HTMLDocument;
use DOMDocument;
use Illuminate\Support\HtmlString;

final class EmbedMarkup
{
    public static function forDisplay(mixed $value): HtmlString|string
    {
        if (! config('layup.allow_raw_html', true)) {
            return is_string($value) ? $value : '';
        }

        return new HtmlString(self::validated($value) ?? '');
    }

    /** Check the sources in a trusted provider snippet. This is not an HTML sanitizer. */
    public static function validated(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        if (! str_contains($value, '<')) {
            return EmbedUrl::http($value);
        }

        if (class_exists(HTMLDocument::class)) {
            $document = HTMLDocument::createFromString($value, LIBXML_NOERROR, 'UTF-8');
        } else {
            // PHP 8.3 predates the native HTML5 parser.
            $document = new DOMDocument;
            if (! $document->loadHTML('<?xml encoding="UTF-8">' . $value, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
                return null;
            }
        }

        foreach ($document->getElementsByTagName('*') as $element) {
            if ($element->hasAttribute('srcdoc')) {
                return null;
            }

            $requiresSource = in_array($element->localName, ['iframe', 'embed'], true);
            if (($requiresSource || $element->hasAttribute('src')) && EmbedUrl::http($element->getAttribute('src')) === null) {
                return null;
            }

            if ($element->localName === 'video' && $element->hasAttribute('poster') && EmbedUrl::http($element->getAttribute('poster')) === null) {
                return null;
            }

            if ($element->localName === 'object' && EmbedUrl::http($element->getAttribute('data')) === null) {
                return null;
            }
        }

        return $value;
    }
}
