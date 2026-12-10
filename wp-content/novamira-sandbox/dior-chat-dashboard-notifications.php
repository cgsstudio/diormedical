<?php
/**
 * Dior Medical chat dashboard notifications.
 * Sends an in-app notification to the other chat participant after a
 * text message or document has been successfully stored.
 */
if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('Dior_Chat_Dashboard_Notifications')) {
    final class Dior_Chat_Dashboard_Notifications {
        public static function init() {
            // Run before the chat handlers so we can record the current message ID.
            add_action('wp_ajax_dior_chat_send', [__CLASS__, 'capture_request'], 1);
            add_action('wp_ajax_dior_chat_upload', [__CLASS__, 'capture_request'], 1);
        }

        public static function capture_request() {
            if (!is_user_logged_in()) {
                return;
            }

            $conversation_id = isset($_POST['conversation_id']) ? absint($_POST['conversation_id']) : 0;
            $sender_id = get_current_user_id();
            if (!$conversation_id || !$sender_id) {
                return;
            }

            global $wpdb;
            $messages_table = $wpdb->prefix . 'dior_chat_messages';
            $conversations_table = $wpdb->prefix . 'dior_chat_conversations';

            // Confirm the tables exist before scheduling the shutdown check.
            if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $messages_table)) !== $messages_table ||
                $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $conversations_table)) !== $conversations_table) {
                return;
            }

            $conversation = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT id, patient_id, doctor_id FROM {$conversations_table} WHERE id = %d AND access_revoked = 0",
                    $conversation_id
                ),
                ARRAY_A
            );
            if (!$conversation) {
                return;
            }

            $last_id = (int) $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT COALESCE(MAX(id), 0) FROM {$messages_table} WHERE conversation_id = %d",
                    $conversation_id
                )
            );

            register_shutdown_function(
                [__CLASS__, 'dispatch_after_success'],
                $conversation_id,
                $sender_id,
                $last_id
            );
        }

        public static function dispatch_after_success($conversation_id, $sender_id, $previous_message_id) {
            global $wpdb;

            $messages_table = $wpdb->prefix . 'dior_chat_messages';
            $conversations_table = $wpdb->prefix . 'dior_chat_conversations';

            // A new row proves the chat handler completed its database insert.
            $message = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT id, sender_user_id FROM {$messages_table}
                     WHERE conversation_id = %d AND id > %d
                     ORDER BY id DESC LIMIT 1",
                    $conversation_id,
                    $previous_message_id
                ),
                ARRAY_A
            );

            if (!$message || (int) $message['sender_user_id'] !== (int) $sender_id) {
                return;
            }

            $conversation = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT patient_id, doctor_id FROM {$conversations_table}
                     WHERE id = %d AND access_revoked = 0",
                    $conversation_id
                ),
                ARRAY_A
            );
            if (!$conversation || !class_exists('Dior_Notification_Service')) {
                return;
            }

            $sender = get_userdata($sender_id);
            $sender_is_doctor = $sender && in_array('doctor', (array) $sender->roles, true);

            $recipient_id = $sender_is_doctor
                ? (int) $conversation['patient_id']
                : (int) $conversation['doctor_id'];

            $recipient = get_userdata($recipient_id);
            if (!$recipient_id || !$recipient) {
                return;
            }

            // Dashboard notification links open the correct Messages tab.
            $recipient_is_doctor = in_array('doctor', (array) $recipient->roles, true);
            $action_url = $recipient_is_doctor ? '#tab=doc-chat' : '#tab=chat';
            $sender_name = $sender ? $sender->display_name : ($sender_is_doctor ? 'Your doctor' : 'Your patient');
            $item_type = isset($_POST['action']) && $_POST['action'] === 'dior_chat_upload'
                ? 'shared a document'
                : 'sent you a message';

            Dior_Notification_Service::add_dashboard_notification(
                $recipient_id,
                'New chat message',
                $sender_name . ' ' . $item_type . '.',
                $action_url,
                'fa-comments',
                $recipient_is_doctor
            );
        }
    }

    Dior_Chat_Dashboard_Notifications::init();
}
