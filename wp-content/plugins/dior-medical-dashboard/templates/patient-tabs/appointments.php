<section class="dior-tab-panel" id="tab-appointments">
    <!-- Breadcrumb Header -->
    <div class="mb-4" style="display:flex;justify-content:space-between;align-items:center;padding:0;">
        <div>
            <h4 class="mb-0 text-dark" id="dior-appt-main-title" style="font-size:20px;font-weight:700;">Book Appointment</h4>
        </div>

    </div>

    <!-- Subtab Navigation Bar -->
    <div class="dior-subtab-nav-bar px-0 mb-4">
        <button type="button" class="dior-subtab-pill btn active" data-appt-subtab="book">
            <i class="fas fa-calendar-plus"></i> Book Appointment
        </button>
        <button type="button" class="dior-subtab-pill btn" data-appt-subtab="today">
            <i class="fas fa-calendar-check"></i> Today Appointments
        </button>
        <button type="button" class="dior-subtab-pill btn" data-appt-subtab="upcoming">
            <i class="fas fa-clock"></i> Upcoming Appointments
        </button>
        <button type="button" class="dior-subtab-pill btn" data-appt-subtab="past">
            <i class="fas fa-history"></i> Past Appointments
        </button>
    </div>

    <?php
    // Robust date normalizer: handles Y-m-d, d-m-Y, m-d-Y, d/m/Y etc.
    if (!function_exists('dior_normalize_date')) {
        function dior_normalize_date($raw)
        {
            if (empty($raw))
                return '';
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw))
                return $raw;
            foreach (['d-m-Y', 'd/m/Y', 'd.m.Y', 'm-d-Y', 'm/d/Y'] as $fmt) {
                $dt = DateTime::createFromFormat($fmt, $raw);
                if ($dt)
                    return $dt->format('Y-m-d');
            }
            $ts = strtotime($raw);
            return $ts ? date('Y-m-d', $ts) : '';
        }
    }

    // Prepare appointment data as JSON for JS calendar
    $cal_apt_dates = [];
    $apt_total = count($appointments);
    $apt_upcoming = 0;
    $apt_completed = 0;
    $apt_video = 0;
    $today_ymd = current_time('Y-m-d');
    foreach ($appointments as $idx => $apt) {
        $a_date = !empty($apt['date']) ? $apt['date'] : (!empty($apt['appt_date']) ? $apt['appt_date'] : '');
        $a_status = !empty($apt['status']) ? $apt['status'] : 'Scheduled';
        $a_type = !empty($apt['type']) ? $apt['type'] : (!empty($apt['visit_type']) ? $apt['visit_type'] : 'Video Visit');
        $status_lc = strtolower($a_status);
        $type_lc = strtolower($a_type);
        if (strpos($type_lc, 'video') !== false || strpos($type_lc, 'telehealth') !== false) {
            $apt_video++;
        }
        if (in_array($status_lc, ['confirmed', 'scheduled', 'in-queue', 'pending', 'active']))
            $apt_upcoming++;
        if (in_array($status_lc, ['completed', 'done', 'past']))
            $apt_completed++;
        if ($a_date) {
            $ymd = dior_normalize_date($a_date);
            if ($ymd)
                $cal_apt_dates[$ymd] = true;
        }
    }
    $cal_dates_json = json_encode(array_keys($cal_apt_dates));

    // Build appointment cards JSON for JS filtering
    $apt_cards = [];

    foreach ($appointments as $idx => $apt) {
        $a_id = !empty($apt['id']) ? $apt['id'] : (!empty($apt['appt_uid']) ? $apt['appt_uid'] : 'APT-' . (1000 + $idx));
        $a_doc = !empty($apt['provider']) ? $apt['provider'] : (!empty($apt['doctor_name']) ? $apt['doctor_name'] : '—');
        $a_spec = !empty($apt['provider_spec']) ? $apt['provider_spec'] : 'Telehealth Urgent Care';
        $a_date_raw = !empty($apt['date']) ? $apt['date'] : (!empty($apt['appt_date']) ? $apt['appt_date'] : '');
        $a_time = !empty($apt['time']) ? $apt['time'] : (!empty($apt['appt_time']) ? $apt['appt_time'] : '');
        $a_status = !empty($apt['status']) ? $apt['status'] : 'Scheduled';
        $a_type = !empty($apt['type']) ? $apt['type'] : (!empty($apt['visit_type']) ? $apt['visit_type'] : 'Video Visit');
        $a_join = !empty($apt['join_url']) ? esc_url_raw($apt['join_url']) : '';
        $patient_user = wp_get_current_user();
        $patient_display_name = $patient_user ? ($patient_user->display_name ?: $patient_user->user_login) : '';
        if ($a_join && class_exists('Dior_Zoom_Meetings')) {
            $a_join = Dior_Zoom_Meetings::get_personalized_join_url($a_join, $patient_display_name);
        }
        $a_notes = !empty($apt['notes']) ? $apt['notes'] : '';
        $a_condition = !empty($apt['condition']) ? $apt['condition'] : (!empty($apt['condition_name']) ? $apt['condition_name'] : 'Telehealth Consultation');
        $a_ymd = dior_normalize_date($a_date_raw);
        $apt_cards[] = [
            'id' => $a_id,
            'doc' => $a_doc,
            'spec' => $a_spec,
            'date' => $a_date_raw,
            'ymd' => $a_ymd,
            'time' => $a_time,
            'status' => $a_status,
            'type' => $a_type,
            'join_url' => $a_join,
            'notes' => $a_notes,
            'condition' => $a_condition,
        ];
    }
    $apt_cards_json = json_encode($apt_cards, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

    ?>

    <!-- Appointment Content Area -->
    <div class="medidash-appt-wrap">

        <!-- 1. Book Appointment -->
        <div class="dior-subtab-panel" id="dior-subtab-book" style="display: block;">
            <div class="medidash-card border-0 shadow-none bg-transparent p-0 m-0 w-100">
                <div class="medidash-card-body p-0 m-0 w-100">
                    <div class="dior-hipaa-embed-container w-100 p-0 m-0" id="dior-hipaa-tab-form">
                        <?php if (shortcode_exists('hipaatizer')): ?>
                            <?php echo do_shortcode('[hipaatizer id="01a12050-38e5-74ba-967b-60dacc2bd7f7"]'); ?>
                        <?php else: ?>
                            <iframe id="dior-hipaatizer-tab-iframe"
                                src="https://app.hipaatizer.com/workflow/01a12050-38e5-74ba-967b-60dacc2bd7f7"
                                allow="microphone; camera; payment" title="HIPAAtizer Clinical Intake &amp; Booking Form"
                                style="width: 100%; max-width: 100%; min-width: 100%; height: 850px; min-height: 750px; border: none; border-radius: 10px; display: block;"
                                loading="lazy"></iframe>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Schedule Appointment (DocBooker Booking Form) -->
        <div class="dior-subtab-panel" id="dior-subtab-schedule" style="display: none;">
            <div class="medidash-card border-0 shadow-none bg-transparent p-0 m-0 w-100">
                <div class="medidash-card-body p-0 m-0 w-100">
                    <?php include DIOR_PORTAL_PATH . 'templates/docbooker-booking-form.php'; ?>
                </div>
            </div>
        </div>

        <!-- 3. Today Appointments -->
        <div class="dior-subtab-panel dior-ic-44a70a0420" id="dior-subtab-today">
            <div class="va-table-wrapper">
                <div class="va-table-wrapper">
                    <div class="docs-card">
                        <div class="docs-header-container">
                            <div class="docs-title-box">
                                <h2 class="table-title">Today's Appointments</h2>
                                <div class="docs-title-line"></div>
                            </div>
                            <div class="docs-actions-wrapper">
                                <div class="input-group input-group-sm dior-bs-search-group" style="width: 240px;">

                                    <input type="text" id="dior-today-search-input"
                                        class="form-control border-start-0 ps-0" placeholder="Search records..."
                                        aria-label="Search box" onkeyup="diorFilterTodayAppointments()">
                                </div>
                                <div class="docs-actions-group">
                                    <button type="button" aria-label="Delete selected items"
                                        class="btn btn-sm btn-danger btn" title="Delete Selected">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <button type="button" aria-label="Export to CSV" class="btn btn-sm btn-success btn"
                                        title="Export to CSV" onclick="diorDownloadTodayAppointmentsCSV()">
                                        <i class="fas fa-file-arrow-down"></i>
                                    </button>
                                    <button type="button" aria-label="Refresh data" class="btn btn-sm btn-info btn"
                                        title="Refresh Page" onclick="window.location.reload()">
                                        <i class="fas fa-rotate-right"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="docs-table-wrapper">
                            <table class="docs-table table table-hover" id="dior-today-appointments-table">
                                <thead>
                                    <tr>
                                        <th class="dior-ic-5c9987d36c">
                                            <input type="checkbox" class="master-checkbox form-check-input" aria-label="Select all today appointments"
                                                onclick="var c=this.checked;document.querySelectorAll('#dior-today-appointments-tbody .today-row-checkbox').forEach(function(x){x.checked=c;});">
                                        </th>
                                        <th>APPOINTMENT ID</th>
                                        <th>DOCTOR <i class="fas fa-sort"></i></th>
                                        <th>SPECIALIZATION <i class="fas fa-sort"></i></th>
                                        <th>DATE <i class="fas fa-sort"></i></th>
                                        <th>TIME <i class="fas fa-sort"></i></th>
                                        <th>TREATMENT <i class="fas fa-sort"></i></th>
                                        <th>CONTACT <i class="fas fa-sort"></i></th>
                                        <th>STATUS <i class="fas fa-sort"></i></th>
                                        <th>ACTIONS</th>
                                    </tr>
                                </thead>
                                <tbody id="dior-today-appointments-tbody">
                                    <?php
                                    $today_mock = [];
                                    $today_ymd = current_time('Y-m-d');
                                    foreach ((array) $appointments as $apt_row) {
                                        $date_raw = $apt_row['date'] ?? ($apt_row['appt_date'] ?? '');
                                        $date_ymd = function_exists('dior_normalize_date') ? dior_normalize_date($date_raw) : $date_raw;
                                        $status = sanitize_text_field($apt_row['status'] ?? '');
                                        if ($date_ymd !== $today_ymd || in_array(strtolower($status), ['cancelled', 'canceled'], true))
                                            continue;
                                        $today_call_enabled = Dior_Appointment_Service::is_video_call_enabled($apt_row['appt_uid'] ?? '');
                                        $today_meeting_url = $today_call_enabled && !empty($apt_row['join_url']) ? esc_url_raw($apt_row['join_url']) : '';
                                        $today_patient = wp_get_current_user();
                                        if ($today_call_enabled && empty($today_meeting_url) && class_exists('Dior_Zoom_Meetings') && !empty($apt_row['appt_uid'])) {
                                            $created_zoom = Dior_Zoom_Meetings::create_meeting_link($date_ymd, $apt_row['time'] ?? ($apt_row['appt_time'] ?? ''), $apt_row['provider'] ?? ($apt_row['doctor_name'] ?? ''));
                                            if ($created_zoom && wp_http_validate_url($created_zoom)) {
                                                $today_meeting_url = $created_zoom;
                                                global $wpdb;
                                                $wpdb->update($wpdb->prefix . 'dior_appointments', ['join_url' => esc_url_raw($created_zoom)], ['appt_uid' => $apt_row['appt_uid']]);
                                            }
                                        }
                                        if ($today_meeting_url && class_exists('Dior_Zoom_Meetings')) {
                                            $today_meeting_url = Dior_Zoom_Meetings::get_personalized_join_url(
                                                $today_meeting_url,
                                                $today_patient ? ($today_patient->display_name ?: $today_patient->user_login) : ''
                                            );
                                        }
                                        $today_mock[] = [
                                            $apt_row['provider'] ?? ($apt_row['doctor_name'] ?? '—'),
                                            $apt_row['provider_spec'] ?? '—',
                                            $date_ymd ? wp_date('M j, Y', strtotime($date_ymd)) : '—',
                                            $apt_row['time'] ?? ($apt_row['appt_time'] ?? '—'),
                                            $apt_row['condition'] ?? ($apt_row['type'] ?? ($apt_row['visit_type'] ?? '—')),
                                            $apt_row['phone'] ?? ($apt_row['contact'] ?? '—'),
                                            $status ?: 'Scheduled',
                                            '',
                                            $today_meeting_url,
                                            sanitize_text_field($apt_row['appt_uid'] ?? ($apt_row['id'] ?? '')),
                                            $date_ymd,
                                            sanitize_text_field($apt_row['time'] ?? ($apt_row['appt_time'] ?? ''))
                                        ];
                                    };
                                    foreach ($today_mock as $tm):
                                        ?>
                                        <tr data-record-id="<?php echo esc_attr($tm[9]); ?>">
                                            <td class="dior-ic-d5c209e67c">
                                                <input type="checkbox" class="master-checkbox today-row-checkbox form-check-input" aria-label="Select appointment">
                                            </td>
                                            <td><span class="cell-text appointment-id"><?php echo esc_html($tm[9] ?: '—'); ?></span></td>
                                            <td>
                                                <div class="cell-content cell-image-name">
                                                    <?php if (!empty($tm[7])): ?><img src="<?php echo esc_url($tm[7]); ?>"
                                                        alt="<?php echo esc_attr($tm[0]); ?>" class="cell-avatar"><?php endif; ?>
                                                    <span
                                                        class="cell-text doctor-name"><?php echo esc_html($tm[0]); ?></span>
                                                </div>
                                            </td>
                                            <td><span class="cell-text"><?php echo esc_html($tm[1]); ?></span></td>
                                            <td>
                                                <div class="cell-content cell-icon-text">
                                                    <i class="far fa-calendar cell-icon"></i>
                                                    <span class="cell-text"><?php echo esc_html($tm[2]); ?></span>
                                                </div>
                                            </td>
                                            <td><span class="cell-text"><?php echo esc_html($tm[3]); ?></span></td>
                                            <td><span class="cell-text"><?php echo esc_html($tm[4]); ?></span></td>
                                            <td><span class="cell-text"><?php echo esc_html($tm[5]); ?></span></td>
                                            <td>
                                                <?php
                                                $st_cls = 'status-confirm';
                                                if (strtolower($tm[6]) === 'cancelled')
                                                    $st_cls = 'status-cancelled';
                                                if (strtolower($tm[6]) === 'pending')
                                                    $st_cls = 'status-pending';
                                                ?>
                                                <span class="status-cell-text <?php echo esc_attr($st_cls); ?>"><?php echo esc_html($tm[6]); ?></span>
                                            </td>
                                            <td class="dior-ic-d5c209e67c">
                                                <div class="cell-actions">
                                                    <?php if (!empty($tm[8]) && wp_http_validate_url($tm[8]) && stripos($tm[8], 'https://') === 0): ?>
                                                        <a class="action-icon-btn edit-btn btn" href="<?php echo esc_url($tm[8]); ?>"
                                                            data-dior-meeting-join data-appt-uid="<?php echo esc_attr($tm[9]); ?>"
                                                            data-meeting-nonce="<?php echo esc_attr(wp_create_nonce('dior_meeting_started')); ?>"
                                                            target="_blank" rel="noopener noreferrer" title="Join Zoom Meeting"
                                                            aria-label="Join Zoom Meeting"><i class="fas fa-video text-success"></i></a>
                                                    <?php else: ?>
                                                        <button type="button" class="action-icon-btn edit-btn btn" disabled title="Meeting link unavailable" aria-label="Meeting link unavailable"><i class="fas fa-video text-muted"></i></button>
                                                    <?php endif; ?>
                                                    <button type="button" class="action-icon-btn edit-btn btn dior-today-reschedule"
                                                        data-appt-uid="<?php echo esc_attr($tm[9]); ?>"
                                                        data-appt-date="<?php echo esc_attr($tm[10]); ?>"
                                                        data-appt-time="<?php echo esc_attr($tm[11]); ?>"
                                                        title="Reschedule Appointment" aria-label="Reschedule Appointment">
                                                        <i class="fas fa-calendar-alt"></i>
                                                    </button>
                                                    <button type="button" class="action-icon-btn delete-btn btn dior-today-cancel"
                                                        data-appt-uid="<?php echo esc_attr($tm[9]); ?>"
                                                        title="Cancel Appointment" aria-label="Cancel Appointment">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($today_mock)): ?>
                                        <tr>
                                            <td colspan="10" class="dior-empty-state text-center text-muted py-4">
                                                <i class="far fa-calendar-xmark fs-3 d-block mb-2 text-secondary opacity-50"></i>
                                                <span class="small fw-semibold">No appointments scheduled for today.</span>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="dior-table-pagination" id="dior-today-pagination" style="display:none;"></div>

                    </div>
                </div>
            </div>


        </div>

        <!-- 3. Upcoming Appointments -->
        <div class="dior-subtab-panel dior-ic-44a70a0420" id="dior-subtab-upcoming">
            <div class="va-table-wrapper">
                <div class="va-table-wrapper">
                    <div class="docs-card">
                        <div class="docs-header-container">
                            <div class="docs-title-box">
                                <h2 class="table-title">Upcoming Appointments</h2>
                                <div class="docs-title-line"></div>
                            </div>
                            <div class="docs-actions-wrapper">
                                <div class="input-group input-group-sm dior-bs-search-group" style="width: 240px;">

                                    <input type="text" id="dior-upcoming-search-input"
                                        class="form-control border-start-0 ps-0" placeholder="Search records..."
                                        aria-label="Search box" onkeyup="diorFilterUpcomingAppointments()">
                                </div>
                                <div class="docs-actions-group">
                                    <button type="button" aria-label="Delete selected items"
                                        class="btn btn-sm btn-danger btn"
                                        id="dior-upcoming-bulk-delete-btn" title="Delete Selected">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <button type="button" aria-label="Add new record" class="btn btn-sm btn-primary btn"
                                        id="dior-upcoming-book-btn" title="Book Appointment"
                                        onclick="if(typeof window.diorSwitchApptSubTab==='function'){window.diorSwitchApptSubTab('book');}">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                    <button type="button" aria-label="Export to CSV" class="btn btn-sm btn-success btn"
                                        title="Export to CSV" onclick="diorDownloadUpcomingAppointmentsCSV()">
                                        <i class="fas fa-file-arrow-down"></i>
                                    </button>
                                    <button type="button" aria-label="Refresh data" class="btn btn-sm btn-info btn"
                                        title="Refresh Page" onclick="window.location.reload()">
                                        <i class="fas fa-rotate-right"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="docs-table-wrapper">
                            <table class="docs-table table table-hover" id="dior-upcoming-appointments-table">
                                <thead>
                                    <tr>
                                        <th class="dior-ic-5c9987d36c">
                                            <input type="checkbox" id="dior-select-all-upcoming"
                                                class="master-checkbox form-check-input"
                                                onclick="diorToggleSelectAllUpcoming(this)">
                                        </th>
                                        <th>APPOINTMENT ID</th>
                                        <th>DOCTOR <i class="fas fa-sort"></i></th>
                                        <th>DATE <i class="fas fa-sort"></i></th>
                                        <th>TIME <i class="fas fa-sort"></i></th>
                                        <th>INJURY <i class="fas fa-sort"></i></th>
                                        <th>STATUS <i class="fas fa-sort"></i></th>
                                        <th class="dior-ic-d5c209e67c">ACTIONS <i class="fas fa-sort"></i></th>
                                    </tr>
                                </thead>
                                <tbody id="dior-upcoming-appointments-tbody">
                                    <?php
                                    $upcoming_mock = [];
                                    $today_ymd = current_time('Y-m-d');
                                    foreach ((array) $appointments as $apt_row) {
                                        $date_raw = $apt_row['date'] ?? ($apt_row['appt_date'] ?? '');
                                        $date_ymd = function_exists('dior_normalize_date') ? dior_normalize_date($date_raw) : $date_raw;
                                        $status = sanitize_text_field($apt_row['status'] ?? 'Scheduled');
                                        if (!$date_ymd || $date_ymd < $today_ymd || in_array(strtolower($status), ['cancelled', 'canceled', 'completed', 'done'], true))
                                            continue;
                                        $patient_call_enabled = Dior_Appointment_Service::is_video_call_enabled($apt_row['appt_uid'] ?? '');
                                        $patient_meeting_url = $patient_call_enabled && !empty($apt_row['join_url']) ? esc_url_raw($apt_row['join_url']) : '';
                                        $patient_user = wp_get_current_user();
                                        if ($patient_call_enabled && empty($patient_meeting_url) && class_exists('Dior_Zoom_Meetings') && !empty($apt_row['appt_uid'])) {
                                            $created_zoom = Dior_Zoom_Meetings::create_meeting_link($date_ymd, $apt_row['time'] ?? ($apt_row['appt_time'] ?? ''), $apt_row['provider'] ?? ($apt_row['doctor_name'] ?? ''));
                                            if ($created_zoom && wp_http_validate_url($created_zoom)) {
                                                $patient_meeting_url = $created_zoom;
                                                global $wpdb;
                                                $wpdb->update($wpdb->prefix . 'dior_appointments', ['join_url' => esc_url_raw($created_zoom)], ['appt_uid' => $apt_row['appt_uid']]);
                                            }
                                        }
                                        if ($patient_meeting_url && class_exists('Dior_Zoom_Meetings')) {
                                            $patient_meeting_url = Dior_Zoom_Meetings::get_personalized_join_url($patient_meeting_url, $patient_user ? ($patient_user->display_name ?: $patient_user->user_login) : '');
                                        }
                                        $upcoming_mock[] = [
                                            $apt_row['provider'] ?? ($apt_row['doctor_name'] ?? '—'),
                                            wp_date('M j, Y', strtotime($date_ymd)),
                                            $apt_row['time'] ?? ($apt_row['appt_time'] ?? '—'),
                                            $apt_row['condition'] ?? ($apt_row['type'] ?? ($apt_row['visit_type'] ?? '—')),
                                            $status,
                                            $apt_row['notes'] ?? '—',
                                            $patient_meeting_url,
                                            sanitize_text_field($apt_row['appt_uid'] ?? ($apt_row['id'] ?? '')),
                                            $date_ymd,
                                            sanitize_text_field($apt_row['time'] ?? ($apt_row['appt_time'] ?? ''))
                                        ];
                                    };
                                    foreach ($upcoming_mock as $um):
                                        ?>
                                        <tr data-record-id="<?php echo esc_attr($um[7] ?? ''); ?>">
                                            <td class="dior-ic-d5c209e67c">
                                                <input type="checkbox"
                                                    class="master-checkbox upcoming-row-checkbox form-check-input"
                                                    onclick="diorUpdateUpcomingSelectedCount()">
                                            </td>
                                            <td><span class="cell-text appointment-id"><?php echo esc_html($um[7] ?: '—'); ?></span></td>
                                            <td>
                                                <span class="cell-text doctor-name"><?php echo esc_html($um[0]); ?></span>
                                            </td>
                                            <td>
                                                <div class="cell-content cell-icon-text">
                                                    <i class="far fa-calendar cell-icon"></i>
                                                    <span class="cell-text"><?php echo esc_html($um[1]); ?></span>
                                                </div>
                                            </td>
                                            <td><span class="cell-text"><?php echo esc_html($um[2]); ?></span></td>
                                            <td><span class="cell-text"><?php echo esc_html($um[3]); ?></span></td>
                                            <td>
                                                <?php
                                                $st_cls = 'status-upcoming';
                                                if (strtolower($um[4]) === 'completed')
                                                    $st_cls = 'status-completed';
                                                if (strtolower($um[4]) === 'cancelled')
                                                    $st_cls = 'status-cancelled';
                                                ?>
                                                <span
                                                    class="status-cell-text <?php echo $st_cls; ?>"><?php echo esc_html($um[4]); ?></span>
                                            </td>
                                            <td class="dior-ic-d5c209e67c">
                                                <div class="cell-actions">
                                                    <?php if (!empty($um[6]) && wp_http_validate_url($um[6]) && stripos($um[6], 'https://') === 0): ?>
                                                        <a class="action-icon-btn edit-btn btn" href="<?php echo esc_url($um[6]); ?>" data-dior-meeting-join data-appt-uid="<?php echo esc_attr($um[7] ?? ''); ?>" data-meeting-nonce="<?php echo esc_attr(wp_create_nonce('dior_meeting_started')); ?>" target="_blank" rel="noopener noreferrer" title="Join Zoom Meeting" aria-label="Join Zoom Meeting"><i class="fas fa-video text-success"></i></a>
                                                    <?php else: ?>
                                                        <button type="button" class="action-icon-btn edit-btn btn" disabled title="Meeting link unavailable" aria-label="Meeting link unavailable"><i class="fas fa-video text-muted"></i></button>
                                                    <?php endif; ?>
                                                    <button type="button" class="action-icon-btn edit-btn btn dior-today-reschedule"
                                                        data-appt-uid="<?php echo esc_attr($um[7] ?? ''); ?>"
                                                        data-appt-date="<?php echo esc_attr($um[8] ?? ''); ?>"
                                                        data-appt-time="<?php echo esc_attr($um[9] ?? ''); ?>"
                                                        title="Reschedule Appointment" aria-label="Reschedule Appointment">
                                                        <i class="fas fa-calendar-alt"></i>
                                                    </button>
                                                    <button type="button" class="action-icon-btn delete-btn btn dior-today-cancel"
                                                        data-appt-uid="<?php echo esc_attr($um[7] ?? ''); ?>"
                                                        title="Cancel Appointment" aria-label="Cancel Appointment">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($upcoming_mock)): ?>
                                        <tr>
                                            <td colspan="9" class="dior-empty-state text-center text-muted py-4">
                                                <i class="far fa-calendar-xmark fs-3 d-block mb-2 text-secondary opacity-50"></i>
                                                <span class="small fw-semibold">No upcoming appointments found.</span>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="dior-table-pagination" id="dior-upcoming-pagination" style="display:none;"></div>
                    </div>
                </div>
            </div>


        </div>

        <!-- 4. Past Appointments -->
        <!-- 4. Past Appointments -->
        <div class="dior-subtab-panel dior-ic-44a70a0420" id="dior-subtab-past">
            <div class="va-table-wrapper">
                <div class="va-table-wrapper">
                    <div class="docs-card">
                        <div class="docs-header-container">
                            <div class="docs-title-box">
                                <h2 class="table-title">Past Appointments</h2>
                                <div class="docs-title-line"></div>
                            </div>
                            <div class="docs-actions-wrapper">
                                <div class="input-group input-group-sm dior-bs-search-group" style="width: 240px;">

                                    <input type="text" id="dior-past-search-input"
                                        class="form-control border-start-0 ps-0" placeholder="Search records..."
                                        aria-label="Search box" onkeyup="diorFilterPastAppointments()">
                                </div>
                                <div class="docs-actions-group">
                                    <button type="button" aria-label="Delete selected items"
                                        class="btn btn-sm btn-danger btn" title="Delete Selected">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <button type="button" aria-label="Export to CSV" class="btn btn-sm btn-success btn"
                                        title="Export to CSV" onclick="diorDownloadPastAppointmentsCSV()">
                                        <i class="fas fa-file-arrow-down"></i>
                                    </button>
                                    <button type="button" aria-label="Refresh data" class="btn btn-sm btn-info btn"
                                        title="Refresh Page" onclick="window.location.reload()">
                                        <i class="fas fa-rotate-right"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="docs-table-wrapper">
                            <table class="docs-table table table-hover" id="dior-past-appointments-table">
                                <thead>
                                    <tr>
                                        <th class="dior-ic-5c9987d36c">
                                            <input type="checkbox" class="master-checkbox form-check-input" aria-label="Select all past appointments"
                                                onclick="var c=this.checked;document.querySelectorAll('#dior-past-appointments-tbody .past-row-checkbox').forEach(function(x){x.checked=c;});">
                                        </th>
                                        <th>APPOINTMENT ID</th>
                                        <th>DOCTOR <i class="fas fa-sort"></i></th>
                                        <th>DATE <i class="fas fa-sort"></i></th>
                                        <th>TIME <i class="fas fa-sort"></i></th>
                                        <th>EMAIL <i class="fas fa-sort"></i></th>
                                        <th>MOBILE <i class="fas fa-sort"></i></th>
                                        <th>INJURY <i class="fas fa-sort"></i></th>
                                        <th>TYPE <i class="fas fa-sort"></i></th>
                                        <th>NEXT APPOINTMENT <i class="fas fa-sort"></i></th>
                                    </tr>
                                </thead>
                                <tbody id="dior-past-appointments-tbody">
                                    <?php
                                    $past_mock = [];
                                    $today_ymd = current_time('Y-m-d');
                                    foreach ((array) $appointments as $apt_row) {
                                        $date_raw = $apt_row['date'] ?? ($apt_row['appt_date'] ?? '');
                                        $date_ymd = function_exists('dior_normalize_date') ? dior_normalize_date($date_raw) : $date_raw;
                                        $status = sanitize_text_field($apt_row['status'] ?? '');
                                        if (!$date_ymd || ($date_ymd >= $today_ymd && !in_array(strtolower($status), ['completed', 'done', 'past', 'cancelled', 'canceled'], true)))
                                            continue;
                                        $past_mock[] = [
                                            $apt_row['provider'] ?? ($apt_row['doctor_name'] ?? '—'),
                                            wp_date('M j, Y', strtotime($date_ymd)),
                                            $apt_row['time'] ?? ($apt_row['appt_time'] ?? '—'),
                                            $apt_row['email'] ?? '—',
                                            $apt_row['phone'] ?? '—',
                                            $apt_row['condition'] ?? '—',
                                            $apt_row['type'] ?? ($apt_row['visit_type'] ?? 'Consultation'),
                                            '—',
                                            '',
                                            sanitize_text_field($apt_row['appt_uid'] ?? ($apt_row['id'] ?? '')),
                                            $status,
                                            $date_ymd,
                                            sanitize_text_field($apt_row['time'] ?? ($apt_row['appt_time'] ?? ''))
                                        ];
                                    };
                                    foreach ($past_mock as $pm):
                                        ?>
                                        <tr data-record-id="<?php echo esc_attr($pm[9]); ?>">
                                            <td class="dior-ic-d5c209e67c">
                                                <input type="checkbox" class="master-checkbox past-row-checkbox form-check-input" aria-label="Select past appointment">
                                            </td>
                                            <td><span class="cell-text appointment-id"><?php echo esc_html($pm[9] ?: '—'); ?></span></td>
                                            <td>
                                                <div class="cell-content cell-image-name">
                                                    <?php if (!empty($pm[8])): ?><img src="<?php echo esc_url($pm[8]); ?>"
                                                        alt="<?php echo esc_attr($pm[0]); ?>" class="cell-avatar"><?php endif; ?>
                                                    <span
                                                        class="cell-text doctor-name"><?php echo esc_html($pm[0]); ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="cell-content cell-icon-text">
                                                    <i class="far fa-calendar cell-icon"></i>
                                                    <span class="cell-text"><?php echo esc_html($pm[1]); ?></span>
                                                </div>
                                            </td>
                                            <td><span class="cell-text"><?php echo esc_html($pm[2]); ?></span></td>
                                            <td><span class="cell-text"><?php echo esc_html($pm[3]); ?></span></td>
                                            <td><span class="cell-text"><?php echo esc_html($pm[4]); ?></span></td>
                                            <td><span class="cell-text"><?php echo esc_html($pm[5]); ?></span></td>
                                            <td><span class="cell-text"><?php echo esc_html($pm[6]); ?></span></td>
                                            <td>
                                                <div class="cell-actions">
                                                    <button type="button"
                                                        class="action-icon-btn edit-btn btn dior-today-reschedule"
                                                        data-appt-uid="<?php echo esc_attr($pm[9]); ?>"
                                                        data-appt-date="<?php echo esc_attr($pm[11]); ?>"
                                                        data-appt-time="<?php echo esc_attr($pm[12]); ?>"
                                                        title="Reschedule Appointment" aria-label="Reschedule Appointment">
                                                        <i class="fas fa-calendar-alt"></i>
                                                    </button>
                                                    <button type="button"
                                                        class="action-icon-btn delete-btn btn dior-patient-delete-appointment"
                                                        data-appt-uid="<?php echo esc_attr($pm[9]); ?>"
                                                        title="Delete Appointment" aria-label="Delete Appointment">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($past_mock)): ?>
                                        <tr>
                                            <td colspan="10" class="dior-empty-state text-center text-muted py-4">
                                                <i class="far fa-calendar-xmark fs-3 d-block mb-2 text-secondary opacity-50"></i>
                                                <span class="small fw-semibold">No past appointments found.</span>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="dior-table-pagination" id="dior-past-pagination" style="display:none;"></div>
                    </div>
                </div>
            </div>

        </div>

    </div>

    <script>
        window.dior_inline_appts_data = <?php echo $apt_cards_json; ?>;
        if (typeof window.diorInitBootstrapCalendar === 'function') {
            window.diorInitBootstrapCalendar();
        }
    </script>


</section>
<!-- ============================================================== -->
<!-- 3. PAYMENTS & INVOICES TAB -->
<!-- ============================================================== -->