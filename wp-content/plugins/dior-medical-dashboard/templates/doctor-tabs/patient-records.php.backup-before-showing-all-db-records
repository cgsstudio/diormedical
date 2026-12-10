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
           AND LOWER(CONCAT_WS(' ', p.first_name, p.last_name, patient_user.user_login, patient_user.user_email))
               NOT REGEXP '(^|[^a-z])(test|qa|demo|sample|bot|dummy|fake|example)([^a-z]|$)'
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
    </div>
</section>

<style>
#tab-doc-patients-records .dior-st{padding:4px 10px;border-radius:20px;font-size:12px;font-weight:600}
#tab-doc-patients-records .dior-st.col-green{background:#DCFCE7;color:#16A34A}
#tab-doc-patients-records .dior-st.col-blue{background:#DBEAFE;color:#2563EB}
#tab-doc-patients-records .dior-st.col-indigo{background:#E0E7FF;color:#1A528E}
@media(max-width:767.98px){
#dior-doctor-app #dior-doc-content #tab-doc-patients-records,#dior-doctor-app #dior-doc-content #tab-doc-patients-records *,#dior-doctor-app #dior-doc-content #tab-doc-patients-records *::before,#dior-doctor-app #dior-doc-content #tab-doc-patients-records *::after{box-sizing:border-box!important}
#dior-doctor-app #dior-doc-content #tab-doc-patients-records.dior-tab-panel{width:100%!important;max-width:100%!important;min-width:0!important;margin:0!important;padding:14px 0 24px!important;overflow-x:clip}
#dior-doctor-app #dior-doc-content #tab-doc-patients-records .view-appointment-card,#dior-doctor-app #dior-doc-content #tab-doc-patients-records .va-header-container{width:100%!important;max-width:100%!important;box-sizing:border-box!important;margin-left:0!important;margin-right:0!important}
#dior-doctor-app #dior-doc-content #tab-doc-patients-records .view-appointment-card{padding-left:0!important;padding-right:0!important;overflow:hidden}
#tab-doc-patients-records>.mb-4:first-child{align-items:flex-start!important}
#tab-doc-patients-records>.mb-4:first-child .breadcrumb-list{display:none!important}
#tab-doc-patients-records .dior-subtab-nav-bar{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;padding:0!important}
#tab-doc-patients-records .dior-subtab-pill{width:100%;min-height:40px;margin:0!important;font-size:12px;white-space:nowrap}
#tab-doc-patients-records .dior-subtab-pill:last-child{grid-column:1/-1}
#tab-doc-patients-records .va-header-container{align-items:stretch!important;flex-direction:column;padding:12px 12px 10px!important}
#tab-doc-patients-records .va-title-container{padding-bottom:10px!important}
#tab-doc-patients-records .va-header-actions,#tab-doc-patients-records .dior-bs-search-group{width:100%!important;margin:0!important}
#tab-doc-patients-records .va-header-actions{flex-wrap:wrap}
#tab-doc-patients-records .va-actions-group{width:100%}
#tab-doc-patients-records .va-actions-group .va-icon-btn{flex:1}
#tab-doc-patients-records .va-table-wrapper{overflow:hidden!important;width:100%!important;max-width:100%!important}
#tab-doc-patients-records #dior-patient-records-table{display:block;width:100%!important;max-width:100%!important;min-width:0!important;table-layout:fixed!important;background:transparent!important}
#tab-doc-patients-records #dior-patient-records-table thead{display:none}
#tab-doc-patients-records #dior-patient-records-table tbody{display:grid;gap:10px;width:100%!important;max-width:100%!important;min-width:0!important}
#tab-doc-patients-records #dior-patient-records-table tbody tr.pr-row{position:relative;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 14px;padding:14px 12px 12px 44px;border:1px solid #E2E8F0;border-radius:14px;background:#fff;box-shadow:0 1px 3px rgba(15,23,42,.06);width:100%!important;max-width:100%!important;min-width:0!important}
#tab-doc-patients-records #dior-patient-records-table tbody tr.pr-row[data-filter-hidden="true"]{display:none}
#tab-doc-patients-records #dior-patient-records-table tbody td{min-width:0;padding:0!important;border:0!important;background:transparent!important;white-space:normal!important}
#tab-doc-patients-records #dior-patient-records-table tbody td:nth-child(1){position:absolute;left:12px;top:16px}
#tab-doc-patients-records #dior-patient-records-table tbody td:nth-child(2){grid-column:1/2;grid-row:2;font-size:11px!important;color:#64748B!important}
#tab-doc-patients-records #dior-patient-records-table tbody td:nth-child(2)::before{content:attr(data-label) ": ";font-weight:600}
#tab-doc-patients-records #dior-patient-records-table tbody td:nth-child(3){grid-column:1/-1;grid-row:1;padding-right:88px!important;font-size:15px!important}
#tab-doc-patients-records #dior-patient-records-table tbody td:nth-child(4){grid-column:2;grid-row:2;justify-self:end;color:#64748B!important}
#tab-doc-patients-records #dior-patient-records-table tbody td:nth-child(5),#tab-doc-patients-records #dior-patient-records-table tbody td:nth-child(6),#tab-doc-patients-records #dior-patient-records-table tbody td:nth-child(7){display:block;font-size:12px!important}
#tab-doc-patients-records #dior-patient-records-table tbody td:nth-child(5)::before,#tab-doc-patients-records #dior-patient-records-table tbody td:nth-child(6)::before,#tab-doc-patients-records #dior-patient-records-table tbody td:nth-child(7)::before{content:attr(data-label);display:block;margin-bottom:4px;color:#94A3B8;font-size:10px;font-weight:700;text-transform:uppercase}
#tab-doc-patients-records #dior-patient-records-table tbody td:nth-child(6){grid-column:1/-1}
#tab-doc-patients-records #dior-patient-records-table tbody td:nth-child(8){position:absolute;top:13px;right:12px}
#tab-doc-patients-records #dior-patient-records-table tbody td:nth-child(9){grid-column:1/-1;display:flex;justify-content:flex-end;border-top:1px solid #F1F5F9!important;padding-top:10px!important}
#tab-doc-patients-records .va-row-actions{gap:8px}
}
</style>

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
  if(!window.confirm('Permanently delete this patient record? The patient account and clinical history will be retained.'))return;
  button.disabled=true;sendDelete([id],false).catch(function(error){window.alert(error.message);button.disabled=false;});
 });
 if(bulk){bulk.addEventListener('click',function(){
  var ids=Array.prototype.slice.call(panel.querySelectorAll('.pr-row-checkbox:checked')).map(function(box){var row=box.closest('.pr-row');return row&&row.getAttribute('data-patient-id');}).filter(Boolean);
  if(!ids.length)return;
  if(!window.confirm('Permanently delete '+ids.length+' selected patient record(s)? Patient accounts and clinical history will be retained.'))return;
  bulk.disabled=true;sendDelete(ids,true).catch(function(error){window.alert(error.message);}).finally(function(){bulk.disabled=false;});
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
