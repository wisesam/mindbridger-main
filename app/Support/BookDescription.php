<?php
namespace App\Support;

/**
 * Render stored CKEditor HTML without granting book creators executable HTML.
 * Rebuild allowed nodes and attributes instead of trusting strip_tags().
 */
final class BookDescription
{
    private const TAGS = [
        'p', 'br', 'div', 'span', 'strong', 'b', 'em', 'i', 'u', 's', 'strike',
        'sub', 'sup', 'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'h1', 'h2',
        'h3', 'h4', 'h5', 'h6', 'hr', 'table', 'thead', 'tbody', 'tfoot',
        'tr', 'td', 'th', 'caption', 'a', 'img', 'figure', 'figcaption',
    ];
    private const DROP = [
        'script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed',
        'applet', 'svg', 'math', 'form', 'input', 'button', 'select', 'textarea',
        'template', 'noscript', 'link', 'meta', 'base', 'audio', 'video',
    ];

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function safeLink(?string $value, bool $image = false): ?string
    {
        $url = trim((string) $value);
        // Reject browser-normalized control characters, backslashes, and
        // protocol-relative URLs. Attribute values are escaped again on output.
        if ($url === '' || preg_match('/[\x00-\x20\x7f]/', $url) || str_contains($url, '\\')) {
            return null;
        }
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) return $url;
        if (!$image && str_starts_with($url, '#')) return $url;
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if ($scheme === 'http' || $scheme === 'https') {
            return parse_url($url, PHP_URL_HOST) ? $url : null;
        }
        if (!$image && $scheme === 'mailto') return $url;
        return null;
    }

    public static function render(?string $description): string
    {
        $html = (string) $description;
        if ($html === '') return '';
        // Preserve plain text including line breaks, as well as older plain
        // descriptions. If the DOM extension is unavailable, fail closed.
        if (!class_exists(\DOMDocument::class) || !preg_match('/<\/?[a-z][^>]*>/i', $html)) {
            return nl2br(self::escape($html));
        }
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        try {
            if (!$doc->loadHTML('<?xml encoding="UTF-8"?><html><body>' . $html . '</body></html>', LIBXML_NONET)) {
                return nl2br(self::escape($html));
            }
            $body = $doc->getElementsByTagName('body')->item(0);
            return $body ? self::children($body, 0) : nl2br(self::escape($html));
        } catch (\Throwable $e) {
            return nl2br(self::escape($html));
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private static function children(\DOMNode $node, int $depth): string
    {
        if ($depth > 80) return self::escape($node->textContent);
        $out = '';
        foreach ($node->childNodes as $child) $out .= self::node($child, $depth + 1);
        return $out;
    }

    private static function node(\DOMNode $node, int $depth): string
    {
        if ($node instanceof \DOMText) return self::escape($node->nodeValue ?? '');
        if (!$node instanceof \DOMElement) return '';
        $tag = strtolower($node->tagName);
        if (in_array($tag, self::DROP, true)) return '';
        if (!in_array($tag, self::TAGS, true)) return self::children($node, $depth);
        $attrs = '';
        if ($tag === 'a') {
            $url = self::safeLink($node->getAttribute('href'));
            if ($url === null) return self::children($node, $depth);
            $attrs .= ' href="' . self::escape($url) . '" rel="noopener noreferrer"';
        }
        if ($tag === 'img') {
            $url = self::safeLink($node->getAttribute('src'), true);
            if ($url === null) return '';
            $attrs .= ' src="' . self::escape($url) . '" alt="' . self::escape($node->getAttribute('alt')) . '" loading="lazy"';
            foreach (['width', 'height'] as $size) {
                $value = $node->getAttribute($size);
                if (preg_match('/^[1-9][0-9]{0,3}$/D', $value)) $attrs .= ' ' . $size . '="' . $value . '"';
            }
        }
        if (in_array($tag, ['td', 'th'], true)) {
            foreach (['colspan', 'rowspan'] as $size) {
                $value = $node->getAttribute($size);
                if (preg_match('/^[1-9][0-9]?$/D', $value)) $attrs .= ' ' . $size . '="' . $value . '"';
            }
        }
        // Only bounded, non-executable CSS values used by a rich text editor.
        $styles = [];
        foreach (explode(';', $node->getAttribute('style')) as $statement) {
            $pair = explode(':', $statement, 2);
            if (count($pair) !== 2) continue;
            $property = strtolower(trim($pair[0]));
            $value = strtolower(trim($pair[1]));
            $ok = match ($property) {
                'text-align' => in_array($value, ['left','right','center','justify','start','end'], true),
                'font-weight' => in_array($value, ['normal','bold','400','500','600','700'], true),
                'font-style' => in_array($value, ['normal','italic','oblique'], true),
                'text-decoration' => in_array($value, ['none','underline','line-through'], true),
                'color', 'background-color' => (bool) preg_match('/^#[0-9a-f]{3}(?:[0-9a-f]{3})?$/D', $value),
                default => false,
            };
            if ($ok) $styles[] = $property . ':' . $value;
        }
        if ($styles) $attrs .= ' style="' . self::escape(implode(';', $styles)) . '"';
        if (in_array($tag, ['img', 'br', 'hr'], true)) return '<' . $tag . $attrs . '>';
        return '<' . $tag . $attrs . '>' . self::children($node, $depth) . '</' . $tag . '>';
    }
}
