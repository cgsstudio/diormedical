<?php
/**
 * All Patients Tab — Dynamic, DB-connected
 * Actions: Edit Status (popup), Delete, Bulk Delete
 */
global $wpdb;
$nonce = wp_create_nonce('dior_doctor_nonce');
$ajax_url = admin_url('admin-ajax.php');
$doctor_id = get_current_user_id();

// Build one complete patient list from the plugin table, legacy patient registry,
// and WordPress patient accounts. Email is used to prevent duplicate entries.
$patients = [];
$seen_emails = [];
$deleted_emails = [];
$patients_table = $wpdb->prefix . 'dior_patients';
$legacy_table = $wpdb->prefix . 'wpddb_patients';

// Every displayed patient must still have a real WordPress user account.
// A stale plugin/legacy database row is ignored after its WP user is deleted.
$add_patient = static function (array $row) use (&$patients, &$seen_emails, &$deleted_emails): void {
    $email = strtolower(trim((string) ($row['email'] ?? '')));
    $user_id = absint($row['user_id'] ?? 0);
    $wp_user = $user_id ? get_user_by('id', $user_id) : false;
    if (!$wp_user && $email !== '') {
        $wp_user = get_user_by('email', $email);
    }
    if (!$wp_user) {
        return;
    }
    if (array_intersect(['doctor', 'administrator'], (array) $wp_user->roles)) {
        return;
    }
    $email = strtolower(trim((string) $wp_user->user_email));
    if ($email === '' || isset($deleted_emails[$email]) || isset($seen_emails[$email])) {
        return;
    }
    $row['user_id'] = (int) $wp_user->ID;
    $row['email'] = (string) $wp_user->user_email;
    $patients[] = $row;
    $seen_emails[$email] = true;
};

// Read deleted email addresses first so deleted patients are never re-added
// from another source as active records.
if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $patients_table)) === $patients_table) {
    $deleted_rows = $wpdb->get_results(
        "SELECT email FROM {$patients_table} WHERE status = 'deleted' AND email <> ''",
        ARRAY_A
    );
    foreach ((array) $deleted_rows as $deleted_row) {
        $email = strtolower(trim((string) ($deleted_row['email'] ?? '')));
        if ($email !== '') {
            $deleted_emails[$email] = true;
        }
    }

    $plugin_patients = $wpdb->get_results(
        "SELECT * FROM {$patients_table} WHERE status IS NULL OR status <> 'deleted' ORDER BY created_at DESC, id DESC",
        ARRAY_A
    );
    foreach ((array) $plugin_patients as $row) {
        $add_patient($row);
    }
}

// Add legacy registry records that are not already represented above.
if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $legacy_table)) === $legacy_table) {
    $legacy_patients = $wpdb->get_results("SELECT * FROM {$legacy_table} ORDER BY id DESC", ARRAY_A);
    foreach ((array) $legacy_patients as $row) {
        $email = strtolower(trim((string) ($row['email'] ?? '')));
        $linked_user = $email !== '' ? get_user_by('email', $email) : false;
        if ($linked_user && (in_array('doctor', (array) $linked_user->roles, true) || in_array('administrator', (array) $linked_user->roles, true))) {
            continue;
        }
        $full_name = trim((string) ($row['full_name'] ?? ''));
        $name_parts = preg_split('/\\s+/', $full_name, 2);
        $add_patient([
            'user_id' => $linked_user ? (int) $linked_user->ID : 0,
            'patient_uid' => (string) ($row['patient_code'] ?? ''),
            'first_name' => (string) ($name_parts[0] ?? $full_name),
            'last_name' => (string) ($name_parts[1] ?? ''),
            'email' => (string) ($row['email'] ?? ''),
            'phone' => (string) ($row['phone'] ?? ''),
            'dob' => (string) ($row['dob'] ?? ''),
            'gender' => (string) ($row['gender'] ?? ''),
            'blood_group' => '',
            'address' => (string) ($row['address'] ?? ''),
            'status' => 'active',
            'avatar_url' => $linked_user ? (string) get_user_meta($linked_user->ID, 'dior_profile_image', true) : '',
            'created_at' => '',
            'source' => 'legacy',
        ]);
    }
}

// Include patient/subscriber/customer accounts even if they have not yet been
// copied into either patient registry table.
$patient_users = get_users([
    'role__in' => ['patient', 'subscriber', 'customer'],
    'number' => 500,
    'orderby' => 'registered',
    'order' => 'DESC',
]);
foreach ($patient_users as $user) {
    $email = strtolower(trim((string) $user->user_email));
    if ($email !== '' && isset($deleted_emails[$email])) {
        continue;
    }
    $first_name = (string) get_user_meta($user->ID, 'first_name', true);
    $last_name = (string) get_user_meta($user->ID, 'last_name', true);
    $add_patient([
        'user_id' => (int) $user->ID,
        'patient_uid' => (string) (get_user_meta($user->ID, 'patient_id', true) ?: ('DM-' . (10000 + (int) $user->ID))),
        'first_name' => $first_name ?: (string) $user->display_name,
        'last_name' => $last_name,
        'email' => (string) $user->user_email,
        'phone' => (string) get_user_meta($user->ID, 'phone', true),
        'gender' => (string) get_user_meta($user->ID, 'gender', true),
        'blood_group' => (string) get_user_meta($user->ID, 'blood_group', true),
        'address' => (string) get_user_meta($user->ID, 'address', true),
        'status' => (string) (get_user_meta($user->ID, 'dior_patient_status', true) ?: 'active'),
        'avatar_url' => (string) get_user_meta($user->ID, 'dior_profile_image', true),
        'created_at' => (string) $user->user_registered,
        'source' => 'wordpress',
    ]);
}

usort($patients, static function ($a, $b) {
    return strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? ''));
});
$status_badges = [
    'active' => 'va-badge-completed',
    'inactive' => 'va-badge-pending',
    'blocked' => 'va-badge-cancelled',
];
?>
<section class="dior-tab-panel" id="tab-doc-patients-all" style="display:none;">
    <div class="mb-4" style="display:flex;justify-content:space-between;align-items:center;">
        <div>
            <h4 class="mb-0 text-dark" style="font-size:20px;font-weight:700;">All Patients</h4>
        </div>
        <div>
            <ul class="va-breadcrumb-list">
                <li><a href="#"><i class="fas fa-house" style="font-size:14px;color:#1A528E;"></i></a></li>
                <li><span style="color:#94A3B8;">/</span></li>
                <li><a href="javascript:void(0)">Patients</a></li>
                <li><span style="color:#94A3B8;">/</span></li>
                <li class="active"><span>All Patients</span></li>
            </ul>
        </div>
    </div>

    <!-- Subtab Navigation Bar -->
    <div class="dior-subtab-nav-bar px-1 mb-4">
        <button type="button" class="dior-subtab-pill btn active" data-doc-tab="doc-patients-all" onclick="if(typeof diorDocSwitchTab==='function') diorDocSwitchTab('doc-patients-all');">
            <i class="fas fa-users"></i> All Patients
        </button>
        <button type="button" class="dior-subtab-pill btn" data-doc-tab="doc-patients-add" onclick="if(typeof diorDocSwitchTab==='function') diorDocSwitchTab('doc-patients-add');">
            <i class="fas fa-user-plus"></i> Add Patient
        </button>
        <button type="button" class="dior-subtab-pill btn" data-doc-tab="doc-patients-edit" onclick="if(typeof diorDocSwitchTab==='function') diorDocSwitchTab('doc-patients-edit');">
            <i class="fas fa-user-pen"></i> Edit Patient
        </button>
        <button type="button" class="dior-subtab-pill btn" data-doc-tab="doc-patients-records" onclick="if(typeof diorDocSwitchTab==='function') diorDocSwitchTab('doc-patients-records');">
            <i class="fas fa-clipboard-user"></i> Patient Records
        </button>
        <button type="button" class="dior-subtab-pill btn" data-doc-tab="doc-patients-profile" onclick="if(typeof diorDocSwitchTab==='function') diorDocSwitchTab('doc-patients-profile');">
            <i class="fas fa-id-card"></i> Patient Profile
        </button>
    </div>

    <div class="section-body">
        <div class="view-appointment-card">
            <div class="va-header-container">
                <div class="va-title-box">
                    <h2><i class="fas fa-users text-primary me-2"></i>All Patients</h2>
                    <div class="va-title-line"></div>
                </div>
                <div class="va-actions-wrapper">
                    <div class="input-group input-group-sm dior-bs-search-group" style="width: 240px;">

                        <input type="text" id="ap-search" class="form-control border-start-0 ps-0"
                            placeholder="Search patients...">
                    </div>
                    <div class="va-actions-group">
                        <button class="va-icon-btn va-btn-info btn" id="ap-refresh-btn" title="Refresh">
                            <i class="fas fa-rotate-right"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="va-table-wrapper">
                <table class="va-table table table-hover" id="ap-patients-table">
                    <thead>
                        <tr>
                            <th>Name <i class="fas fa-sort"></i></th>
                            <th>Patient ID</th>
                            <th>Phone <i class="fas fa-sort"></i></th>
                            <th>Gender <i class="fas fa-sort"></i></th>
                            <th>Blood Group</th>
                            <th>Address</th>
                            <th>Status <i class="fas fa-sort"></i></th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="ap-patients-tbody">
                        <?php if (!empty($patients)): ?>
                            <?php foreach ($patients as $p):
                                $name = esc_html(trim(($p['first_name'] ?? '') . ' ' . ($p['last_name'] ?? ''))) ?: 'Unknown';
                                $pid = (int) ($p['user_id'] ?? 0);
                                $puid = esc_html($p['patient_uid'] ?? '');
                                $phone = esc_html($p['phone'] ?? '—');
                                $gender = esc_html(ucfirst($p['gender'] ?? '—'));
                                $blood = esc_html($p['blood_group'] ?? '—');
                                $address = esc_html($p['address'] ?? '—');
                                $status = $p['status'] ?? 'active';
                                $badge = $status_badges[$status] ?? 'va-badge-pending';
                                $avatar = esc_url($p['avatar_url'] ?? '');
                                ?>
                                <tr data-patient-id="<?php echo $pid; ?>">
                                    <td>
                                        <div class="va-user-profile">
                                            <img src="<?php echo $avatar ?: 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=random'; ?>"
                                                onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($name); ?>&background=random'"
                                                class="va-user-avatar" alt="<?php echo $name; ?>">
                                            <span class="va-user-name"><?php echo $name; ?></span>
                                        </div>
                                    </td>
                                    <td><code
                                            style="font-size:12px;background:#f1f5f9;padding:2px 6px;border-radius:4px;color:#0F172A;"><?php echo $puid; ?></code>
                                    </td>
                                    <td><span class="va-patient-field-value"><i class="fas fa-phone va-icon-blue"></i><span><?php echo $phone; ?></span></span></td>
                                    <td><span class="va-patient-field-value"><?php echo ($gender === 'Male' || $gender === 'male') ? '<i class="fas fa-mars va-icon-blue"></i> Male' : (($gender === 'Female' || $gender === 'female') ? '<i class="fas fa-venus va-icon-pink"></i> Female' : $gender); ?></span></td>
                                    <td><?php echo $blood; ?></td>
                                    <td style="max-width:130px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"
                                        title="<?php echo htmlspecialchars($address); ?>"><?php echo $address; ?></td>
                                    <td><span
                                            class="va-badge <?php echo $badge; ?> ap-status-badge"><?php echo ucfirst($status); ?></span>
                                    </td>
                                    <td>
                                        <div class="va-row-actions">

                                            <button class="va-action-btn-sm va-btn-edit btn"
                                                data-patient-id="<?php echo $pid; ?>"
                                                onclick="if(typeof window.diorEditPatient==='function'){window.diorEditPatient('<?php echo $pid; ?>');}else{window.diorSelectedPatientId='<?php echo $pid; ?>';if(typeof window.diorDocSwitchTab==='function')window.diorDocSwitchTab('doc-patients-edit');}"
                                                title="Edit Patient Profile">
                                                <i class="fas fa-user-pen"></i>
                                            </button>
                                            <button class="va-action-btn-sm va-btn-view btn"
                                                data-patient-id="<?php echo $pid; ?>"
                                                onclick="window.diorSelectedPatientId='<?php echo $pid; ?>';if(typeof window.diorSwitchTab==='function')window.diorSwitchTab('doc-patients-profile');if(typeof window.diorLoadPatientProfile==='function')window.diorLoadPatientProfile('<?php echo $pid; ?>');"
                                                title="View Profile">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" style="text-align:center;padding:40px;color:#94a3b8;">No patients found.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination footer: required by the existing patient-list pagination script. -->
            <div id="ap-pagination" class="dior-pagination-bar" style="display:flex;">
                <div id="ap-showing-info" class="dior-pagination-info">Loading patients...</div>
                <div id="ap-pagination-nav" class="dior-pagination-nav" aria-label="Patient list pagination"></div>
            </div>

        </div>
    </div>
</section>

<!-- Edit Status Modal -->
<div id="ap-edit-status-modal"
    style="display:none;position:fixed;inset:0;z-index:99999;background:rgba(0,0,0,0.5);align-items:center;justify-content:center;">
    <div
        style="background:#fff;border-radius:16px;padding:32px;width:380px;max-width:95vw;box-shadow:0 20px 60px rgba(0,0,0,0.2);">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
            <h3 style="margin:0;font-size:18px;font-weight:700;color:#1e293b;"><i class="fas fa-pen"></i>Update Status
            </h3>
            <button onclick="document.getElementById('ap-edit-status-modal').style.display='none'"
                style="background:none;border:none;font-size:20px;cursor:pointer;color:#94a3b8;">&times;</button>
        </div>
        <p id="ap-edit-patient-name" style="color:#64748b;font-size:14px;margin:0 0 16px;"></p>
        <input type="hidden" id="ap-edit-patient-id">
        <div>
            <label style="font-size:13px;font-weight:600;color:#374151;display:block;margin-bottom:6px;">New
                Status</label>
            <select id="ap-edit-status-select"
                style="width:100%;padding:10px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:14px;color:#374151;">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
                <option value="blocked">Blocked</option>
            </select>
        </div>
        <div style="display:flex;gap:10px;margin-top:24px;justify-content:flex-end;">
            <button onclick="document.getElementById('ap-edit-status-modal').style.display='none'"
                style="padding:10px 20px;border:1px solid #e2e8f0;border-radius:8px;background:#f8fafc;color:#64748b;font-size:14px;cursor:pointer;">
                Cancel
            </button>
            <button id="ap-save-status-btn"
                style="padding:10px 24px;border:none;border-radius:8px;background:linear-gradient(135deg,#1A528E,#7c3aed);color:#fff;font-size:14px;font-weight:600;cursor:pointer;">
                <i class="fas fa-check" style="margin-right:6px;"></i>Save Status
            </button>
        </div>
    </div>
</div>

<script>
    (function () {
        var ajaxUrl = '<?php echo esc_js($ajax_url); ?>';
        var nonce = '<?php echo esc_js($nonce); ?>';
        var perPage = 10;
        var currentPage = 1;
        var allRows;
        var filteredRows = [];

        function init() {
            allRows = Array.from(document.querySelectorAll('#ap-patients-tbody tr[data-patient-id]'));
            filteredRows = allRows.slice();
            renderPage(1);
            // Search
            document.getElementById('ap-search').addEventListener('input', applyFilters);
            // Select all
            document.getElementById('ap-select-all').addEventListener('change', function () {
                document.querySelectorAll('.ap-row-check').forEach(function (cb) { cb.checked = this.checked; }, this);
                updateBulkBtn();
            });
            document.getElementById('ap-patients-tbody').addEventListener('change', function (e) {
                if (e.target.classList.contains('ap-row-check')) updateBulkBtn();
            });
            // Edit status
            document.getElementById('ap-patients-tbody').addEventListener('click', function (e) {
                var btn = e.target.closest('.ap-edit-status-btn');
                if (!btn) return;
                document.getElementById('ap-edit-patient-id').value = btn.dataset.id;
                document.getElementById('ap-edit-patient-name').textContent = 'Patient: ' + btn.dataset.name;
                document.getElementById('ap-edit-status-select').value = btn.dataset.status;
                document.getElementById('ap-edit-status-modal').style.display = 'flex';
            });
            // Save status
            document.getElementById('ap-save-status-btn').addEventListener('click', function () {
                var btn = this;
                btn.disabled = true;
                var data = new FormData();
                data.append('action', 'dior_doc_patient_status');
                data.append('nonce', nonce);
                data.append('patient_id', document.getElementById('ap-edit-patient-id').value);
                data.append('status', document.getElementById('ap-edit-status-select').value);
                fetch(ajaxUrl, { method: 'POST', body: data })
                    .then(function (r) { return r.json(); })
                    .then(function (res) {
                        if (res.success) {
                            document.getElementById('ap-edit-status-modal').style.display = 'none';
                            location.reload();
                        } else {
                            Swal.fire({ icon: 'error', title: 'Update Failed', text: res.data && res.data.message ? res.data.message : 'Update failed.' });
                        }
                    }).finally(function () { btn.disabled = false; });
            });
            // Refresh
            document.getElementById('ap-refresh-btn').addEventListener('click', function () { location.reload(); });
        }

        function updateBulkBtn() {
            var any = Array.from(document.querySelectorAll('.ap-row-check')).some(function (cb) { return cb.checked; });
            document.getElementById('ap-bulk-delete-btn').style.display = any ? 'flex' : 'none';
        }

        function applyFilters() {
            var search = document.getElementById('ap-search').value.toLowerCase().trim();
            filteredRows = allRows.filter(function (row) {
                return !search || row.textContent.toLowerCase().indexOf(search) !== -1;
            });
            renderPage(1);
        }

        function getVisibleRows() { return filteredRows; }

        function renderPage(page) {
            currentPage = page;
            var visible = getVisibleRows();
            var total = visible.length;
            var start = (page - 1) * perPage;
            allRows.forEach(function (r) { r.style.display = 'none'; });
            visible.slice(start, start + perPage).forEach(function (r) { r.style.display = ''; });
            var infoEl = document.getElementById('ap-showing-info');
            if (infoEl) {
                infoEl.textContent = 'Showing ' + (total ? start + 1 : 0) + ' to ' + Math.min(start + perPage, total) + ' of ' + total + ' entries';
            }
            renderPagination(total);
        }

        function renderPagination(total) {
            var pages = Math.ceil(total / perPage);
            var nav = document.getElementById('ap-pagination-nav');
            if (!nav) return;
            nav.innerHTML = '';
            if (pages <= 1) return;

            function addButton(label, target, active, disabled, title) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'dior-page-btn' + (active ? ' active' : '');
                btn.innerHTML = label;
                btn.disabled = !!disabled;
                if (title) btn.title = title;
                if (!disabled) btn.addEventListener('click', function () { renderPage(target); });
                nav.appendChild(btn);
            }

            addButton('<i class="fa-solid fa-chevron-left" style="font-size:11px;"></i>', currentPage - 1, false, currentPage === 1, 'Previous Page');
            if (pages <= 7) {
                for (var i = 1; i <= pages; i++) addButton(String(i), i, i === currentPage, false, 'Page ' + i);
            } else {
                for (var j = 1; j <= pages; j++) {
                    if (j === 1 || j === pages || (j >= currentPage - 1 && j <= currentPage + 1)) {
                        addButton(String(j), j, j === currentPage, false, 'Page ' + j);
                    } else if (j === currentPage - 2 || j === currentPage + 2) {
                        var dots = document.createElement('span');
                        dots.textContent = '...';
                        dots.style.cssText = 'padding:0 4px;color:#94A3B8;font-size:12px;';
                        nav.appendChild(dots);
                    }
                }
            }
            addButton('<i class="fa-solid fa-chevron-right" style="font-size:11px;"></i>', currentPage + 1, false, currentPage === pages, 'Next Page');
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', init);
        } else { init(); }
    })();
</script>

<style id="dior-patient-tabs-mobile-fix">
@media (max-width: 767.98px) {
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all .dior-subtab-nav-bar,
  #dior-doctor-app #dior-doc-content #tab-doc-patients-add .dior-subtab-nav-bar,
  #dior-doctor-app #dior-doc-content #tab-doc-patients-edit .dior-subtab-nav-bar,
  #dior-doctor-app #dior-doc-content #tab-doc-patients-profile .dior-subtab-nav-bar {
    display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;
    grid-auto-flow:row!important;align-items:stretch!important;gap:8px!important;
    width:100%!important;max-width:100%!important;padding:0!important;margin:0 0 16px!important;
  }
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all .dior-subtab-nav-bar > .dior-subtab-pill,
  #dior-doctor-app #dior-doc-content #tab-doc-patients-add .dior-subtab-nav-bar > .dior-subtab-pill,
  #dior-doctor-app #dior-doc-content #tab-doc-patients-edit .dior-subtab-nav-bar > .dior-subtab-pill,
  #dior-doctor-app #dior-doc-content #tab-doc-patients-profile .dior-subtab-nav-bar > .dior-subtab-pill {
    display:flex!important;align-items:center!important;justify-content:center!important;
    width:100%!important;min-width:0!important;min-height:40px!important;margin:0!important;
    padding:9px 7px!important;white-space:normal!important;text-align:center!important;
    line-height:1.25!important;box-sizing:border-box!important;
  }
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all .dior-subtab-nav-bar > .dior-subtab-pill:last-child,
  #dior-doctor-app #dior-doc-content #tab-doc-patients-add .dior-subtab-nav-bar > .dior-subtab-pill:last-child,
  #dior-doctor-app #dior-doc-content #tab-doc-patients-edit .dior-subtab-nav-bar > .dior-subtab-pill:last-child,
  #dior-doctor-app #dior-doc-content #tab-doc-patients-profile .dior-subtab-nav-bar > .dior-subtab-pill:last-child {
    grid-column:1/-1!important;
  }
}
</style>



<style id="dior-all-patients-mobile-cards">
/* All Patients: convert the wide data table into appointment-style cards on phones.
   Desktop/tablet markup and the existing table/JS interactions remain unchanged. */
@media (max-width: 767.98px) {
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all .va-table-wrapper {
    width:100%!important;
    max-width:100%!important;
    overflow-x:visible!important;
    overflow-y:visible!important;
    border:0!important;
    border-radius:0 0 14px 14px!important;
    padding:0 10px 12px!important;
    box-sizing:border-box!important;
  }
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all #ap-patients-table,
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all #ap-patients-table tbody {
    display:block!important;
    width:100%!important;
    min-width:0!important;
    margin:0!important;
    border:0!important;
    border-collapse:separate!important;
    border-spacing:0 10px!important;
    table-layout:auto!important;
  }
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all #ap-patients-table thead {
    display:none!important;
  }
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all #ap-patients-tbody tr[data-patient-id] {
    position:relative!important;
    display:flex!important;
    flex-direction:column!important;
    width:100%!important;
    min-width:0!important;
    margin:0 0 10px!important;
    padding:12px 13px!important;
    overflow:hidden!important;
    background:#fff!important;
    border:1px solid #dce5ef!important;
    border-radius:14px!important;
    box-shadow:0 2px 8px rgba(15,43,76,.045)!important;
    box-sizing:border-box!important;
  }
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all #ap-patients-tbody tr[data-patient-id] > td {
    display:flex!important;
    align-items:center!important;
    justify-content:space-between!important;
    gap:12px!important;
    width:100%!important;
    min-width:0!important;
    max-width:none!important;
    min-height:34px!important;
    padding:7px 0!important;
    overflow:visible!important;
    border:0!important;
    border-bottom:1px solid #edf1f6!important;
    background:transparent!important;
    text-align:right!important;
    white-space:normal!important;
    box-sizing:border-box!important;
  }
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all #ap-patients-tbody tr[data-patient-id] > td:nth-child(1) {
    position:absolute!important;
    top:12px!important;
    right:12px!important;
    z-index:2!important;
    display:flex!important;
    justify-content:flex-end!important;
    width:auto!important;
    min-height:24px!important;
    padding:0!important;
    border:0!important;
  }
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all #ap-patients-tbody tr[data-patient-id] > td:nth-child(2) {
    justify-content:flex-start!important;
    min-height:42px!important;
    padding:0 34px 9px 0!important;
    text-align:left!important;
  }
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all #ap-patients-tbody tr[data-patient-id] > td:nth-child(2) .va-user-profile {
    display:flex!important;
    align-items:center!important;
    gap:10px!important;
    min-width:0!important;
  }
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all #ap-patients-tbody tr[data-patient-id] > td:nth-child(2) .va-user-avatar {
    flex:0 0 38px!important;
    width:38px!important;
    height:38px!important;
    border-radius:50%!important;
    object-fit:cover!important;
  }
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all #ap-patients-tbody tr[data-patient-id] > td:nth-child(2) .va-user-name {
    font-weight:700!important;
    color:#12345a!important;
    text-align:left!important;
    overflow-wrap:anywhere!important;
  }
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all #ap-patients-tbody tr[data-patient-id] > td:nth-child(3)::before { content:"Patient ID"; }
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all #ap-patients-tbody tr[data-patient-id] > td:nth-child(4)::before { content:"Phone"; }
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all #ap-patients-tbody tr[data-patient-id] > td:nth-child(5)::before { content:"Gender"; }
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all #ap-patients-tbody tr[data-patient-id] > td:nth-child(6)::before { content:"Blood Group"; }
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all #ap-patients-tbody tr[data-patient-id] > td:nth-child(7)::before { content:"Address"; }
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all #ap-patients-tbody tr[data-patient-id] > td:nth-child(8)::before { content:"Status"; }
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all #ap-patients-tbody tr[data-patient-id] > td:nth-child(n+3):nth-child(-n+8)::before {
    flex:0 0 88px!important;
    color:#8493a7!important;
    font-size:10px!important;
    font-weight:700!important;
    letter-spacing:.035em!important;
    text-align:left!important;
    text-transform:uppercase!important;
  }
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all #ap-patients-tbody tr[data-patient-id] > td:nth-child(7) {
    align-items:flex-start!important;
    text-align:right!important;
    overflow-wrap:anywhere!important;
  }
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all #ap-patients-tbody tr[data-patient-id] > td:nth-child(9) {
    justify-content:flex-end!important;
    padding:10px 0 0!important;
    border:0!important;
  }
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all #ap-patients-tbody .va-row-actions {
    display:flex!important;
    flex-wrap:wrap!important;
    justify-content:flex-end!important;
    gap:7px!important;
  }
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all #ap-patients-tbody .va-row-actions .va-action-btn-sm {
    width:34px!important;
    height:34px!important;
    min-width:34px!important;
    display:inline-flex!important;
    align-items:center!important;
    justify-content:center!important;
    border-radius:8px!important;
  }
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all #ap-patients-tbody tr:not([data-patient-id]) {
    display:block!important;
    width:100%!important;
  }
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all #ap-patients-tbody tr:not([data-patient-id]) td {
    display:block!important;
    width:100%!important;
    text-align:center!important;
  }
}
  #dior-doctor-app #dior-doc-content #tab-doc-patients-all #ap-patients-tbody .va-patient-field-value {
    display:inline-flex!important;
    align-items:center!important;
    justify-content:flex-end!important;
    gap:6px!important;
    min-width:0!important;
    margin-left:auto!important;
    white-space:nowrap!important;
  }
</style>
