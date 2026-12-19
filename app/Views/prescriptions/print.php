<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Prescription <?= esc($prescription['prescription_no']) ?></title>
    <style>
        @page { size: 8.5in 5.5in; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; min-height: 100%; background: #e9ecef; color: #111; font-family: Arial, Helvetica, sans-serif; }
        .print-actions { width: 8.5in; margin: 12px auto; display: flex; justify-content: flex-end; gap: 8px; }
        .print-actions button { border: 1px solid #555; border-radius: 4px; padding: 8px 14px; background: white; cursor: pointer; }
        .sheet { width: 8.5in; min-height: 5.5in; margin: 0 auto 16px; padding: .3in; background: white; font-size: 8.5pt; line-height: 1.25; }
        .clinic { font-size: 8pt; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
        .sheet-header { padding-bottom: .14in; border-bottom: 2px solid #222; }
        .sheet-header h1 { margin: .08in 0; font-size: 17pt; }
        .patient { font-size: 12pt; font-weight: 700; }
        .meta { display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: .08in .16in; padding: .1in 0; border-bottom: 1px solid #999; }
        .label { color: #555; font-size: 7.5pt; text-transform: uppercase; }
        .value { font-weight: 600; }
        .medication { padding: .1in 0; border-bottom: 1px solid #bbb; break-inside: avoid; page-break-inside: avoid; }
        .medication h2 { margin: 0 0 .04in; font-size: 10pt; }
        .medication p { margin: .03in 0; }
        .notes { margin-top: .1in; }
        .notes p { margin: .04in 0; }
        .signature { margin-top: .2in; padding-top: .08in; border-top: 1px solid #555; }
        .signature strong { display: block; margin-bottom: .03in; }
        .muted { color: #555; font-size: 8pt; }
        @media print {
            html, body { width: 8.5in; height: auto; background: white; }
            .print-actions { display: none !important; }
            .sheet { width: 8.5in; min-height: 5.5in; margin: 0; padding: .3in; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="print-actions"><button type="button" onclick="window.print()">Print prescription</button></div>
    <main class="sheet">
        <header class="sheet-header">
            <div class="clinic"><?= esc($clinic['clinic_name'] ?? ($branch['branch_name'] ?? 'Clinic')) ?><?= ! empty($clinic['clinic_name']) && ! empty($branch['branch_name']) ? ' · ' . esc($branch['branch_name']) : '' ?></div>
            <h1>Prescription <?= esc($prescription['prescription_no']) ?></h1>
            <div class="patient"><?= esc(trim($encounter['patient_first_name'] . ' ' . $encounter['patient_last_name'])) ?></div>
            <div>Patient #<?= esc($encounter['patient_no']) ?> · Encounter <?= esc($encounter['encounter_no']) ?></div>
        </header>
        <section class="meta">
            <div><div class="label">Prescriber</div><div class="value"><?= esc(trim(($encounter['doctor_first_name'] ?? '') . ' ' . ($encounter['doctor_last_name'] ?? '')) ?: 'Doctor #' . $prescription['doctor_id']) ?></div></div>
            <div><div class="label">Prescription date</div><div class="value"><?= esc($prescription['prescription_date']) ?></div></div>
            <div><div class="label">Valid until</div><div class="value"><?= esc($prescription['valid_until'] ?: 'Not specified') ?></div></div>
            <div><div class="label">Status</div><div class="value"><?= esc(ucwords(str_replace('_', ' ', $displayStatus))) ?></div></div>
        </section>
        <?php foreach ($items as $index => $item): ?>
            <section class="medication">
                <h2><?= (int) $index + 1 ?>. <?= esc($item['generic_name']) ?><?= $item['brand_name'] ? ' · ' . esc($item['brand_name']) : '' ?></h2>
                <?php if ($item['strength'] || $item['dosage_form']): ?><p><?= esc(trim(($item['strength'] ?? '') . ' ' . ($item['dosage_form'] ?? ''))) ?></p><?php endif ?>
                <p><strong><?= esc($item['dose'] . ($item['dose_unit'] ? ' ' . $item['dose_unit'] : '')) ?></strong> · <?= esc($item['route']) ?> · <?= esc($item['frequency']) ?><?= $item['frequency_instructions'] ? ' · ' . esc($item['frequency_instructions']) : '' ?></p>
                <p>Quantity: <?= esc($item['quantity']) ?> <?= esc($item['quantity_unit'] ?: '') ?> · Refills: <?= esc($item['refills']) ?><?= $item['duration_unit'] ? ' · Duration: ' . esc($item['duration_value'] ?: '') . ' ' . esc($item['duration_unit']) : '' ?></p>
                <?php if ($item['is_prn']): ?><p>As needed: <?= esc($item['prn_reason']) ?></p><?php endif ?>
                <p>Substitution <?= $item['substitution_allowed'] ? 'allowed' : 'not allowed' ?></p>
                <?php if ($item['patient_instructions']): ?><p><strong>Patient instructions:</strong><br><?= nl2br(esc($item['patient_instructions'])) ?></p><?php endif ?>
            </section>
        <?php endforeach ?>
        <?php if ($prescription['clinical_notes'] || $prescription['pharmacy_notes']): ?><section class="notes"><?php if ($prescription['clinical_notes']): ?><p><strong>Clinical notes:</strong> <?= nl2br(esc($prescription['clinical_notes'])) ?></p><?php endif ?><?php if ($prescription['pharmacy_notes']): ?><p><strong>Pharmacy notes:</strong> <?= nl2br(esc($prescription['pharmacy_notes'])) ?></p><?php endif ?></section><?php endif ?>
        <footer class="signature"><strong>Signed by user #<?= esc($prescription['signed_by'] ?: '—') ?></strong><div><?= esc($prescription['signed_at'] ?: 'Not signed') ?></div><div class="muted">Prescription reference: <?= esc($prescription['prescription_no']) ?></div></footer>
    </main>
    <script>window.addEventListener('load', () => window.print());</script>
</body>
</html>
