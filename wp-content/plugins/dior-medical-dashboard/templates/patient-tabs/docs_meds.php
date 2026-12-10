<section class="dior-tab-panel" id="tab-docs_meds">

    <!-- Breadcrumb Header -->
    <div class="mb-4" style="display:flex;justify-content:space-between;align-items:center;padding:0;">
        <div>
            <h4 class="mb-0 text-dark" style="font-size:20px;font-weight:700;">Prescriptions</h4>
        </div>
    </div>

    <!-- Prescriptions Table (same design as Appointments) -->
    <div class="va-table-wrapper">
        <div class="va-table-wrapper">
            <div class="docs-card">
                <div class="docs-header-container">
                    <div class="docs-title-box">
                        <h2 class="table-title">Prescriptions</h2>
                        <div class="docs-title-line"></div>
                    </div>
                    <div class="docs-actions-wrapper">
                        <div class="input-group input-group-sm dior-bs-search-group" style="width: 240px;">

                            <input type="text" id="dior-rx-search-input" class="form-control border-start-0 ps-0"
                                placeholder="Search records..." aria-label="Search box" onkeyup="diorFilterRxTable()">
                        </div>
                        <div class="docs-actions-group">
                            <button type="button" aria-label="Export to CSV" class="docs-icon-btn docs-btn-success btn"
                                title="Export to CSV" onclick="diorDownloadRxCSV()">
                                <i class="fas fa-file-arrow-down"></i>
                            </button>
                            <button type="button" aria-label="Refresh data" class="docs-icon-btn docs-btn-info btn"
                                title="Refresh Page" onclick="window.location.reload()">
                                <i class="fas fa-rotate-right"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="docs-table-wrapper">
                    <table class="docs-table table table-hover" id="dior-rx-table">
                        <thead>
                            <tr>
                                <th style="width:36px;">
                                    <input type="checkbox" id="dior-select-all-rx"
                                        class="master-checkbox form-check-input" onclick="diorToggleSelectAllRx(this)">
                                </th>
                                <th>ID <i class="fas fa-sort"></i></th>
                                <th>MEDICATION <i class="fas fa-sort"></i></th>
                                <th>PRESCRIBED BY <i class="fas fa-sort"></i></th>
                                <th>DATE <i class="fas fa-sort"></i></th>
                                <th>CONDITION <i class="fas fa-sort"></i></th>
                                <th>STATUS <i class="fas fa-sort"></i></th>
                                <th>ACTIONS <i class="fas fa-sort"></i></th>
                            </tr>
                        </thead>
                        <tbody id="dior-rx-tbody">
                            <?php
                            $patient_rx_rows = is_array($prescriptions ?? []) ? $prescriptions : [];
                            foreach ($patient_rx_rows as $rx):
                                $rx_id = $rx['id'] ?? ($rx['order_id'] ?? '—');
                                $rx_name = $rx['name'] ?? ($rx['medication'] ?? 'Prescription');
                                $rx_doctor = $rx['prescribed_by'] ?? 'Attending Physician';
                                $rx_date = $rx['date_prescribed'] ?? ($rx['date'] ?? '—');
                                $rx_title = !empty($rx['title']) ? $rx['title'] : '';
                                $rx_disease = !empty($rx['condition']) ? $rx['condition'] : (!empty($rx['diagnosis']) ? $rx['diagnosis'] : (!empty($rx['title']) ? $rx['title'] : 'General Care'));
                                $rx_status = $rx['status'] ?? 'Active';
                                $rx_status_lc = strtolower($rx_status);
                                if ($rx_status_lc === 'active') {
                                    $rx_st_cls = 'status-confirm';
                                } elseif ($rx_status_lc === 'inactive' || $rx_status_lc === 'expired') {
                                    $rx_st_cls = 'status-cancelled';
                                } else {
                                    $rx_st_cls = 'status-pending';
                                }
                                ?>
                                <tr data-record-id="<?php echo esc_attr($rx_id); ?>">
                                    <td style="width:36px;">
                                        <input type="checkbox" class="master-checkbox rx-row-checkbox form-check-input"
                                            onclick="diorUpdateRxSelectedCount()">
                                    </td>
                                    <td>
                                        <span class="cell-text"
                                            style="font-family:monospace;font-size:12px;color:#1A528E;"><?php echo esc_html($rx_id); ?></span>
                                    </td>
                                    <td>
                                        <div class="cell-content cell-image-name" style="align-items: flex-start;">

                                            <div style="display:flex;flex-direction:column;gap:3px;">
                                                <?php if ($rx_title !== '' && $rx_title !== $rx_name && $rx_title !== 'General Medical Prescription'): ?>
                                                    <strong class="cell-text"
                                                        style="font-weight:600;color:#0F172A;font-size:13px;"><?php echo esc_html($rx_title); ?></strong>
                                                <?php endif; ?>
                                                <?php
                                                $med_lines = preg_split('/;\s*|\r\n|\n/', trim($rx_name));
                                                $med_lines = array_filter(array_map('trim', (array) $med_lines));
                                                if (empty($med_lines)) {
                                                    $med_lines = [$rx_name];
                                                }
                                                ?>
                                                <div class="cell-text doctor-name"
                                                    style="font-size:12.5px;color:#334155;line-height:1.45;display:flex;flex-direction:column;gap:3px;">
                                                    <?php foreach ($med_lines as $m_line): ?>
                                                        <div style="white-space: normal;"><?php echo esc_html($m_line); ?></div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="cell-text"><?php echo esc_html($rx_doctor); ?></span></td>
                                    <td>
                                        <div class="cell-content cell-icon-text">
                                            <i class="far fa-calendar cell-icon"></i>
                                            <span class="cell-text"><?php echo esc_html($rx_date); ?></span>
                                        </div>
                                    </td>
                                    <td><span class="cell-text"><?php echo esc_html($rx_disease); ?></span></td>
                                    <td>
                                        <span
                                            class="status-cell-text <?php echo esc_attr($rx_st_cls); ?>"><?php echo esc_html(ucfirst($rx_status)); ?></span>
                                    </td>
                                    <td>
                                        <div class="cell-content action-cell" style="gap:8px;">
                                            <button type="button" class="action-icon-btn edit-btn btn"
                                                title="View Prescription Details"
                                                onclick="diorViewRxDetails('<?php echo esc_js($rx_id); ?>', '<?php echo esc_js($rx_name); ?>', '<?php echo esc_js($rx['instructions'] ?? ''); ?>')">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button type="button" class="action-icon-btn btn" title="Download"
                                                onclick="diorDownloadRxPdf('<?php echo esc_js($rx_id); ?>')">
                                                <i class="fas fa-download"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($patient_rx_rows)): ?>
                                <tr>
                                    <td colspan="8" class="dior-empty-state">
                                        <div style="padding:40px;text-align:center;">
                                            <i class="fas fa-prescription-bottle-medical"
                                                style="font-size:40px;color:#CBD5E1;margin-bottom:12px;display:block;"></i>
                                            <p style="color:#94A3B8;margin:0;">No prescriptions available
                                                yet.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php /* ── Hidden PDF template divs — one per prescription row ── */ ?>
    <?php foreach ($patient_rx_rows as $rx):
        $pdf_id      = $rx['id'] ?? ($rx['order_id'] ?? '');
        $pdf_name    = $rx['name'] ?? ($rx['medication'] ?? 'Prescription');
        $pdf_title   = !empty($rx['title']) ? $rx['title'] : $pdf_name;
        $pdf_doctor  = $rx['prescribed_by'] ?? 'Attending Physician';
        $pdf_date    = $rx['date_prescribed'] ?? ($rx['date'] ?? '—');
        $pdf_disease = !empty($rx['condition']) ? $rx['condition'] : (!empty($rx['diagnosis']) ? $rx['diagnosis'] : 'General Care');
        $pdf_status  = $rx['status'] ?? 'Active';
        $pdf_inst    = $rx['instructions'] ?? '';
        if (!$pdf_id) continue;
    ?>
    <div id="rx-pdf-template-<?php echo esc_attr($pdf_id); ?>"
         style="display:none;"
         aria-hidden="true"
         data-rx-id="<?php echo esc_attr($pdf_id); ?>"
         data-rx-title="<?php echo esc_attr($pdf_title); ?>"
         data-rx-name="<?php echo esc_attr($pdf_name); ?>"
         data-rx-doctor="<?php echo esc_attr($pdf_doctor); ?>"
         data-rx-date="<?php echo esc_attr($pdf_date); ?>"
         data-rx-disease="<?php echo esc_attr($pdf_disease); ?>"
         data-rx-status="<?php echo esc_attr(ucfirst($pdf_status)); ?>"
         data-rx-inst="<?php echo esc_attr($pdf_inst); ?>" data-rx-json="<?php echo esc_attr(wp_json_encode($rx)); ?>">
    </div>
    <?php endforeach; ?>

    <script>
        /* ── Prescriptions Table JS ── */
        (function () {

            // Search/Filter
            window.diorFilterRxTable = function () {
                var input = document.getElementById('dior-rx-search-input');
                if (!input) return;
                var filter = input.value.toLowerCase();
                var rows = document.querySelectorAll('#dior-rx-tbody tr');
                rows.forEach(function (row) {
                    var text = row.innerText.toLowerCase();
                    row.style.display = text.includes(filter) ? '' : 'none';
                });
            };

            // Select All
            window.diorToggleSelectAllRx = function (masterCb) {
                var checkboxes = document.querySelectorAll('.rx-row-checkbox');
                checkboxes.forEach(function (cb) { cb.checked = masterCb.checked; });
                diorUpdateRxSelectedCount();
            };

            // Update count
            window.diorUpdateRxSelectedCount = function () {
                var total = document.querySelectorAll('#dior-rx-tbody tr').length;
                var selected = document.querySelectorAll('.rx-row-checkbox:checked').length;
                var el = document.getElementById('dior-rx-page-count');
                if (el) el.textContent = selected + ' selected / ' + total + ' total';
            };


        })();
    </script>

</section>