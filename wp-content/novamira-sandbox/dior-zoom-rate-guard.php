<?php
/**
 * Dior Medical Zoom rate-limit guard.
 * Protects the account-wide meeting create/update endpoint from repeated retries.
 */
if (!defined('ABSPATH')) {
    return;
}

if (!function_exists('dior_zoom_guard_next_utc_midnight')) {
    function dior_zoom_guard_next_utc_midnight() {
        $utc = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        return $utc->modify('tomorrow')->setTime(0, 0, 0)->getTimestamp();
    }
}

if (!function_exists('dior_zoom_guard_is_meeting_endpoint')) {
    function dior_zoom_guard_is_meeting_endpoint($url) {
        return is_string($url)
            && (bool) preg_match('~^https://api\.zoom\.us/v2/users/[^/]+/meetings(?:\?.*)?$~i', $url);
    }
}

if (!function_exists('dior_zoom_guard_request_key')) {
    function dior_zoom_guard_request_key($args) {
        $body = isset($args['body']) ? $args['body'] : '';
        if (is_string($body)) {
            $decoded = json_decode($body, true);
            $body = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($body)) {
            $body = [];
        }

        $signature = implode('|', [
            (string) ($body['topic'] ?? ''),
            (string) ($body['start_time'] ?? ''),
            (string) ($body['timezone'] ?? ''),
        ]);

        return 'dior_zoom_meeting_attempt_' . substr(hash('sha256', $signature), 0, 32);
    }
}

if (!function_exists('dior_zoom_guard_set_retry_window')) {
    function dior_zoom_guard_set_retry_window($args, $seconds) {
        $seconds = max(30, (int) $seconds);
        set_transient(dior_zoom_guard_request_key($args), time() + $seconds, $seconds + 30);
    }
}

add_filter('pre_http_request', function ($pre, $args, $url) {
    if ($pre !== false || !dior_zoom_guard_is_meeting_endpoint($url)) {
        return $pre;
    }

    $now = time();
    $global_until = (int) get_transient('dior_zoom_create_cooldown_until');
    if ($global_until > $now) {
        dior_zoom_guard_set_retry_window($args, $global_until - $now);
        return new WP_Error(
            'dior_zoom_rate_limit_cooldown',
            'Zoom meeting creation is paused until the account rate limit resets.'
        );
    }

    $request_key = dior_zoom_guard_request_key($args);
    $request_body = isset($args['body']) ? $args['body'] : '';
    if (is_string($request_body)) {
        $request_body = json_decode($request_body, true);
    }
    if (is_array($request_body) && !empty($request_body['start_time'])) {
        $requested_start = strtotime((string) $request_body['start_time']);
        if ($requested_start && $requested_start < ($now - 60)) {
            // Do not create a scheduled Zoom meeting for an appointment slot that has already passed.
            // A rescheduled slot produces a new request signature and can be created normally.
            dior_zoom_guard_set_retry_window($args, DAY_IN_SECONDS);
            return new WP_Error(
                'dior_zoom_appointment_time_passed',
                'This appointment time has passed. Reschedule it to a future slot before creating a Zoom meeting.'
            );
        }
    }

    $request_until = (int) get_transient($request_key);
    if ($request_until > $now) {
        return new WP_Error(
            'dior_zoom_duplicate_attempt_cooldown',
            'A recent Zoom meeting creation attempt for this appointment is already recorded.'
        );
    }

    $utc_day = gmdate('Ymd', $now);
    $daily_key = 'dior_zoom_meeting_create_count_' . $utc_day;
    $daily_count = (int) get_transient($daily_key);
    $reset_at = dior_zoom_guard_next_utc_midnight();

    // Leave a safety margin under Zoom's 100-request daily limit.
    if ($daily_count >= 80) {
        $pause = max(60, $reset_at - $now);
        set_transient('dior_zoom_create_cooldown_until', $reset_at, $pause + 30);
        dior_zoom_guard_set_retry_window($args, $pause);
        return new WP_Error(
            'dior_zoom_daily_safety_limit',
            'Dior Medical paused automatic Zoom meeting creation until the next UTC quota reset.'
        );
    }

    // Avoid bursts that can hit Zoom's per-second request limit.
    $last_request = (int) get_transient('dior_zoom_meeting_last_create_request');
    if ($last_request > 0 && ($now - $last_request) < 2) {
        dior_zoom_guard_set_retry_window($args, 60);
        return new WP_Error(
            'dior_zoom_request_spacing',
            'Zoom meeting creation is briefly spaced to respect the API rate limit.'
        );
    }

    set_transient($daily_key, $daily_count + 1, max(60, $reset_at - $now + 60));
    set_transient('dior_zoom_meeting_last_create_request', $now, 5);
    // If the request fails before a response is received, do not immediately repeat it.
    dior_zoom_guard_set_retry_window($args, 300);

    return $pre;
}, 10, 3);

add_filter('http_response', function ($response, $args, $url) {
    if (!dior_zoom_guard_is_meeting_endpoint($url) || is_wp_error($response)) {
        return $response;
    }

    $status = (int) wp_remote_retrieve_response_code($response);
    $raw_body = wp_remote_retrieve_body($response);
    $body = is_string($raw_body) ? json_decode($raw_body, true) : [];
    $reason = is_array($body) && !empty($body['message']) ? sanitize_text_field($body['message']) : '';

    if ($status === 429) {
        $daily_limit = stripos($reason, 'daily rate limit') !== false
            || stripos($reason, 'daily limit') !== false
            || stripos($reason, 'exceeded the daily') !== false;

        $retry_at = $daily_limit ? dior_zoom_guard_next_utc_midnight() : (time() + 60);
        $pause = max(60, $retry_at - time());

        set_transient('dior_zoom_create_cooldown_until', $retry_at, $pause + 30);
        dior_zoom_guard_set_retry_window($args, $pause);

        error_log('[Dior Zoom Guard] HTTP 429 received; automatic meeting creation paused until ' . gmdate('Y-m-d H:i:s', $retry_at) . ' UTC.');
    } elseif ($status >= 400) {
        dior_zoom_guard_set_retry_window($args, 300);
    } else {
        // Short duplicate protection for successful requests while the appointment URL is persisted.
        dior_zoom_guard_set_retry_window($args, 120);
    }

    return $response;
}, 10, 3);

add_action('http_api_debug', function ($response, $context, $transport, $args, $url) {
    if ($context !== 'response' || !dior_zoom_guard_is_meeting_endpoint($url) || !is_wp_error($response)) {
        return;
    }

    dior_zoom_guard_set_retry_window($args, 300);
}, 10, 5);

// The current error log confirms the account exhausted its daily quota on 2026-11-24.
// Seed the account-wide pause through the next UTC reset so page loads do not send more rejected calls.
if (!get_transient('dior_zoom_create_cooldown_until')) {
    $reset_at = strtotime('2026-11-25 00:00:00 UTC');
    if ($reset_at > time()) {
        set_transient('dior_zoom_create_cooldown_until', $reset_at, $reset_at - time() + 30);
    }
}
