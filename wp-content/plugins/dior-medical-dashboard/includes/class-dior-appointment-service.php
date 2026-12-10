<?php
/**
 * Dior Medical - Appointment Engine & Scheduling State Machine
 * 
 * Manages appointment scheduling, doctor queues, valid lifecycle transitions,
 * double-booking prevention, and indexed database queries.
 * 
 * @package Dior Medical
 * @version 3.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class Dior_Appointment_Service
{
    /** Read the doctor-controlled video-call availability for one appointment. */
    public static function is_video_call_enabled($appointment_uid)
    {
        $uid = sanitize_text_field((string) $appointment_uid);
        return $uid !== '' && get_option('dior_video_call_enabled_' . $uid, '0') === '1';
    }

    /** Allow only the assigned doctor (or authorized clinic admin) to toggle a call. */
    public static function ajax_toggle_video_call()
    {
        if (!is_user_logged_in()) wp_send_json_error(['message' => 'Please sign in.'], 401);
        check_ajax_referer('dior_video_call_toggle', 'nonce');
        $uid = sanitize_text_field(wp_unslash($_POST['appointment_uid'] ?? ''));
        $enabled = isset($_POST['enabled']) && (string) wp_unslash($_POST['enabled']) === '1';
        if ($uid === '') wp_send_json_error(['message' => 'Invalid appointment.'], 400);

        $appointment = self::get_appointment_by_uid($uid);
        if (!$appointment || !self::doctor_owns_appointment($appointment, get_current_user_id())) {
            wp_send_json_error(['message' => 'You are not authorized to manage this appointment.'], 403);
        }
        $visit_type = strtolower((string) ($appointment['visit_type'] ?? ''));
        if (strpos($visit_type, 'video') === false && strpos($visit_type, 'telehealth') === false) {
            wp_send_json_error(['message' => 'Video calls are not available for this visit type.'], 400);
        }

        global $wpdb;
        $join_url = '';
        $doctor_start_url = (string) get_option('dior_video_call_host_url_' . $uid, '');
        if ($enabled) {
            if (!class_exists('Dior_Zoom_Meetings') || !Dior_Zoom_Meetings::is_configured()) {
                wp_send_json_error(['message' => 'Zoom is not configured. Please contact the clinic administrator.'], 503);
            }

            // Reuse the appointment's canonical Zoom meeting; never create a new meeting on every enable click.
            $existing_join_url = (string) $wpdb->get_var($wpdb->prepare(
                "SELECT join_url FROM {$wpdb->prefix}dior_appointments WHERE appt_uid = %s LIMIT 1",
                $uid
            ));
            $existing_join_url = esc_url_raw($existing_join_url);
            $has_join_url = $existing_join_url && wp_http_validate_url($existing_join_url)
                && stripos($existing_join_url, 'zoom.us/join') === false;
            $has_host_url = $doctor_start_url && wp_http_validate_url($doctor_start_url);

            // Older appointments may have a participant URL but no host URL; create one complete meeting once.
            if (!$has_join_url || !$has_host_url) {
                $doctor = get_userdata((int) ($appointment['doctor_id'] ?? get_current_user_id()));
                $doctor_name = $doctor ? $doctor->display_name : wp_get_current_user()->display_name;
                $meeting = Dior_Zoom_Meetings::create_meeting_link(
                    (string) ($appointment['appt_date'] ?? current_time('Y-m-d')),
                    (string) ($appointment['appt_time'] ?? '10:00 AM'),
                    $doctor_name,
                    true
                );
                if (!is_array($meeting) || empty($meeting['join_url']) || empty($meeting['start_url'])
                    || !wp_http_validate_url($meeting['join_url']) || !wp_http_validate_url($meeting['start_url'])) {
                    wp_send_json_error(['message' => 'Zoom meeting could not be created with both patient and doctor access. Please try again or contact the clinic.'], 502);
                }
                $join_url = esc_url_raw($meeting['join_url']);
                $doctor_start_url = esc_url_raw($meeting['start_url']);
                $saved = $wpdb->update(
                    $wpdb->prefix . 'dior_appointments',
                    ['join_url' => $join_url, 'updated_at' => current_time('mysql')],
                    ['appt_uid' => $uid],
                    ['%s', '%s'], ['%s']
                );
                if ($saved === false) wp_send_json_error(['message' => 'Zoom meeting link could not be saved. Please try again.'], 500);
                update_option('dior_video_call_host_url_' . $uid, $doctor_start_url, false);
            } else {
                $join_url = $existing_join_url;
            }
        } else {
            $join_url = (string) $wpdb->get_var($wpdb->prepare(
                "SELECT join_url FROM {$wpdb->prefix}dior_appointments WHERE appt_uid = %s LIMIT 1",
                $uid
            ));
        }

        // Keep the same meeting URLs when disabled so re-enabling does not create a second Zoom meeting.
        update_option('dior_video_call_enabled_' . $uid, $enabled ? '1' : '0', false);
        Dior_Audit_Service::log('video_call_toggle', 'appointment', $uid, (int) $appointment['patient_id'], 'success', ['enabled' => $enabled ? '1' : '0']);
        wp_send_json_success([
            'enabled' => $enabled,
            'join_url' => $enabled ? esc_url_raw($join_url) : '',
            'doctor_start_url' => $enabled ? esc_url_raw($doctor_start_url ?? '') : '',
            'message' => $enabled ? 'Zoom video call enabled. You can now join the meeting.' : 'Video call disabled for the patient.'
        ]);
    }
    private static function doctor_owns_appointment($appointment, $user_id)
    {
        $user_id = (int) $user_id;
        if (!$user_id || Dior_Auth_Service::is_admin($user_id)) return (bool) $user_id;
        if (!Dior_Auth_Service::is_doctor($user_id)) return false;

        $doctor_ids = class_exists('Dior_Doctor_Resolver')
            ? Dior_Doctor_Resolver::get_accessible_doctor_ids($user_id)
            : [$user_id];
        $appointment_doctor_id = (int) ($appointment['doctor_id'] ?? 0);
        if (in_array($appointment_doctor_id, $doctor_ids, true)) return true;

        if (class_exists('Dior_Doctor_Resolver') && $appointment_doctor_id) {
            return (int) Dior_Doctor_Resolver::resolve_doctor_user_id($appointment_doctor_id) === $user_id;
        }
        return false;
    }

    /**
     * Persist an appointment lifecycle event without breaking the booking flow.
     */
    private static function log_history($appt, $action, $extra = [])
    {
        global $wpdb;
        $table = $wpdb->prefix . 'dior_appointment_history';
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) !== $table || empty($appt)) return;
        $wpdb->insert($table, [
            'appointment_id' => isset($appt['id']) ? (int) $appt['id'] : null,
            'appt_uid' => sanitize_text_field($appt['appt_uid'] ?? ''),
            'patient_id' => (int) ($appt['patient_id'] ?? 0),
            'doctor_id' => (int) ($appt['doctor_id'] ?? 0),
            'action' => sanitize_key($action),
            'old_status' => sanitize_text_field($extra['old_status'] ?? ''),
            'new_status' => sanitize_text_field($extra['new_status'] ?? ($appt['status'] ?? '')),
            'old_date' => !empty($extra['old_date']) ? $extra['old_date'] : null,
            'new_date' => !empty($extra['new_date']) ? $extra['new_date'] : ($appt['appt_date'] ?? null),
            'old_time' => sanitize_text_field($extra['old_time'] ?? ''),
            'new_time' => sanitize_text_field($extra['new_time'] ?? ($appt['appt_time'] ?? '')),
            'changed_by' => (int) (Dior_Auth_Service::get_current_user_id() ?: 0),
            'notes' => sanitize_textarea_field($extra['notes'] ?? ''),
            'created_at' => current_time('mysql'),
        ]);
    }

    public static function log_history_public($appt, $action, $extra = []) { self::log_history($appt, $action, $extra); }

    /**
     * Valid state transitions map
     */
    private static $valid_transitions = [
        // Allow doctors to confirm or complete newly booked appointments.
        'Pending'     => ['Confirmed', 'In Progress', 'Completed', 'Cancelled', 'No Show'],
        'Confirmed'   => ['In Progress', 'Completed', 'Cancelled', 'No Show'],
        // Keep legacy status support for existing records.
        'Success'     => ['In Progress', 'Completed', 'Cancelled', 'No Show'],
        'In Progress' => ['Completed', 'Cancelled', 'No Show'],
        // Allow recovery when an appointment was marked completed by mistake.
        'Completed'   => ['Pending', 'Confirmed'],
        // Allow a cancelled booking to be reopened when it was cancelled by mistake or needs rescheduling.
        'Cancelled'   => ['Pending'],
        'No Show'     => ['Pending']
    ];

    /**
     * Book a new appointment
     */
    public static function book_appointment(array $data)
    {
        global $wpdb;
        $table = $wpdb->prefix . 'dior_appointments';

        $patient_id = Dior_Auth_Service::validate_id($data['patient_id'] ?? 0);
        if (!$patient_id) {
            return new WP_Error('invalid_patient', 'Valid Patient ID is required.');
        }

        $current_user_id = Dior_Auth_Service::get_current_user_id();
        if ($current_user_id && !Dior_Auth_Service::can_access_patient($patient_id, $current_user_id)) {
            Dior_Audit_Service::log('appointment_book', 'appointment', 'unauthorized', $patient_id, 'denied');
            return new WP_Error('unauthorized', 'Unauthorized to book appointment for this patient.');
        }

        // Validate personal profile completion
        if (class_exists('Dior_Patient_Portal_Data') && !Dior_Patient_Portal_Data::is_profile_complete($patient_id)) {
            $missing = Dior_Patient_Portal_Data::get_missing_profile_fields($patient_id);
            return new WP_Error('incomplete_profile', 'Please complete your personal profile (' . implode(', ', $missing) . ') before booking an appointment.');
        }

        $doctor_id = (int)($data['doctor_id'] ?? 1);
        $condition = sanitize_text_field($data['condition'] ?? 'Urgent Care Telehealth');
        $visit_type = sanitize_text_field($data['visit_type'] ?? 'Video Visit (HD)');
        $appt_date = Dior_Auth_Service::validate_date($data['appt_date'] ?? date('Y-m-d'));
        if (empty($appt_date)) {
            $appt_date = date('Y-m-d');
        }
        $appt_time = sanitize_text_field($data['appt_time'] ?? 'Today - ASAP');
        $join_url = esc_url_raw($data['join_url'] ?? '');
        $payment_status = Dior_Auth_Service::validate_enum($data['payment_status'] ?? 'Paid', ['Pending', 'Paid', 'Refunded', 'Failed'], 'Paid');
        $notes = sanitize_textarea_field($data['notes'] ?? '');

        // Serialize booking attempts per doctor, then validate and insert inside one transaction.
        // Locking the doctor row prevents simultaneous requests from booking the same empty slot.
        $wpdb->query('START TRANSACTION');

        $doctor_lock = $wpdb->get_var($wpdb->prepare(
            "SELECT ID FROM {$wpdb->users} WHERE ID = %d FOR UPDATE",
            $doctor_id
        ));

        if (!$doctor_lock) {
            $wpdb->query('ROLLBACK');
            return new WP_Error('invalid_doctor', 'The selected doctor could not be found.');
        }

        $duplicate = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table
             WHERE doctor_id = %d
               AND appt_date = %s
               AND appt_time = %s
               AND status NOT IN ('Cancelled', 'No Show')
               AND is_deleted = 0
             LIMIT 1",
            $doctor_id, $appt_date, $appt_time
        ));

        if ($duplicate) {
            $wpdb->query('ROLLBACK');
            return new WP_Error('slot_unavailable', 'Sorry, this time slot has just been booked. Please select another available slot.');
        }

        $appt_uid = 'APT-' . strtoupper(wp_generate_password(12, false, false));
        $now = current_time('mysql');
        $booking_status = sanitize_text_field($data['status'] ?? 'Confirmed');
// Normalize legacy status labels to values supported by the appointments ENUM.
if ($booking_status === 'Success') $booking_status = 'Confirmed';
$valid_booking_statuses = ['Pending', 'Confirmed', 'In Progress', 'Completed', 'Cancelled', 'No Show'];
if (!in_array($booking_status, $valid_booking_statuses, true)) $booking_status = 'Confirmed';

        $inserted = $wpdb->insert($table, [
            'appt_uid'       => $appt_uid,
            'patient_id'     => $patient_id,
            'doctor_id'      => $doctor_id,
            'condition_name' => $condition,
            'visit_type'     => $visit_type,
            'status'         => $booking_status,
            'appt_date'      => $appt_date,
            'appt_time'      => $appt_time,
            'join_url'       => $join_url,
            'payment_status' => $payment_status,
            'notes'          => $notes,
            'created_at'     => $now,
            'updated_at'     => $now,
            'is_deleted'     => 0
        ]);

        if (!$inserted) {
            $wpdb->query('ROLLBACK');
            return new WP_Error('db_error', 'Failed to schedule appointment.');
        }

        if (false === $wpdb->query('COMMIT')) {
            $wpdb->query('ROLLBACK');
            return new WP_Error('db_error', 'The appointment could not be confirmed. Please try again.');
        }

        $created_appt = self::get_appointment_by_uid($appt_uid);

        // Create and persist the Zoom meeting immediately for new video appointments.
        // Both patient and doctor dashboards then read the same canonical join_url.
        if (is_array($created_appt)) {
            self::ensure_video_meeting_link($created_appt);
            $created_appt = self::get_appointment_by_uid($appt_uid) ?: $created_appt;
        }

        self::log_history($created_appt, 'created', ['new_status' => $booking_status]);

        Dior_Audit_Service::log('appointment_book', 'appointment', $appt_uid, $patient_id, 'success', [
            'doctor_id' => $doctor_id,
            'date'      => $appt_date,
            'time'      => $appt_time
        ]);

        self::sync_legacy_usermeta($patient_id);

        return self::get_appointment_by_uid($appt_uid);
    }

    /**
     * Get single appointment by numeric ID or UID
     */
    public static function get_appointment($id_or_uid)
    {
        global $wpdb;
        $table = $wpdb->prefix . 'dior_appointments';
        if (empty($id_or_uid)) {
            return null;
        }

        if (is_numeric($id_or_uid)) {
            $appt = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $table WHERE (id = %d OR appt_uid = %s) AND is_deleted = 0",
                $id_or_uid, (string)$id_or_uid
            ), ARRAY_A);
        } else {
            $appt = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $table WHERE appt_uid = %s AND is_deleted = 0",
                $id_or_uid
            ), ARRAY_A);
        }

        return $appt ?: null;
    }

    /**
     * Get single appointment by UID (alias for backwards compatibility)
     */
    public static function get_appointment_by_uid($appt_uid)
    {
        return self::get_appointment($appt_uid);
    }

    /**
     * Reschedule an appointment with double-booking prevention and multi-channel notifications
     */
    /** Return active portal appointment times for this doctor/date, excluding the appointment being moved. */
    public static function get_doctor_slot_conflicts($doctor_id, $date, $exclude_uid = '')
    {
        global $wpdb;
        $table = $wpdb->prefix . 'dior_appointments';
        $rows = $wpdb->get_col($wpdb->prepare(
            "SELECT appt_time FROM $table WHERE doctor_id = %d AND appt_date = %s AND appt_uid != %s AND is_deleted = 0 AND status NOT IN ('Cancelled', 'Canceled', 'Completed', 'No Show')",
            (int) $doctor_id, $date, (string) $exclude_uid
        ));
        return is_array($rows) ? $rows : [];
    }

    /** Validate a selected time against DocBooker's live schedule and bookings. */
    private static function validate_docbooker_reschedule_slot($appt, $date, $time)
    {
        $docbooker_id = absint(get_user_meta((int) $appt['doctor_id'], '_docbooker_doctor_id', true));
        if (!$docbooker_id) return new WP_Error('docbooker_unlinked', 'This doctor is not connected to DocBooker. Please contact the clinic.');
        $request = new WP_REST_Request('GET', '/doctor-details-booking/v1/doctors/' . $docbooker_id . '/availability');
        $request->set_param('date', $date);
        $response = rest_do_request($request);
        if (is_wp_error($response) || !($response instanceof WP_REST_Response) || $response->get_status() !== 200) {
            return new WP_Error('docbooker_unavailable', 'Unable to verify DocBooker availability right now. Please refresh and try again.');
        }
        $payload = $response->get_data();
        $matched_available = false;
        $requested = preg_replace('/\s+/', ' ', trim((string) $time));
        foreach (($payload['clinics'] ?? []) as $clinic) {
            if (!is_array($clinic) || !empty($clinic['is_on_holiday'])) continue;
            foreach (($clinic['timings'] ?? []) as $timing) {
                if (!is_array($timing) || empty($timing['time'])) continue;
                $candidate = preg_replace('/\s+/', ' ', trim((string) $timing['time']));
                if ($candidate === $requested && !empty($timing['is_available'])) $matched_available = true;
            }
        }
        if (!$matched_available) return new WP_Error('docbooker_slot_unavailable', 'This time slot is no longer available in DocBooker. Please select another available slot.');
        $requested_start = date('H:i', strtotime(preg_split('/\s+-\s+/', $requested, 2)[0]));
        foreach (self::get_doctor_slot_conflicts((int) $appt['doctor_id'], $date, $appt['appt_uid']) as $portal_time) {
            $portal_start = date('H:i', strtotime(preg_split('/\s+-\s+/', (string) $portal_time, 2)[0]));
            if ($requested_start && $portal_start && $requested_start === $portal_start) {
                return new WP_Error('portal_slot_unavailable', 'This doctor already has an appointment at that time. Please select another slot.');
            }
        }
        return true;
    }
    public static function reschedule_appointment($appt_uid, $new_date, $new_time, $notes = '', $rescheduled_by = 'patient')
    {
        global $wpdb;
        $table = $wpdb->prefix . 'dior_appointments';

        $appt = self::get_appointment($appt_uid);
        if (!$appt) {
            return new WP_Error('not_found', 'Appointment not found.');
        }

        $current_user_id = Dior_Auth_Service::get_current_user_id();
        $is_doc = self::doctor_owns_appointment($appt, $current_user_id);
        $is_pat = (int)$appt['patient_id'] === $current_user_id;

        if (!$is_doc && !$is_pat && !Dior_Auth_Service::is_admin($current_user_id)) {
            Dior_Audit_Service::log('appointment_reschedule', 'appointment', $appt['appt_uid'], $appt['patient_id'], 'denied');
            return new WP_Error('unauthorized', 'Unauthorized to reschedule this appointment.');
        }

        // Validate status: only appointments that are still going ahead can be
        // rescheduled. 'Confirmed' and 'Scheduled' count as active everywhere
        // else in the portal (upcoming/past split, notifications) and bookings
        // can be created with that status, so leaving them out meant an
        // upcoming appointment was listed with a Reschedule button that the
        // server always refused.
        $allowed_status = ['Success', 'In-Queue', 'Confirmed', 'Scheduled', 'Pending', 'Cancelled', 'Canceled'];
        if (in_array($appt['status'], ['Cancelled', 'Canceled'], true) && $rescheduled_by !== 'patient') {
            return new WP_Error('cancelled_patient_only', 'Only the patient can reschedule a cancelled appointment.');
        }
        if (!in_array($appt['status'], $allowed_status, true)) {
            return new WP_Error('invalid_status', "This appointment is {$appt['status']} and cannot be rescheduled.");
        }

        // Validate date (must not be in the past)
        $today = current_time('Y-m-d');
        $valid_date = Dior_Auth_Service::validate_date($new_date);
        if (empty($valid_date)) {
            return new WP_Error('invalid_date', 'Please provide a valid date for rescheduling.');
        }
        if ($valid_date < $today) {
            return new WP_Error('past_date', 'Reschedule date cannot be in the past. Please select today or a future date.');
        }

        $clean_time = sanitize_text_field($new_time);
        if (empty($clean_time)) {
            return new WP_Error('invalid_time', 'Please select a valid time slot.');
        }

        // Verify the chosen slot against DocBooker live availability before saving.
        $slot_check = self::validate_docbooker_reschedule_slot($appt, $valid_date, $clean_time);
        if (is_wp_error($slot_check)) return $slot_check;

        // Double-booking check: verify patient doesn't already have another active appointment at this slot
        $conflict = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table WHERE patient_id = %d AND appt_date = %s AND appt_time = %s AND appt_uid != %s AND status NOT IN ('Cancelled', 'No Show') AND is_deleted = 0",
            $appt['patient_id'], $valid_date, $clean_time, $appt['appt_uid']
        ));

        if ($conflict) {
            return new WP_Error('duplicate_booking', 'An active appointment is already scheduled for this date and time slot.');
        }

        $old_date = $appt['appt_date'];
        $old_time = $appt['appt_time'];
        $now = current_time('mysql');

        $resched_tag = " [Rescheduled to {$valid_date} {$clean_time} by " . ucfirst($rescheduled_by) . " on " . current_time('M j, Y g:i A') . "]";
        $updated_notes = trim(($appt['notes'] ?? '') . $resched_tag);

        $updated = $wpdb->update(
            $table,
            [
                'appt_date'  => $valid_date,
                'appt_time'  => $clean_time,
                'status'     => 'Confirmed',
                'notes'      => $updated_notes,
                'updated_at' => $now
            ],
            ['appt_uid' => $appt['appt_uid']]
        );

        if ($updated === false) {
            return new WP_Error('db_error', 'Failed to update appointment schedule in database.');
        }

        // Persist appointment lifecycle history.
        self::log_history(self::get_appointment($appt['appt_uid']), 'rescheduled', [
            'old_status' => $appt['status'],
            'new_status' => 'Confirmed',
            'old_date' => $old_date,
            'new_date' => $valid_date,
            'old_time' => $old_time,
            'new_time' => $clean_time,
            'notes' => $notes
        ]);

        // Audit Logging
        Dior_Audit_Service::log('appointment_reschedule', 'appointment', $appt['appt_uid'], $appt['patient_id'], 'success', [
            'from' => $old_date . ' ' . $old_time,
            'to'   => $valid_date . ' ' . $clean_time,
            'by'   => $rescheduled_by
        ]);

        // Dual-write legacy meta
        self::sync_legacy_usermeta($appt['patient_id']);

        // Multi-Channel Notifications (Dashboard In-App + Luxury Email with Anti-Spam & Localhost fallback)
        if (class_exists('Dior_Notification_Service')) {
            Dior_Notification_Service::send_appointment_rescheduled(
                $appt['appt_uid'],
                $old_date,
                $old_time,
                $valid_date,
                $clean_time,
                $rescheduled_by
            );
        }

        return self::get_appointment($appt['appt_uid']);
    }

    /**
     * Cancel an appointment with reason tracking and multi-channel notifications
     */
    public static function cancel_appointment($appt_uid, $reason = '', $cancelled_by = 'patient')
    {
        global $wpdb;
        $table = $wpdb->prefix . 'dior_appointments';

        $appt = self::get_appointment($appt_uid);
        if (!$appt) {
            return new WP_Error('not_found', 'Appointment not found.');
        }

        $current_user_id = Dior_Auth_Service::get_current_user_id();
        $is_doc = self::doctor_owns_appointment($appt, $current_user_id);
        $is_pat = (int)$appt['patient_id'] === $current_user_id;

        if (!$is_doc && !$is_pat && !Dior_Auth_Service::is_admin($current_user_id)) {
            Dior_Audit_Service::log('appointment_cancel', 'appointment', $appt['appt_uid'], $appt['patient_id'], 'denied');
            return new WP_Error('unauthorized', 'Unauthorized to cancel this appointment.');
        }

        // Check if already cancelled or completed
        if ($appt['status'] === 'Cancelled') {
            return new WP_Error('already_cancelled', 'This appointment has already been cancelled.');
        }
        if ($appt['status'] === 'Completed') {
            return new WP_Error('already_completed', 'Completed consultations cannot be cancelled.');
        }

        $now = current_time('mysql');
        $clean_reason = sanitize_text_field($reason ?: 'Cancelled by ' . $cancelled_by);
        $cancel_tag = " [Cancelled by " . ucfirst($cancelled_by) . " on " . current_time('M j, Y g:i A') . " - Reason: {$clean_reason}]";
        $updated_notes = trim(($appt['notes'] ?? '') . $cancel_tag);

        $updated = $wpdb->update(
            $table,
            [
                'status'     => 'Cancelled',
                'notes'      => $updated_notes,
                'updated_at' => $now
            ],
            ['appt_uid' => $appt['appt_uid']]
        );

        if ($updated === false) {
            return new WP_Error('db_error', 'Failed to update appointment status in database.');
        }

        self::log_history(self::get_appointment($appt['appt_uid']), 'cancelled', [
            'old_status' => $appt['status'],
            'new_status' => 'Cancelled',
            'notes' => $clean_reason
        ]);

        // Audit Logging
        Dior_Audit_Service::log('appointment_cancel', 'appointment', $appt['appt_uid'], $appt['patient_id'], 'success', [
            'reason' => $clean_reason,
            'by'     => $cancelled_by
        ]);

        // Dual-write legacy meta
        self::sync_legacy_usermeta($appt['patient_id']);

        // Multi-Channel Notifications (Dashboard In-App + Luxury Email with Anti-Spam & Localhost fallback)
        if (class_exists('Dior_Notification_Service')) {
            Dior_Notification_Service::send_appointment_cancelled(
                $appt['appt_uid'],
                $clean_reason,
                $cancelled_by
            );
        }

        return true;
    }

    /**
     * Send Appointment Reminder to both Patient and Doctor
     */
    public static function send_reminder($appt_uid, $sender = 'doctor')
    {
        $appt = self::get_appointment($appt_uid);
        if (!$appt) {
            return new WP_Error('not_found', 'Appointment not found.');
        }

        $current_user_id = Dior_Auth_Service::get_current_user_id();
        if ($sender === 'doctor' && !self::doctor_owns_appointment($appt, $current_user_id)) {
            return new WP_Error('unauthorized', 'This appointment is not assigned to your doctor account.');
        }
        if ($sender === 'patient' && (int) $appt['patient_id'] !== $current_user_id) {
            return new WP_Error('unauthorized', 'This appointment does not belong to your patient account.');
        }

        if (!class_exists('Dior_Notification_Service')) {
            return new WP_Error('service_unavailable', 'Notification service unavailable.');
        }

        $sent = Dior_Notification_Service::send_appointment_reminder($appt['appt_uid'], $sender);
        return $sent ? true : new WP_Error('reminder_failed', 'Failed to dispatch appointment reminder.');
    }

    /**
     * Transition appointment status with state machine validation
     */
    public static function update_status($appt_uid, $new_status, $reason = '')
    {
        global $wpdb;
        $table = $wpdb->prefix . 'dior_appointments';

        $appt = self::get_appointment($appt_uid);
        if (!$appt) {
            return new WP_Error('not_found', 'Appointment not found.');
        }

        if ($new_status === 'Cancelled') {
            $current_user_id = Dior_Auth_Service::get_current_user_id();
            $actor = Dior_Auth_Service::is_doctor($current_user_id) ? 'doctor' : 'patient';
            return self::cancel_appointment($appt['appt_uid'], $reason, $actor);
        }

        $current_user_id = Dior_Auth_Service::get_current_user_id();
        $is_doc = self::doctor_owns_appointment($appt, $current_user_id);
        $is_pat = (int)$appt['patient_id'] === $current_user_id;

        if (!$is_doc && !$is_pat && !Dior_Auth_Service::is_admin($current_user_id)) {
            Dior_Audit_Service::log('appointment_status_change', 'appointment', $appt['appt_uid'], $appt['patient_id'], 'denied');
            return new WP_Error('unauthorized', 'Unauthorized to modify this appointment.');
        }

        $curr_status = !empty($appt['status']) ? $appt['status'] : 'Pending'; // Recover legacy blank ENUM values as Pending.
        $allowed_next = self::$valid_transitions[$curr_status] ?? [];

        if (!in_array($new_status, $allowed_next, true) && !Dior_Auth_Service::is_admin($current_user_id)) {
            return new WP_Error('invalid_transition', "Cannot transition appointment from '{$curr_status}' to '{$new_status}'.");
        }

        $now = current_time('mysql');
        $updated = $wpdb->update(
            $table,
            ['status' => $new_status, 'updated_at' => $now],
            ['appt_uid' => $appt['appt_uid']]
        );

        if ($updated !== false) {
            Dior_Audit_Service::log('appointment_status_change', 'appointment', $appt['appt_uid'], $appt['patient_id'], 'success', [
                'from_status' => $curr_status,
                'to_status'   => $new_status
            ]);

            self::sync_legacy_usermeta($appt['patient_id']);

            // Multi-channel notification for relevant status change
            if (class_exists('Dior_Notification_Service')) {
                Dior_Notification_Service::send_status_change_notification(
                    $appt['appt_uid'],
                    $curr_status,
                    $new_status,
                    $reason,
                    $is_doc ? 'doctor' : ($is_pat ? 'patient' : 'system')
                );
            }

            return true;
        }

        return false;
    }

    /**
     * Create and persist a real meeting URL for legacy video appointments that
     * still contain the generic Zoom landing page instead of a meeting link.
     */
    private static function ensure_video_meeting_link(array &$appointment)
    {
        $visit_type = strtolower((string) ($appointment['visit_type'] ?? ''));
        if (strpos($visit_type, 'video') === false && strpos($visit_type, 'telehealth') === false) {
            return;
        }

        $current_url = trim((string) ($appointment['join_url'] ?? ''));
        if ($current_url !== '' && stripos($current_url, 'zoom.us/join') === false) {
            return;
        }

        if (!class_exists('Dior_Zoom_Meetings')) {
            return;
        }

        $doctor_name = '';
        $doctor_id = (int) ($appointment['doctor_id'] ?? 0);
        if ($doctor_id) {
            $doctor = get_userdata($doctor_id);
            if ($doctor) {
                $doctor_name = $doctor->display_name;
            } else {
                $doctor_post = get_post($doctor_id);
                if ($doctor_post && $doctor_post->post_type === 'wpddb_doctor') {
                    $doctor_name = $doctor_post->post_title;
                }
            }
        }

        $meeting_url = Dior_Zoom_Meetings::create_meeting_link(
            (string) ($appointment['appt_date'] ?? ''),
            (string) ($appointment['appt_time'] ?? ''),
            $doctor_name
        );

        if (!$meeting_url || !wp_http_validate_url($meeting_url)) {
            return;
        }

        global $wpdb;
        $table = $wpdb->prefix . 'dior_appointments';
        $updated = $wpdb->update(
            $table,
            ['join_url' => esc_url_raw($meeting_url), 'updated_at' => current_time('mysql')],
            ['appt_uid' => (string) ($appointment['appt_uid'] ?? '')],
            ['%s', '%s'],
            ['%s']
        );

        if ($updated !== false) {
            $appointment['join_url'] = esc_url_raw($meeting_url);
        }
    }

    /**
     * Get appointments for a patient (Normalized for consistent portal access)
     */
    public static function get_patient_appointments($patient_id)
    {
        global $wpdb;
        $table = $wpdb->prefix . 'dior_appointments';
        $patient_id = (int)$patient_id;

        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE patient_id = %d AND is_deleted = 0 ORDER BY appt_date DESC, id DESC",
            $patient_id
        ), ARRAY_A);

        if (!$results) {
            return [];
        }

        foreach ($results as &$r) {
            self::ensure_video_meeting_link($r);
            $r['video_call_enabled'] = self::is_video_call_enabled($r['appt_uid'] ?? '');
            // Never expose the Zoom URL to patient-facing data until the doctor enables the call.
            if (!$r['video_call_enabled']) {
                $r['join_url'] = '';
            }
            $r['id'] = $r['appt_uid'];
            $r['date'] = $r['appt_date'];
            $r['time'] = $r['appt_time'];
            $r['condition'] = $r['condition_name'];
            $r['type'] = $r['visit_type'];

            $doc_id = (int)$r['doctor_id'];
            $doc_user_id = 0;
            $doc_name = '';
            $doc_spec = '';
            if ($doc_id) {
                $candidate = get_userdata($doc_id);
                $merged_doctor_id = $candidate ? (int) get_user_meta($candidate->ID, '_dior_merged_into_doctor_id', true) : 0;
                if ($candidate && $merged_doctor_id) {
                    $doc_user_id = $merged_doctor_id;
                    $doc_name = trim($candidate->first_name . ' ' . $candidate->last_name) ?: $candidate->display_name;
                    $doc_spec = get_user_meta($candidate->ID, 'doctor_specialty', true);
                } elseif ($candidate && (in_array('doctor', (array)$candidate->roles, true) || in_array('administrator', (array)$candidate->roles, true))) {
                    $doc_user_id = class_exists('Dior_Doctor_Resolver')
                        ? (int) Dior_Doctor_Resolver::resolve_doctor_user_id($candidate->ID)
                        : (int) $candidate->ID;
                    $doc_name = trim($candidate->first_name . ' ' . $candidate->last_name) ?: $candidate->display_name;
                    $doc_spec = get_user_meta($candidate->ID, 'doctor_specialty', true);
                } elseif (class_exists('Dior_Doctor_Resolver')) {
                    $doctor_post = get_post($doc_id);
                    if ($doctor_post && $doctor_post->post_type === 'wpddb_doctor') {
                        $doc_user_id = (int)Dior_Doctor_Resolver::resolve_doctor_user_id($doc_id);
                        $doc_name = $doctor_post->post_title;
                        $doc_spec = get_post_meta($doc_id, 'wpddb_doctor_speciality', true);
                    }
                }
            }
            $doc_user = $doc_user_id ? get_userdata($doc_user_id) : null;
            if ($doc_name === '') {
                $doc_name = $doc_user ? (trim($doc_user->first_name . ' ' . $doc_user->last_name) ?: $doc_user->display_name) : 'Attending Physician';
            }
            $doc_name = preg_replace('/^(?:dr\.?\s*)+/i', '', trim($doc_name));
            if ($doc_name !== '' && $doc_name !== 'Attending Physician') $doc_name = 'Dr. ' . $doc_name;
            $r['doctor_user_id'] = $doc_user_id;
            $r['provider'] = $doc_name;
            $r['doctor_name'] = $doc_name;
            $r['provider_spec'] = $doc_spec ?: ($doc_user ? (get_user_meta($doc_user->ID, 'doctor_specialty', true) ?: 'Telehealth Physician') : 'Telehealth Physician');

            // Resolve doctor avatar (prioritizing doctor dashboard profile)
            $doc_avatar = '';
            if ($doc_user_id) {
                $doc_avatar = get_user_meta($doc_user_id, 'dior_profile_image', true)
                    ?: get_user_meta($doc_user_id, 'doctor_avatar', true)
                    ?: get_user_meta($doc_user_id, 'profile_picture', true)
                    ?: get_user_meta($doc_user_id, 'profile_image', true)
                    ?: get_user_meta($doc_user_id, 'avatar_url', true);
            }
            if (empty($doc_avatar) && $doc_id) {
                $doc_avatar = get_post_meta($doc_id, '_wpddb_doctor_avatar', true)
                    ?: get_post_meta($doc_id, 'wpddb_doctor_avatar', true)
                    ?: get_the_post_thumbnail_url($doc_id, 'full');
                if (empty($doc_avatar)) {
                    $linked_uid = get_post_meta($doc_id, '_wpddb_doctor_user_id', true);
                    if ($linked_uid) {
                        $doc_avatar = get_user_meta((int)$linked_uid, 'dior_profile_image', true)
                            ?: get_user_meta((int)$linked_uid, 'doctor_avatar', true)
                            ?: get_user_meta((int)$linked_uid, 'profile_picture', true);
                    }
                }
            }
            if (empty($doc_avatar)) {
                $doc_users = get_users(['role' => 'doctor', 'number' => 1]);
                if (!empty($doc_users)) {
                    $doc_avatar = get_user_meta($doc_users[0]->ID, 'dior_profile_image', true)
                        ?: get_user_meta($doc_users[0]->ID, 'doctor_avatar', true)
                        ?: get_user_meta($doc_users[0]->ID, 'profile_picture', true);
                }
            }
            if (empty($doc_avatar)) {
                $doc_avatar = home_url('/wp-content/uploads/2026/10/diormedical-experts-6.webp');
            }
            $r['avatar'] = $doc_avatar;

            $status = $r['status'] ?? 'Success';
            $r['can_reschedule'] = in_array($status, ['Success', 'In-Queue', 'Confirmed', 'Scheduled', 'Pending'], true);
            $r['can_cancel'] = in_array($status, ['Success', 'In-Queue', 'Confirmed', 'Scheduled', 'Pending'], true);
            $r['can_join'] = in_array($status, ['Success', 'In Progress', 'In-Queue'], true);
        }

        return $results;
    }

    /**
     * Get all appointments for doctor dashboard (Optimized indexed SQL query)
     */
    public static function get_doctor_appointments($doctor_id = 0, $status = null, $date = null)
    {
        global $wpdb;
        $table = $wpdb->prefix . 'dior_appointments';

        $where = ['a.is_deleted = 0'];
        $params = [];

        $is_admin = Dior_Auth_Service::is_admin($doctor_id);
        $default_doc_id = class_exists('Dior_Doctor_Resolver') ? Dior_Doctor_Resolver::get_default_doctor_id() : 0;

        // Strict Doctor Filtering: Each doctor only sees their own appointments
        if (!$is_admin && $doctor_id) {
            $linked_post_ids = $wpdb->get_col($wpdb->prepare(
                "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wpddb_doctor_user_id' AND meta_value = %s",
                (string)$doctor_id
            ));
            
            $managed_ids = class_exists('Dior_Doctor_Resolver')
                ? Dior_Doctor_Resolver::get_accessible_doctor_ids((int) $doctor_id)
                : [(int) $doctor_id];
            $allowed_ids = array_unique(array_filter(array_merge($managed_ids, array_map('intval', (array)$linked_post_ids))));
            
            // If primary clinic default doctor, allow general/unassigned appointments
            if ($doctor_id == $default_doc_id) {
                $allowed_ids[] = 0;
                $allowed_ids[] = 1;
                $allowed_ids = array_unique($allowed_ids);
            }

            $in_placeholders = implode(',', array_fill(0, count($allowed_ids), '%d'));
            $where[] = "a.doctor_id IN ($in_placeholders)";
            foreach ($allowed_ids as $aid) {
                $params[] = $aid;
            }
        }

        if (!empty($status)) {
            $where[] = 'a.status = %s';
            $params[] = $status;
        }

        if (!empty($date)) {
            $where[] = 'a.appt_date = %s';
            $params[] = $date;
        }

        $where_sql = implode(' AND ', $where);
        $sql = "SELECT a.*, 
                       u.display_name as patient_display_name, 
                       u.user_email as patient_email
                FROM $table a
                LEFT JOIN {$wpdb->users} u ON a.patient_id = u.ID
                WHERE $where_sql
                ORDER BY a.appt_date DESC, a.id DESC";

        $results = !empty($params) ? $wpdb->get_results($wpdb->prepare($sql, $params), ARRAY_A) : $wpdb->get_results($sql, ARRAY_A);

        if (!$results) return [];

        // Attach resolved metadata
        foreach ($results as &$r) {
            self::ensure_video_meeting_link($r);
            $pid = (int)$r['patient_id'];
            $fn = get_user_meta($pid, 'first_name', true);
            $ln = get_user_meta($pid, 'last_name', true);
            $fullName = trim($fn . ' ' . $ln);
            $r['user_id'] = $pid;
            $r['patient_user_id'] = $pid;
            $r['patient_name'] = $fullName ?: ($r['patient_display_name'] ?: 'Patient');
            $r['patient_id_meta'] = get_user_meta($pid, 'patient_id', true) ?: ('DM-' . (10000 + $pid));
            $r['phone'] = get_user_meta($pid, 'phone', true) ?: '—';
            $r['id'] = $r['appt_uid'];
            $r['date'] = $r['appt_date'];
            $r['time'] = $r['appt_time'];
            $r['condition'] = $r['condition_name'];
            $r['type'] = $r['visit_type'];
        }

        return $results;
    }

    /**
     * Dual-write / sync to legacy user meta for backwards compatibility
     */
    public static function sync_legacy_usermeta($patient_id)
    {
        $apts = self::get_patient_appointments($patient_id);
        $legacy = [];
        foreach ($apts as $a) {
            $legacy[] = [
                'id'             => $a['appt_uid'],
                'date'           => $a['appt_date'],
                'time'           => $a['appt_time'],
                'condition'      => $a['condition_name'],
                'provider'       => 'Dr. Evelyn Vance, MD',
                'provider_spec'  => 'Board Certified Urgent Care Physician',
                'type'           => $a['visit_type'],
                'status'         => $a['status'],
                'join_url'       => $a['join_url'],
                'payment_status' => $a['payment_status'],
                'notes'          => $a['notes'],
                'can_join'       => in_array($a['status'], ['Success', 'In Progress'])
            ];
        }
        update_user_meta($patient_id, 'dior_appointments', $legacy);
    }
}
