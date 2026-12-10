<?php
/**
 * Show email-only wording on the Dior Medical login form.
 * Keeps the existing username POST key for backward-compatible authentication.
 */
if (!defined('ABSPATH')) {
    exit;
}

add_filter('do_shortcode_tag', static function ($output, $tag) {
    if ($tag !== 'dior_login_form' || !is_string($output) || $output === '') {
        return $output;
    }

    // Update only the visible label and placeholder; keep the existing form field name/ID.
    $output = str_replace('Email or Username', 'Email Address', $output);
    $output = str_replace('placeholder="Email Address"', 'placeholder="Enter your email address"', $output);

    return $output;
}, 20, 2);
