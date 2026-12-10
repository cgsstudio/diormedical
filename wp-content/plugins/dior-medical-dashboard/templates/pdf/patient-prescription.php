<?php
/** mPDF A4 prescription template. Data is prepared by Dior_Patient_Prescription_PDF. */
$e = static function($v) { return esc_html((string)($v === null || $v === '' ? '—' : $v)); };
$rows = '';
foreach ((array)$data['items'] as $i=>$item) {
    if (is_string($item)) $item = ['medication'=>$item];
    if (!is_array($item)) continue;
    $rows .= '<tr><td class="center">'.(int)($i+1).'</td><td><strong>'.$e($item['medication'] ?? $item['name'] ?? $item['medicine'] ?? '—').'</strong></td><td>'.$e($item['dosage'] ?? $item['dose'] ?? '—').'</td><td>'.$e($item['frequency'] ?? '—').'</td><td>'.$e($item['duration'] ?? '—').'</td></tr>';
}
if ($rows === '') $rows = '<tr><td colspan="5" class="center">No medication details recorded.</td></tr>';
$instructionHtml = '';
foreach (array_filter(array_map('trim', preg_split('/\\r?\\n|;/', (string)$data['instructions']))) as $line) $instructionHtml .= '<li>'.$e($line).'</li>';
if ($instructionHtml === '') $instructionHtml = '<li>No additional instructions recorded.</li>';
$logoHtml = is_readable($data['logo']) ? '<img src="'.esc_attr($data['logo']).'" style="width:120px;height:auto" />' : '<strong style="font-size:22pt;color:#12345a">DIOR MEDICAL</strong>';
$statusActive = strtolower($data['status']) === 'active';
$statusBg = $statusActive ? '#e0f5e9' : '#fff4dc';
$statusColor = $statusActive ? '#087a39' : '#946200';
?>
<!doctype html><html><head><style>
@page{margin:12mm 11mm 14mm}body{font-family:dejavusans,sans-serif;color:#142f50;font-size:10pt;line-height:1.35}
table{border-collapse:collapse;width:100%}.brand{margin-bottom:20px}.brand td{vertical-align:middle}.brand-copy{border-left:1px solid #9aabc0;padding-left:17px;font-size:14pt;line-height:1.35;color:#102e54}
.hero{margin:12px 0 22px}.hero td{vertical-align:middle}.accent{width:8px;background:#d6a333}.hero-title{font-size:29pt;font-weight:bold;color:#12345a;padding-left:17px}.hero-sub{font-size:12pt;color:#37465a;padding:4px 0 0 17px}
.status{background:<?= $statusBg ?>;color:<?= $statusColor ?>;padding:8px 15px;border-radius:22px;font-weight:bold}
.meta{background:#eef5fc;margin-bottom:22px}.meta td{width:33.33%;padding:13px;border-right:1px solid #c5d3e2}.meta td:last-child{border:0}.meta-label{font-size:8pt;color:#40536c}.meta-value{font-size:11pt;font-weight:bold;color:#102d51;margin-top:4px}
.patient{margin-bottom:20px}.patient td{vertical-align:middle}.patient-label{font-size:8pt;color:#718198;font-weight:bold}.patient-name{font-size:17pt;font-weight:bold;color:#12345a}
.items{border:1px solid #d7e1ec;margin-bottom:20px}.items th{background:#12365f;color:#fff;text-align:left;font-size:9pt;padding:11px 8px}.items td{padding:12px 8px;border-bottom:1px solid #dce5ef;font-size:9pt;vertical-align:top}.items tr:last-child td{border-bottom:0}.center{text-align:center}
.details{border:1px solid #d5e0ec;margin-top:18px}.details td{padding:11px;border-bottom:1px solid #dce5ef}.details tr:last-child td{border:0}.detail-label{width:32%;font-weight:bold;color:#23466d}.detail-value{font-weight:bold}
.instructions{margin-top:20px;background:#eef5fc}.instructions td{padding:13px;vertical-align:top}.instructions .label{width:28%;font-size:11pt;font-weight:bold;color:#123f70;border-right:2px solid #00a2e8}.instructions ul{margin:0;padding-left:18px;line-height:1.5;font-size:9pt}
.print{margin-top:28px;border-top:1px solid #cbd6e2}.print td{padding-top:10px;font-size:8pt;color:#52647c}.print td:last-child{text-align:right}
</style></head><body>
<table class="brand"><tr><td style="width:140px"><?=$logoHtml?></td><td class="brand-copy">HIPAA-Compliant<br/><strong>Healthcare Platform</strong></td></tr></table>
<table class="hero"><tr><td class="accent"></td><td><div class="hero-title">GENERAL MEDICAL PRESCRIPTION</div><div class="hero-sub">Prescription #<?=$e($data['rx_no'])?></div></td><td style="width:100px;text-align:right"><span class="status"><?=$e($data['status'])?></span></td></tr></table>
<table class="meta"><tr><td><div class="meta-label">DATE PRESCRIBED</div><div class="meta-value"><?=$e($data['date'])?></div></td><td><div class="meta-label">PRESCRIPTION ID</div><div class="meta-value"><?=$e($data['rx_no'])?></div></td><td><div class="meta-label">STATUS</div><div class="meta-value"><?=$e($data['status'])?></div></td></tr></table>
<table class="patient"><tr><td style="width:60px;font-size:22pt;color:#12365f">♙</td><td><div class="patient-label">PATIENT</div><div class="patient-name"><?=$e($data['patient'])?></div></td></tr></table>
<table class="items"><thead><tr><th style="width:6%" class="center">#</th><th style="width:32%">Medication</th><th style="width:19%">Dosage</th><th style="width:23%">Frequency</th><th style="width:20%">Duration</th></tr></thead><tbody><?=$rows?></tbody></table>
<table class="details"><tr><td class="detail-label">PRESCRIBED BY</td><td class="detail-value"><?=$e($data['doctor'])?></td></tr><tr><td class="detail-label">CONDITION / DIAGNOSIS</td><td class="detail-value"><?=$e($data['diagnosis'])?></td></tr></table>
<table class="instructions"><tr><td class="label">INSTRUCTIONS</td><td><ul><?=$instructionHtml?></ul></td></tr></table>
<table class="print"><tr><td>Generated by Dior Medical Patient Portal</td><td>Printed: <?=$e($data['printed'])?></td></tr></table>
</body></html>