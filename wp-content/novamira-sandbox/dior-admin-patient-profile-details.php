<?php
/**
 * Editable Dior Medical patient profile details on the WordPress user-edit screen.
 * Uses existing WordPress user fields and user meta; no duplicate storage.
 */
if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('Dior_Admin_Patient_Profile_Details')) {
    final class Dior_Admin_Patient_Profile_Details {
        private static $meta_fields = [
            'phone' => 'Phone Number',
            'dob' => 'Date of Birth',
            'gender' => 'Gender',
            'height' => 'Height',
            'weight' => 'Weight',
            'blood_group' => 'Blood Group',
            'address' => 'Mailing Address',
            'city' => 'City',
            'state' => 'State',
            'zip' => 'ZIP / Postal Code',
            'country' => 'Country',
            'emergency_name' => 'Contact Name',
            'emergency_phone' => 'Contact Phone',
            'preferred_pharmacy_name' => 'Pharmacy Name',
            'preferred_pharmacy_phone' => 'Pharmacy Phone',
            'preferred_pharmacy_address' => 'Pharmacy Address',
        ];

        public static function init() {
            add_action('show_user_profile', [__CLASS__, 'render']);
            add_action('edit_user_profile', [__CLASS__, 'render']);
            add_action('personal_options_update', [__CLASS__, 'save']);
            add_action('edit_user_profile_update', [__CLASS__, 'save']);
        }

        private static function is_patient($user) {
            if (!($user instanceof WP_User)) {
                return false;
            }
            $roles = (array) $user->roles;
            $patient_id = get_user_meta($user->ID, 'patient_id', true);
            return in_array('patient', $roles, true)
                || (in_array('subscriber', $roles, true) && !empty($patient_id));
        }

        public static function render($user) {
            if (!current_user_can('manage_options') || !self::is_patient($user)) {
                return;
            }

            wp_nonce_field('dior_admin_patient_profile_' . $user->ID, 'dior_admin_patient_profile_nonce');

            $sections = [
                'Personal Details' => [
                    'first_name' => ['label' => 'First Name', 'type' => 'text', 'core' => true],
                    'last_name' => ['label' => 'Last Name', 'type' => 'text', 'core' => true],
                    'user_email' => ['label' => 'Email Address', 'type' => 'email', 'core' => true],
                    'phone' => ['label' => 'Phone Number', 'type' => 'tel'],
                    'dob' => ['label' => 'Date of Birth', 'type' => 'date'],
                    'gender' => ['label' => 'Gender', 'type' => 'text'],
                    'height' => ['label' => 'Height', 'type' => 'text'],
                    'weight' => ['label' => 'Weight', 'type' => 'text'],
                    'blood_group' => ['label' => 'Blood Group', 'type' => 'text'],
                    'address' => ['label' => 'Mailing Address', 'type' => 'text', 'fallback' => 'billing_address_1'],
                    'city' => ['label' => 'City', 'type' => 'text'],
                    'state' => ['label' => 'State', 'type' => 'text'],
                    'zip' => ['label' => 'ZIP / Postal Code', 'type' => 'text', 'fallback' => 'zip_code'],
                    'country' => ['label' => 'Country', 'type' => 'text'],
                ],
                'Emergency Contact' => [
                    'emergency_name' => ['label' => 'Contact Name', 'type' => 'text'],
                    'emergency_phone' => ['label' => 'Contact Phone', 'type' => 'tel'],
                ],
                'Preferred Pharmacy' => [
                    'preferred_pharmacy_name' => ['label' => 'Pharmacy Name', 'type' => 'text'],
                    'preferred_pharmacy_phone' => ['label' => 'Pharmacy Phone', 'type' => 'tel'],
                    'preferred_pharmacy_address' => ['label' => 'Pharmacy Address', 'type' => 'text'],
                ],
            ];

            echo '<h2>Dior Medical — Patient Details</h2>';
            echo '<p>Edit the patient information below and click <strong>Update User</strong> to save changes.</p>';
            echo '<table class="form-table" role="presentation">';

            foreach ($sections as $section => $fields) {
                echo '<tr><th colspan="2"><h3 style="margin:18px 0 4px;">' . esc_html($section) . '</h3></th></tr>';
                foreach ($fields as $key => $config) {
                    if (!empty($config['core'])) {
                        $value = ($key === 'user_email') ? $user->user_email : get_user_meta($user->ID, $key, true);
                    } else {
                        $value = get_user_meta($user->ID, $key, true);
                        if (($value === '' || $value === null) && !empty($config['fallback'])) {
                            $value = get_user_meta($user->ID, $config['fallback'], true);
                        }
                    }
                    if (is_array($value) || is_object($value)) {
                        $value = '';
                    }
                    echo '<tr><th scope="row"><label for="dior_patient_' . esc_attr($key) . '">' . esc_html($config['label']) . '</label></th>';
                    echo '<td><input class="regular-text" type="' . esc_attr($config['type']) . '" id="dior_patient_' . esc_attr($key) . '" name="dior_patient_profile[' . esc_attr($key) . ']" value="' . esc_attr((string) $value) . '" /></td></tr>';
                }
            }
            echo '</table>';
        }

        public static function save($user_id) {
            if (!current_user_can('manage_options') || !current_user_can('edit_user', $user_id)) {
                return;
            }
            if (empty($_POST['dior_admin_patient_profile_nonce'])
                || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['dior_admin_patient_profile_nonce'])), 'dior_admin_patient_profile_' . $user_id)) {
                return;
            }

            $user = get_userdata($user_id);
            if (!self::is_patient($user) || empty($_POST['dior_patient_profile']) || !is_array($_POST['dior_patient_profile'])) {
                return;
            }

            $submitted = wp_unslash($_POST['dior_patient_profile']);
            $first_name = sanitize_text_field($submitted['first_name'] ?? '');
            $last_name = sanitize_text_field($submitted['last_name'] ?? '');
            $email = sanitize_email($submitted['user_email'] ?? '');

            if ($email && is_email($email)) {
                $existing_id = email_exists($email);
                if (!$existing_id || (int) $existing_id === (int) $user_id) {
                    wp_update_user([
                        'ID' => $user_id,
                        'first_name' => $first_name,
                        'last_name' => $last_name,
                        'user_email' => $email,
                    ]);
                } else {
                    add_action('user_profile_update_errors', static function ($errors) {
                        $errors->add('dior_patient_email_exists', 'This email address is already assigned to another user.');
                    });
                }
            } else {
                wp_update_user([
                    'ID' => $user_id,
                    'first_name' => $first_name,
                    'last_name' => $last_name,
                ]);
            }

            foreach (self::$meta_fields as $meta_key => $label) {
                if (!array_key_exists($meta_key, $submitted)) {
                    continue;
                }
                $value = sanitize_text_field((string) $submitted[$meta_key]);
                update_user_meta($user_id, $meta_key, $value);
            }
        }
    }

    Dior_Admin_Patient_Profile_Details::init();
}
