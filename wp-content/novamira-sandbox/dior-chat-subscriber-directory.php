<?php
/**
 * Doctor chat directory: show every subscriber and let doctors initiate secure chats.
 */
if (!defined('ABSPATH')) exit;

final class Dior_Chat_Subscriber_Directory {
    public static function boot() {
        if (!class_exists('Dior_Chat_Page')) return;
        remove_action('wp_ajax_dior_chat_list', ['Dior_Chat_Page', 'ajax_list']);
        remove_action('wp_ajax_dior_chat_start', ['Dior_Chat_Page', 'ajax_start']);
        add_action('wp_ajax_dior_chat_list', [__CLASS__, 'ajax_list'], 1);
        add_action('wp_ajax_dior_chat_start', [__CLASS__, 'ajax_start'], 1);
    }

    private static function call_private($method, ...$args) {
        $reflection = new ReflectionMethod('Dior_Chat_Page', $method);
        $reflection->setAccessible(true);
        return $reflection->invokeArgs(null, $args);
    }

    public static function ajax_list() {
        self::call_private('verify');
        $uid = get_current_user_id();
        $is_doctor = self::call_private('doctor', $uid);
        $rows = self::call_private('list_rows', $uid, $is_doctor);
        $available_doctors = [];
        $available_patients = [];

        if (!$is_doctor) {
            foreach ($rows as $row) {
                $available_doctors[] = ['id' => (int) $row['doctor_id'], 'name' => $row['contact_name']];
            }
        } else {
            $existing_ids = array_map(static function ($row) {
                return (int) $row['patient_id'];
            }, $rows);

            $subscribers = get_users([
                'role' => 'subscriber',
                'orderby' => 'display_name',
                'order' => 'ASC',
                'fields' => ['ID', 'display_name'],
            ]);

            foreach ($subscribers as $patient) {
                if (in_array((int) $patient->ID, $existing_ids, true)) continue;

                $avatar = get_user_meta($patient->ID, 'dior_profile_image', true)
                    ?: get_user_meta($patient->ID, 'profile_picture', true)
                    ?: get_user_meta($patient->ID, 'profile_image', true)
                    ?: get_user_meta($patient->ID, 'avatar_url', true);

                $available_patients[] = [
                    'patient_id' => (int) $patient->ID,
                    'contact_name' => $patient->display_name,
                    'contact_avatar' => $avatar ?: get_avatar_url($patient->ID, ['size' => 96]),
                    'is_directory' => true,
                ];
            }
        }

        wp_send_json_success([
            'conversations' => $rows,
            'available_doctors' => $available_doctors,
            'available_patients' => $available_patients,
        ]);
    }

    public static function ajax_start() {
        self::call_private('verify');
        $uid = get_current_user_id();

        // Keep the existing patient-to-doctor start flow unchanged.
        if (!self::call_private('doctor', $uid)) {
            Dior_Chat_Page::ajax_start();
            return;
        }

        $patient_id = absint($_POST['patient_id'] ?? 0);
        $patient = get_userdata($patient_id);
        if (!$patient || !in_array('subscriber', (array) $patient->roles, true)) {
            wp_send_json_error(['message' => 'Patient account not found.'], 404);
        }

        $conversation_id = self::call_private('ensure_conversation', $patient_id, $uid);
        if (!$conversation_id) {
            wp_send_json_error(['message' => 'Conversation could not be created.'], 500);
        }

        self::call_private('relationship', $patient_id, $uid, 'doctor', 'doctor-initiated', $uid);

        global $wpdb;
        $table = $wpdb->prefix . 'dior_chat_conversations';
        $wpdb->update($table, [
            'access_revoked' => 0,
            'updated_at' => current_time('mysql'),
        ], ['id' => $conversation_id]);

        wp_send_json_success(['conversation_id' => (int) $conversation_id]);
    }
}

add_action('init', ['Dior_Chat_Subscriber_Directory', 'boot'], 999);
