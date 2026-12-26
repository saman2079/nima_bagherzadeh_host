<?php

declare(strict_types=1);

// Renders the Tiptap JSON document of an article. Only known nodes are printed, all text is
// escaped and URLs go through safe_url() (port of components/site/RichText.tsx).

/** Only http(s), mailto and same-site paths. */
function safe_url($url): ?string
{
    if (!is_string($url)) {
        return null;
    }
    $url = trim($url);
    // "//host" and "/\host" leave the site, so they are not "same-site paths".
    if (preg_match('#^/(?![/\\\\])#', $url) || preg_match('#^(https?:|mailto:)#i', $url)) {
        return $url;
    }

    return null;
}

function rich_text(string $json): string
{
    $doc = json_decode($json, true);

    return is_array($doc) ? rich_children($doc) : '';
}

function rich_children(array $node): string
{
    $html = '';
    foreach ((array) ($node['content'] ?? []) as $child) {
        if (is_array($child)) {
            $html .= rich_node($child);
        }
    }

    return $html;
}

function rich_node(array $node): string
{
    switch ($node['type'] ?? '') {
        case 'text':
            return rich_marks(e((string) ($node['text'] ?? '')), (array) ($node['marks'] ?? []));
        case 'paragraph':
            return '<p>' . rich_children($node) . '</p>';
        case 'heading':
            $level = max(2, min(4, (int) ($node['attrs']['level'] ?? 2)));
            return "<h$level>" . rich_children($node) . "</h$level>";
        case 'bulletList':
            return '<ul>' . rich_children($node) . '</ul>';
        case 'orderedList':
            return '<ol>' . rich_children($node) . '</ol>';
        case 'listItem':
            return '<li>' . rich_children($node) . '</li>';
        case 'blockquote':
            return '<blockquote>' . rich_children($node) . '</blockquote>';
        case 'codeBlock':
            return '<pre dir="ltr"><code>' . rich_children($node) . '</code></pre>';
        case 'horizontalRule':
            return '<hr>';
        case 'hardBreak':
            return '<br>';
        case 'image':
            $src = safe_url($node['attrs']['src'] ?? null);
            if ($src === null) {
                return '';
            }
            $alt = text_or($node['attrs']['alt'] ?? null, '');
            return '<img src="' . e($src) . '" alt="' . e($alt) . '" loading="lazy">';
        default:
            return '';
    }
}

function rich_marks(string $html, array $marks): string
{
    static $tags = ['bold' => 'strong', 'italic' => 'em', 'strike' => 's', 'underline' => 'u', 'code' => 'code'];

    foreach ($marks as $mark) {
        $type = $mark['type'] ?? '';
        if (isset($tags[$type])) {
            $html = "<{$tags[$type]}>$html</{$tags[$type]}>";
        } elseif ($type === 'link') {
            $href = safe_url($mark['attrs']['href'] ?? null);
            if ($href !== null) {
                $target = $href[0] === '/' ? '' : ' target="_blank"';
                $html = '<a href="' . e($href) . '" rel="noopener noreferrer"' . $target . '>' . $html . '</a>';
            }
        }
    }

    return $html;
}
