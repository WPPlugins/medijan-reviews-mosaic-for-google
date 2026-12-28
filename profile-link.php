<?php

namespace Medijan\ReviewMosaic;

if (!defined('ABSPATH')) {
    exit;
}

function profile_link_modes(): array {
    return [
        'none' => __('No link', 'medijan-reviews-mosaic-for-google'),
        'logo' => __('Logo only', 'medijan-reviews-mosaic-for-google'),
        'block' => __('Entire block', 'medijan-reviews-mosaic-for-google'),
    ];
}

function valid_profile_url(string $input): string {
    $url = esc_url_raw(trim($input), ['https']);
    $parts = wp_parse_url($url);
    if (!$parts || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) ||
        isset($parts['user']) || isset($parts['pass'])) {
        return '';
    }
    return $url;
}

function valid_profile_target(string $input, bool $internal): string {
    if (!$internal) {
        return valid_profile_url($input);
    }

    $target = trim($input);
    if ($target === '' || strpos($target, '//') === 0 || strpos($target, '\\') !== false ||
        preg_match('/[\x00-\x20\x7f]/', $target) || preg_match('~^[^/?#]*:~', $target)) {
        return '';
    }
    return $target;
}

function profile_url(): string {
    return valid_profile_target(
        (string) get_option('mjrm_profile_url', ''),
        (bool) get_option('mjrm_profile_internal', false)
    );
}

function profile_link_mode(string $override = ''): string {
    if (isset(profile_link_modes()[$override])) {
        return $override;
    }

    $stored = (string) get_option('mjrm_profile_link_mode', 'none');
    return isset(profile_link_modes()[$stored]) ? $stored : 'none';
}

function profile_link_attributes(string $href): string {
    if (strpos($href, 'https://') === 0) {
        return ' href="' . esc_url($href) . '" target="_blank" rel="noopener noreferrer nofollow"';
    }
    return ' href="' . htmlspecialchars($href, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" target="_self"';
}

function screen_reader_text(string $text): string {
    return '<span style="position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;' .
        'clip:rect(0,0,0,0);white-space:nowrap;border:0">' . esc_html($text) . '</span>';
}

function profile_link_hint(string $href, string $label = ''): string {
    $external = strpos($href, 'https://') === 0;
    $label = trim($label);
    if ($label === '') {
        $label = $external ? __('Open Google Business Profile', 'medijan-reviews-mosaic-for-google') : __('Show reviews', 'medijan-reviews-mosaic-for-google');
    }

    return screen_reader_text(' – ' . $label . ($external ? ' ' . __('(opens in a new tab)', 'medijan-reviews-mosaic-for-google') : ''));
}

function link_profile(string $html, string $style = '', ?string $href = null, string $label = ''): string {
    $href = $href ?? profile_url();
    if ($html === '' || $href === '') {
        return $html;
    }

    return '<a' . profile_link_attributes($href) . ' style="' . esc_attr('color:inherit;text-decoration:none;' . $style) .
        '">' . $html . profile_link_hint($href, $label) . '</a>';
}
