<?php
/**
 * Consultation Notes Tab — Dynamic, DB-connected.
 * Mobile table rows are presented as labelled note cards; desktop keeps the full table layout.
 * Actions: Add (popup with patient select), Edit, Delete
 */
global $wpdb;
$nonce = wp_create_nonce('dior_doctor_nonce');
$ajax_url = admin_url('admin-ajax.php');
$doctor_id = get_current_user_id();
$doc_name = wp_get_current_user()->display_name;

// Fetch consultation notes (encounters)
$notes = $wpdb->get_results(
    $wpdb->prepare(
        "SELECT e.*, f.due_date,
                p.first_name, p.last_name, p.avatar_url, p.patient_uid, p.user_id as patient_user_id
         FROM {$wpdb->prefix}dior_encounters e
         LEFT JOIN {$wpdb->prefix}dior_patients p ON p.user_id = e.patient_id
         LEFT JOIN {$wpdb->prefix}dior_followups f ON f.encounter_id = e.id AND f.status <> 'cancelled'
         WHERE e.is_deleted = 0
         ORDER BY e.created_at DESC
         LIMIT 200"
    ),
    ARRAY_A
);

// Fetch patients for dropdown
$patients = $wpdb->get_results(
    "SELECT user_id, first_name, last_name, patient_uid FROM {$wpdb->prefix}dior_patients WHERE status <> 'deleted' ORDER BY first_name ASC LIMIT 300",
    ARRAY_A
);
if (empty($patients)) {
    $wp_users = get_users(['role__in' => ['patient', 'subscriber', 'customer'], 'number' => 100]);
    $patients = [];
    foreach ($wp_users as $u) {
        $patients[] = [
            'user_id' => $u->ID,
            'first_name' => $u->first_name ?: $u->display_name,
            'last_name' => $u->last_name,
            'patient_uid' => get_user_meta($u->ID, 'patient_id', true) ?: 'DM-' . (10000 + $u->ID),
        ];
    }
}
?>
<section class="dior-tab-panel dior-consultation-notes-screen" id="tab-doc-consultation-notes" style="display:none;">
    <!-- Breadcrumb -->
    <div class="mb-4 cn-page-heading">
        <div>
            <h4 class="mb-0 text-dark cn-page-title">Consultation Notes</h4>
        </div>
        <div>
            <ul class="va-breadcrumb-list">
                <li><a href="#"><i class="fas fa-house"></i></a></li>
                <li>/</li>
                <li class="active"><span>Consultation Notes</span></li>
            </ul>
        </div>
    </div>

    <div class="view-appointment-card">
        <!-- Header -->
        <div class="va-header-container">
            <div class="va-title-box">
                <h2><i class="fas fa-notes-medical text-primary me-2"></i>Consultation Notes</h2>
                <div class="va-title-line"></div>
            </div>
            <div class="va-actions-box cn-toolbar-actions">
                <div class="input-group input-group-sm dior-bs-search-group cn-search-wrap">
                    <input type="text" id="cn-search" class="dior-search-input form-control border-start-0 ps-0"
                        placeholder="Search records...">
                </div>
                <button class="va-icon-btn va-btn-danger btn cn-bulk-delete-btn" id="cn-bulk-delete-btn" type="button"
                    title="Delete Selected Consultations" aria-label="Delete selected consultations" disabled>
                    <i class="fas fa-trash"></i>
                </button>
                <button class="va-icon-btn va-btn-primary btn" id="cn-add-btn" type="button" title="Add New Consultation Note">
                    <i class="fas fa-plus"></i>
                </button>
                <button class="va-icon-btn va-btn-info btn" id="cn-refresh-btn" type="button" title="Refresh">
                    <i class="fas fa-rotate-right"></i>
                </button>
            </div>
        </div>

        <!-- Table -->
        <div class="va-table-wrapper cn-table-wrapper">
            <table class="va-table table table-hover cn-responsive-table dior-static-skip" id="cn-table">
                <thead>
                    <tr>
                        <th class="cn-select-heading"><input type="checkbox"
                                class="va-checkbox form-check-input" id="cn-select-all"></th>
                        <th>ID</th>
                        <th>PATIENT NAME <i class="fas fa-sort cn-sort-icon"></i></th>
                        <th>DATE</th>
                        <th>CHIEF COMPLAINT</th>
                        <th>DIAGNOSIS</th>
                        <th>DOCTOR</th>
                        <th>STATUS <i class="fas fa-sort cn-sort-icon"></i></th>
                        <th>ACTIONS</th>
                    </tr>
                </thead>
                <tbody id="cn-tbody">
                    <?php if (!empty($notes)): ?>
                        <?php foreach ($notes as $n):
                            $uid = esc_html($n['encounter_uid'] ?? '');
                            $nid = (int) ($n['id'] ?? 0);
                            $pid = (int) ($n['patient_id'] ?? 0);
                            $fname = esc_html(trim(($n['first_name'] ?? '') . ' ' . ($n['last_name'] ?? ''))) ?: 'Unknown';
                            $init = strtoupper(substr($fname, 0, 1));
                            $date_f = !empty($n['created_at']) ? date('M d, Y', strtotime($n['created_at'])) : '—';
                            $complaint = esc_html($n['subjective'] ?? '—');
                            $diagnosis = esc_html($n['diagnosis'] ?? '—');
                            $status = esc_html($n['status'] ?? 'finalized');
                            $badge = ($status === 'finalized') ? 'va-badge-completed' : (($status === 'draft') ? 'va-badge-pending' : 'va-badge-confirmed');
                            $note_enc = esc_attr(json_encode([
                                'id' => $nid,
                                'uid' => $uid,
                                'patient_id' => $pid,
                                'note' => $n['subjective'] ?? '',
                                'assessment' => $n['assessment'] ?? '',
                                'plan' => $n['plan'] ?? '',
                                'diagnosis' => $n['diagnosis'] ?? '',
                                'follow_up' => $n['follow_up'] ?? '',
                                'follow_up_date' => $n['due_date'] ?? ''
                            ]));
                            ?>
                            <tr data-id="<?php echo $nid; ?>" data-pid="<?php echo $pid; ?>">
                                <td class="cn-select-cell"><input type="checkbox"
                                        class="va-checkbox cn-row-check form-check-input" aria-label="Select consultation note"></td>
                                <td data-label="Note ID" class="cn-id-cell"><?php echo substr($uid, 0, 10); ?>…</td>
                                <td data-label="Patient Name">
                                    <div class="va-user-profile cn-patient-profile">
                                        <div class="cn-patient-avatar">
                                            <?php echo $init; ?>
                                        </div>
                                        <span class="va-user-name"><?php echo $fname; ?></span>
                                    </div>
                                </td>
                                <td data-label="Date"><i class="far fa-calendar va-icon-blue"></i> <?php echo $date_f; ?></td>
                                <td data-label="Chief Complaint" class="cn-complaint-cell"
                                    title="<?php echo $complaint; ?>"><?php echo $complaint; ?></td>
                                <td data-label="Diagnosis"><?php echo $diagnosis; ?></td>
                                <td data-label="Doctor"><?php echo esc_html($n['attestation_author'] ?? $doc_name); ?></td>
                                <td data-label="Status"><span class="va-badge <?php echo $badge; ?>"><?php echo ucfirst($status); ?></span></td>
                                <td data-label="Actions" class="cn-actions-cell">
                                    <div class="va-row-actions">
                                        <button class="va-action-btn-sm va-btn-edit cn-edit-btn btn"
                                            data-note="<?php echo $note_enc; ?>" title="Edit Note"><i
                                                class="fas fa-pen"></i></button>
                                        <button class="va-action-btn-sm va-btn-delete cn-delete-btn btn"
                                            data-id="<?php echo $nid; ?>" data-uid="<?php echo esc_attr($uid); ?>"
                                            data-pid="<?php echo $pid; ?>" title="Delete Note"><i
                                                class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr id="cn-empty-row">
                            <td colspan="9" style="text-align:center;padding:40px;color:#94a3b8;">No consultation notes
                                found. Click <strong>+</strong> to add one.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- Add/Edit Consultation Note Modal -->
<div id="cn-modal"
    style="display:none;position:fixed;inset:0;z-index:99999;background:rgba(0,0,0,0.55);align-items:center;justify-content:center;">
    <div
        style="background:#fff;border-radius:16px;padding:32px;width:560px;max-width:95vw;max-height:90vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,0.2);">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
            <h3 id="cn-modal-title" style="margin:0;font-size:18px;font-weight:700;color:#1e293b;">
                <i class="fas fa-notes-medical" style="color:#1A528E;margin-right:8px;"></i>New Consultation Note
            </h3>
            <button id="cn-modal-close"
                style="background:none;border:none;font-size:20px;cursor:pointer;color:#94a3b8;">&times;</button>
        </div>
        <input type="hidden" id="cn-note-id" value="">
        <input type="hidden" id="cn-note-uid" value="">
        <div style="display:flex;flex-direction:column;gap:16px;">
            <div id="cn-patient-select-wrap">
                <label style="font-size:13px;font-weight:600;color:#374151;display:block;margin-bottom:6px;">Select
                    Patient <span style="color:red;">*</span></label>
                <select id="cn-patient-select"
                    style="width:100%;padding:10px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:14px;color:#374151;">
                    <option value="">— Select Patient —</option>
                    <?php foreach ($patients as $p):
                        $pname = esc_html(trim(($p['first_name'] ?? '') . ' ' . ($p['last_name'] ?? '')));
                        ?>
                        <option value="<?php echo (int) $p['user_id']; ?>"><?php echo $pname; ?>
                            (<?php echo esc_html($p['patient_uid'] ?? ''); ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label style="font-size:13px;font-weight:600;color:#374151;display:block;margin-bottom:6px;">Chief
                    Complaint / Notes</label>
                <textarea id="cn-note-text" rows="3" placeholder="Patient's chief complaint, symptoms..."
                    style="width:100%;padding:10px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:14px;color:#374151;resize:vertical;"></textarea>
            </div>
            <div>
                <label
                    style="font-size:13px;font-weight:600;color:#374151;display:block;margin-bottom:6px;">Diagnosis</label>
                <input type="text" id="cn-diagnosis" placeholder="e.g. Migraine, Type 2 Diabetes..."
                    style="width:100%;padding:10px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:14px;color:#374151;">
            </div>
            <div>
                <label
                    style="font-size:13px;font-weight:600;color:#374151;display:block;margin-bottom:6px;">Assessment</label>
                <textarea id="cn-assessment" rows="2" placeholder="Clinical assessment..."
                    style="width:100%;padding:10px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:14px;color:#374151;resize:vertical;"></textarea>
            </div>
            <div>
                <label
                    style="font-size:13px;font-weight:600;color:#374151;display:block;margin-bottom:6px;">Plan</label>
                <textarea id="cn-plan" rows="2" placeholder="Treatment plan, medications..."
                    style="width:100%;padding:10px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:14px;color:#374151;resize:vertical;"></textarea>
            </div>
            <div>
                <label
                    style="font-size:13px;font-weight:600;color:#374151;display:block;margin-bottom:6px;">Follow-up</label>
                <input type="text" id="cn-followup" placeholder="e.g. 7-10 days, As needed..."
                    style="width:100%;padding:10px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:14px;color:#374151;">
            </div>
            <div>
                <label for="cn-followup-date" style="font-size:13px;font-weight:600;color:#374151;display:block;margin-bottom:6px;">Follow-up Date</label>
                <input type="date" id="cn-followup-date" min="<?php echo esc_attr(current_time('Y-m-d')); ?>" class="form-control" style="width:100%;padding:10px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:14px;color:#374151;">
                <small class="text-secondary">Select a date to add this patient to your dashboard reminders.</small>
            </div>        </div>
        <div style="display:flex;gap:10px;margin-top:24px;justify-content:flex-end;">
            <button id="cn-modal-cancel"
                style="padding:10px 20px;border:1px solid #e2e8f0;border-radius:8px;background:#f8fafc;color:#64748b;font-size:14px;cursor:pointer;">Cancel</button>
            <button id="cn-save-btn"
                style="padding:10px 24px;border:none;border-radius:8px;background:#1A528E;color:#fff;font-size:14px;font-weight:600;cursor:pointer;">
                <i class="fas fa-check" style="margin-right:6px;"></i>Save Note
            </button>
        </div>
    </div>
</div>

<style id="dior-consultation-toolbar-inline-fix">
#tab-doc-consultation-notes .va-header-container {
    display:flex!important;align-items:center!important;justify-content:space-between!important;
    flex-wrap:nowrap!important;gap:16px!important;
}
#tab-doc-consultation-notes .va-title-box {flex:0 0 auto!important;min-width:0!important;}
#tab-doc-consultation-notes .cn-toolbar-actions {
    display:flex!important;flex:0 0 auto!important;flex-direction:row!important;
    align-items:center!important;justify-content:flex-end!important;flex-wrap:nowrap!important;
    gap:8px!important;width:auto!important;min-width:0!important;
}
#tab-doc-consultation-notes .cn-search-wrap {
    flex:0 1 282px!important;width:282px!important;min-width:190px!important;margin:0!important;
}
#tab-doc-consultation-notes .cn-toolbar-actions .va-icon-btn {
    flex:0 0 40px!important;width:40px!important;height:40px!important;margin:0!important;
}
#tab-doc-consultation-notes #cn-bulk-delete-btn:disabled {opacity:.45!important;cursor:not-allowed!important;}
#tab-doc-consultation-notes #cn-bulk-delete-btn:not(:disabled) {background:#dc3545!important;border-color:#dc3545!important;color:#fff!important;}
@media(max-width:767px){
    #tab-doc-consultation-notes .va-header-container {align-items:flex-start!important;flex-wrap:wrap!important;}
    #tab-doc-consultation-notes .cn-toolbar-actions {width:100%!important;justify-content:flex-start!important;flex-wrap:nowrap!important;}
    #tab-doc-consultation-notes .cn-search-wrap {flex:1 1 auto!important;width:auto!important;min-width:0!important;}
}
</style>
<script>
    (function () {
        var ajaxUrl = '<?php echo esc_js($ajax_url); ?>';
        var nonce = '<?php echo esc_js($nonce); ?>';

        function init() {
            document.getElementById('cn-select-all').addEventListener('change', function () {
                document.querySelectorAll('.cn-row-check').forEach(function (cb) { cb.checked = this.checked; }, this);
                updateBulkDeleteButton();
            });
            document.getElementById('cn-tbody').addEventListener('change', function (e) {
                if (e.target.matches('.cn-row-check')) updateBulkDeleteButton();
            });
            document.getElementById('cn-bulk-delete-btn').addEventListener('click', bulkDeleteNotes);
            document.getElementById('cn-add-btn').addEventListener('click', openAddModal);
            document.getElementById('cn-modal-close').addEventListener('click', closeModal);
            document.getElementById('cn-modal-cancel').addEventListener('click', closeModal);
            document.getElementById('cn-refresh-btn').addEventListener('click', function () { location.reload(); });
            document.getElementById('cn-save-btn').addEventListener('click', saveNote);
            document.getElementById('cn-tbody').addEventListener('click', function (e) {
                var editBtn = e.target.closest('.cn-edit-btn');
                var delBtn = e.target.closest('.cn-delete-btn');
                if (editBtn) openEditModal(editBtn);
                if (delBtn) deleteNote(delBtn);
            });
            updateBulkDeleteButton();
        }

        function openAddModal() {
            document.getElementById('cn-modal-title').innerHTML = '<i class="fas fa-notes-medical" style="color:#1A528E;margin-right:8px;"></i>New Consultation Note';
            document.getElementById('cn-note-id').value = '';
            document.getElementById('cn-note-uid').value = '';
            document.getElementById('cn-patient-select').value = '';
            document.getElementById('cn-patient-select-wrap').style.display = 'block';
            document.getElementById('cn-note-text').value = '';
            document.getElementById('cn-diagnosis').value = '';
            document.getElementById('cn-assessment').value = '';
            document.getElementById('cn-plan').value = '';
            document.getElementById('cn-followup').value = '';
            document.getElementById('cn-followup-date').value = '';
            document.getElementById('cn-modal').style.display = 'flex';
        }

        function openEditModal(btn) {
            var note = JSON.parse(btn.dataset.note);
            document.getElementById('cn-modal-title').innerHTML = '<i class="fas fa-pen"></i>Edit Consultation Note';
            document.getElementById('cn-note-id').value = note.id;
            document.getElementById('cn-note-uid').value = note.uid;
            document.getElementById('cn-patient-select').value = note.patient_id;
            document.getElementById('cn-patient-select-wrap').style.display = 'none';
            document.getElementById('cn-note-text').value = note.note;
            document.getElementById('cn-diagnosis').value = note.diagnosis;
            document.getElementById('cn-assessment').value = note.assessment;
            document.getElementById('cn-plan').value = note.plan;
            document.getElementById('cn-followup-date').value = note.follow_up_date || '';
            document.getElementById('cn-followup').value = note.follow_up;
            document.getElementById('cn-followup-date').value = note.follow_up_date || '';
            document.getElementById('cn-modal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('cn-modal').style.display = 'none';
        }

        function saveNote() {
            var btn = document.getElementById('cn-save-btn');
            var pid = document.getElementById('cn-patient-select').value;
            var noteId = document.getElementById('cn-note-id').value;
            var noteUid = document.getElementById('cn-note-uid').value;
            if (!pid && !noteId) { Swal.fire({ icon: 'warning', title: 'Selection Required', text: 'Please select a patient.' }); return; }
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right:6px;"></i>Saving...';
            var data = new FormData();
            data.append('action', 'dior_doc_save_consultation');
            data.append('nonce', nonce);
            data.append('patient_id', pid || document.querySelector('#cn-tbody tr[data-id="' + noteId + '"]')?.dataset.pid || '');
            data.append('note_id', noteUid);
            data.append('note', document.getElementById('cn-note-text').value);
            data.append('diagnosis', document.getElementById('cn-diagnosis').value);
            data.append('assessment', document.getElementById('cn-assessment').value);
            data.append('plan', document.getElementById('cn-plan').value);
            data.append('follow_up_date', document.getElementById('cn-followup-date').value);
            data.append('follow_up', document.getElementById('cn-followup').value);
            data.append('follow_up_date', document.getElementById('cn-followup-date').value);
            fetch(ajaxUrl, { method: 'POST', body: data })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (res.success) { closeModal(); location.reload(); }
                    else { Swal.fire({ icon: 'error', title: 'Save Failed', text: res.data && res.data.message ? res.data.message : 'Save failed.' }); }
                }).catch(function () { Swal.fire({ icon: 'error', title: 'Error', text: 'Network error.' }); })
                .finally(function () { btn.disabled = false; btn.innerHTML = '<i class="fas fa-check" style="margin-right:6px;"></i>Save Note'; });
        }


        function updateBulkDeleteButton() {
            var selected = document.querySelectorAll('#cn-tbody .cn-row-check:checked').length;
            var btn = document.getElementById('cn-bulk-delete-btn');
            if (!btn) return;
            btn.disabled = selected === 0;
            btn.title = selected ? 'Delete ' + selected + ' Selected Consultation(s)' : 'Delete Selected Consultations';
            btn.setAttribute('aria-label', btn.title);
        }

        function bulkDeleteNotes() {
            var rows = Array.prototype.slice.call(document.querySelectorAll('#cn-tbody tr[data-id]'))
                .filter(function (row) {
                    var cb = row.querySelector('.cn-row-check');
                    return cb && cb.checked;
                });
            if (!rows.length) return;

            Swal.fire({
                title: 'Delete Selected Consultations?',
                text: 'You are about to permanently delete ' + rows.length + ' consultation note(s). This cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#EF4444',
                cancelButtonColor: '#64748B',
                confirmButtonText: 'Yes, delete selected',
                cancelButtonText: 'Cancel'
            }).then(function (result) {
                if (!result.isConfirmed) return;
                var btn = document.getElementById('cn-bulk-delete-btn');
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

                var deleted = 0;
                var failed = [];
                var chain = Promise.resolve();
                rows.forEach(function (row) {
                    chain = chain.then(function () {
                        var data = new FormData();
                        data.append('action', 'dior_doc_delete_consultation');
                        data.append('nonce', nonce);
                        data.append('note_id', row.querySelector('.cn-delete-btn').dataset.uid);
                        data.append('patient_id', row.dataset.pid || '');
                        return fetch(ajaxUrl, { method: 'POST', body: data })
                            .then(function (r) { return r.json(); })
                            .then(function (res) {
                                if (res.success) {
                                    row.remove();
                                    deleted++;
                                } else {
                                    failed.push(res.data && res.data.message ? res.data.message : 'A consultation could not be deleted.');
                                }
                            })
                            .catch(function () {
                                failed.push('A consultation could not be deleted because of a network error.');
                            });
                    });
                });

                chain.then(function () {
                    var tbody = document.getElementById('cn-tbody');
                    if (!tbody.querySelector('tr[data-id]')) {
                        tbody.innerHTML = '<tr id="cn-empty-row"><td colspan="9" style="text-align:center;padding:40px;color:#94a3b8;">No consultation notes found. Click <strong>+</strong> to add one.</td></tr>';
                    }
                    var selectAll = document.getElementById('cn-select-all');
                    if (selectAll) selectAll.checked = false;
                    if (window.diorRenderStaticTables) window.diorRenderStaticTables();
                    btn.innerHTML = '<i class="fas fa-trash"></i>';
                    updateBulkDeleteButton();
                    if (failed.length) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Partially Deleted',
                            text: deleted + ' deleted; ' + failed.length + ' could not be deleted. ' + failed[0]
                        });
                    } else {
                        Swal.fire({
                            icon: 'success',
                            title: 'Deleted',
                            text: deleted + ' consultation note(s) deleted.',
                            toast: true,
                            position: 'top-end',
                            timer: 2500,
                            showConfirmButton: false
                        });
                    }
                });
            });
        }
        function deleteNote(btn) {
            Swal.fire({
                title: 'Delete Consultation Note?',
                text: 'Are you sure you want to delete this consultation note? This cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#EF4444',
                cancelButtonColor: '#64748B',
                confirmButtonText: 'Yes, delete',
                cancelButtonText: 'Cancel'
            }).then(function (result) {
                if (!result.isConfirmed) return;
                var data = new FormData();
                data.append('action', 'dior_doc_delete_consultation');
                data.append('nonce', nonce);
                data.append('note_id', btn.dataset.uid);
                data.append('patient_id', btn.dataset.pid);
                fetch(ajaxUrl, { method: 'POST', body: data })
                    .then(function (r) { return r.json(); })
                    .then(function (res) {
                        if (res.success) {
                            var row = btn.closest('tr');
                            row.remove();
                            updateBulkDeleteButton();
                            if (document.querySelectorAll('#cn-tbody tr[data-id]').length === 0) {
                                document.getElementById('cn-tbody').innerHTML = '<tr id="cn-empty-row"><td colspan="9" style="text-align:center;padding:40px;color:#94a3b8;">No consultation notes found. Click <strong>+</strong> to add one.</td></tr>';
                            }
                            if (window.diorRenderStaticTables) window.diorRenderStaticTables();
                            Swal.fire({ icon: 'success', title: 'Deleted', text: 'Consultation note deleted.', toast: true, position: 'top-end', timer: 2000, showConfirmButton: false });
                        } else { Swal.fire({ icon: 'error', title: 'Delete Failed', text: res.data && res.data.message ? res.data.message : 'Delete failed.' }); }
                    });
            });
        }

        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
        else init();
    })();
</script>