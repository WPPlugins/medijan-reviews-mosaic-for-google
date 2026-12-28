<?php

namespace Medijan\ReviewMosaic;

if (!defined('ABSPATH')) {
    exit;
}

function star_symbols(): array {
    return [
        'standard' => __('Standard star', 'medijan-reviews-mosaic-for-google'),
        'unicode' => __('Character ★', 'medijan-reviews-mosaic-for-google'),
        'custom' => __('Custom SVG', 'medijan-reviews-mosaic-for-google'),
    ];
}

function custom_star_svg(string $source): string {
    static $cache = [];
    $source = trim($source);
    if ($source === '' || strlen($source) > 16384 || !class_exists('\DOMDocument') ||
        stripos($source, '<!DOCTYPE') !== false) {
        return '';
    }
    if (isset($cache[$source])) {
        return $cache[$source];
    }

    $document = new \DOMDocument();
    if (!@$document->loadXML($source, LIBXML_NONET) || $document->doctype || !$document->documentElement) {
        return $cache[$source] = '';
    }
    $root = $document->documentElement;
    $dimensions = preg_split('/[\s,]+/', trim($root->getAttribute('viewBox')));
    if ($root->localName !== 'svg' || !in_array($root->namespaceURI, [null, 'http://www.w3.org/2000/svg'], true) ||
        count($dimensions) !== 4 || count(array_filter($dimensions, 'is_numeric')) !== 4 ||
        (float) $dimensions[2] <= 0 || (float) $dimensions[3] <= 0) {
        return $cache[$source] = '';
    }
    foreach ($dimensions as $value) {
        if (!is_finite((float) $value) || abs((float) $value) > 1000000) {
            return $cache[$source] = '';
        }
    }

    $budget = 150;
    $content = star_svg_children($root, $budget);
    if ($content === '' || $budget < 0) {
        return $cache[$source] = '';
    }
    return $cache[$source] = star_svg_frame(implode(' ', $dimensions), $content, star_svg_attributes($root));
}

function star_svg_attributes(\DOMElement $element): string {
    $numeric = ['x', 'y', 'x1', 'x2', 'y1', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'width', 'height', 'stroke-width', 'opacity', 'fill-opacity', 'stroke-opacity'];
    $keywords = ['fill-rule' => ['evenodd', 'nonzero'], 'stroke-linecap' => ['butt', 'round', 'square'],
        'stroke-linejoin' => ['miter', 'round', 'bevel']];
    $result = '';
    foreach ($element->attributes as $attribute) {
        $name = $attribute->name;
        $value = trim($attribute->value);
        if ($attribute->namespaceURI !== null) {
            continue;
        }
        if ($name === 'fill' || $name === 'stroke') {
            $value = strtolower($value) === 'none' ? 'none' : 'currentColor';
        } elseif (in_array($name, $numeric, true)) {
            if (!is_numeric($value) || !is_finite((float) $value) || abs((float) $value) > 1000000) {
                continue;
            }
        } elseif (($name === 'd' && preg_match('/\A[0-9eE.,+\s\-MmLlHhVvCcSsQqTtAaZz]+\z/', $value)) ||
            ($name === 'points' && preg_match('/\A[0-9eE.,+\s\-]+\z/', $value)) ||
            ($name === 'transform' && preg_match('/\A(?:(?:matrix|translate|scale|rotate|skewX|skewY)\s*\([0-9eE.,+\s\-]+\)[\s,]*)+\z/', $value))) {
            // SVG geometry with no URL or CSS references.
        } elseif (!isset($keywords[$name]) || !in_array($value, $keywords[$name], true)) {
            continue;
        }
        $result .= ' ' . $name . '="' . esc_attr($value) . '"';
    }
    return $result;
}

function star_svg_children(\DOMElement $parent, int &$budget): string {
    $output = '';
    foreach ($parent->childNodes as $child) {
        if (!$child instanceof \DOMElement || !in_array($child->localName,
            ['g', 'path', 'polygon', 'polyline', 'circle', 'ellipse', 'rect', 'line'], true) ||
            !in_array($child->namespaceURI, [null, 'http://www.w3.org/2000/svg'], true)) {
            continue;
        }
        if (--$budget < 0) {
            return '';
        }
        $tag = $child->localName;
        $output .= '<' . $tag . star_svg_attributes($child);
        $output .= $tag === 'g' ? '>' . star_svg_children($child, $budget) . '</g>' : '/>';
    }
    return $output;
}

function star_svg_frame(string $viewbox, string $content, string $attributes = ''): string {
    return '<svg viewBox="' . esc_attr($viewbox) . '" width="24" height="24" focusable="false" ' .
        'style="display:block;width:100%;height:100%"><g fill="currentColor"><g' . $attributes .
        '>' . $content . '</g></g></svg>';
}

function star_symbol(string $mode, string $custom = ''): string {
    if ($mode === 'unicode') {
        return '<span style="display:grid;place-items:center;width:100%;height:100%;font-family:Arial,sans-serif;' .
            'font-size:var(--mj-star-size,18px);line-height:1">★</span>';
    }
    if ($mode === 'custom') {
        $svg = custom_star_svg($custom);
        if ($svg !== '') {
            return $svg;
        }
    }
    return star_svg_frame('0 0 24 24', '<path d="M12 0.6 15.5 8.1 23.7 9.1 17.7 14.8 19.3 23 12 19 4.7 23 6.3 14.8 0.3 9.1 8.5 8.1Z"/>');
}
