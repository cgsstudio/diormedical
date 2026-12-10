<?php
/**
 * Plugin Name: Dior Appointment Delete Compatibility Fix
 * Description: Deletes canonical appointments and exact legacy usermeta appointment entries safely.
 * Version: 1.1.1
 */
if (!defined('ABSPATH')) { exit; }

function dior_register_appointment_delete_compat() {
    if (!class_exists('Dior_Doctor_Dynamic')) return;
    remove_action('wp_ajax_dior_doc_appointment_delete', ['Dior_Doctor_Dynamic', 'ajax_appointment_delete']);
    add_action('wp_ajax_dior_doc_appointment_delete', 'dior_handle_appointment_delete_compat', 1);
}
if (did_action('wp_loaded')) {
    dior_register_appointment_delete_compat();
} else {
    add_action('wp_loaded', 'dior_register_appointment_delete_compat', PHP_INT_MAX);
}

function dior_legacy_appointment_delete_allowed(array $item) {
    if (current_user_can('manage_options')) return true;
    $user_id = get_current_user_id();
    $stored_doctor_id = absint($item['doctor_user_id'] ?? $item['doctor_id'] ?? 0);
    if ($stored_doctor_id) {
        $allowed_ids = class_exists('Dior_Doctor_Resolver') ? Dior_Doctor_Resolver::get_accessible_doctor_ids($user_id) : [$user_id];
        $allowed_ids = array_map('absint', (array) $allowed_ids);
        if (in_array($stored_doctor_id, $allowed_ids, true)) return true;
        if (class_exists('Dior_Doctor_Resolver') && (int) Dior_Doctor_Resolver::resolve_doctor_user_id($stored_doctor_id) === $user_id) return true;
        return false;
    }
    $provider = strtolower(trim((string) ($item['provider'] ?? $item['doctor_name'] ?? '')));
    $user = get_userdata($user_id);
    if (!$provider || !$user) return false;
    $normalize = static function ($name) {
        $name = strtolower(trim((string) $name));
        $name = preg_replace('/^dr\.?\s*/', '', $name);
        $name = preg_replace('/,?\s*(md|do|mbbs|phd)\.?$/i', '', $name);
        return trim($name);
    };
    $provider = $normalize($provider);
    $names = [$normalize($user->display_name), $normalize(trim((string) $user->first_name . ' ' . $user->last_name))];
    return $provider !== '' && in_array($provider, array_filter($names), true);
}

function dior_handle_appointment_delete_compat() {
    if (!is_user_logged_in() || !class_exists('Dior_Doctor_Dashboard') || !Dior_Doctor_Dashboard::can_access_for_dynamic()) {
        wp_send_json_error(['message' => 'Unauthorized.'], 403);
    }
    $nonce = sanitize_text_field(wp_unslash($_POST['nonce'] ?? ''));
    if (!wp_verify_nonce($nonce, 'dior_doctor_nonce')) {
        wp_send_json_error(['message' => 'Security check failed. Please refresh and try again.'], 403);
    }
    global $wpdb;
    $identifier = sanitize_text_field(wp_unslash($_POST['appt_uid'] ?? ''));
    if ($identifier === '') wp_send_json_error(['message' => 'Appointment ID is required.'], 400);
    $appointments_table = $wpdb->prefix . 'dior_appointments';
    $history_table = $wpdb->prefix . 'dior_appointment_history';

    if (ctype_digit($identifier)) {
        $appointment = $wpdb->get_row($wpdb->prepare(
            "SELECT id, appt_uid, doctor_id, patient_id FROM {$appointments_table} WHERE (id = %d OR appt_uid = %s) AND is_deleted = 0 LIMIT 1",
            (int) $identifier, $identifier
        ), ARRAY_A);
    } else {
        $appointment = $wpdb->get_row($wpdb->prepare(
            "SELECT id, appt_uid, doctor_id, patient_id FROM {$appointments_table} WHERE appt_uid = %s AND is_deleted = 0 LIMIT 1",
            $identifier
        ), ARRAY_A);
    }

    if ($appointment) {
        $current_user_id = get_current_user_id();
        $can_manage = current_user_can('manage_options') || (int) $appointment['doctor_id'] === $current_user_id;
        if (!$can_manage) {
            $doctor_users = get_users(['role' => 'doctor', 'number' => 2, 'fields' => 'ID']);
            $can_manage = count($doctor_users) === 1 && (int) $doctor_users[0] === $current_user_id;
        }
        if (!$can_manage) wp_send_json_error(['message' => 'You do not have permission to delete this appointment.'], 403);

        $wpdb->query('START TRANSACTION');
        $history_deleted = 0;
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $history_table)) === $history_table) {
            $history_result = $wpdb->query($wpdb->prepare(
                "DELETE FROM {$history_table} WHERE appt_uid = %s OR appointment_id = %d",
                (string) $appointment['appt_uid'], (int) $appointment['id']
            ));
            if ($history_result === false) {
                $wpdb->query('ROLLBACK');
                wp_send_json_error(['message' => 'Appointment history could not be deleted. No changes were saved.'], 500);
            }
            $history_deleted = (int) $history_result;
        }
        $deleted = $wpdb->delete($appointments_table, [
            'id' => (int) $appointment['id'], 'appt_uid' => (string) $appointment['appt_uid'],
        ], ['%d', '%s']);
        if ($deleted !== 1) {
            $wpdb->query('ROLLBACK');
            wp_send_json_error(['message' => 'Appointment could not be permanently deleted. No changes were saved.'], 500);
        }
        if ($wpdb->query('COMMIT') === false) {
            $wpdb->query('ROLLBACK');
            wp_send_json_error(['message' => 'Appointment deletion could not be committed. Please retry.'], 500);
        }
        wp_send_json_success([
            'message' => 'Appointment and its related history were permanently deleted.',
            'source' => 'canonical', 'deleted_appointments' => 1, 'deleted_history_records' => $history_deleted,
        ]);
    }

    $legacy_rows = $wpdb->get_results($wpdb->prepare(
        "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value LIKE %s",
        'dior_appointments', '%' . $wpdb->esc_like($identifier) . '%'
    ), ARRAY_A);
    $updates = [];
    foreach ($legacy_rows as $legacy_row) {
        $items = maybe_unserialize($legacy_row['meta_value']);
        if (!is_array($items)) continue;
        $kept = [];
        $removed = 0;
        foreach ($items as $item) {
            if (!is_array($item)) { $kept[] = $item; continue; }
            $item_identifier = '';
            foreach (['appt_uid', 'appointment_uid', 'appointment_id', 'uid', 'id'] as $key) {
                if (isset($item[$key]) && is_scalar($item[$key]) && trim((string) $item[$key]) !== '') {
                    $item_identifier = trim((string) $item[$key]);
                    break;
                }
            }
            if ($item_identifier !== $identifier) { $kept[] = $item; continue; }
            if (!dior_legacy_appointment_delete_allowed($item)) {
                wp_send_json_error(['message' => 'You do not have permission to delete this legacy appointment.'], 403);
            }
            $removed++;
        }
        if ($removed) $updates[] = ['user_id' => (int) $legacy_row['user_id'], 'items' => array_values($kept), 'removed' => $removed];
    }
    if (!$updates) {
        wp_send_json_error(['message' => 'Appointment not found in active appointment records. Please refresh the page.', 'searched_identifier' => $identifier], 404);
    }
    foreach ($updates as $update) update_user_meta($update['user_id'], 'dior_appointments', $update['items']);

    $history_deleted = 0;
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $history_table)) === $history_table) {
        $result = $wpdb->delete($history_table, ['appt_uid' => $identifier], ['%s']);
        if ($result !== false) $history_deleted = (int) $result;
    }
    wp_send_json_success([
        'message' => 'Legacy appointment and its related history were deleted.',
        'source' => 'legacy_usermeta',
        'deleted_appointments' => array_sum(array_column($updates, 'removed')),
        'deleted_history_records' => $history_deleted,
    ]);
}
