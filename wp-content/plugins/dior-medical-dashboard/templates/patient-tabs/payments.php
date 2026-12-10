<section class="dior-tab-panel dior-ic-44a70a0420" id="tab-payments">
    <!-- Breadcrumb Header -->
    <div class="mb-4" style="display:flex;justify-content:space-between;align-items:center;padding:0;">
        <div>
            <h4 class="mb-0 text-dark" style="font-size:20px;font-weight:700;">Billing</h4>
        </div>

    </div>

    <div class="docs-card">
        <div class="docs-header-container">
            <div class="docs-title-box">
                <h2 class="table-title">Billing</h2>
                <div class="docs-title-line"></div>
            </div>
            <div class="docs-actions-wrapper">
                <div class="input-group input-group-sm dior-bs-search-group" style="width: 240px;">

                    <input type="text" id="dior-bill-search-input" class="form-control border-start-0 ps-0"
                        placeholder="Search records..." aria-label="Search box" onkeyup="diorFilterBill()">
                </div>
                <div class="docs-actions-group">
                    <button type="button" aria-label="Delete selected items" class="docs-icon-btn docs-btn-danger btn"
                        title="Delete Selected">
                        <i class="fas fa-trash"></i>
                    </button>
                    <button type="button" aria-label="Export to CSV" class="docs-icon-btn docs-btn-success btn"
                        title="Export to CSV" onclick="diorDownloadBillCSV()">
                        <i class="fas fa-file-arrow-down"></i>
                    </button>
                    <button type="button" aria-label="Refresh data" class="docs-icon-btn docs-btn-info btn" title="Refresh Page"
                        onclick="window.location.reload()">
                        <i class="fas fa-rotate-right"></i>
                    </button>
                </div>
            </div>
        </div>
        <div class="docs-table-wrapper">
            <table class="docs-table table table-hover" id="dior-bill-table">
                <thead>
                    <tr>
                        <th>Invoice No</th>
                        <th>Doctor</th>
                        <th>Date</th>
                        <th>Amount</th>
                        <th>Tax</th>
                        <th>Discount</th>
                        <th>Total</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="dior-bill-tbody">
                    <?php
                    $billing_rows = (!empty($payments) && is_array($payments)) ? $payments : [];
                    if (!empty($billing_rows)):
                        foreach ($billing_rows as $pm):
                            $inv_no = $pm['invoice_uid'] ?? $pm['invoice_id'] ?? $pm['payment_uid'] ?? $pm['id'] ?? '—';
                            $doc_name = $pm['doctor_name'] ?? '';
                            if ($doc_name === '' && !empty($pm['doctor_id'])) {
                                $doc_user = get_userdata((int) $pm['doctor_id']);
                                $doc_name = $doc_user ? $doc_user->display_name : '—';
                            }
                            if ($doc_name === '') {
                                $doc_name = '—';
                            }
                            $raw_date = $pm['date'] ?? $pm['paid_at'] ?? $pm['created_at'] ?? '';
                            $bill_date = $raw_date !== '' ? (strtotime($raw_date) ? wp_date('M j, Y', strtotime($raw_date)) : $raw_date) : '—';
                            $raw_amount = $pm['amount'] ?? '$0';
                            $bill_amount = is_numeric($raw_amount) ? ('$' . number_format((float) $raw_amount, 2)) : $raw_amount;
                            $raw_tax = $pm['tax'] ?? '$0';
                            $bill_tax = is_numeric($raw_tax) ? ('$' . number_format((float) $raw_tax, 2)) : $raw_tax;
                            $raw_disc = $pm['discount'] ?? '$0';
                            $bill_disc = is_numeric($raw_disc) ? ('$' . number_format((float) $raw_disc, 2)) : $raw_disc;
                            $raw_total = $pm['total'] ?? $bill_amount;
                            $bill_total = is_numeric($raw_total) ? ('$' . number_format((float) $raw_total, 2)) : $raw_total;

                            $bm_args = sprintf(
                                "'%s','%s','%s','%s','%s','%s','%s'",
                                esc_js($inv_no),
                                esc_js($doc_name),
                                esc_js($bill_date),
                                esc_js($bill_amount),
                                esc_js($bill_tax),
                                esc_js($bill_disc),
                                esc_js($bill_total)
                            );
                            ?>
                        <tr data-record-id="<?php echo esc_attr($inv_no); ?>"
                            onclick="diorOpenBillingModal(<?php echo $bm_args; ?>)"
                            class="dior-ic-8e7e606bc6">
                            <td data-label="Invoice No"><span class="cell-text"><?php echo esc_html($inv_no); ?></span></td>
                            <td data-label="Doctor"><span class="cell-text"><?php echo esc_html($doc_name); ?></span></td>
                            <td data-label="Date"><div class="cell-content cell-icon-text">
                                    <i class="far fa-calendar cell-icon dior-ic-d53ea48df0"></i>
                                    <span class="cell-text"><?php echo esc_html($bill_date); ?></span>
                                </div>
                            </td>
                            <td data-label="Amount"><span class="cell-text"><?php echo esc_html($bill_amount); ?></span></td>
                            <td data-label="Tax"><span class="cell-text"><?php echo esc_html($bill_tax); ?></span></td>
                            <td data-label="Discount"><span class="cell-text"><?php echo esc_html($bill_disc); ?></span></td>
                            <td data-label="Total"><span class="cell-text"><?php echo esc_html($bill_total); ?></span></td>
                            <td data-label="Actions"><div class="cell-content action-cell" style="gap:8px;">
                                    <button type="button" class="btn btn-sm btn-success" title="Download Bill"
                                        onclick="event.stopPropagation(); diorDownloadBillPdf(<?php echo $bm_args; ?>, this)">
                                        <i class="fas fa-download"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-info" title="View Bill"
                                        onclick="event.stopPropagation(); diorOpenBillingModal(<?php echo $bm_args; ?>)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-secondary" title="Print Bill"
                                        onclick="event.stopPropagation(); diorPrintBill(<?php echo $bm_args; ?>)">
                                        <i class="fas fa-print"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="dior-empty-state">No billing records available.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>


    <div class="dior-billing-modal-backdrop dior-ic-b546859a82" id="diorBillingModal">
        <div class="modal-content dior-ic-7903a9dded">
            <div class="modal-header details-modal-header dior-ic-feb0429751">
                <div class="header-left dior-ic-fbd29a13bb">
                    <div class="header-icon-wrapper dior-ic-01e9887431">
                        <i class="fas fa-file-invoice-dollar"></i>
                    </div>
                    <div class="header-title-wrapper">
                        <h4 class="modal-title dior-ic-515659bf18">Billing Details</h4>
                        <span class="modal-subtitle dior-ic-55709c3d5d" id="billModalSubtitle"></span>
                    </div>
                </div>
                <div class="header-actions dior-ic-fbd29a13bb">
                    <button type="button" class="btn btn-light dior-ic-7a752f6c0e">
                        <span>Edit</span>
                    </button>
                    <button type="button" onclick="diorCloseBillingModal()" class="dior-ic-7a752f6c0e btn">
                        close
                    </button>
                </div>
            </div>
            <div class="modal-body details-modal-body dior-ic-602bae732d">
                <div class="details-hero-card dior-ic-49c0d4651a">
                    <div class="hero-avatar-wrapper">
                        <img alt="avatar" class="hero-avatar dior-ic-02045d41a0" id="billModalAvatar" src="">
                    </div>
                    <div class="hero-content">
                        <h3 class="hero-title dior-ic-6bc196bb21" id="billModalDocName"></h3>
                    </div>
                </div>
                <div class="details-grid-container">
                    <div class="row g-3 dior-ic-bd41a014a7">

                        <div class="col-lg-6 col-md-6 col-sm-12 col-xl-6 dior-ic-f8f25bc60b">
                            <div class="detail-field-card dior-ic-57d219ccba">
                                <div class="field-label-group dior-ic-b85bb26d7d">
                                    <span class="field-label">Invoice No</span>
                                </div>
                                <div class="field-value-wrapper"><span class="field-value dior-ic-3b2d8e2576"
                                        id="billModalInv"></span></div>
                            </div>
                        </div>

                        <div class="col-lg-6 col-md-6 col-sm-12 col-xl-6 dior-ic-f8f25bc60b">
                            <div class="detail-field-card dior-ic-57d219ccba">
                                <div class="field-label-group dior-ic-b85bb26d7d">
                                    <span class="field-label">Doctor Name</span>
                                </div>
                                <div class="field-value-wrapper"><span class="field-value dior-ic-3b2d8e2576"
                                        id="billModalDocName2"></span></div>
                            </div>
                        </div>

                        <div class="col-lg-6 col-md-6 col-sm-12 col-xl-6 dior-ic-f8f25bc60b">
                            <div class="detail-field-card dior-ic-57d219ccba">
                                <div class="field-label-group dior-ic-b85bb26d7d">
                                    <span class="field-label">Date</span>
                                </div>
                                <div class="field-value-wrapper"><span class="field-value dior-ic-3b2d8e2576"
                                        id="billModalDate"></span></div>
                            </div>
                        </div>

                        <div class="col-lg-6 col-md-6 col-sm-12 col-xl-6 dior-ic-f8f25bc60b">
                            <div class="detail-field-card dior-ic-57d219ccba">
                                <div class="field-label-group dior-ic-b85bb26d7d">
                                    <span class="field-label">Amount</span>
                                </div>
                                <div class="field-value-wrapper"><span class="field-value dior-ic-3b2d8e2576"
                                        id="billModalAmount"></span></div>
                            </div>
                        </div>

                        <div class="col-lg-6 col-md-6 col-sm-12 col-xl-6 dior-ic-f8f25bc60b">
                            <div class="detail-field-card dior-ic-57d219ccba">
                                <div class="field-label-group dior-ic-b85bb26d7d">
                                    <span class="field-label">Tax</span>
                                </div>
                                <div class="field-value-wrapper"><span class="field-value dior-ic-3b2d8e2576"
                                        id="billModalTax"></span></div>
                            </div>
                        </div>

                        <div class="col-lg-6 col-md-6 col-sm-12 col-xl-6 dior-ic-f8f25bc60b">
                            <div class="detail-field-card dior-ic-57d219ccba">
                                <div class="field-label-group dior-ic-b85bb26d7d">
                                    <span class="field-label">Discount</span>
                                </div>
                                <div class="field-value-wrapper"><span class="field-value dior-ic-3b2d8e2576"
                                        id="billModalDisc"></span></div>
                            </div>
                        </div>

                        <div class="col-lg-6 col-md-6 col-sm-12 col-xl-6 dior-ic-f8f25bc60b">
                            <div class="detail-field-card dior-ic-57d219ccba">
                                <div class="field-label-group dior-ic-b85bb26d7d">
                                    <span class="field-label">Total</span>
                                </div>
                                <div class="field-value-wrapper"><span class="field-value dior-ic-3b2d8e2576"
                                        id="billModalTotal"></span></div>
                            </div>
                        </div>

                        <div class="col-lg-6 col-md-6 col-sm-12 col-xl-6 dior-ic-f8f25bc60b">
                            <div class="detail-field-card dior-ic-57d219ccba">
                                <div class="field-label-group dior-ic-b85bb26d7d">
                                    <span class="field-label">Actions</span>
                                </div>
                                <div class="field-value-wrapper"><span class="field-value dior-ic-e304798bad">--</span>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
            <div class="modal-footer details-modal-footer dior-ic-a11f69ed01">
                <button type="button" class="btn btn-light dior-ic-ce5cec6499" onclick="diorCloseBillingModal()">
                    Close
                </button>
            </div>
        </div>
    </div>
<style id="dior-patient-payments-mobile-fix">
#tab-payments .docs-card{width:100%;min-width:0;overflow:hidden}
#tab-payments .docs-header-container{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}
#tab-payments .docs-actions-wrapper{display:flex;align-items:center;justify-content:flex-end;gap:12px;flex-wrap:wrap;min-width:0}
#tab-payments .docs-actions-wrapper>.input-group{width:240px!important;max-width:100%}
#tab-payments .docs-actions-group{display:flex;align-items:center;gap:8px;flex-wrap:nowrap}
#tab-payments .docs-table-wrapper{width:100%;max-width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch}
#tab-payments #dior-bill-table{width:100%;min-width:900px;table-layout:auto}
#tab-payments #dior-bill-table th,#tab-payments #dior-bill-table td{white-space:nowrap;vertical-align:middle}
#tab-payments #dior-bill-table td:nth-child(2){white-space:normal;min-width:150px}
#tab-payments #dior-bill-table .action-cell{display:flex;align-items:center;flex-wrap:nowrap;gap:6px!important}
#tab-payments #dior-bill-table .action-cell .btn{flex:0 0 34px;min-width:34px;min-height:32px;padding:5px}
@media(max-width:767px){
 #tab-payments{width:100%;max-width:100%;overflow-x:hidden}
 #tab-payments .docs-card{padding:14px 12px!important;border-radius:12px}
 #tab-payments .docs-header-container{align-items:flex-start;flex-direction:column;gap:12px}
 #tab-payments .docs-title-box{width:100%}
 #tab-payments .docs-actions-wrapper{width:100%;display:flex;align-items:center;flex-wrap:nowrap;gap:8px}
 #tab-payments .docs-actions-wrapper>.input-group{width:auto!important;flex:1 1 auto;min-width:0}
 #tab-payments .docs-actions-wrapper>.input-group input{width:100%;min-width:0;font-size:13px}
 #tab-payments .docs-actions-group{flex:0 0 auto;gap:6px}
 #tab-payments .docs-actions-group .docs-icon-btn{width:36px;height:36px;min-width:36px;padding:0;display:inline-flex;align-items:center;justify-content:center}
 #tab-payments .docs-table-wrapper{overflow:visible!important}
 #tab-payments #dior-bill-table{display:block;width:100%;min-width:0!important;table-layout:auto;border:0}
 #tab-payments #dior-bill-table thead{display:none!important}
 #tab-payments #dior-bill-table tbody{display:flex;flex-direction:column;gap:12px;width:100%}
 #tab-payments #dior-bill-table tbody tr[data-record-id]{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:0 12px;width:100%;padding:10px 12px;background:#fff;border:1px solid #e2e8f0;border-radius:10px;box-shadow:0 2px 8px rgba(15,23,42,.04);box-sizing:border-box}
 #tab-payments #dior-bill-table tbody tr[data-record-id]>td{display:flex;flex-direction:column;align-items:flex-start;justify-content:center;gap:4px;min-width:0;width:auto;padding:9px 2px!important;border:0!important;border-bottom:1px solid #edf1f6!important;white-space:normal!important;overflow-wrap:anywhere;box-sizing:border-box;text-align:left!important;font-size:13px}
 #tab-payments #dior-bill-table tbody tr[data-record-id]>td::before{content:attr(data-label);display:block;color:#64748b;font-size:10px;font-weight:700;letter-spacing:.045em;text-transform:uppercase;line-height:1.3}
 #tab-payments #dior-bill-table tbody tr[data-record-id]>td:nth-child(1){grid-column:1/-1}
 #tab-payments #dior-bill-table tbody tr[data-record-id]>td:nth-child(2){min-width:0}
 #tab-payments #dior-bill-table tbody tr[data-record-id]>td:nth-child(7){font-weight:700;color:#0b3b70}
 #tab-payments #dior-bill-table tbody tr[data-record-id]>td:last-child{grid-column:1/-1;border-bottom:0!important}
 #tab-payments #dior-bill-table tbody tr[data-record-id]>td:last-child .action-cell{width:100%;display:flex;flex-direction:row;align-items:center;justify-content:flex-start;gap:8px!important}
 #tab-payments #dior-bill-table tbody tr[data-record-id]>td:last-child .action-cell .btn{width:38px;height:36px;min-width:38px;display:inline-flex;align-items:center;justify-content:center}
 #tab-payments #dior-bill-table tbody tr:not([data-record-id]){display:block;width:100%}
 #tab-payments #dior-bill-table tbody tr:not([data-record-id]) td{display:block;width:100%;white-space:normal;text-align:center}
}
@media(max-width:360px){
 #tab-payments .docs-card{padding:10px 8px!important}
 #tab-payments .docs-actions-group{gap:4px}
 #tab-payments .docs-actions-group .docs-icon-btn{width:32px;height:34px;min-width:32px}
 #tab-payments #dior-bill-table tbody tr[data-record-id]{gap:0 8px;padding:8px}
}
</style>
</section>