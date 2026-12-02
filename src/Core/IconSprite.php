<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Baut aus den kopierten Lucide-Dateien ein Sprite im selben Dokument.
 * Farbe und Strich kommen über die Klasse .icon, nicht über Attribute im Markup der Seite.
 */
final class IconSprite
{
    private const TAGS = ['path', 'circle', 'rect', 'line', 'polyline', 'polygon'];

    private const ATTRS = [
        'd', 'cx', 'cy', 'r', 'rx', 'ry', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'width', 'height', 'points', 'fill',
    ];

    public static function markup(?string $directory = null): string
    {
        $directory ??= dirname(__DIR__, 2) . '/public/assets/icons/lucide';
        $files = glob($directory . '/*.svg') ?: [];
        sort($files);
        if ($files === []) {
            throw new \RuntimeException('Keine Icons gefunden.');
        }

        $symbols = '';
        foreach ($files as $file) {
            $name = basename($file, '.svg');
            if (preg_match('/^[a-z0-9-]+$/', $name) !== 1) {
                throw new \RuntimeException('Ungültiger Icon-Name.');
            }
            $symbols .= self::symbol($name, (string) file_get_contents($file));
        }

        return '<svg class="icon-sprite" aria-hidden="true" focusable="false">' . $symbols . '</svg>';
    }

    private static function symbol(string $name, string $svg): string
    {
        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($svg, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $root = $dom->documentElement;
        if ($loaded !== true || $root === null || $root->tagName !== 'svg') {
            throw new \RuntimeException('Ungültiges Icon: ' . $name);
        }

        $inner = '';
        foreach ($root->childNodes as $child) {
            if ($child instanceof \DOMElement) {
                $inner .= self::element($child);
            }
        }
        if ($inner === '') {
            throw new \RuntimeException('Leeres Icon: ' . $name);
        }

        return '<symbol id="icon-' . $name . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">'
            . $inner
            . '</symbol>';
    }

    private static function element(\DOMElement $node): string
    {
        if (!in_array($node->tagName, self::TAGS, true)) {
            throw new \RuntimeException('Unerlaubtes SVG-Element: ' . $node->tagName);
        }

        $attrs = '';
        foreach ($node->attributes as $attr) {
            if (!in_array($attr->name, self::ATTRS, true)) {
                throw new \RuntimeException('Unerlaubtes SVG-Attribut: ' . $attr->name);
            }
            if ($attr->name === 'fill' && !in_array($attr->value, ['none', 'currentColor'], true)) {
                throw new \RuntimeException('Unerlaubte Füllung.');
            }
            $attrs .= ' ' . $attr->name . '="' . e($attr->value) . '"';
        }

        $inner = '';
        foreach ($node->childNodes as $child) {
            if ($child instanceof \DOMElement) {
                $inner .= self::element($child);
            }
        }

        return '<' . $node->tagName . $attrs . ($inner === '' ? '/>' : '>' . $inner . '</' . $node->tagName . '>');
    }
}
