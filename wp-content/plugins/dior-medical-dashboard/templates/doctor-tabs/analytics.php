<?php
if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;
$doctor_id = get_current_user_id();
$is_admin = current_user_can('administrator') || current_user_can('manage_options');
$table_appts = $wpdb->prefix . 'dior_appointments';
$table_patients = $wpdb->prefix . 'dior_patients';

$cr_rows = [];
if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table_appts)) === $table_appts) {
    if ($is_admin) {
        $cr_rows = $wpdb->get_results(
            "SELECT a.*, p.first_name, p.last_name, p.avatar_url, u.display_name AS user_display_name, doc.display_name AS doctor_name
             FROM $table_appts a
             LEFT JOIN $table_patients p ON (p.user_id = a.patient_id OR p.id = a.patient_id)
             LEFT JOIN {$wpdb->users} u ON u.ID = a.patient_id
             LEFT JOIN {$wpdb->users} doc ON doc.ID = a.doctor_id
             WHERE a.is_deleted = 0
               AND NOT EXISTS (SELECT 1 FROM {$wpdb->usermeta} demo_patient WHERE demo_patient.user_id = a.patient_id AND demo_patient.meta_key = 'dior_demo_record' AND demo_patient.meta_value = '1')
               AND NOT EXISTS (SELECT 1 FROM {$wpdb->usermeta} demo_doctor WHERE demo_doctor.user_id = a.doctor_id AND demo_doctor.meta_key = 'dior_demo_record' AND demo_doctor.meta_value = '1')
             ORDER BY a.appt_date DESC, a.created_at DESC
             LIMIT 250",
            ARRAY_A
        );
    } else {
        $allowed_ids = class_exists('Dior_Doctor_Resolver')
            ? Dior_Doctor_Resolver::get_accessible_doctor_ids($doctor_id)
            : [$doctor_id];
        $allowed_ids = array_values(array_unique(array_filter(array_map('intval', (array) $allowed_ids))));
        if (empty($allowed_ids)) {
            $allowed_ids = [(int) $doctor_id];
        }
        $placeholders = implode(',', array_fill(0, count($allowed_ids), '%d'));
        $cr_rows = $wpdb->get_results($wpdb->prepare(
            "SELECT a.*, p.first_name, p.last_name, p.avatar_url, u.display_name AS user_display_name, doc.display_name AS doctor_name
             FROM $table_appts a
             LEFT JOIN $table_patients p ON (p.user_id = a.patient_id OR p.id = a.patient_id)
             LEFT JOIN {$wpdb->users} u ON u.ID = a.patient_id
             LEFT JOIN {$wpdb->users} doc ON doc.ID = a.doctor_id
             WHERE a.is_deleted = 0 AND a.doctor_id IN ($placeholders)
               AND NOT EXISTS (SELECT 1 FROM {$wpdb->usermeta} demo_patient WHERE demo_patient.user_id = a.patient_id AND demo_patient.meta_key = 'dior_demo_record' AND demo_patient.meta_value = '1')
               AND NOT EXISTS (SELECT 1 FROM {$wpdb->usermeta} demo_doctor WHERE demo_doctor.user_id = a.doctor_id AND demo_doctor.meta_key = 'dior_demo_record' AND demo_doctor.meta_value = '1')
             ORDER BY a.appt_date DESC, a.created_at DESC
             LIMIT 250",
            ...$allowed_ids
        ), ARRAY_A);
    }
}

$total_consultations = count($cr_rows);
$outpatient_visits = 0;
$inpatient_admissions = 0;
$completed_count = 0;
$monthly_opd = array_fill(0, 12, 0);
$monthly_ipd = array_fill(0, 12, 0);
$condition_counts = [];
$current_year = (int) current_time('Y');

foreach ($cr_rows as $r) {
    $vtype = strtolower((string) ($r['visit_type'] ?? $r['type'] ?? ''));
    $status = strtolower((string) ($r['status'] ?? ''));
    $is_ipd = (strpos($vtype, 'inpatient') !== false || strpos($vtype, 'ipd') !== false);

    if ($is_ipd) {
        $inpatient_admissions++;
    } else {
        $outpatient_visits++;
    }
    if ($status === 'completed') {
        $completed_count++;
    }

    $dt = $r['appt_date'] ?? ($r['created_at'] ?? '');
    $ts = $dt ? strtotime($dt) : false;
    if ($ts && (int) date('Y', $ts) === $current_year) {
        $m_idx = (int) date('n', $ts) - 1;
        if ($is_ipd) {
            $monthly_ipd[$m_idx]++;
        } else {
            $monthly_opd[$m_idx]++;
        }
    }

    $cond = trim((string) ($r['condition_name'] ?? $r['condition'] ?? $r['visit_type'] ?? 'General Consultation'));
    if ($cond === '') {
        $cond = 'General Consultation';
    }
    $condition_counts[$cond] = ($condition_counts[$cond] ?? 0) + 1;
}

arsort($condition_counts);
$condition_counts = array_slice($condition_counts, 0, 5, true);
$disease_labels = array_keys($condition_counts);
$disease_series = array_values($condition_counts);

$opd_pct = $total_consultations > 0 ? (int) round(($outpatient_visits / $total_consultations) * 100) : 0;
$ipd_pct = $total_consultations > 0 ? (int) round(($inpatient_admissions / $total_consultations) * 100) : 0;
$recovery_rate = $total_consultations > 0 ? round(($completed_count / $total_consultations) * 100, 1) . '%' : '0%';
$recent_reports = array_slice($cr_rows, 0, 20);
$trend_records = [];
foreach ($cr_rows as $trend_row) {
    $trend_date = $trend_row['appt_date'] ?? ($trend_row['created_at'] ?? '');
    if (!$trend_date || !strtotime($trend_date)) continue;
    $trend_type = strtolower((string) ($trend_row['visit_type'] ?? $trend_row['type'] ?? ''));
    $trend_records[] = [
        'date' => substr((string) $trend_date, 0, 10),
        'type' => (strpos($trend_type, 'inpatient') !== false || strpos($trend_type, 'ipd') !== false) ? 'ipd' : 'opd'
    ];
}
?>
<style id="dior-recent-appointments-border-cleanup">
    /* Remove internal grid lines while keeping a clean outer table frame. */
    #tab-doc-analytics #dior-clinical-reports-table {
        border: 1px solid #e5ebf2 !important;
        border-collapse: separate !important;
        border-spacing: 0 !important;
    }

    #tab-doc-analytics #dior-clinical-reports-table thead th,
    #tab-doc-analytics #dior-clinical-reports-table tbody td {
        border-left: 0 !important;
        border-right: 0 !important;
    }

    #tab-doc-analytics #dior-clinical-reports-table thead th {
        border-top: 0 !important;
        border-bottom: 1px solid #e5ebf2 !important;
    }

    #tab-doc-analytics #dior-clinical-reports-table tbody td {
        border-top: 0 !important;
        border-bottom: 1px solid #edf1f6 !important;
    }

    #tab-doc-analytics #dior-clinical-reports-table tbody tr:last-child td {
        border-bottom: 0 !important;
    }

    /* Analytics-only sizing for a 1280px CSS viewport. */
    @media (min-width: 1279px) and (max-width: 1281px) {
        #tab-doc-analytics { max-width: 100%; min-width: 0; overflow-x: clip; }
        #tab-doc-analytics > .mb-4.d-flex { margin-bottom: 12px !important; gap: 8px !important; }
        #tab-doc-analytics > .mb-4.d-flex h4 { font-size: 20px !important; line-height: 1.25 !important; }
        #tab-doc-analytics .va-breadcrumb-list { font-size: 11px !important; }
        #tab-doc-analytics > .mb-4.d-flex + .row.g-3.g-xl-4.mb-4 { --bs-gutter-x: 12px; --bs-gutter-y: 12px; margin-bottom: 14px !important; }
        #tab-doc-analytics > .mb-4.d-flex + .row.g-3.g-xl-4.mb-4 > [class*="col-"] { min-width: 0; }
        #tab-doc-analytics > .mb-4.d-flex + .row.g-3.g-xl-4.mb-4 > [class*="col-"] > .card {
            box-sizing: border-box !important; height: 176px !important; min-height: 176px !important;
            padding: 13px !important; border-radius: 12px !important; overflow: hidden;
        }
        #tab-doc-analytics > .mb-4.d-flex + .row.g-3.g-xl-4.mb-4 > [class*="col-"] > .card > .d-flex:first-child { align-items: flex-start !important; gap: 8px !important; min-width: 0; }
        #tab-doc-analytics > .mb-4.d-flex + .row.g-3.g-xl-4.mb-4 .rounded-3 {
            box-sizing: border-box !important; width: 44px !important; min-width: 44px !important; max-width: 44px !important;
            height: 44px !important; min-height: 44px !important; max-height: 44px !important;
            flex: 0 0 44px !important; align-self: flex-start !important; font-size: 17px !important;
        }
        #tab-doc-analytics > .mb-4.d-flex + .row.g-3.g-xl-4.mb-4 .text-uppercase { font-size: 10.5px !important; line-height: 1.3 !important; letter-spacing: .02em !important; }
        #tab-doc-analytics > .mb-4.d-flex + .row.g-3.g-xl-4.mb-4 h2 { font-size: 32px !important; line-height: 1.1 !important; margin-top: 3px !important; }
        #tab-doc-analytics > .mb-4.d-flex + .row.g-3.g-xl-4.mb-4 .badge,
        #tab-doc-analytics > .mb-4.d-flex + .row.g-3.g-xl-4.mb-4 .text-muted.small { font-size: 10px !important; line-height: 1.25 !important; }
        #tab-doc-analytics > .mb-4.d-flex + .row.g-3.g-xl-4.mb-4 .mt-3 { margin-top: 8px !important; }
        #tab-doc-analytics > .mb-4.d-flex + .row.g-3.g-xl-4.mb-4 + .row.g-3.g-xl-4.mb-4 { --bs-gutter-x: 12px; --bs-gutter-y: 12px; margin-bottom: 14px !important; }
        #tab-doc-analytics > .mb-4.d-flex + .row.g-3.g-xl-4.mb-4 + .row.g-3.g-xl-4.mb-4 > [class*="col-"] > .card {
            box-sizing: border-box !important; min-height: 285px !important; padding: 13px !important; border-radius: 12px !important; min-width: 0;
        }
        #tab-doc-analytics > .mb-4.d-flex + .row.g-3.g-xl-4.mb-4 + .row.g-3.g-xl-4.mb-4 h5 { font-size: 15px !important; line-height: 1.3 !important; }
        #tab-doc-analytics > .mb-4.d-flex + .row.g-3.g-xl-4.mb-4 + .row.g-3.g-xl-4.mb-4 .badge { font-size: 10px !important; padding: 4px 9px !important; }
        #tab-doc-analytics #dior-clinical-visit-trends-chart { min-height: 235px !important; height: 235px !important; }
        #tab-doc-analytics #dior-clinical-disease-distribution-chart { min-height: 225px !important; max-height: 225px !important; height: 225px !important; }
        #tab-doc-analytics > .mb-4.d-flex + .row.g-3.g-xl-4.mb-4 + .row.g-3.g-xl-4.mb-4 .d-flex.align-items-center.justify-content-center { min-height: 230px !important; height: 230px !important; }
        #tab-doc-analytics .apexcharts-canvas, #tab-doc-analytics .apexcharts-svg { max-width: 100% !important; }
        #tab-doc-analytics > .mb-4.d-flex + .row.g-3.g-xl-4.mb-4 + .row.g-3.g-xl-4.mb-4 + .card { padding: 13px !important; margin-bottom: 14px !important; min-width: 0; }
        #tab-doc-analytics #dior-clinical-search-input { font-size: 11px !important; }
        #tab-doc-analytics #dior-clinical-reports-table thead th { font-size: 10px !important; padding: 9px 10px !important; }
        #tab-doc-analytics #dior-clinical-reports-table tbody td { font-size: 11px !important; padding: 9px 10px !important; }
    }
</style>

<style id="dior-analytics-summary-card-compact">
    /* Tighter KPI cards: remove the large flex gap between values and footer labels. */
    #tab-doc-analytics .dior-analytics-summary-cards > [class*="col-"] > .card {
        min-height: 126px !important;
        height: auto !important;
        padding: 12px 15px !important;
        border-radius: 13px !important;
        justify-content: flex-start !important;
        gap: 8px !important;
    }
    #tab-doc-analytics .dior-analytics-summary-cards .d-flex.justify-content-between.align-items-start {
        margin-bottom: 0 !important;
    }
    #tab-doc-analytics .dior-analytics-summary-cards .text-uppercase {
        font-size: 10px !important;
        line-height: 1.3 !important;
        letter-spacing: .3px;
        margin-bottom: 2px !important;
    }
    #tab-doc-analytics .dior-analytics-summary-cards h2 {
        font-size: 32px !important;
        line-height: 1.05 !important;
        margin: 0 !important;
        font-weight: 700 !important;
    }
    #tab-doc-analytics .dior-analytics-summary-cards .rounded-3.d-flex.align-items-center.justify-content-center {
        width: 36px !important;
        height: 36px !important;
        font-size: 15px !important;
        flex: 0 0 36px;
    }
    #tab-doc-analytics .dior-analytics-summary-cards .mt-3.pt-1 {
        margin-top: 0 !important;
        padding-top: 0 !important;
        gap: 7px !important;
        flex-wrap: wrap;
    }
    #tab-doc-analytics .dior-analytics-summary-cards .badge,
    #tab-doc-analytics .dior-analytics-summary-cards .text-muted.small {
        font-size: 10px !important;
        line-height: 1.3 !important;
    }
    #tab-doc-analytics .dior-analytics-summary-cards .badge {
        padding: 3px 7px !important;
    }
    @media (max-width: 767.98px) {
        #tab-doc-analytics .dior-analytics-summary-cards > [class*="col-"] > .card {
            min-height: 116px !important;
            padding: 11px 12px !important;
        }
        #tab-doc-analytics .dior-analytics-summary-cards h2 { font-size: 29px !important; }
    }
</style>
<style id="dior-analytics-kpi-card-spacing">
    /* Keep the KPI footer labels anchored at the bottom and add 30px card height. */
    #tab-doc-analytics .dior-analytics-summary-cards > [class*="col-"] > .card {
        min-height: 145px !important;
        height: auto !important;
        display: flex !important;
        flex-direction: column !important;
        justify-content: space-between !important;
        box-sizing: border-box !important;
    }
    #tab-doc-analytics .dior-analytics-summary-cards > [class*="col-"] > .card > .d-flex.align-items-center.gap-2.mt-3 {
        margin-top: auto !important;
        padding-top: 10px !important;
        flex-shrink: 0 !important;
    }
    @media (min-width: 1279px) and (max-width: 1281px) {
        #tab-doc-analytics .dior-analytics-summary-cards > [class*="col-"] > .card {
            height: 206px !important;
            min-height: 206px !important;
        }
    }
    @media (max-width: 767.98px) {
        #tab-doc-analytics .dior-analytics-summary-cards > [class*="col-"] > .card {
            min-height: 145px !important;
            height: 100% !important;
        }
    }
</style>
<section class="dior-tab-panel" id="tab-doc-analytics" data-clinical-nonce="<?php echo esc_attr(wp_create_nonce(Dior_Doctor_Dynamic::NONCE)); ?>" style="display: none;">
    <!-- Breadcrumb Header -->
    <div class="mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h4 class="mb-0 text-dark fw-bold fs-4">Clinical Reports</h4>
        </div>
        <div>
            <ul class="va-breadcrumb-list">
                <li><a href="#"><i class="fas fa-house" style="font-size:14px;color:#1A528E;"></i></a></li>
                <li><span style="color:#94A3B8;">/</span></li>
                <li><a href="javascript:void(0)">Reports &amp; Analytics</a></li>
                <li><span style="color:#94A3B8;">/</span></li>
                <li class="active"><span>Clinical Reports</span></li>
            </ul>
        </div>
    </div>

    <!-- 4 Quick Stat KPI Cards -->
    <div class="row g-3 g-xl-4 mb-4 dior-analytics-summary-cards">
        <!-- 1. Total Consultations -->
        <div class="col-xl-3 col-lg-6 col-md-6 col-12">
            <div
                class="card border-0 shadow-sm rounded-4 p-3 p-md-4 h-100 bg-white d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <span class="text-muted small fw-bold text-uppercase d-block mb-1">Total Consultations</span>
                        <h2 class="fw-bold mb-0" style="color:#1A528E;">
                            <?php echo esc_html(number_format_i18n($total_consultations)); ?></h2>
                    </div>
                    <div class="rounded-3 d-flex align-items-center justify-content-center"
                        style="width: 48px; height: 48px; background: rgba(26, 82, 142, 0.10); color: #1A528E; font-size: 20px;">
                        <i class="fas fa-briefcase-medical"></i>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 mt-3 pt-1">
                    <span class="badge rounded-pill px-2 py-1 small fw-semibold"
                        style="background: rgba(26, 82, 142, 0.10); color: #1A528E;">
                        <i class="fas fa-database me-1"></i>Live
                    </span>
                    <span class="text-muted small">All records</span>
                </div>
            </div>
        </div>

        <!-- 2. Outpatient Visits -->
        <div class="col-xl-3 col-lg-6 col-md-6 col-12">
            <div
                class="card border-0 shadow-sm rounded-4 p-3 p-md-4 h-100 bg-white d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <span class="text-muted small fw-bold text-uppercase d-block mb-1">Outpatient Visits</span>
                        <h2 class="fw-bold mb-0" style="color:#2C6CB1;">
                            <?php echo esc_html(number_format_i18n($outpatient_visits)); ?></h2>
                    </div>
                    <div class="rounded-3 d-flex align-items-center justify-content-center"
                        style="width: 48px; height: 48px; background: rgba(44, 108, 177, 0.10); color: #2C6CB1; font-size: 20px;">
                        <i class="far fa-user"></i>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 mt-3 pt-1">
                    <span class="badge rounded-pill px-2 py-1 small fw-semibold"
                        style="background:rgba(44,108,177,.12);color:#2C6CB1;border:1px solid rgba(44,108,177,.16);">
                        <i class="fas fa-circle-check me-1"></i><?php echo esc_html($opd_pct); ?>% Total
                    </span>
                    <span class="text-muted small">OPD Volume</span>
                </div>
            </div>
        </div>

        <!-- 3. Inpatient Admissions -->
        <div class="col-xl-3 col-lg-6 col-md-6 col-12">
            <div
                class="card border-0 shadow-sm rounded-4 p-3 p-md-4 h-100 bg-white d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <span class="text-muted small fw-bold text-uppercase d-block mb-1">Inpatient Admissions</span>
                        <h2 class="fw-bold mb-0" style="color: #477EAB;">
                            <?php echo esc_html(number_format_i18n($inpatient_admissions)); ?></h2>
                    </div>
                    <div class="rounded-3 d-flex align-items-center justify-content-center"
                        style="width: 48px; height: 48px; background: rgba(71, 126, 171, 0.12); color: #477EAB; font-size: 20px;">
                        <i class="fas fa-bed"></i>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 mt-3 pt-1">
                    <span class="badge rounded-pill px-2 py-1 small fw-semibold"
                        style="background: rgba(71, 126, 171, 0.12); color: #477EAB;">
                        <i class="fas fa-hotel me-1"></i><?php echo esc_html($ipd_pct); ?>% Total
                    </span>
                    <span class="text-muted small">IPD Ward</span>
                </div>
            </div>
        </div>

        <!-- 4. Completion Rate -->
        <div class="col-xl-3 col-lg-6 col-md-6 col-12">
            <div
                class="card border-0 shadow-sm rounded-4 p-3 p-md-4 h-100 bg-white d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <span class="text-muted small fw-bold text-uppercase d-block mb-1">Completion Rate</span>
                        <h2 class="fw-bold mb-0" style="color: #7198BC;"><?php echo esc_html($recovery_rate); ?></h2>
                    </div>
                    <div class="rounded-3 d-flex align-items-center justify-content-center"
                        style="width: 48px; height: 48px; background: rgba(113, 152, 188, 0.14); color: #7198BC; font-size: 20px;">
                        <i class="fas fa-shield-heart"></i>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 mt-3 pt-1">
                    <span class="badge rounded-pill px-2 py-1 small fw-semibold"
                        style="background:rgba(113,152,188,.14);color:#477EAB;border:1px solid rgba(113,152,188,.2);">
                        <i class="fas fa-star me-1"></i>High Efficacy
                    </span>
                    <span class="text-muted small">Clinical Benchmark</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-3 g-xl-4 mb-4">
        <!-- Patient Visit Trends (Area Chart - Col 8) -->
        <div class="col-xl-8 col-lg-8 col-12">
            <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 h-100 bg-white">
                <div class="d-flex align-items-center justify-content-between mb-3 border-0 bg-transparent p-0">
                    <h5 class="fw-bold text-dark mb-0 d-flex align-items-center fs-6">
                        <i class="fas fa-chart-line text-primary me-2"></i>Patient Visit Trends
                    </h5>
                    <select id="dior-clinical-trend-period" class="form-select form-select-sm rounded-pill fw-semibold" aria-label="Select visit trend period" style="width:auto;min-width:112px;background-color:rgba(26,82,142,.10);color:#1A528E;border:1px solid rgba(26,82,142,.18);font-size:12px;">
                        <option value="weekly">Weekly</option>
                        <option value="monthly">Monthly</option>
                        <option value="yearly" selected>Yearly</option>
                    </select>
                </div>
                <div class="p-0">
                    <div id="dior-clinical-visit-trends-chart" style="min-height: 325px;"></div>
                </div>
            </div>
        </div>

        <!-- Disease Distribution (Donut Chart - Col 4) -->
        <div class="col-xl-4 col-lg-4 col-12">
            <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 h-100 bg-white">
                <div class="d-flex align-items-center justify-content-between mb-3 border-0 bg-transparent p-0">
                    <h5 class="fw-bold text-dark mb-0 d-flex align-items-center fs-6">
                        <i class="fas fa-chart-pie text-primary me-2"></i>Disease Distribution
                    </h5>
                    <span class="badge rounded-pill px-3 py-1 small fw-semibold"
                        style="background: rgba(71, 126, 171, 0.12); color: #477EAB;">Specialties</span>
                </div>
                <div class="p-0 d-flex align-items-center justify-content-center" style="min-height: 325px;">
                    <div id="dior-clinical-disease-distribution-chart" style="width: 100%; min-height: 310px;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Master Table Card -->
    <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 bg-white mb-4">
        <!-- Header -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
            <div>
                <h4 class="fw-bold text-dark mb-1 fs-5">Recent Appointments</h4>
                <div style="width: 48px; height: 3px; background: #1A528E; border-radius: 2px;"></div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <!-- Search Box -->
                <div class="input-group input-group-sm rounded-3 border overflow-hidden" style="width: 250px;">
                    <input type="text" id="dior-clinical-search-input" class="form-control border-0 shadow-none ps-2"
                        placeholder="Search appointments...">
                </div>

                <!-- Action Buttons -->
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-danger btn-sm rounded-3 px-3 shadow-sm"
                        id="dior-clinical-bulk-delete" style="display: none;" title="Delete selected items">
                        <i class="fas fa-trash"></i>
                    </button>
                    <button type="button" class="btn btn-success btn-sm rounded-3 px-3 shadow-sm fw-semibold"
                        id="dior-clinical-export-btn" title="Export to Excel">
                        <i class="fas fa-file-arrow-down"></i>
                    </button>
                    <button type="button" class="btn btn-info text-white btn-sm rounded-3 px-3 shadow-sm fw-semibold"
                        id="dior-clinical-refresh-btn" title="Refresh data">
                        <i class="fas fa-arrows-rotate"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Table Responsive Wrapper -->
        <div class="table-responsive mb-0">
            <table
                class="dior-table table align-middle text-nowrap mb-0 dior-no-table-interactions dior-always-show-pagination"
                id="dior-clinical-reports-table">
                <thead class="bg-light">
                    <tr class="text-secondary small text-uppercase">
                        <th style="width: 50px; text-align: center;">
                            <input type="checkbox" class="form-check-input" id="dior-clinical-check-all">
                        </th>
                        <th>PATIENT NAME <i class="fas fa-sort text-muted small ms-1"></i></th>
                        <th>DOCTOR <i class="fas fa-sort text-muted small ms-1"></i></th>
                        <th>APPOINTMENT TYPE <i class="fas fa-sort text-muted small ms-1"></i></th>
                        <th>VISIT DATE <i class="fas fa-sort text-muted small ms-1"></i></th>
                        <th>STATUS <i class="fas fa-sort text-muted small ms-1"></i></th>
                        <th style="width: 100px; text-align: center;">ACTIONS</th>
                    </tr>
                </thead>
                <tbody id="dior-clinical-reports-tbody">
                    <?php if (empty($recent_reports)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="fas fa-file-medical fs-3 d-block mb-2 text-secondary opacity-50"></i>
                                <span class="small fw-semibold">No appointments found.</span>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recent_reports as $cr):
                            $p_name = trim((string) (($cr['first_name'] ?? '') . ' ' . ($cr['last_name'] ?? ''))) ?: ($cr['user_display_name'] ?? 'Patient');
                            $d_name = trim((string) ($cr['doctor_name'] ?? '')) ?: 'Attending Physician';
                            $appt_type = trim((string) ($cr['visit_type'] ?? 'Appointment')) ?: 'Appointment';
                            $v_date = !empty($cr['appt_date']) ? wp_date('Y-m-d', strtotime($cr['appt_date'])) : '—';
                            $st_raw = trim((string) ($cr['status'] ?? 'Pending'));
                            $st_low = strtolower($st_raw);
                            $st_cls = 'bg-primary-subtle text-primary border-primary-subtle';
                            if ($st_low === 'completed') {
                                $st_cls = 'bg-success-subtle text-success border-success-subtle';
                            } elseif ($st_low === 'cancelled') {
                                $st_cls = 'bg-danger-subtle text-danger border-danger-subtle';
                            } elseif ($st_low === 'pending') {
                                $st_cls = 'bg-warning-subtle text-warning border-warning-subtle';
                            }
                            $avatar = !empty($cr['avatar_url']) ? $cr['avatar_url'] : ('https://ui-avatars.com/api/?name=' . urlencode($p_name) . '&background=1A528E&color=fff&size=80');
                            ?>
                            <tr>
                                <td style="text-align: center;">
                                    <input type="checkbox" class="form-check-input dior-clinical-row-check"
                                        value="<?php echo esc_attr($cr['appt_uid'] ?? ''); ?>">
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="<?php echo esc_url($avatar); ?>"
                                            class="rounded-circle object-fit-cover shadow-sm" style="width: 36px; height: 36px;"
                                            alt="<?php echo esc_attr($p_name); ?>">
                                        <span class="fw-semibold text-dark"><?php echo esc_html($p_name); ?></span>
                                    </div>
                                </td>
                                <td class="text-secondary"><?php echo esc_html($d_name); ?></td>
                                <td class="text-secondary"><?php echo esc_html($appt_type); ?></td>
                                <td class="text-secondary"><?php echo esc_html($v_date); ?></td>
                                <td>
                                    <span
                                        class="badge <?php echo esc_attr($st_cls); ?> border rounded-pill px-3 py-1 small fw-semibold">
                                        <?php echo esc_html($st_raw); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center justify-content-center gap-2">
                                        <button type="button"
                                            class="btn btn-sm btn-outline-primary rounded-2 p-1 px-2 dior-action-edit"
                                            data-appt-uid="<?php echo esc_attr($cr['appt_uid'] ?? ''); ?>" title="Edit record">
                                            <i class="fas fa-pen small"></i>
                                        </button>
                                        <button type="button"
                                            class="btn btn-sm btn-outline-danger rounded-2 p-1 px-2 dior-action-del"
                                            data-appt-uid="<?php echo esc_attr($cr['appt_uid'] ?? ''); ?>"
                                            title="Delete record">
                                            <i class="far fa-trash-can small"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <!-- Shared global-style pagination for Recent Appointments -->
        <div class="dior-table-pagination" id="dior-clinical-pagination" aria-live="polite"></div>

    </div>
</section>
<script>
    (function () {
        'use strict';
        var root = document.getElementById('tab-doc-analytics');
        if (!root || root.dataset.clinicalActionsReady === '1') return;
        root.dataset.clinicalActionsReady = '1';


        var vars = window.dior_doctor_vars || {};
        var ajaxUrl = vars.ajax_url || window.ajaxurl || '/wp-admin/admin-ajax.php';
        var nonce = root.getAttribute('data-clinical-nonce') || vars.nonce || '';

        function request(action, data) {
            var params = new URLSearchParams(Object.assign({ action: action, nonce: nonce }, data || {}));
            return fetch(ajaxUrl, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' }, body: params.toString() }).then(function (r) { return r.json(); });
        }
        function message(text, icon) {
            if (window.Swal) return Swal.fire({ icon: icon || 'info', text: text, confirmButtonColor: '#1A528E' });
            window.alert(text); return Promise.resolve();
        }
        function reload() { window.location.reload(); }
        function selected() { return Array.from(root.querySelectorAll('.dior-clinical-row-check:checked')).map(function (el) { return el.value; }).filter(Boolean); }

        root.addEventListener('click', function (event) {
            var edit = event.target.closest('.dior-action-edit');
            var del = event.target.closest('.dior-action-del');
            var refresh = event.target.closest('#dior-clinical-refresh-btn');
            var bulk = event.target.closest('#dior-clinical-bulk-delete');
            if (refresh) { reload(); return; }

            if (edit) {
                var uid = edit.getAttribute('data-appt-uid');
                var row = edit.closest('tr');
                if (!uid || !row) { message('Report reference is missing.', 'error'); return; }
                var cells = row.querySelectorAll('td');
                var appointmentType = cells[3] ? cells[3].textContent.trim() : '';
                var date = cells[4] ? cells[4].textContent.trim() : '';
                var status = cells[5] ? cells[5].textContent.trim() : 'Pending';
                if (!window.Swal) { message('Edit dialog is unavailable.', 'error'); return; }
                Swal.fire({
                    title: 'Edit Clinical Report',
                    html: '<div class="text-start"><label class="form-label">Appointment Type</label><input id="dior-cr-type" class="form-control mb-3"><label class="form-label">Appointment Date</label><input id="dior-cr-date" type="date" class="form-control mb-3"><label class="form-label">Status</label><select id="dior-cr-status" class="form-select"><option>Pending</option><option>Confirmed</option><option>In Progress</option><option>Completed</option><option>Cancelled</option><option>No Show</option></select></div>',
                    didOpen: function () {
                        document.getElementById('dior-cr-type').value = appointmentType;
                        document.getElementById('dior-cr-date').value = /^\d{4}-\d{2}-\d{2}$/.test(date) ? date : '';
                        document.getElementById('dior-cr-status').value = status;
                    },
                    showCancelButton: true, confirmButtonText: 'Save Changes', confirmButtonColor: '#1A528E',
                    preConfirm: function () {
                        return {
                            appt_uid: uid,
                            visit_type: document.getElementById('dior-cr-type').value.trim(),
                            appt_date: document.getElementById('dior-cr-date').value,
                            status: document.getElementById('dior-cr-status').value
                        };
                    }
                }).then(function (result) {
                    if (!result.isConfirmed) return;
                    request('dior_doc_clinical_report_update', result.value).then(function (res) {
                        if (res.success) message(res.data.message || 'Report updated.', 'success').then(reload);
                        else message((res.data && res.data.message) || 'Unable to update report.', 'error');
                    }).catch(function () { message('Network error while updating report.', 'error'); });
                });
                return;
            }

            if (del) {
                var deleteUid = del.getAttribute('data-appt-uid');
                if (!deleteUid) { message('Report reference is missing.', 'error'); return; }
                var confirmDelete = window.Swal ? Swal.fire({ icon: 'warning', title: 'Delete clinical report?', text: 'This report will be removed from the active list.', showCancelButton: true, confirmButtonText: 'Delete', confirmButtonColor: '#dc3545' }) : Promise.resolve({ isConfirmed: window.confirm('Delete this report?') });
                confirmDelete.then(function (result) {
                    if (!result.isConfirmed) return;
                    request('dior_doc_clinical_report_delete', { appt_uid: deleteUid }).then(function (res) {
                        if (res.success) message(res.data.message || 'Report deleted.', 'success').then(reload);
                        else message((res.data && res.data.message) || 'Unable to delete report.', 'error');
                    }).catch(function () { message('Network error while deleting report.', 'error'); });
                });
                return;
            }

            if (bulk) {
                var ids = selected();
                if (!ids.length) { message('Select at least one report first.', 'warning'); return; }
                var confirmBulk = window.Swal ? Swal.fire({ icon: 'warning', title: 'Delete selected reports?', text: ids.length + ' report(s) will be removed from the active list.', showCancelButton: true, confirmButtonText: 'Delete Selected', confirmButtonColor: '#dc3545' }) : Promise.resolve({ isConfirmed: window.confirm('Delete selected reports?') });
                confirmBulk.then(function (result) {
                    if (!result.isConfirmed) return;
                    request('dior_doc_clinical_report_bulk_delete', { appt_uids: ids }).then(function (res) {
                        if (res.success) message(res.data.message || 'Selected reports deleted.', 'success').then(reload);
                        else message((res.data && res.data.message) || 'Unable to delete selected reports.', 'error');
                    }).catch(function () { message('Network error while deleting reports.', 'error'); });
                });
            }
        });

        function updateSelectionState() {
            var boxes = Array.from(root.querySelectorAll('.dior-clinical-row-check'));
            var count = boxes.filter(function (box) { return box.checked; }).length;
            var master = root.querySelector('#dior-clinical-check-all');
            if (master) { master.checked = boxes.length > 0 && count === boxes.length; master.indeterminate = count > 0 && count < boxes.length; }
            var bulkBtn = root.querySelector('#dior-clinical-bulk-delete');
            if (bulkBtn) bulkBtn.style.display = count ? '' : 'none';
        }
        root.addEventListener('change', function (event) {
            if (event.target.id === 'dior-clinical-check-all') {
                root.querySelectorAll('.dior-clinical-row-check').forEach(function (box) { box.checked = event.target.checked; });
                updateSelectionState();
            } else if (event.target.classList.contains('dior-clinical-row-check')) {
                updateSelectionState();
            }
        });

        var search = root.querySelector('#dior-clinical-search-input');
        var currentPage = 1;
        var pageSize = 10;
        function filteredRows() {
            var query = search ? search.value.trim().toLowerCase() : '';
            return Array.from(root.querySelectorAll('#dior-clinical-reports-tbody > tr')).filter(function (row) {
                return row.querySelectorAll('td').length && row.innerText.toLowerCase().indexOf(query) !== -1;
            });
        }
        function renderTablePage() {
            var rows = Array.from(root.querySelectorAll('#dior-clinical-reports-tbody > tr')).filter(function (row) { return row.querySelectorAll('td').length; });
            var visible = filteredRows();
            var pages = Math.max(1, Math.ceil(visible.length / pageSize));
            currentPage = Math.min(currentPage, pages);
            rows.forEach(function (row) { row.style.display = 'none'; });
            visible.forEach(function (row, index) {
                if (index >= (currentPage - 1) * pageSize && index < currentPage * pageSize) row.style.display = '';
            });
            var pagination = root.querySelector('#dior-clinical-pagination');
            if (pagination) {
                var start = visible.length ? ((currentPage - 1) * pageSize + 1) : 0;
                var end = Math.min(currentPage * pageSize, visible.length);
                var nav = '';
                // Always render the page number, including when only one page exists.
                if (pages >= 1) {
                    function addPage(label, page, disabled, active, icon) {
                        return '<button type="button" class="dior-page-btn' + (active ? ' active' : '') + '"' +
                            ' data-page="' + page + '"' + (disabled ? ' disabled' : '') + '>' +
                            (icon ? '<i class="fas fa-chevron-' + icon + '" style="font-size:11px;"></i>' : label) + '</button>';
                    }
                    nav += addPage('', Math.max(1, currentPage - 1), currentPage === 1, false, 'left');
                    for (var page = 1; page <= pages; page++) {
                        if (pages <= 7 || page === 1 || page === pages || (page >= currentPage - 1 && page <= currentPage + 1)) {
                            nav += addPage(String(page), page, false, page === currentPage, '');
                        } else if (page === currentPage - 2 || page === currentPage + 2) {
                            nav += '<span style="padding:0 4px;color:#94A3B8;font-size:12px;">...</span>';
                        }
                    }
                    nav += addPage('', Math.min(pages, currentPage + 1), currentPage === pages, false, 'right');
                }
                pagination.innerHTML =
                    '<div class="dior-pagination-info">Showing <strong>' + start + '</strong> to <strong>' +
                    end + '</strong> of <strong>' + visible.length + '</strong> entries</div>' +
                    (nav ? '<div class="dior-pagination-nav">' + nav + '</div>' : '');
                pagination.style.display = 'flex';
                pagination.querySelectorAll('.dior-page-btn[data-page]').forEach(function (button) {
                    button.addEventListener('click', function () {
                        var target = parseInt(button.getAttribute('data-page'), 10);
                        if (!isNaN(target) && !button.disabled) { currentPage = target; renderTablePage(); }
                    });
                });
            }
        }
        if (search) search.addEventListener('input', function () { currentPage = 1; renderTablePage(); });
        renderTablePage();

        var exportBtn = root.querySelector('#dior-clinical-export-btn');
        if (exportBtn) exportBtn.addEventListener('click', function () {
            var rows = Array.from(root.querySelectorAll('#dior-clinical-reports-table tr')).filter(function (row) { return row.offsetParent !== null; });
            var csv = rows.map(function (row) { return Array.from(row.querySelectorAll('th,td')).slice(1, -1).map(function (cell) { return '"' + cell.innerText.replace(/"/g, '""').trim() + '"'; }).join(','); }).join('\r\n');
            var blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' }), url = URL.createObjectURL(blob), a = document.createElement('a');
            a.href = url; a.download = 'clinical-reports.csv'; a.click(); URL.revokeObjectURL(url);
        });
    })();
</script>



<style id="dior-clinical-reports-mobile-cards">
    /* Clinical Reports responsive layout — desktop table remains unchanged. */
    @media (max-width: 767.98px) {
        /* Keep the four clinical KPI cards in a compact two-column mobile grid. */
        #dior-doctor-app #dior-doc-content #tab-doc-analytics > .mb-4.d-flex + .row.g-3.g-xl-4.mb-4 {
            --bs-gutter-x: 10px !important;
            --bs-gutter-y: 10px !important;
        }
        #dior-doctor-app #dior-doc-content #tab-doc-analytics > .mb-4.d-flex + .row.g-3.g-xl-4.mb-4 > [class*="col-"] {
            flex: 0 0 50% !important;
            width: 50% !important;
            max-width: 50% !important;
            min-width: 0 !important;
        }
        #dior-doctor-app #dior-doc-content #tab-doc-analytics > .mb-4.d-flex + .row.g-3.g-xl-4.mb-4 > [class*="col-"] > .card {
            min-height: 136px !important;
            height: 100% !important;
            padding: 11px !important;
            overflow: hidden !important;
        }
        #dior-doctor-app #dior-doc-content #tab-doc-analytics > .mb-4.d-flex + .row.g-3.g-xl-4.mb-4 > [class*="col-"] > .card > .d-flex:first-child {
            gap: 6px !important;
            min-width: 0 !important;
        }
        #dior-doctor-app #dior-doc-content #tab-doc-analytics > .mb-4.d-flex + .row.g-3.g-xl-4.mb-4 .text-uppercase {
            font-size: 9.5px !important;
            line-height: 1.3 !important;
            overflow-wrap: anywhere !important;
        }
        #dior-doctor-app #dior-doc-content #tab-doc-analytics > .mb-4.d-flex + .row.g-3.g-xl-4.mb-4 h2 {
            font-size: 25px !important;
            line-height: 1.1 !important;
            margin-top: 3px !important;
        }
        #dior-doctor-app #dior-doc-content #tab-doc-analytics > .mb-4.d-flex + .row.g-3.g-xl-4.mb-4 .rounded-3 {
            width: 34px !important;
            min-width: 34px !important;
            max-width: 34px !important;
            height: 34px !important;
            min-height: 34px !important;
            max-height: 34px !important;
            flex: 0 0 34px !important;
            font-size: 14px !important;
        }
        #dior-doctor-app #dior-doc-content #tab-doc-analytics > .mb-4.d-flex + .row.g-3.g-xl-4.mb-4 .mt-3 {
            margin-top: 7px !important;
            padding-top: 0 !important;
            flex-wrap: wrap !important;
            gap: 4px 6px !important;
        }
        #dior-doctor-app #dior-doc-content #tab-doc-analytics > .mb-4.d-flex + .row.g-3.g-xl-4.mb-4 .badge,
        #dior-doctor-app #dior-doc-content #tab-doc-analytics > .mb-4.d-flex + .row.g-3.g-xl-4.mb-4 .text-muted.small {
            font-size: 9px !important;
            line-height: 1.25 !important;
        }
        #dior-doctor-app #dior-doc-content #tab-doc-analytics {
            width: 100% !important;
            max-width: 100% !important;
            min-width: 0 !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
            box-sizing: border-box !important;
        }

        #dior-doctor-app #dior-doc-content #tab-doc-analytics>.card {
            width: 100% !important;
            max-width: none !important;
            min-width: 0 !important;
            margin-left: 0 !important;
            margin-right: 0 !important;
            padding: 12px !important;
            border-radius: 14px !important;
            box-sizing: border-box !important;
        }

        #dior-doctor-app #dior-doc-content #tab-doc-analytics>.card>.d-flex:first-child {
            align-items: flex-start !important;
            gap: 12px !important;
        }

        #dior-doctor-app #dior-doc-content #tab-doc-analytics .input-group {
            width: 100% !important;
            max-width: 100% !important;
            flex: 1 1 100% !important;
        }

        #dior-doctor-app #dior-doc-content #tab-doc-analytics .input-group input {
            min-height: 40px !important;
            padding-left: 12px !important;
        }

        #dior-doctor-app #dior-doc-content #tab-doc-analytics .table-responsive {
            width: 100% !important;
            max-width: 100% !important;
            overflow: visible !important;
            border: 0 !important;
        }

        #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-table,
        #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-table tbody {
            display: block !important;
            width: 100% !important;
            min-width: 0 !important;
            margin: 0 !important;
            border: 0 !important;
            border-collapse: separate !important;
            border-spacing: 0 !important;
            table-layout: auto !important;
        }

        #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-table thead {
            display: none !important;
        }

        #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-tbody>tr {
            position: relative !important;
            display: flex !important;
            flex-direction: column !important;
            width: 100% !important;
            min-width: 0 !important;
            margin: 0 0 12px !important;
            padding: 12px 13px !important;
            overflow: hidden !important;
            background: #fff !important;
            border: 1px solid #dce5ef !important;
            border-radius: 14px !important;
            box-shadow: 0 2px 8px rgba(15, 43, 76, .045) !important;
            box-sizing: border-box !important;
        }

        #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-tbody>tr>td {
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            gap: 12px !important;
            width: 100% !important;
            min-width: 0 !important;
            min-height: 34px !important;
            padding: 7px 0 !important;
            border: 0 !important;
            border-bottom: 1px solid #edf1f6 !important;
            background: transparent !important;
            text-align: right !important;
            white-space: normal !important;
            overflow-wrap: anywhere !important;
            box-sizing: border-box !important;
        }

        #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-tbody>tr>td:first-child {
            position: absolute !important;
            top: 14px !important;
            right: 13px !important;
            z-index: 2 !important;
            display: flex !important;
            justify-content: flex-end !important;
            width: auto !important;
            min-height: 22px !important;
            padding: 0 !important;
            border: 0 !important;
        }

        #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-tbody>tr>td:nth-child(2) {
            justify-content: flex-start !important;
            min-height: 48px !important;
            padding: 0 36px 9px 0 !important;
            text-align: left !important;
        }

        #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-tbody>tr>td:nth-child(2)>div {
            display: flex !important;
            align-items: center !important;
            gap: 10px !important;
            min-width: 0 !important;
        }

        #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-tbody>tr>td:nth-child(2) img {
            flex: 0 0 38px !important;
            width: 38px !important;
            height: 38px !important;
            object-fit: cover !important;
        }

        #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-tbody>tr>td:nth-child(2) span {
            font-weight: 700 !important;
            color: #12345a !important;
            text-align: left !important;
        }

        #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-tbody>tr>td:nth-child(3)::before {
            content: "Doctor";
        }

        #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-tbody>tr>td:nth-child(4)::before {
            content: "Diagnosis";
        }

        #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-tbody>tr>td:nth-child(5)::before {
            content: "Visit Date";
        }

        #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-tbody>tr>td:nth-child(6)::before {
            content: "Status";
        }

        #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-tbody>tr>td:nth-child(n+3):nth-child(-n+6)::before {
            flex: 0 0 82px !important;
            color: #8493a7 !important;
            font-size: 10px !important;
            font-weight: 700 !important;
            letter-spacing: .035em !important;
            text-align: left !important;
            text-transform: uppercase !important;
        }

        #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-tbody>tr>td:nth-child(7) {
            justify-content: flex-end !important;
            padding: 10px 0 0 !important;
            border: 0 !important;
        }

        #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-tbody>tr>td:nth-child(7)>div {
            display: flex !important;
            justify-content: flex-end !important;
            gap: 8px !important;
        }

        #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-tbody>tr:not(:has(td)) {
            display: block !important;
        }

        #dior-doctor-app #dior-doc-content #tab-doc-analytics>.card>.d-flex.flex-wrap.align-items-center.justify-content-between.pt-3 {
            align-items: flex-start !important;
        }
    }
</style>


<style id="dior-clinical-reports-global-table">
<<<<<<< HEAD
    /* Clinical reports use the shared Dior table class and stable action-button states. */
    #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        border: 1px solid #dce5ef;
        border-radius: 10px;
        overflow: hidden;
    }

    #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-table thead th {
        background: #f5f8fc;
        color: #52657b;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: .035em;
        padding: 13px 14px;
        border-bottom: 1px solid #dce5ef;
        white-space: nowrap;
    }

    #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-table tbody td {
        padding: 12px 14px;
        border-bottom: 1px solid #edf1f6;
        vertical-align: middle;
    }

    #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-table tbody tr:last-child td {
        border-bottom: 0;
    }

    #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-table .dior-action-edit:hover,
    #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-table .dior-action-edit:focus,
    #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-table .dior-action-edit:active {
        color: #1a528e !important;
        background: #fff !important;
        border-color: #1a528e !important;
        box-shadow: none !important;
    }

    #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-table .dior-action-del:hover,
    #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-table .dior-action-del:focus,
    #dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-table .dior-action-del:active {
        color: #dc3545 !important;
        background: #fff !important;
        border-color: #dc3545 !important;
        box-shadow: none !important;
    }

    #dior-doctor-app #dior-doc-content #tab-doc-analytics .btn-primary:hover,
    #dior-doctor-app #dior-doc-content #tab-doc-analytics .btn-success:hover,
    #dior-doctor-app #dior-doc-content #tab-doc-analytics .btn-info:hover {
        background: #1a528e !important;
        border-color: #1a528e !important;
        color: #fff !important;
    }
=======
/* Clinical reports use the shared Dior table class and stable action-button states. */
#dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-table {
    width:100%; border-collapse:separate; border-spacing:0; border:1px solid #dce5ef;
    border-radius:10px; overflow:hidden;
}
#dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-table thead th {
    background:#f5f8fc; color:#52657b; font-size:12px; font-weight:700;
    letter-spacing:.035em; padding:13px 14px; border-bottom:1px solid #dce5ef; white-space:nowrap;
}
#dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-table tbody td {
    padding:12px 14px; border-bottom:1px solid #edf1f6; vertical-align:middle;
}
#dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-table tbody tr:last-child td { border-bottom:0; }
/* Restore clear hover feedback for every remaining toolbar and row-action button. */
#dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-table .dior-action-edit,
#dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-table .dior-action-del,
#dior-doctor-app #dior-doc-content #tab-doc-analytics .btn {
    transition:background-color .18s ease, color .18s ease, border-color .18s ease, box-shadow .18s ease;
}
#dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-table .dior-action-edit:hover {
    color:#fff!important; background:#1a528e!important; border-color:#1a528e!important; box-shadow:0 2px 6px rgba(26,82,142,.18)!important;
}
#dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-reports-table .dior-action-del:hover {
    color:#fff!important; background:#dc3545!important; border-color:#dc3545!important; box-shadow:0 2px 6px rgba(220,53,69,.18)!important;
}
#dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-bulk-delete:hover {
    color:#fff!important; background:#b02a37!important; border-color:#b02a37!important;
}
#dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-export-btn:hover {
    color:#fff!important; background:#146c43!important; border-color:#146c43!important;
}
#dior-doctor-app #dior-doc-content #tab-doc-analytics #dior-clinical-refresh-btn:hover {
    color:#fff!important; background:#0b5ed7!important; border-color:#0b5ed7!important;
}
>>>>>>> 2087fabcf91410a7f2d15d90e78953e3a0e6a6e9
</style>

<style id="dior-clinical-reports-brand-colors">
    /* Keep Clinical Reports aligned with the Dior Medical navy/blue interface. */
    #dior-doctor-app #dior-doc-content #tab-doc-analytics {
        --dior-brand-primary: #1A528E;
        --dior-brand-secondary: #2C6CB1;
        --dior-brand-mid: #477EAB;
        --dior-brand-soft: #7198BC;
    }

    #dior-doctor-app #dior-doc-content #tab-doc-analytics .text-primary,
    #dior-doctor-app #dior-doc-content #tab-doc-analytics .text-primary i {
        color: #1A528E !important;
    }

    #dior-doctor-app #dior-doc-content #tab-doc-analytics .btn-primary,
    #dior-doctor-app #dior-doc-content #tab-doc-analytics .btn-info,
    #dior-doctor-app #dior-doc-content #tab-doc-analytics .btn-success {
        color: #fff !important;
        background-color: #1A528E !important;
        border-color: #1A528E !important;
    }

    #dior-doctor-app #dior-doc-content #tab-doc-analytics .btn-primary:hover,
    #dior-doctor-app #dior-doc-content #tab-doc-analytics .btn-info:hover,
    #dior-doctor-app #dior-doc-content #tab-doc-analytics .btn-success:hover {
        background-color: #1A528E !important;
        border-color: #1A528E !important;
    }

    #dior-doctor-app #dior-doc-content #tab-doc-analytics .card {
        border-color: #DFE8F1 !important;
    }
</style>


<script>
    (function () {
        var trendsChart = null;
        var donutChart = null;

        function initClinicalReports() {
            var panel = document.getElementById('tab-doc-analytics');
            if (!panel) return;

            // Build chart buckets from real appointment records for the selected period.
            var trendRecords = <?php echo wp_json_encode($trend_records); ?>;
            var trendPeriod = document.getElementById('dior-clinical-trend-period');
            function getTrendData(period) {
                var now = new Date();
                now.setHours(0, 0, 0, 0);
                var categories = [], keys = [], opd = [], ipd = [];
                if (period === 'weekly') {
                    for (var w = 6; w >= 0; w--) {
                        var day = new Date(now); day.setDate(now.getDate() - w);
                        keys.push(day.getFullYear() + '-' + String(day.getMonth() + 1).padStart(2, '0') + '-' + String(day.getDate()).padStart(2, '0'));
                        categories.push(day.toLocaleDateString(undefined, { weekday: 'short' }));
                        opd.push(0); ipd.push(0);
                    }
                } else if (period === 'monthly') {
                    for (var d = 29; d >= 0; d--) {
                        var date = new Date(now); date.setDate(now.getDate() - d);
                        keys.push(date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0'));
                        categories.push(date.toLocaleDateString(undefined, { day: 'numeric', month: 'short' }));
                        opd.push(0); ipd.push(0);
                    }
                } else {
                    for (var m = 11; m >= 0; m--) {
                        var month = new Date(now.getFullYear(), now.getMonth() - m, 1);
                        keys.push(month.getFullYear() + '-' + String(month.getMonth() + 1).padStart(2, '0'));
                        categories.push(month.toLocaleDateString(undefined, { month: 'short' }));
                        opd.push(0); ipd.push(0);
                    }
                }
                var index = Object.create(null);
                keys.forEach(function (key, i) { index[key] = i; });
                trendRecords.forEach(function (record) {
                    if (!record.date) return;
                    var key = period === 'yearly' ? record.date.substring(0, 7) : record.date.substring(0, 10);
                    if (!Object.prototype.hasOwnProperty.call(index, key)) return;
                    if (record.type === 'ipd') ipd[index[key]]++;
                    else opd[index[key]]++;
                });
                return { categories: categories, opd: opd, ipd: ipd };
            }

            // 1. Initialize ApexCharts when visible
            function renderCharts() {
                if (typeof ApexCharts === 'undefined') {
                    setTimeout(renderCharts, 100);
                    return;
                }

                // Only render when tab is displayed
                if (window.getComputedStyle(panel).display === 'none') {
                    return;
                }

                var trendsEl = document.getElementById('dior-clinical-visit-trends-chart');
                if (trendsEl && !trendsChart) {
                    var initialTrendData = getTrendData(trendPeriod ? trendPeriod.value : 'yearly');
                    var trendsOptions = {
                        series: [
                            { name: 'Outpatients', data: initialTrendData.opd },
                            { name: 'Inpatients', data: initialTrendData.ipd }
                        ],
                        chart: {
                            type: 'area',
                            height: (window.matchMedia('(min-width: 1279px) and (max-width: 1281px)').matches ? 235 : 310),
                            toolbar: { show: false },
                            fontFamily: 'inherit'
                        },
                        colors: ['#1A528E', '#5B8DB8'],
                        dataLabels: { enabled: false },
                        stroke: { curve: 'smooth', width: 3 },
                        fill: {
                            type: 'gradient',
                            gradient: { shadeIntensity: 1, opacityFrom: 0.45, opacityTo: 0.05, stops: [0, 90, 100] }
                        },
                        xaxis: {
                            categories: initialTrendData.categories,
                            labels: { style: { colors: '#64748b', fontSize: '12px' } }
                        },
                        yaxis: {
                            labels: { style: { colors: '#64748b', fontSize: '11px' } }
                        },
                        grid: {
                            borderColor: 'rgba(226, 232, 240, 0.6)',
                            strokeDashArray: 4
                        },
                        legend: {
                            position: 'top',
                            horizontalAlign: 'right',
                            fontSize: '12px',
                            labels: { colors: '#475569' }
                        }
                    };
                    trendsChart = new ApexCharts(trendsEl, trendsOptions);
                    trendsChart.render();
                }

                if (trendPeriod && !trendPeriod.dataset.bound) {
                    trendPeriod.dataset.bound = '1';
                    trendPeriod.addEventListener('change', function () {
                        var data = getTrendData(this.value);
                        if (trendsChart) {
                            trendsChart.updateOptions({ xaxis: { categories: data.categories } }, false, true);
                            trendsChart.updateSeries([
                                { name: 'Outpatients', data: data.opd },
                                { name: 'Inpatients', data: data.ipd }
                            ], true);
                        }
                    });
                }

                var donutEl = document.getElementById('dior-clinical-disease-distribution-chart');
                var diseaseSeries = <?php echo wp_json_encode($disease_series); ?>;
                var diseaseLabels = <?php echo wp_json_encode($disease_labels); ?>;
                if (donutEl && !donutChart) {
                    if (!diseaseSeries.length) {
                        donutEl.innerHTML = '<div class="text-center text-muted small py-5">No clinical distribution data yet.</div>';
                    } else {
                        var donutOptions = {
                            series: diseaseSeries,
                            labels: diseaseLabels,
                            chart: {
                                type: 'donut',
                                height: (window.matchMedia('(min-width: 1279px) and (max-width: 1281px)').matches ? 225 : 310),
                                fontFamily: 'inherit'
                            },
                            colors: ['#1A528E', '#2C6CB1', '#477EAB', '#7198BC', '#A3BED4'],
                            legend: {
                                position: 'bottom',
                                fontSize: '12px',
                                labels: { colors: '#475569' },
                                markers: { width: 10, height: 10 }
                            },
                            plotOptions: {
                                pie: {
                                    donut: {
                                        size: '65%'
                                    }
                                }
                            },
                            dataLabels: {
                                enabled: true,
                                formatter: function (val) {
                                    return val.toFixed(1) + "%";
                                },
                                style: {
                                    fontSize: '11px',
                                    fontWeight: '600'
                                },
                                dropShadow: { enabled: true, blur: 2, opacity: 0.6 }
                            }
                        };
                        donutChart = new ApexCharts(donutEl, donutOptions);
                        donutChart.render();
                    }
                }
            }

            // Render charts immediately if panel is visible
            renderCharts();

            // Listen for visibility changes on tab-doc-analytics
            var observer = new MutationObserver(function (mutations) {
                mutations.forEach(function (mutation) {
                    if (mutation.attributeName === 'style' && panel.style.display !== 'none') {
                        setTimeout(renderCharts, 50);
                    }
                });
            });
            observer.observe(panel, { attributes: true });

            // Clinical Reports table actions are handled by the server-backed handler above.

        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initClinicalReports);
        } else {
            initClinicalReports();
        }
    })();
</script>