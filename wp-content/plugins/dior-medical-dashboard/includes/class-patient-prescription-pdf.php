<?php
/**
 * Patient prescription PDF module.
 * Generates a single A4 PDF using mPDF and patient-scoped prescription data.
 */
if (!class_exists('Dior_Patient_Prescription_PDF', false)) {
    final class Dior_Patient_Prescription_PDF {
        public static function boot() {
            add_action('wp_ajax_dior_download_patient_prescription_mpdf', [__CLASS__, 'download']);
        }

        public static function download() {
            if (!is_user_logged_in()) wp_die('Authentication required.', 'Unauthorized', ['response'=>401]);
            check_ajax_referer('dior_portal_nonce', 'nonce');
            $patient_id = get_current_user_id();
            $rx_id = isset($_POST['rx_id']) ? sanitize_text_field(wp_unslash($_POST['rx_id'])) : '';
            if ($rx_id === '') wp_die('Prescription reference is required.', 'Invalid request', ['response'=>400]);
            if (!class_exists('Dior_Patient_Portal_Data') || !method_exists('Dior_Patient_Portal_Data', 'get_patient_prescriptions')) {
                wp_die('Prescription service unavailable.', 'PDF error', ['response'=>500]);
            }

            // Query only the logged-in patient's prescriptions.
            $records = Dior_Patient_Portal_Data::get_patient_prescriptions($patient_id);
            $rx = null;
            foreach ((array)$records as $record) {
                if (!is_array($record)) continue;
                $candidate = (string)($record['prescription_uid'] ?? $record['id'] ?? $record['order_id'] ?? '');
                if ($candidate !== '' && hash_equals($candidate, $rx_id)) { $rx = $record; break; }
            }
            if (!$rx) wp_die('Prescription not found in your patient account.', 'Not found', ['response'=>404]);

            require_once DIOR_PORTAL_PATH . 'vendor/autoload.php';
            if (!class_exists('\\Mpdf\\Mpdf')) wp_die('mPDF service unavailable.', 'PDF error', ['response'=>500]);

            $user = get_userdata($patient_id);
            $data = [
                'rx_no' => sanitize_text_field($rx['prescription_uid'] ?? $rx['id'] ?? $rx_id),
                'title' => sanitize_text_field($rx['title'] ?? 'General Medical Prescription'),
                'patient' => $user ? $user->display_name : 'Patient',
                'doctor' => sanitize_text_field($rx['prescribed_by'] ?? '—'),
                'diagnosis' => sanitize_text_field($rx['condition'] ?? $rx['diagnosis'] ?? '—'),
                'status' => sanitize_text_field($rx['status'] ?? 'Active'),
                'date' => !empty($rx['date_prescribed'] ?? $rx['date'] ?? '') && strtotime((string)($rx['date_prescribed'] ?? $rx['date'])) ? wp_date('M j, Y', strtotime((string)($rx['date_prescribed'] ?? $rx['date']))) : sanitize_text_field($rx['date_prescribed'] ?? $rx['date'] ?? '—'),
                'instructions' => (string)($rx['instructions'] ?? $rx['notes'] ?? ''),
            ];
            $items = isset($rx['items']) && is_array($rx['items']) ? $rx['items'] : [];
            if (!$items) {
                $names = preg_split('/;\\s*|\\r?\\n/', (string)($rx['name'] ?? $rx['medication'] ?? ''));
                $dosages = explode('|', (string)($rx['dosage'] ?? ''));
                $freqs = explode('|', (string)($rx['frequency'] ?? ''));
                $durations = explode('|', (string)($rx['duration'] ?? ''));
                foreach ((array)$names as $i=>$name) if (trim($name)!=='') $items[] = ['medication'=>trim($name),'dosage'=>$dosages[$i]??'','frequency'=>$freqs[$i]??'','duration'=>$durations[$i]??''];
            }
            $data['items'] = $items;
            $data['logo'] = wp_upload_dir()['basedir'].'/2026/08/logo.png';
            $data['printed'] = wp_date('M j, Y');

            ob_start();
            require DIOR_PORTAL_PATH . 'templates/pdf/patient-prescription.php';
            $html = ob_get_clean();

            try {
                $tmp = WP_CONTENT_DIR . '/uploads/dior-mpdf-tmp';
                if (!is_dir($tmp) && !wp_mkdir_p($tmp)) throw new RuntimeException('Cannot create mPDF temp directory');
                $pdf = $mpdf_class = '\Mpdf\Mpdf'; $pdf = new $mpdf_class([
                    'tempDir'=>$tmp, 'format'=>'A4', 'mode'=>'utf-8', 'default_font'=>'dejavusans',
                    'margin_left'=>11, 'margin_right'=>11, 'margin_top'=>12, 'margin_bottom'=>14,
                    'shrink_tables_to_fit'=>1
                ]);
                $pdf->SetTitle('Dior Prescription '.$data['rx_no']);
                $pdf->SetAuthor('Dior Medical Patient Portal');
                $pdf->WriteHTML($html);
                $output = $pdf->Output('Dior-Prescription-'.sanitize_file_name($data['rx_no']).'.pdf', 'S');
            } catch (Throwable $e) {
                error_log('Dior prescription PDF: '.$e->getMessage());
                wp_die('Prescription PDF generation failed. Please try again.', 'PDF error', ['response'=>500]);
            }
            if (!is_string($output) || strncmp($output, '%PDF-', 5) !== 0) wp_die('Invalid PDF output.', 'PDF error', ['response'=>500]);
            nocache_headers();
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="Dior-Prescription-'.sanitize_file_name($data['rx_no']).'.pdf"');
            header('Content-Length: '.strlen($output));
            echo $output;
            exit;
        }
    }
    Dior_Patient_Prescription_PDF::boot();
}