<section class="dior-tab-panel" id="tab-doc-accounts-invoice" style="display: none; background: #f8fafc; padding: 20px; position: relative; overflow: hidden;">
    
    <!-- Scoped CSS to prevent watermark & match design -->
    <style>
    #tab-doc-accounts-invoice .dior-page-watermark,
    #tab-doc-accounts-invoice .page-watermark,
    #tab-doc-accounts-invoice .dior-big-title,
    .dior-doctor-wrap #tab-doc-accounts-invoice .dior-page-watermark,
    .dior-doctor-wrap #tab-doc-accounts-invoice .page-watermark,
    .dior-doctor-wrap #tab-doc-accounts-invoice .dior-big-title {
        display: none !important;
        opacity: 0 !important;
        visibility: hidden !important;
    }

    .dior-invoice-card {
        background: #ffffff;
        border-radius: 16px;
        box-shadow: 0 12px 40px rgba(15,23,42,.06);
        border: 1px solid #eef2f6;
        padding: 40px 50px;
        position: relative;
    }
    
    .dior-invoice-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 2px dashed #e2e8f0;
        padding-bottom: 24px;
        margin-bottom: 30px;
    }
    
    .dior-invoice-header-controls{display:flex;flex-direction:column;align-items:flex-end;gap:9px;min-width:190px}
    .dior-invoice-header-controls label{font-size:12px;font-weight:700;color:#475569;margin:0}
    .dior-invoice-header-controls .dior-invoice-period-select{width:190px;min-width:190px}
    .dior-invoice-header-controls #download-invoice-pdf{width:190px;justify-content:center}
    .dior-invoice-bottom-actions{display:flex;justify-content:flex-end;margin-top:22px;padding-top:18px;border-top:1px solid #eef2f6}
    .dior-invoice-bottom-actions #download-invoice-pdf{min-width:190px;justify-content:center}
    .dior-invoice-header{align-items:flex-start}
    .dior-invoice-header h2 {
        font-size: 20px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        text-transform: uppercase;
        letter-spacing: 1px;
    }
    
    .dior-status-paid {
        background: #ecfdf5;
        color: #059669;
        padding: 8px 18px;
        border-radius: 30px;
        font-size: 13px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 1px;
        border: 1px solid #a7f3d0;
        box-shadow: 0 4px 12px rgba(5,150,105,0.15);
    }
    
    .dior-invoice-info {
        display: flex;
        justify-content: space-between;
        margin-bottom: 40px;
        flex-wrap: wrap;
        gap: 20px;
    }
    
    .dior-company-info img {
        height: 100px;
        width: auto;
        max-width: 190px;
        object-fit: contain;
        display: block;
        margin-bottom: 16px;
    }
    
    .dior-company-info h3 {
        font-size: 18px;
        font-weight: 800;
        color: #1e293b;
        margin: 0 0 10px 0;
    }
    
    .dior-address-text {
        font-size: 14px;
        color: #64748b;
        line-height: 1.8;
        margin: 0;
    }
    
    .dior-client-info {
        text-align: right;
    }
    
    .dior-client-info .bill-to {
        font-size: 11px;
        font-weight: 800;
        color: #94a3b8;
        text-transform: uppercase;
        margin: 0 0 8px 0;
        letter-spacing: 1px;
    }
    
    .dior-client-info h4 {
        font-size: 18px;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 10px 0;
    }
    
    .dior-invoice-meta {
        margin-top: 24px;
        font-size: 14px;
    }
    
    .dior-invoice-meta .meta-item {
        margin-bottom: 8px;
    }
    
    .dior-invoice-meta .meta-label {
        color: #64748b;
        margin-right: 8px;
        display: inline-block;
        width: 100px;
        text-align: right;
    }
    
    .dior-invoice-meta .meta-value {
        color: #1e293b;
        font-weight: 700;
    }
    
    .dior-invoice-table-section .section-title {
        font-size: 18px;
        font-weight: 800;
        color: #1e293b;
        margin-bottom: 20px;
    }
    
    .dior-invoice-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 40px;
    }
    
    .dior-invoice-table th,
    .dior-invoice-table td {
        border-left: none !important;
        border-right: none !important;
        border-top: none !important;
    }
    
    .dior-invoice-table th {
        background: #f8fafc !important;
        color: #475569;
        font-size: 12px;
        font-weight: 800;
        text-transform: uppercase;
        padding: 16px;
        text-align: left;
        border-bottom: 2px solid #e2e8f0 !important;
        letter-spacing: 1px;
    }
    
    .dior-invoice-table td {
        padding: 18px 16px;
        font-size: 14px;
        color: #475569;
        border-bottom: 1px solid #f1f5f9 !important;
        vertical-align: middle;
    }
    
    .dior-invoice-table th.text-end,
    .dior-invoice-table td.text-end { text-align: right; }
    
    .dior-invoice-table th.text-center,
    .dior-invoice-table td.text-center { text-align: center; }
    
    .dior-invoice-table tfoot td {
        padding: 24px 16px;
        font-size: 16px;
        border-bottom: none !important;
    }
    
    .dior-invoice-summary-section {
        margin-top: 20px;
        display: flex;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 30px;
        margin-bottom: 40px;
    }
    
    .dior-payment-info {
        flex: 1;
        min-width: 300px;
        background: linear-gradient(145deg, #f8fafc, #f1f5f9);
        padding: 24px;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
    }
    
    .dior-payment-info .section-title {
        font-size: 16px;
        font-weight: 800;
        color: #1e293b;
        margin: 0 0 16px 0;
    }
    
    .dior-payment-details .detail-row {
        display: flex;
        margin-bottom: 12px;
        font-size: 14px;
    }
    
    .dior-payment-details .label {
        width: 140px;
        color: #64748b;
        font-weight: 500;
    }
    
    .dior-payment-details .value {
        color: #1e293b;
        font-weight: 700;
    }
    
    .dior-totals-box {
        flex: 0 0 350px;
    }
    
    .dior-totals-row {
        display: flex;
        justify-content: space-between;
        padding: 12px 0;
        font-size: 15px;
        color: #475569;
        border-bottom: 1px dashed #e2e8f0;
    }
    
    .dior-totals-row:last-child {
        border-bottom: none;
    }
    
    .dior-totals-row.total {
        border-top: 2px solid #e2e8f0;
        border-bottom: 2px solid #e2e8f0;
        padding: 20px 0;
        margin-top: 12px;
        font-size: 20px;
        font-weight: 900;
        color: #1A528E;
    }
    
    .dior-invoice-actions {
        display: flex;
        justify-content: flex-end;
        gap: 16px;
        flex-wrap: wrap;
        border-top: 1px solid #f1f5f9;
        padding-top: 30px;
    }
    
    .dior-btn {
        padding: 12px 28px !important;
        border-radius: 8px !important;
        font-size: 14px !important;
        font-weight: 700 !important;
        border: none !important;
        cursor: pointer;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        line-height: normal !important;
        height: auto !important;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .dior-invoice-filter-bar{justify-content:flex-end;border-top:0;border-bottom:1px solid #f1f5f9;padding:0 0 22px;margin:0 0 24px}\n    .dior-invoice-export-controls{display:flex;align-items:center;justify-content:flex-end;gap:12px;flex-wrap:wrap}
    .dior-invoice-export-controls label{font-size:13px;font-weight:700;color:#475569;margin:0}
    .dior-invoice-period-select{min-width:145px;padding:11px 36px 11px 13px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#1e293b;font-size:14px;font-weight:600;min-height:44px}
    .dior-btn-primary { background: #1A528E !important; color: #ffffff !important; border: 1px solid #1A528E !important; box-shadow: 0 4px 12px rgba(26,82,142,0.18) !important; }
    .dior-btn-info { background: #1A528E !important; color: #ffffff !important; border: 1px solid #1A528E !important; box-shadow: 0 4px 12px rgba(26,82,142,0.18) !important; }
    .dior-btn-secondary { background: #1A528E !important; color: #ffffff !important; border: 1px solid #1A528E !important; box-shadow: 0 4px 12px rgba(26,82,142,0.18) !important; }
    
    .dior-btn:hover {
        transform: translateY(-2px);
        background: #0B3768 !important;
        border-color: #0B3768 !important;
        color: #ffffff !important;
        filter: none;
        box-shadow: 0 5px 14px rgba(11,55,104,0.22) !important;
    }
    </style>

    <!-- Header Breadcrumb without .breadcrumb-main -->
    <div class="mb-4" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; position: relative; z-index: 5;">
        <div>
            <h4 class="mb-0" style="font-size: 20px; font-weight: 700; color: #1e293b;">Invoice</h4>
        </div>
        <div>
            <ul class="va-breadcrumb-list" style="display: flex; gap: 8px; list-style: none; padding: 0; margin: 0; align-items: center; font-size: 12px;">
                <li><a href="javascript:void(0)"><i class="fas fa-house" style="color: #2563eb;"></i></a></li>
                <li style="color: #cbd5e1;">/</li>
                <li><a href="javascript:void(0)" style="color: #64748b; text-decoration: none;">Accounts</a></li>
                <li style="color: #cbd5e1;">/</li>
                <li class="active"><span style="color: #1e293b; font-weight: 600;">Invoice</span></li>
            </ul>
        </div>
    </div>

    <!-- Subtab Navigation Bar -->
    <div class="dior-subtab-nav-bar px-1 mb-4">
        <button type="button" class="dior-subtab-pill btn" data-doc-tab="doc-accounts-bill-list" onclick="if(typeof diorDocSwitchTab==='function') diorDocSwitchTab('doc-accounts-bill-list');">
            <i class="fas fa-receipt"></i> Bill List
        </button>
        <button type="button" class="dior-subtab-pill btn" data-doc-tab="doc-accounts-income" onclick="if(typeof diorDocSwitchTab==='function') diorDocSwitchTab('doc-accounts-income');">
            <i class="fas fa-arrow-trend-up"></i> Income
        </button>
        <button type="button" class="dior-subtab-pill btn" data-doc-tab="doc-accounts-income-report" onclick="if(typeof diorDocSwitchTab==='function') diorDocSwitchTab('doc-accounts-income-report');">
            <i class="fas fa-chart-pie"></i> Income Report
        </button>
        <button type="button" class="dior-subtab-pill btn active" data-doc-tab="doc-accounts-invoice" onclick="if(typeof diorDocSwitchTab==='function') diorDocSwitchTab('doc-accounts-invoice');">
            <i class="fas fa-file-invoice"></i> Invoice
        </button>
    </div>

    <!-- Main Card -->
    <div class="dior-invoice-card">

        <?php
        global $wpdb;
        $inv_table = $wpdb->prefix . 'dior_invoices';
        $invoice_rows = [];
        $invoice_seen = [];
        $doctor_id = get_current_user_id();
        if (user_can($doctor_id, 'manage_options')) {
            $accounts = get_users(['role' => 'doctor', 'number' => 1, 'fields' => 'ID']);
            if ($accounts) $doctor_id = (int) $accounts[0];
        }
        $doctor_scope = class_exists('Dior_Doctor_Resolver')
            ? Dior_Doctor_Resolver::get_accessible_doctor_ids($doctor_id)
            : [$doctor_id];
        $doctor_scope = array_values(array_unique(array_filter(array_map('absint', (array) $doctor_scope))));

        // Read all saved invoice records for this doctor's permitted scope.
        if ($doctor_scope && $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $inv_table)) === $inv_table) {
            $placeholders = implode(',', array_fill(0, count($doctor_scope), '%d'));
            $sql = "SELECT i.*, p.first_name, p.last_name, u.display_name AS patient_display
                    FROM $inv_table i
                    LEFT JOIN {$wpdb->prefix}dior_patients p ON (p.user_id = i.patient_id OR p.id = i.patient_id)
                    LEFT JOIN {$wpdb->users} u ON u.ID = i.patient_id
                    WHERE i.doctor_id IN ($placeholders)
                    ORDER BY i.created_at DESC, i.id DESC LIMIT 500";
            $saved_rows = $wpdb->get_results($wpdb->prepare($sql, ...$doctor_scope), ARRAY_A);
            foreach ((array) $saved_rows as $row) {
                $uid = (string) ($row['invoice_uid'] ?? '');
                if ($uid !== '') $invoice_seen[$uid] = true;
                $patient_name = trim((string) (($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')));
                if ($patient_name === '') $patient_name = (string) ($row['patient_display'] ?? 'Patient');
                $invoice_rows[] = [
                    'uid' => $uid !== '' ? $uid : ('INV-' . absint($row['id'] ?? 0)),
                    'patient' => $patient_name,
                    'description' => $row['service_type'] ?? ($row['description'] ?? 'Medical Consultation'),
                    'amount' => (float) ($row['amount'] ?? $row['total_amount'] ?? 0),
                    'total' => (float) ($row['total_amount'] ?? $row['amount'] ?? 0),
                    'tax' => (float) ($row['tax'] ?? 0),
                    'discount' => (float) ($row['discount'] ?? 0),
                    'status' => $row['status'] ?? 'Unpaid',
                    'method' => $row['payment_method'] ?? 'Card',
                    'date' => $row['created_at'] ?? '',
                    'currency' => $row['currency'] ?? 'USD',
                ];
            }
        }

        // Merge Stripe payment receipts. This is intentionally not an empty-table-only fallback:
        // older payment receipts and newer invoice rows can coexist.
        if ($doctor_scope) {
            $meta_rows = $wpdb->get_results(
                $wpdb->prepare("SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key = %s", 'dior_payments'),
                ARRAY_A
            );
            foreach ((array) $meta_rows as $meta_row) {
                $items = maybe_unserialize($meta_row['meta_value']);
                if (!is_array($items)) continue;
                $patient = get_userdata((int) $meta_row['user_id']);
                foreach ($items as $item) {
                    if (!is_array($item)) continue;
                    if (!in_array(absint($item['doctor_id'] ?? 0), $doctor_scope, true)) continue;
                    $uid = (string) ($item['invoice_uid'] ?? $item['id'] ?? '');
                    if ($uid === '' || isset($invoice_seen[$uid])) continue;
                    $invoice_seen[$uid] = true;
                    $amount_raw = $item['amount'] ?? $item['total'] ?? 0;
                    $total_raw = $item['total'] ?? $item['amount'] ?? 0;
                    $invoice_rows[] = [
                        'uid' => sanitize_text_field($uid),
                        'patient' => $patient ? $patient->display_name : 'Patient',
                        'description' => $item['description'] ?? ($item['service_type'] ?? 'Appointment Payment'),
                        'amount' => (float) preg_replace('/[^0-9.\\-]/', '', (string) $amount_raw),
                        'total' => (float) preg_replace('/[^0-9.\\-]/', '', (string) $total_raw),
                        'tax' => (float) ($item['tax'] ?? 0),
                        'discount' => (float) ($item['discount'] ?? 0),
                        'status' => $item['status'] ?? 'Paid',
                        'method' => $item['method'] ?? 'Stripe',
                        'date' => $item['date'] ?? '',
                        'currency' => $item['currency'] ?? 'USD',
                    ];
                }
            }
        }

        usort($invoice_rows, static function ($a, $b) {
            return (strtotime((string) ($b['date'] ?? '')) ?: 0) <=> (strtotime((string) ($a['date'] ?? '')) ?: 0);
        });
        $paid_total = 0.0;
        $paid_count = 0;
        foreach ($invoice_rows as $row) {
            if (in_array(strtolower((string) ($row['status'] ?? '')), ['paid', 'completed', 'succeeded'], true)) {
                $paid_total += (float) ($row['total'] ?? 0);
                $paid_count++;
            }
        }
        $currency = !empty($invoice_rows) ? strtoupper((string) ($invoice_rows[0]['currency'] ?? 'USD')) : 'USD';
        $currency_symbol = $currency === 'USD' ? '$' : $currency . ' ';
        ?>
        <?php if (empty($invoice_rows)): ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-file-invoice fs-2 d-block mb-2 text-secondary opacity-50"></i>
                <p class="mb-0 fw-semibold small">No invoice available yet.</p>
            </div>
        <?php else: ?>
            <div id="invoice-pdf-content" style="background:#fff;padding-bottom:20px;">
                <div class="dior-invoice-header">
                    <h2>PAYMENT INVOICES</h2>
                    <div class="dior-invoice-header-controls">
                        <label for="invoice-export-period">Filter invoices by</label>
                        <select id="invoice-export-period" class="dior-invoice-period-select">
                            <option value="daily" selected>Daily</option>
                            <option value="weekly">Weekly (Last 7 Days)</option>
                            <option value="monthly">Monthly</option>
                            <option value="yearly">Yearly</option>
                        </select>

                    </div>
                </div>
                <div class="dior-invoice-info">
                    <div class="dior-company-info">
                        <img src="https://diormedical.com/wp-content/uploads/2026/08/Dior-Medical-Luxury-Emblem.png" alt="Dior Medical Logo">
                        <h3>Dior Medical</h3>
                        <p class="dior-address-text">HIPAA-Compliant Healthcare Platform</p>
                    </div>
                    <div class="dior-client-info">
                        <h3 class="bill-to">DOCTOR ACCOUNT</h3>
                        <h4><?php echo esc_html(wp_get_current_user()->display_name); ?></h4>
                        <div class="dior-invoice-meta">
                            <div class="meta-item"><span class="meta-label">Records:</span> <span class="meta-value" id="invoice-meta-record-count"><?php echo esc_html((string) count($invoice_rows)); ?></span></div>
                            <div class="meta-item"><span class="meta-label">Generated:</span> <span class="meta-value"><?php echo esc_html(wp_date('M j, Y')); ?></span></div>
                        </div>
                    </div>
                </div>
                <div class="dior-invoice-table-section">
                    <div style="overflow-x:auto;">
                        <table class="dior-invoice-table table table-hover dior-static-skip">
                            <thead>
                                <tr>
                                    <th>#</th><th>Invoice ID</th><th>Description</th><th>Patient</th>
                                    <th class="text-center">Date</th><th class="text-center">Method</th>
                                    <th class="text-center">Status</th><th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($invoice_rows as $index => $row):
                                    $date_label = !empty($row['date']) && strtotime((string) $row['date']) ? wp_date('M j, Y', strtotime((string) $row['date'])) : '—';
                                    $row_currency = strtoupper((string) ($row['currency'] ?? 'USD'));
                                    $row_symbol = $row_currency === 'USD' ? '$' : $row_currency . ' ';
                                    $row_status = ucfirst((string) $row['status']);
                                ?>
                                <tr data-invoice-ts="<?php echo esc_attr((string) (strtotime((string) ($row['date'] ?? '')) ?: 0)); ?>" data-invoice-total="<?php echo esc_attr((string) (float) ($row['total'] ?? 0)); ?>" data-invoice-status="<?php echo esc_attr(strtolower((string) ($row['status'] ?? ''))); ?>" data-invoice-currency="<?php echo esc_attr(strtoupper((string) ($row['currency'] ?? 'USD'))); ?>">
                                    <td><?php echo esc_html((string) ($index + 1)); ?></td>
                                    <td><?php echo esc_html($row['uid']); ?></td>
                                    <td><?php echo esc_html($row['description']); ?></td>
                                    <td><?php echo esc_html($row['patient']); ?></td>
                                    <td class="text-center"><?php echo esc_html($date_label); ?></td>
                                    <td class="text-center"><?php echo esc_html($row['method']); ?></td>
                                    <td class="text-center"><?php echo esc_html($row_status); ?></td>
                                    <td class="text-end"><?php echo esc_html($row_symbol . number_format((float) $row['total'], 2)); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="dior-invoice-summary-section">
                    <div class="dior-payment-info">
                        <h3 class="section-title">Payment Summary</h3>
                        <div class="dior-payment-details">
                            <div class="detail-row"><span class="label">Total records:</span><span class="value" id="invoice-summary-record-count"><?php echo esc_html((string) count($invoice_rows)); ?></span></div>
                            <div class="detail-row"><span class="label">Paid records:</span><span class="value" id="invoice-summary-paid-count"><?php echo esc_html((string) $paid_count); ?></span></div>
                        </div>
                    </div>
                    <div class="dior-totals-box">
                        <div class="dior-totals-row"><span>Paid total:</span><span id="invoice-paid-total"><?php echo esc_html($currency_symbol . number_format($paid_total, 2)); ?></span></div>
                        <div class="dior-totals-row total"><span>Grand total:</span><span id="invoice-grand-total"><?php echo esc_html($currency_symbol . number_format($paid_total, 2)); ?></span></div>
                    </div>
                </div>
                <div class="dior-invoice-bottom-actions">
                    <button class="dior-btn dior-btn-info btn" type="button" id="download-invoice-pdf" <?php echo empty($invoice_rows) ? 'disabled' : ''; ?>><i class="fas fa-file-pdf me-1"></i> Download PDF</button>
                </div>
            </div>
        <?php endif; ?>


    </div>
</section>
<style id="dior-accounts-mobile-invoice">
/* Accounts mobile responsive layout, aligned with Patient Records */

@media(max-width:767.98px){
#dior-doctor-app #dior-doc-content #tab-doc-accounts-invoice{width:100%!important;max-width:100%!important;min-width:0!important;margin:0!important;padding:14px 0 24px!important;overflow-x:clip!important;box-sizing:border-box!important}
#tab-doc-accounts-invoice>.mb-4:first-child{align-items:flex-start!important}
#tab-doc-accounts-invoice>.mb-4:first-child .va-breadcrumb-list{display:none!important}
#tab-doc-accounts-invoice .dior-subtab-nav-bar{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:8px!important;padding:0!important;margin:0 0 16px!important}
#tab-doc-accounts-invoice .dior-subtab-pill{width:100%!important;min-width:0!important;min-height:40px!important;margin:0!important;padding:8px 5px!important;font-size:12px!important;white-space:normal!important}
#tab-doc-accounts-invoice .dior-invoice-card{width:100%!important;max-width:100%!important;min-width:0!important;margin:0!important;padding:12px!important;border-radius:14px!important;box-sizing:border-box!important;overflow:hidden!important}
#tab-doc-accounts-invoice #invoice-pdf-content{width:100%!important;max-width:100%!important;padding:0 0 14px!important;box-sizing:border-box!important}
#tab-doc-accounts-invoice .dior-invoice-header{flex-wrap:wrap!important;gap:12px!important;align-items:flex-start!important}#tab-doc-accounts-invoice .dior-invoice-header-controls{width:100%!important;align-items:stretch!important}#tab-doc-accounts-invoice .dior-invoice-header-controls .dior-invoice-period-select,#tab-doc-accounts-invoice .dior-invoice-header-controls #download-invoice-pdf{width:100%!important;min-width:0!important}
#tab-doc-accounts-invoice .dior-invoice-info{display:flex!important;flex-direction:column!important;gap:18px!important}
#tab-doc-accounts-invoice .dior-client-info{text-align:left!important}
#tab-doc-accounts-invoice .dior-invoice-meta .meta-label{width:auto!important;text-align:left!important}
#tab-doc-accounts-invoice .dior-invoice-table-section>div{overflow:visible!important}
#tab-doc-accounts-invoice .dior-invoice-table{display:block!important;width:100%!important;min-width:0!important;table-layout:fixed!important;margin:0!important}
#tab-doc-accounts-invoice .dior-invoice-table thead{display:none!important}
#tab-doc-accounts-invoice .dior-invoice-table tbody{display:grid!important;gap:10px!important;width:100%!important}
#tab-doc-accounts-invoice .dior-invoice-table tbody tr{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:9px 12px!important;width:100%!important;min-width:0!important;margin:0!important;padding:12px!important;border:1px solid #E2E8F0!important;border-radius:12px!important;background:#fff!important;box-sizing:border-box!important}
#tab-doc-accounts-invoice .dior-invoice-table tbody td{display:flex!important;flex-direction:column!important;align-items:flex-start!important;gap:3px!important;min-width:0!important;padding:0!important;border:0!important;white-space:normal!important;overflow-wrap:anywhere!important;text-align:left!important;font-size:12px!important}
/* Prevent inherited desktop table column widths from squeezing mobile cells. */
#tab-doc-accounts-invoice .dior-invoice-table tbody tr{grid-template-columns:repeat(2,minmax(0,1fr))!important}
#tab-doc-accounts-invoice .dior-invoice-table tbody td{width:100%!important;max-width:100%!important;min-width:0!important;box-sizing:border-box!important}
#tab-doc-accounts-invoice .dior-invoice-table tbody td:first-child{display:none!important}
#tab-doc-accounts-invoice .dior-invoice-table tbody td:before{font-size:9px!important;font-weight:700!important;letter-spacing:.04em!important;text-transform:uppercase!important;color:#8493A7!important}
#tab-doc-accounts-invoice .dior-invoice-table tbody td:nth-child(1):before{content:"Item"}
#tab-doc-accounts-invoice .dior-invoice-table tbody td:nth-child(2){grid-column:1/-1!important;font-weight:700!important;color:#12345A!important}
#tab-doc-accounts-invoice .dior-invoice-table tbody td:nth-child(2):before{content:"Description"}
#tab-doc-accounts-invoice .dior-invoice-table tbody td:nth-child(3):before{content:"Quantity"}
#tab-doc-accounts-invoice .dior-invoice-table tbody td:nth-child(4):before{content:"Unit Price"}
#tab-doc-accounts-invoice .dior-invoice-table tbody td:nth-child(5):before{content:"Charges"}
#tab-doc-accounts-invoice .dior-invoice-table tbody td:nth-child(6):before{content:"Discount"}
#tab-doc-accounts-invoice .dior-invoice-table tbody td:nth-child(7):before{content:"Total"}
#tab-doc-accounts-invoice .dior-invoice-table tfoot{display:block!important;width:100%!important;margin-top:10px!important}
#tab-doc-accounts-invoice .dior-invoice-table tfoot tr{display:grid!important;grid-template-columns:1fr auto!important;gap:8px!important;padding:12px!important;border:1px solid #E2E8F0!important;border-radius:12px!important;background:#F8FAFC!important}
#tab-doc-accounts-invoice .dior-invoice-table tfoot td{display:block!important;padding:0!important;border:0!important;white-space:normal!important}
#tab-doc-accounts-invoice .dior-invoice-summary-section{display:flex!important;flex-direction:column!important;gap:14px!important;margin:16px 0!important}
#tab-doc-accounts-invoice .dior-payment-info{width:100%!important;min-width:0!important;padding:14px!important;box-sizing:border-box!important}
#tab-doc-accounts-invoice .dior-payment-details .detail-row{justify-content:space-between!important;gap:10px!important;flex-wrap:wrap!important}
#tab-doc-accounts-invoice .dior-payment-details .label{width:auto!important}
#tab-doc-accounts-invoice .dior-totals-box{width:100%!important;flex:1 1 auto!important}
#tab-doc-accounts-invoice .dior-invoice-actions{display:grid!important;grid-template-columns:1fr!important;gap:9px!important;padding-top:16px!important}
#tab-doc-accounts-invoice .dior-invoice-bottom-actions{display:flex!important;justify-content:stretch!important;margin-top:14px!important;padding-top:14px!important}
#tab-doc-accounts-invoice .dior-invoice-bottom-actions #download-invoice-pdf{width:100%!important;min-width:0!important}
#tab-doc-accounts-invoice .dior-invoice-actions .dior-btn{width:100%!important;justify-content:center!important}
#tab-doc-accounts-invoice .dior-invoice-export-controls{display:grid!important;grid-template-columns:1fr!important;width:100%!important}
#tab-doc-accounts-invoice .dior-invoice-period-select{width:100%!important}
}

</style>


<!-- PDF generation uses the locally enqueued html2pdf bundle and delegated dashboard handler. -->
