<?php
declare(strict_types=1);

/*
 * Rich text (HTML from the visual editor).
 * sanitize_html() keeps only a safe allowlist of tags/attributes, so stored
 * content can never run scripts, even if pasted from another site.
 * rich() renders a field that may be HTML (new posts) or Markdown (older posts).
 */

const RICH_TAGS = [
    'p' => ['class'], 'h2' => ['class'], 'h3' => ['class'], 'h4' => ['class'], 'blockquote' => ['class'],
    'ul' => [], 'ol' => [], 'li' => [], 'br' => [], 'hr' => [],
    'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [], 'del' => [], 'code' => [], 'pre' => [],
    'a' => ['href', 'class'], 'img' => ['src', 'alt'], 'figure' => ['class'], 'figcaption' => [], 'div' => ['class'], 'iframe' => ['src'],
    'mark' => [], 'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => [], 'td' => [],
];
const RICH_DROP = ['script', 'style', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'option', 'noscript',
    'template', 'svg', 'math', 'meta', 'link', 'title', 'head', 'frame', 'frameset', 'applet', 'base', 'canvas', 'audio', 'video', 'source'];
const RICH_CLASSES = ['ta-left', 'ta-center', 'ta-right', 'video', 'size-s', 'size-m', 'size-l', 'btn', 'btn-primary', 'btn-ghost', 'lead', 'table-wrap'];

function is_html_content(string $text): bool
{
    return (bool)preg_match('/^\s*<(p|h[1-6]|ul|ol|blockquote|figure|div|hr|pre|table)\b/i', $text);
}

/** Render a body field: HTML from the editor, or Markdown from older content. */
function rich(?string $text): string
{
    $text = (string)$text;
    if (trim($text) === '') return '';
    if (!is_html_content($text)) return md($text);
    $html = sanitize_html($text);
    // images uploaded through the editor are stored as relative "uploads/..." paths
    return preg_replace('/(<img\b[^>]*\bsrc=")uploads\//', '$1' . BASE . '/uploads/', $html) ?? $html;
}

/** Convert anything (Markdown or HTML) to clean HTML for the editor. */
function to_editor_html(?string $text): string
{
    $text = (string)$text;
    if (trim($text) === '') return '';
    return is_html_content($text) ? sanitize_html($text) : sanitize_html(md($text));
}

function sanitize_html(string $html): string
{
    if (trim($html) === '') return '';
    if (!class_exists('DOMDocument')) {
        // Very old servers without the DOM extension: keep text only
        return md(trim(html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br/>', '</li>', '</h2>', '</h3>'], "\n\n", $html)), ENT_QUOTES, 'UTF-8')));
    }
    $doc = new DOMDocument('1.0', 'UTF-8');
    $prev = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    $root = null;
    foreach ($doc->childNodes as $n) if ($n instanceof DOMElement) { $root = $n; break; }
    if (!$root) return '';
    rich_clean_children($root, $doc);
    $out = '';
    foreach ($root->childNodes as $child) $out .= $doc->saveHTML($child);
    return trim($out);
}

function rich_clean_children(DOMNode $parent, DOMDocument $doc): void
{
    foreach (iterator_to_array($parent->childNodes) as $node) {
        if ($node instanceof DOMText) continue;
        if (!$node instanceof DOMElement) { $parent->removeChild($node); continue; }

        $tag = strtolower($node->tagName);
        $rename = ['h1' => 'h2', 'h5' => 'h4', 'h6' => 'h4', 'b' => 'strong', 'i' => 'em'];
        if (isset($rename[$tag])) { $node = rich_rename($node, $rename[$tag], $doc); $tag = $rename[$tag]; }

        if (in_array($tag, RICH_DROP, true)) { $parent->removeChild($node); continue; }
        if (!isset(RICH_TAGS[$tag])) {
            // Unknown tag (span, font, section...): keep its content, drop the tag
            rich_clean_children($node, $doc);
            while ($node->firstChild) $parent->insertBefore($node->firstChild, $node);
            $parent->removeChild($node);
            continue;
        }

        // Only allowlisted attributes
        $keep = RICH_TAGS[$tag];
        foreach (iterator_to_array($node->attributes) as $attr) {
            if (!in_array(strtolower($attr->name), $keep, true)) $node->removeAttribute($attr->name);
        }
        if ($node->hasAttribute('class')) {
            $cls = array_values(array_intersect(preg_split('/\s+/', $node->getAttribute('class')) ?: [], RICH_CLASSES));
            if ($cls) $node->setAttribute('class', implode(' ', $cls)); else $node->removeAttribute('class');
        }

        if ($tag === 'a') {
            $href = trim($node->getAttribute('href'));
            if ($href === '' || !rich_safe_url($href)) { $node->removeAttribute('href'); }
            elseif (preg_match('#^https?://#i', $href)) { $node->setAttribute('target', '_blank'); $node->setAttribute('rel', 'noopener'); }
        }
        if ($tag === 'img') {
            $src = trim($node->getAttribute('src'));
            $src = preg_replace('#^' . preg_quote(BASE, '#') . '/uploads/#', 'uploads/', $src) ?? $src; // store relative
            if (!preg_match('#^(uploads/[A-Za-z0-9/_.-]+|https://[^\s"<>]+)$#', $src) || str_contains($src, '..')) { $parent->removeChild($node); continue; }
            $node->setAttribute('src', $src);
            $node->setAttribute('loading', 'lazy');
        }
        if ($tag === 'iframe') {
            $src = trim($node->getAttribute('src'));
            if (!preg_match('#^https://(www\.youtube-nocookie\.com/embed/[A-Za-z0-9_-]{11}|player\.vimeo\.com/video/\d+)(\?[A-Za-z0-9=&_-]*)?$#', $src)) {
                $parent->removeChild($node);
                continue;
            }
            $node->setAttribute('loading', 'lazy');
            $node->setAttribute('allowfullscreen', '');
            $node->setAttribute('title', 'Video');
            $node->setAttribute('allow', 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture');
            continue;
        }
        rich_clean_children($node, $doc);
    }
}

function rich_rename(DOMElement $node, string $newTag, DOMDocument $doc): DOMElement
{
    $new = $doc->createElement($newTag);
    while ($node->firstChild) $new->appendChild($node->firstChild);
    $node->parentNode->replaceChild($new, $node);
    return $new;
}

function rich_safe_url(string $url): bool
{
    $u = html_entity_decode($url, ENT_QUOTES, 'UTF-8');
    return (bool)preg_match('#^(https?://|mailto:|/|\#)#i', $u) || (!preg_match('#^[a-z][a-z0-9+.-]*:#i', $u) && !str_starts_with(trim($u), '//'));
}
