<?php
/**
 * Doctor Dashboard — Patient Records
 * Database-backed patient listing; no hardcoded sample records.
 */
global $wpdb;
$patients_table = $wpdb->prefix . 'dior_patients';
$records = [];
$table_exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $patients_table));

if ($table_exists === $patients_table) {
    $records = $wpdb->get_results(
        "SELECT p.id, p.user_id, p.patient_uid, p.first_name, p.last_name, p.gender, p.status, p.created_at
         FROM {$patients_table} AS p
         LEFT JOIN {$wpdb->users} AS patient_user ON patient_user.ID = p.user_id
         WHERE (p.is_demo = 0 OR p.is_demo IS NULL)
           AND (p.status IS NULL OR p.status <> 'deleted')
           AND NOT EXISTS (
               SELECT 1
               FROM {$wpdb->usermeta} AS demo_meta
               WHERE demo_meta.user_id = p.user_id
                 AND demo_meta.meta_key = 'dior_demo_record'
                 AND demo_meta.meta_value = '1'
           )
         ORDER BY p.created_at DESC, p.id DESC",
        ARRAY_A
    );
}
if (!is_array($records)) $records = [];
?>
<section class="dior-tab-panel dior-appt-screen" id="tab-doc-patients-records" data-ajax-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('dior_doctor_nonce')); ?>" style="display:none;">
    <div class="mb-4" style="display:flex;justify-content:space-between;align-items:center;">
        <div><h4 class="mb-0 text-dark" style="font-size:20px;font-weight:700;">Patient Records</h4></div>
        <div><ul class="breadcrumb-list" style="display:flex;list-style:none;padding:0;margin:0;gap:8px;align-items:center;">
            <li><a href="#"><i class="fas fa-house" style="font-size:14px;color:#1A528E;"></i></a></li>
            <li><span style="color:#94A3B8;">/</span></li><li><a href="javascript:void(0)" style="font-size:14px;color:#64748B;text-decoration:none;font-weight:500;">Patients</a></li>
            <li><span style="color:#94A3B8;">/</span></li><li class="active"><span style="font-size:14px;color:#1E293B;font-weight:700;">Patient Records</span></li>
        </ul></div>
    </div>

    <div class="dior-subtab-nav-bar px-1 mb-4">
        <button type="button" class="dior-subtab-pill btn" data-doc-tab="doc-patients-all" onclick="if(typeof diorDocSwitchTab==='function')diorDocSwitchTab('doc-patients-all');"><i class="fas fa-users"></i> All Patients</button>
        <button type="button" class="dior-subtab-pill btn" data-doc-tab="doc-patients-add" onclick="if(typeof diorDocSwitchTab==='function')diorDocSwitchTab('doc-patients-add');"><i class="fas fa-user-plus"></i> Add Patient</button>
        <button type="button" class="dior-subtab-pill btn" data-doc-tab="doc-patients-edit" onclick="if(typeof diorDocSwitchTab==='function')diorDocSwitchTab('doc-patients-edit');"><i class="fas fa-user-pen"></i> Edit Patient</button>
        <button type="button" class="dior-subtab-pill btn active" data-doc-tab="doc-patients-records" onclick="if(typeof diorDocSwitchTab==='function')diorDocSwitchTab('doc-patients-records');"><i class="fas fa-clipboard-user"></i> Patient Records</button>
        <button type="button" class="dior-subtab-pill btn" data-doc-tab="doc-patients-profile" onclick="if(typeof diorDocSwitchTab==='function')diorDocSwitchTab('doc-patients-profile');"><i class="fas fa-id-card"></i> Patient Profile</button>
    </div>

    <div class="view-appointment-card" style="margin-top:10px;">
        <div class="va-header-container" style="border-bottom:1px solid #E2E8F0;padding-bottom:0;">
            <div class="va-title-container" style="position:relative;padding-bottom:15px;">
                <h4 class="va-card-title"><i class="fas fa-clipboard-user text-primary me-2"></i>Patient Records</h4>
                <div style="position:absolute;bottom:-1px;left:0;width:40px;height:3px;background:#1A528E;border-radius:3px 3px 0 0;"></div>
            </div>
            <div class="va-header-actions" style="margin-bottom:15px;display:flex;align-items:center;gap:10px;">
                <div class="input-group input-group-sm dior-bs-search-group" style="width:240px;">
                    <input type="text" class="va-search-input form-control border-start-0 ps-0" placeholder="Search records..." onkeyup="diorDocFilterPatientRecords(this.value)">
                </div>
                <div class="va-actions-group">
                    <button type="button" class="va-icon-btn btn" id="dior-pr-bulk-delete" style="display:none;" title="Delete Selected"><i class="fas fa-trash"></i></button>
                    <button type="button" class="va-icon-btn btn" title="Export to Excel"><i class="fas fa-file-arrow-down"></i></button>
                    <button type="button" class="va-icon-btn btn" title="Refresh" onclick="window.location.reload()"><i class="fas fa-rotate-right"></i></button>
                </div>
            </div>
        </div>
        <div class="va-table-wrapper">
            <!-- Skip the global table script so it cannot inject a duplicate pager. -->
            <table class="va-table dior-doc-table dior-static-skip table table-hover" id="dior-patient-records-table">
                <thead><tr>
                    <th style="width:40px;text-align:center;"><input type="checkbox" id="pr-select-all" class="dior-checkbox form-check-input"></th>
                    <th>PATIENT ID</th><th>FULL NAME</th><th>GENDER</th><th>ADMISSION DATE</th><th>DIAGNOSIS</th><th>NEXT FOLLOW-UP</th><th>STATUS</th><th style="text-align:center;">ACTIONS</th>
                </tr></thead>
                <tbody>
                <?php if ($records): foreach ($records as $record):
                    $name = trim(($record['first_name'] ?? '') . ' ' . ($record['last_name'] ?? ''));
                    $uid = !empty($record['patient_uid']) ? $record['patient_uid'] : ('#' . (int)($record['id'] ?? 0));
                    $gender = !empty($record['gender']) ? ucfirst(strtolower($record['gender'])) : '—';
                    $gender_icon = $gender === 'Female' ? 'fas fa-venus' : ($gender === 'Male' ? 'fas fa-mars' : 'fas fa-user');
                    $gender_color = $gender === 'Female' ? '#EC4899' : '#3B82F6';
                    $admission = !empty($record['created_at']) ? mysql2date('M j, Y', $record['created_at']) : '—';
                    $status = !empty($record['status']) ? ucfirst(strtolower($record['status'])) : '—';
                    $status_class = strtolower($status) === 'active' ? 'col-green' : (strtolower($status) === 'discharged' ? 'col-blue' : 'col-indigo');
                    $search = strtolower($name . ' ' . $uid . ' ' . $gender . ' ' . $status);
                ?>
                    <tr class="pr-row" data-search="<?php echo esc_attr($search); ?>" data-patient-id="<?php echo esc_attr((string)($record['user_id'] ?? '')); ?>">
                        <td data-label="Select" style="text-align:center;"><input type="checkbox" class="dior-checkbox pr-row-checkbox form-check-input"></td>
                        <td data-label="Patient ID"><?php echo esc_html($uid); ?></td>
                        <td data-label="Patient" style="font-weight:500;color:#1E293B;"><?php echo esc_html($name !== '' ? $name : 'Unnamed patient'); ?></td>
                        <td data-label="Gender"><div style="display:flex;align-items:center;gap:6px;"><i class="<?php echo esc_attr($gender_icon); ?>" style="color:<?php echo esc_attr($gender_color); ?>;"></i><span><?php echo esc_html($gender); ?></span></div></td>
                        <td data-label="Admission date"><div style="display:flex;align-items:center;gap:6px;"><i class="far fa-calendar" style="color:#3B82F6;"></i><span><?php echo esc_html($admission); ?></span></div></td>
                        <td data-label="Diagnosis">—</td>
                        <td data-label="Follow-up date">—</td>
                        <td data-label="Status"><span class="dior-st <?php echo esc_attr($status_class); ?>"><?php echo esc_html($status); ?></span></td>
                        <td data-label="Actions"><div class="va-row-actions" style="justify-content:center;">
                            <button type="button" class="va-action-btn-sm va-btn-edit btn" aria-label="Edit patient"><i class="fas fa-pen"></i></button>
                            <button type="button" class="va-action-btn-sm va-btn-delete btn" aria-label="Delete patient"><i class="fas fa-trash"></i></button>
                        </div></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr class="pr-empty-row"><td colspan="9" style="text-align:center;padding:28px 16px;color:#64748B;">No patient records found in the database.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div id="dior-pr-pagination" class="dior-pagination-bar" style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px 18px;border-top:1px solid #eef1f5;flex-wrap:wrap;">
            <div id="dior-pr-page-info" class="dior-pagination-info" style="font-size:13px;color:#64748b;">Showing 0 to 0 of 0 entries</div>
            <div id="dior-pr-page-nav" class="dior-pagination-nav" aria-label="Patient records pagination" style="display:flex;align-items:center;gap:6px;margin-left:auto;justify-content:flex-end;"></div>
        </div>
    </div>
</section>

<script id="dior-patient-records-pagination-script">
(function () {
    'use strict';
    function initPatientRecordsPagination() {
        var panel = document.getElementById('tab-doc-patients-records');
        if (!panel || panel.dataset.paginationReady === '1') return;
        var table = panel.querySelector('#dior-patient-records-table');
        var body = table && table.querySelector('tbody');
        var info = panel.querySelector('#dior-pr-page-info');
        var nav = panel.querySelector('#dior-pr-page-nav');
        var search = panel.querySelector('.va-search-input');
        if (!body || !info || !nav) return;
        panel.dataset.paginationReady = '1';
        var currentPage = 1, perPage = 10, query = '';
        var rows = Array.prototype.slice.call(body.querySelectorAll('tr.pr-row'));
        var emptyRow = body.querySelector('.pr-empty-row');
        function render(targetPage) {
            var filtered = rows.filter(function (row) {
                return !query || (row.getAttribute('data-search') || row.textContent).toLowerCase().indexOf(query) !== -1;
            });
            var total = filtered.length;
            var totalPages = Math.max(1, Math.ceil(total / perPage));
            currentPage = Math.max(1, Math.min(parseInt(targetPage || currentPage, 10), totalPages));
            var start = total ? (currentPage - 1) * perPage : 0;
            var end = Math.min(start + perPage, total);
            rows.forEach(function (row) { row.style.display = 'none'; });
            filtered.slice(start, end).forEach(function (row) { row.style.display = ''; });
            if (emptyRow) emptyRow.style.display = total ? 'none' : '';
            info.innerHTML = 'Showing <strong>' + (total ? start + 1 : 0) + '</strong> to <strong>' + end + '</strong> of <strong>' + total + '</strong> entries';
            nav.innerHTML = '';
            function addButton(label, page, active, disabled, title) {
                var button = document.createElement('button');
                button.type = 'button';
                button.className = 'dior-page-btn' + (active ? ' active' : '');
                button.innerHTML = label;
                button.disabled = !!disabled;
                if (title) button.title = title;
                if (!disabled && !active) button.addEventListener('click', function () { render(page); });
                nav.appendChild(button);
            }
            addButton('<i class="fa-solid fa-chevron-left" style="font-size:11px;"></i>', currentPage - 1, false, currentPage === 1, 'Previous Page');
            if (totalPages <= 7) {
                for (var i = 1; i <= totalPages; i++) addButton(String(i), i, i === currentPage, false, 'Page ' + i);
            } else {
                for (var j = 1; j <= totalPages; j++) {
                    if (j === 1 || j === totalPages || (j >= currentPage - 1 && j <= currentPage + 1)) addButton(String(j), j, j === currentPage, false, 'Page ' + j);
                    else if (j === currentPage - 2 || j === currentPage + 2) {
                        var dots = document.createElement('span');
                        dots.textContent = '...';
                        dots.style.cssText = 'padding:0 4px;color:#94A3B8;font-size:12px;';
                        nav.appendChild(dots);
                    }
                }
            }
            addButton('<i class="fa-solid fa-chevron-right" style="font-size:11px;"></i>', currentPage + 1, false, currentPage === totalPages, 'Next Page');
        }
        if (search) search.addEventListener('input', function () { query = this.value.trim().toLowerCase(); render(1); });
        window.diorDocFilterPatientRecords = function (value) { query = String(value || '').trim().toLowerCase(); render(1); };
        render(1);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initPatientRecordsPagination);
    else initPatientRecordsPagination();
    document.addEventListener('click', function (event) {
        if (event.target.closest('[data-doc-tab="doc-patients-records"], [data-tab="doc-patients-records"]')) {
            setTimeout(function () {
                var panel = document.getElementById('tab-doc-patients-records');
                if (panel) panel.dataset.paginationReady = '0';
                initPatientRecordsPagination();
            }, 80);
        }
    });
})();
</script>

<style>
#tab-doc-patients-records .dior-st{padding:4px 10px;border-radius:20px;font-size:12px;font-weight:600}
#tab-doc-patients-records .dior-st.col-green{background:#DCFCE7;color:#16A34A}
#tab-doc-patients-records .dior-st.col-blue{background:#DBEAFE;color:#2563EB}
#tab-doc-patients-records .dior-st.col-indigo{background:#E0E7FF;color:#1A528E}
@media (max-width: 767.98px) {
  #dior-doctor-app #dior-doc-content #tab-doc-patients-records,
  #dior-doctor-app #dior-doc-content #tab-doc-patients-records *,
  #dior-doctor-app #dior-doc-content #tab-doc-patients-records *::before,
  #dior-doctor-app #dior-doc-content #tab-doc-patients-records *::after { box-sizing:border-box!important; }
  #dior-doctor-app #dior-doc-content #tab-doc-patients-records.dior-tab-panel { width:100%!important;max-width:100%!important;min-width:0!important;margin:0!important;padding:14px 0 24px!important;overflow-x:clip; }
  #tab-doc-patients-records>.mb-4:first-child { align-items:flex-start!important; }
  #tab-doc-patients-records>.mb-4:first-child .breadcrumb-list { display:none!important; }
  #tab-doc-patients-records .dior-subtab-nav-bar { display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:8px!important;padding:0!important; }
  #tab-doc-patients-records .dior-subtab-pill { width:100%!important;min-height:40px!important;margin:0!important;font-size:12px!important;white-space:nowrap!important; }
  #tab-doc-patients-records .dior-subtab-pill:last-child { grid-column:1/-1!important; }
  #tab-doc-patients-records .view-appointment-card { width:100%!important;max-width:100%!important;margin:0!important;padding:0!important;overflow:visible!important;border:0!important;box-shadow:none!important;background:transparent!important; }
  #tab-doc-patients-records .va-header-container { width:100%!important;max-width:100%!important;display:flex!important;align-items:stretch!important;flex-direction:column!important;gap:10px!important;padding:12px 12px 10px!important; }
  #tab-doc-patients-records .va-title-container { padding-bottom:4px!important; }
  #tab-doc-patients-records .va-header-actions,#tab-doc-patients-records .dior-bs-search-group { width:100%!important;margin:0!important; }
  #tab-doc-patients-records .va-header-actions { flex-wrap:wrap!important; }
  #tab-doc-patients-records .va-actions-group { width:100%!important;display:flex!important;gap:7px!important; }
  #tab-doc-patients-records .va-actions-group .va-icon-btn { flex:1 1 0!important; }
  #tab-doc-patients-records .va-table-wrapper { width:100%!important;max-width:100%!important;overflow:visible!important;border:0!important;border-radius:0 0 14px 14px!important;padding:0 10px 12px!important; }
  #tab-doc-patients-records #dior-patient-records-table,
  #tab-doc-patients-records #dior-patient-records-table tbody { display:block!important;width:100%!important;max-width:100%!important;min-width:0!important;margin:0!important;border:0!important;border-collapse:separate!important;border-spacing:0 10px!important;table-layout:auto!important;background:transparent!important; }
  #tab-doc-patients-records #dior-patient-records-table thead { display:none!important; }
  #tab-doc-patients-records #dior-patient-records-table tbody tr.pr-row { position:relative!important;display:flex!important;flex-direction:column!important;width:100%!important;max-width:100%!important;min-width:0!important;margin:0 0 10px!important;padding:12px 13px!important;overflow:hidden!important;background:#fff!important;border:1px solid #dce5ef!important;border-radius:14px!important;box-shadow:0 2px 8px rgba(15,43,76,.045)!important; }
  #tab-doc-patients-records #dior-patient-records-table tbody tr.pr-row[data-filter-hidden="true"] { display:none!important; }
  #tab-doc-patients-records #dior-patient-records-table tbody tr.pr-row>td { display:flex!important;align-items:center!important;justify-content:space-between!important;gap:12px!important;width:100%!important;max-width:none!important;min-width:0!important;min-height:34px!important;padding:7px 0!important;overflow:visible!important;border:0!important;border-bottom:1px solid #edf1f6!important;background:transparent!important;text-align:right!important;white-space:normal!important; }
  #tab-doc-patients-records #dior-patient-records-table tbody tr.pr-row>td:nth-child(1) { position:absolute!important;top:13px!important;right:12px!important;z-index:2!important;display:flex!important;justify-content:flex-end!important;width:auto!important;min-height:24px!important;padding:0!important;border:0!important; }
  #tab-doc-patients-records #dior-patient-records-table tbody tr.pr-row>td:nth-child(2) { order:2!important; }
  #tab-doc-patients-records #dior-patient-records-table tbody tr.pr-row>td:nth-child(3) { order:1!important;justify-content:flex-start!important;min-height:42px!important;padding:0 34px 9px 0!important;text-align:left!important;font-size:15px!important;font-weight:700!important;color:#12345a!important; }
  #tab-doc-patients-records #dior-patient-records-table tbody tr.pr-row>td:nth-child(4) { order:3!important; }
  #tab-doc-patients-records #dior-patient-records-table tbody tr.pr-row>td:nth-child(5) { order:4!important; }
  #tab-doc-patients-records #dior-patient-records-table tbody tr.pr-row>td:nth-child(6) { order:5!important; }
  #tab-doc-patients-records #dior-patient-records-table tbody tr.pr-row>td:nth-child(7) { order:6!important; }
  #tab-doc-patients-records #dior-patient-records-table tbody tr.pr-row>td:nth-child(8) { order:7!important; }
  #tab-doc-patients-records #dior-patient-records-table tbody tr.pr-row>td:nth-child(n+2):nth-child(-n+8)::before { content:attr(data-label)!important;flex:0 0 105px!important;color:#8493a7!important;font-size:10px!important;font-weight:700!important;letter-spacing:.035em!important;text-align:left!important;text-transform:uppercase!important; }
  #tab-doc-patients-records #dior-patient-records-table tbody tr.pr-row>td:nth-child(4)>div,
  #tab-doc-patients-records #dior-patient-records-table tbody tr.pr-row>td:nth-child(5)>div { display:inline-flex!important;align-items:center!important;justify-content:flex-end!important;gap:6px!important;min-width:0!important;margin-left:auto!important; }
  #tab-doc-patients-records #dior-patient-records-table tbody tr.pr-row>td:nth-child(8) { justify-content:space-between!important; }
  #tab-doc-patients-records #dior-patient-records-table tbody tr.pr-row>td:nth-child(9) { order:8!important;justify-content:flex-end!important;padding:10px 0 0!important;border:0!important; }
  #tab-doc-patients-records .va-row-actions { display:flex!important;flex-wrap:wrap!important;justify-content:flex-end!important;gap:7px!important; }
  #tab-doc-patients-records .va-row-actions .va-action-btn-sm { width:34px!important;height:34px!important;min-width:34px!important;display:inline-flex!important;align-items:center!important;justify-content:center!important;border-radius:8px!important; }
  #tab-doc-patients-records #dior-patient-records-table tbody tr.pr-empty-row { display:block!important;width:100%!important; }
  #tab-doc-patients-records #dior-patient-records-table tbody tr.pr-empty-row td { display:block!important;width:100%!important;text-align:center!important; }
  #tab-doc-patients-records #dior-pr-pagination { display:flex!important;align-items:center!important;justify-content:space-between!important;gap:10px!important;padding:12px 10px!important;flex-wrap:wrap!important; }
  #tab-doc-patients-records #dior-pr-page-info { font-size:12px!important; }
  #tab-doc-patients-records #dior-pr-page-nav { margin-left:auto!important; }
}</style>

<script>
(function(){
'use strict';
function initPR(){
 var panel=document.getElementById('tab-doc-patients-records');
 if(!panel||panel.dataset.prEventsBound==='1')return;
 panel.dataset.prEventsBound='1';
 var master=panel.querySelector('#pr-select-all'),bulk=panel.querySelector('#dior-pr-bulk-delete');
 function sync(){
  var boxes=Array.prototype.slice.call(panel.querySelectorAll('.pr-row-checkbox'));
  var count=boxes.filter(function(b){return b.checked;}).length;
  if(bulk)bulk.style.display=count?'flex':'none';
  if(master){master.checked=boxes.length>0&&count===boxes.length;master.indeterminate=count>0&&count<boxes.length;}
 }
 if(master)master.addEventListener('change',function(){panel.querySelectorAll('.pr-row-checkbox').forEach(function(b){b.checked=master.checked;});sync();});
 panel.querySelectorAll('.pr-row-checkbox').forEach(function(b){b.addEventListener('change',sync);});
 function sendDelete(ids, bulkMode){
  var body=new URLSearchParams();
  body.set('action',bulkMode?'dior_doc_patient_bulk_delete':'dior_doc_patient_delete');
  body.set('nonce',panel.getAttribute('data-nonce')||'');
  if(bulkMode){ids.forEach(function(id){body.append('patient_ids[]',id);});} else {body.set('patient_id',ids[0]);}
  return fetch(panel.getAttribute('data-ajax-url'),{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},body:body.toString()})
   .then(function(response){return response.json();})
   .then(function(result){
    if(!result||!result.success)throw new Error(result&&result.data&&result.data.message?result.data.message:'Unable to delete patient record.');
    if(bulkMode){(result.data.deleted||[]).forEach(function(id){var row=panel.querySelector('.pr-row[data-patient-id="'+id+'"]');if(row)row.remove();});}
    else {var row=panel.querySelector('.pr-row[data-patient-id="'+ids[0]+'"]');if(row)row.remove();}
    if(!panel.querySelector('.pr-row')){var tbody=panel.querySelector('#dior-patient-records-table tbody');if(tbody)tbody.innerHTML='<tr class="pr-empty-row"><td colspan="9" style="text-align:center;padding:28px 16px;color:#64748B;">No patient records found in the database.</td></tr>';}
    sync();
    if(bulkMode&&result.data.failed&&result.data.failed.length)window.alert(result.data.failed.length+' record(s) could not be deleted.');
   });
 }
 panel.addEventListener('click',function(event){
  var button=event.target.closest('.va-btn-delete');if(!button||!panel.contains(button))return;
  var row=button.closest('.pr-row'),id=row&&row.getAttribute('data-patient-id');if(!id)return;
  var message='Permanently delete this patient record? The patient account and clinical history will be retained.';
  var proceed=function(){button.disabled=true;sendDelete([id],false).catch(function(error){window.alert(error.message);button.disabled=false;});};
  if(typeof window.diorConfirm==='function'){window.diorConfirm(message,proceed);}
  else if(window.Swal){window.Swal.fire({title:'Are you sure?',text:message,icon:'warning',showCancelButton:true,confirmButtonText:'Yes, proceed'}).then(function(result){if(result.isConfirmed)proceed();});}
  else{window.alert('Confirmation dialog is unavailable. Please reload the page.');}
 });
 if(bulk){bulk.addEventListener('click',function(){
  var ids=Array.prototype.slice.call(panel.querySelectorAll('.pr-row-checkbox:checked')).map(function(box){var row=box.closest('.pr-row');return row&&row.getAttribute('data-patient-id');}).filter(Boolean);
  if(!ids.length)return;
  var message='Permanently delete '+ids.length+' selected patient record(s)? Patient accounts and clinical history will be retained.';
  var proceed=function(){bulk.disabled=true;sendDelete(ids,true).catch(function(error){window.alert(error.message);}).finally(function(){bulk.disabled=false;});};
  if(typeof window.diorConfirm==='function'){window.diorConfirm(message,proceed);}
  else if(window.Swal){window.Swal.fire({title:'Are you sure?',text:message,icon:'warning',showCancelButton:true,confirmButtonText:'Yes, proceed'}).then(function(result){if(result.isConfirmed)proceed();});}
  else{window.alert('Confirmation dialog is unavailable. Please reload the page.');}
 });}
}
window.diorDocFilterPatientRecords=function(value){
 var panel=document.getElementById('tab-doc-patients-records');if(!panel)return;
 var q=String(value||'').toLowerCase().trim();
 panel.querySelectorAll('tbody tr.pr-row').forEach(function(row){
  var hay=row.getAttribute('data-search')||row.textContent.toLowerCase();
  row.setAttribute('data-filter-hidden',q&&hay.indexOf(q)===-1?'true':'false');
 });
};
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',initPR);else initPR();
document.addEventListener('dior:tab-changed',initPR);
})();
</script>
