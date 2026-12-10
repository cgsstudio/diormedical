<?php
/**
 * Dior Medical chat management endpoints.
 * Adds secure conversation bulk deletion and shared conversation clearing.
 */
if (!defined('ABSPATH')) exit;

if (!function_exists('dior_chat_management_verify')) {
    function dior_chat_management_verify() {
        if (!is_user_logged_in()) wp_send_json_error(['message' => 'Please sign in.'], 401);
        $uid = get_current_user_id();
        $user = get_userdata($uid);
        $is_doctor = $user && in_array('doctor', (array) $user->roles, true);
        $nonce = sanitize_text_field(wp_unslash($_POST['nonce'] ?? ''));
        if (!wp_verify_nonce($nonce, $is_doctor ? 'dior_doctor_nonce' : 'dior_portal_nonce')) {
            wp_send_json_error(['message' => 'Session expired. Refresh and try again.'], 403);
        }
        return [$uid, $is_doctor];
    }

    function dior_chat_management_conversation($id, $uid, $is_doctor) {
        global $wpdb;
        $table = $wpdb->prefix . 'dior_chat_conversations';
        $conversation = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id=%d AND access_revoked=0", absint($id)), ARRAY_A);
        if (!$conversation) wp_send_json_error(['message' => 'Conversation not found.'], 404);
        $is_member = $is_doctor
            ? (int) $conversation['doctor_id'] === (int) $uid
            : (int) $conversation['patient_id'] === (int) $uid;
        if (!$is_member) wp_send_json_error(['message' => 'You do not have access to this conversation.'], 403);

        $relationships = $wpdb->prefix . 'dior_chat_relationships';
        $appointments = $wpdb->prefix . 'dior_appointments';
        $active = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$relationships} WHERE patient_id=%d AND doctor_id=%d AND status='active' LIMIT 1",
            $conversation['patient_id'], $conversation['doctor_id']
        ));
        if (!$active) {
            $active = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM {$appointments} WHERE patient_id=%d AND doctor_id=%d AND is_deleted=0 LIMIT 1",
                $conversation['patient_id'], $conversation['doctor_id']
            ));
        }
        if (!$active) wp_send_json_error(['message' => 'Conversation access has been revoked.'], 403);
        return $conversation;
    }

    function dior_chat_management_remove_attachments($conversation_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'dior_chat_attachments';
        $files = $wpdb->get_col($wpdb->prepare(
            "SELECT file_path FROM {$table} WHERE conversation_id=%d", $conversation_id
        ));
        foreach ((array) $files as $file) {
            if ($file && is_file($file)) @unlink($file);
        }
        $wpdb->delete($table, ['conversation_id' => $conversation_id], ['%d']);
    }

    function dior_chat_management_clear() {
        [$uid, $is_doctor] = dior_chat_management_verify();
        $conversation = dior_chat_management_conversation(absint($_POST['conversation_id'] ?? 0), $uid, $is_doctor);
        global $wpdb;
        $wpdb->query('START TRANSACTION');
        dior_chat_management_remove_attachments((int) $conversation['id']);
        $deleted = $wpdb->delete($wpdb->prefix . 'dior_chat_messages', ['conversation_id' => (int) $conversation['id']], ['%d']);
        if ($deleted === false) {
            $wpdb->query('ROLLBACK');
            wp_send_json_error(['message' => 'Chat could not be cleared. Please try again.'], 500);
        }
        $wpdb->update($wpdb->prefix . 'dior_chat_conversations', [
            'last_message_at' => null,
            'updated_at' => current_time('mysql'),
            'last_read_patient_at' => null,
            'last_read_doctor_at' => null,
        ], ['id' => (int) $conversation['id']]);
        $wpdb->query('COMMIT');
        wp_send_json_success(['message' => 'Chat cleared for both users.']);
    }
    add_action('wp_ajax_dior_chat_clear', 'dior_chat_management_clear');

    function dior_chat_management_bulk_delete() {
        [$uid, $is_doctor] = dior_chat_management_verify();
        $raw = wp_unslash($_POST['conversation_ids'] ?? '');
        $ids = is_array($raw) ? $raw : explode(',', (string) $raw);
        $ids = array_values(array_unique(array_filter(array_map('absint', $ids))));
        if (!$ids || count($ids) > 100) wp_send_json_error(['message' => 'Select between 1 and 100 conversations.'], 400);

        global $wpdb;
        $conversation_table = $wpdb->prefix . 'dior_chat_conversations';
        $message_table = $wpdb->prefix . 'dior_chat_messages';
        $removed = 0;
        foreach ($ids as $id) dior_chat_management_conversation($id, $uid, $is_doctor);

        $wpdb->query('START TRANSACTION');
        foreach ($ids as $id) {
            dior_chat_management_remove_attachments($id);
            if ($wpdb->delete($message_table, ['conversation_id' => $id], ['%d']) === false) {
                $wpdb->query('ROLLBACK');
                wp_send_json_error(['message' => 'Selected conversations could not be deleted.'], 500);
            }
            $ok = $wpdb->update($conversation_table, [
                'access_revoked' => 1,
                'last_message_at' => null,
                'updated_at' => current_time('mysql'),
            ], ['id' => $id]);
            if ($ok === false) {
                $wpdb->query('ROLLBACK');
                wp_send_json_error(['message' => 'Selected conversations could not be deleted.'], 500);
            }
            $removed++;
        }
        $wpdb->query('COMMIT');
        wp_send_json_success(['message' => sprintf('%d conversation(s) deleted for both users.', $removed), 'deleted' => $removed]);
    }
    add_action('wp_ajax_dior_chat_bulk_delete', 'dior_chat_management_bulk_delete');
}
