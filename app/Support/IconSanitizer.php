<?php

namespace App\Support;

/**
 * Sanitizes admin-supplied category icon markup before it is printed unescaped.
 * Allows only the formats actually used: Font Awesome <i class="...">, simple inline SVG
 * shapes, and plain text/emoji. Scripts, event handlers, links and styles are removed.
 */
class IconSanitizer
{
    private const ALLOWED_TAGS = [
        'i', 'span', 'svg', 'g', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon',
    ];

    private const ALLOWED_ATTRS = [
        'class', 'width', 'height', 'viewbox', 'fill', 'stroke', 'stroke-width', 'stroke-linecap',
        'stroke-linejoin', 'fill-rule', 'clip-rule', 'd', 'cx', 'cy', 'r', 'rx', 'ry', 'x', 'y',
        'x1', 'y1', 'x2', 'y2', 'points', 'transform', 'opacity', 'xmlns', 'aria-hidden',
    ];

    public static function clean(?string $html, string $fallback = ''): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return $fallback;
        }

        // Plain text / emoji: escape and return
        if (strpos($html, '<') === false) {
            return e($html);
        }

        $doc = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="__icon_root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementById('__icon_root');
        if (!$root) {
            return e($html);
        }

        self::sanitizeChildren($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return $out !== '' ? $out : $fallback;
    }

    private static function sanitizeChildren(\DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof \DOMText) {
                continue;
            }

            if (!$child instanceof \DOMElement || !in_array(strtolower($child->nodeName), self::ALLOWED_TAGS, true)) {
                $node->removeChild($child);
                continue;
            }

            foreach (iterator_to_array($child->attributes) as $attr) {
                $name = strtolower($attr->nodeName);
                $value = (string) $attr->nodeValue;
                if (!in_array($name, self::ALLOWED_ATTRS, true)
                    || preg_match('/(javascript|vbscript|data)\s*:|expression\s*\(|url\s*\(/i', $value)) {
                    $child->removeAttribute($attr->nodeName);
                }
            }

            self::sanitizeChildren($child);
        }
    }
}
