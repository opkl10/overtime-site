<?php
declare(strict_types=1);

/**
 * Small, safe Markdown renderer. All input is HTML-escaped first.
 * Supports: # headings, paragraphs, - lists, 1. lists, > quotes,
 * **bold**, *italic*, `code`, [links](url), ![images](url),
 * and a YouTube/Vimeo URL alone on a line becomes an embedded video.
 */
function md(?string $text): string
{
    $text = str_replace(["\r\n", "\r"], "\n", trim((string)$text));
    if ($text === '') return '';

    // Headings always become their own block
    $text = preg_replace('/^(#{1,4}\s+.+)$/m', "\n$1\n", $text);
    $blocks = preg_split('/\n{2,}/', trim($text));
    $out = '';

    foreach ($blocks as $block) {
        $block = trim($block, "\n");
        if ($block === '') continue;
        $lines = explode("\n", $block);

        if (preg_match('/^(#{1,4})\s+(.+)$/', $block, $m)) {
            $lvl = min(strlen($m[1]) + 1, 5);
            $out .= "<h$lvl>" . md_inline($m[2]) . "</h$lvl>\n";
            continue;
        }
        if (md_all($lines, '/^\s*[-*+]\s+/')) {
            $out .= '<ul>' . implode('', array_map(fn($l) => '<li>' . md_inline(preg_replace('/^\s*[-*+]\s+/', '', $l)) . '</li>', $lines)) . "</ul>\n";
            continue;
        }
        if (md_all($lines, '/^\s*\d+[.)]\s+/')) {
            $out .= '<ol>' . implode('', array_map(fn($l) => '<li>' . md_inline(preg_replace('/^\s*\d+[.)]\s+/', '', $l)) . '</li>', $lines)) . "</ol>\n";
            continue;
        }
        if (md_all($lines, '/^>\s?/')) {
            $inner = implode("\n", array_map(fn($l) => preg_replace('/^>\s?/', '', $l), $lines));
            $out .= '<blockquote>' . md($inner) . "</blockquote>\n";
            continue;
        }
        if (count($lines) === 1 && ($embed = youtube_embed(trim($block))) && preg_match('#^https?://\S+$#', trim($block))) {
            $out .= '<div class="video"><iframe src="' . e($embed) . '" title="Video" loading="lazy" allowfullscreen allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe></div>' . "\n";
            continue;
        }
        if (preg_match('/^(-{3,}|\*{3,})$/', $block)) {
            $out .= "<hr>\n";
            continue;
        }
        $out .= '<p>' . implode("<br>\n", array_map('md_inline', $lines)) . "</p>\n";
    }
    return $out;
}

function md_all(array $lines, string $re): bool
{
    foreach ($lines as $l) if (!preg_match($re, $l)) return false;
    return true;
}

function md_inline(string $s): string
{
    $s = e($s);
    $codes = [];
    $s = preg_replace_callback('/`([^`]+)`/', function ($m) use (&$codes) {
        $codes[] = '<code>' . $m[1] . '</code>';
        return "\x00" . (count($codes) - 1) . "\x00";
    }, $s);

    $s = preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)\)/', function ($m) {
        $u = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
        return is_safe_url($u) ? '<img src="' . e($u) . '" alt="' . $m[1] . '" loading="lazy">' : $m[0];
    }, $s);
    $s = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', function ($m) {
        $u = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
        if (!is_safe_url($u)) return $m[0];
        $ext = preg_match('#^https?://#i', $u) ? ' target="_blank" rel="noopener"' : '';
        return '<a href="' . e($u) . '"' . $ext . '>' . $m[1] . '</a>';
    }, $s);
    $s = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $s);
    $s = preg_replace('/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])/', '<em>$1</em>', $s);
    $s = preg_replace('/(?<![\w])_(?!\s)(.+?)(?<!\s)_(?![\w])/u', '<em>$1</em>', $s);

    return preg_replace_callback("/\x00(\d+)\x00/", fn($m) => $codes[(int)$m[1]], $s);
}
