<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
?>
<div class="page-wrap"><div class="page-content" style="max-width:1100px;margin:0 auto;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;flex-wrap:wrap;gap:.75rem;">
        <div>
            <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;">Import Students</h1>
            <p style="font-size:.82rem;color:#666;">Upload an XLSX workbook for validation and preview before importing.</p>
        </div>
        <a href="/data-exchange" style="color:#087A48;font-size:.85rem;font-weight:600;">Back to Data Exchange</a>
    </div>

    <?php if (!empty($_SESSION['error_message'])): ?>
    <div role="alert" style="background:#fee2e2;border:1px solid #fca5a5;color:#991b1b;padding:.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.875rem;">
        <?= htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
    </div>
    <?php endif; ?>
    <?php if (!empty($errorMessage)): ?>
    <div role="alert" style="background:#fee2e2;border:1px solid #fca5a5;color:#991b1b;padding:.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.875rem;">
        <?= htmlspecialchars($errorMessage) ?>
    </div>
    <?php endif; ?>
    <?php if (!empty($_SESSION['success_message'])): ?>
    <div role="status" style="background:#dcfce7;border:1px solid #86efac;color:#166534;padding:.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.875rem;">
        <?= htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
    </div>
    <?php endif; ?>
    <?php if (!empty($_SESSION['student_import_credentials_pending'])): ?>
    <form method="POST" action="/data-exchange/students/import/credentials" style="margin-bottom:1rem;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
        <button type="submit" style="background:#087A48;color:#fff;padding:.55rem .9rem;border:0;border-radius:6px;font-size:.85rem;font-weight:600;cursor:pointer;">View one-time student credentials</button>
    </form>
    <?php endif; ?>

    <section style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:1.25rem;margin-bottom:1rem;">
        <h2 style="font-size:.95rem;font-weight:700;color:#087A48;margin-bottom:.6rem;">Workbook format</h2>
        <p style="font-size:.82rem;color:#555;margin-bottom:.5rem;">Required columns: <code>admission_number</code>, <code>first_name</code>, <code>last_name</code>, <code>grade_id</code>, <code>stream_id</code>, <code>admission_date</code>.</p>
        <p style="font-size:.82rem;color:#555;margin-bottom:.8rem;">Optional columns: <code>middle_name</code>, <code>gender</code>, <code>date_of_birth</code>. Dates must use YYYY-MM-DD. Admission numbers must be unique; grade and stream IDs must refer to an active pair.</p>
        <a href="/data-exchange/students/template.xlsx" style="display:inline-block;background:#fff;color:#087A48;border:1px solid #087A48;padding:.5rem .85rem;border-radius:6px;font-size:.82rem;font-weight:600;margin-bottom:1rem;">Download XLSX Template</a>
        <form method="POST" action="/data-exchange/students/import/preview" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
            <div style="display:flex;gap:.75rem;align-items:center;flex-wrap:wrap;">
                <input type="file" name="workbook" accept=".xlsx" required>
                <button type="submit" style="background:#087A48;color:#fff;padding:.55rem .9rem;border:0;border-radius:6px;font-size:.85rem;font-weight:600;cursor:pointer;">Validate &amp; Preview</button>
                <span style="font-size:.75rem;color:#777;">XLSX only; maximum 5 MB and 1,000 data rows.</span>
            </div>
        </form>
    </section>

    <?php if (!empty($preview)): ?>
    <section style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;overflow:hidden;">
        <div style="padding:1rem 1.25rem;border-bottom:1px solid #d1e8dc;">
            <h2 style="font-size:.95rem;font-weight:700;color:#087A48;">Import Preview</h2>
            <p style="font-size:.8rem;color:#555;margin-top:.3rem;">
                <?= (int)$preview['row_count'] ?> rows;
                <?= (int)$preview['valid_count'] ?> valid;
                <?= (int)$preview['error_count'] ?> with errors.
            </p>
        </div>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;min-width:700px;">
                <thead><tr style="background:#f0faf5;">
                    <th style="padding:.65rem .8rem;text-align:left;font-size:.75rem;color:#087A48;">Row</th>
                    <?php foreach ($preview['headers'] as $header): ?>
                    <th style="padding:.65rem .8rem;text-align:left;font-size:.75rem;color:#087A48;"><?= htmlspecialchars($header) ?></th>
                    <?php endforeach; ?>
                    <th style="padding:.65rem .8rem;text-align:left;font-size:.75rem;color:#087A48;">Validation</th>
                </tr></thead>
                <tbody>
                    <?php foreach (array_slice($preview['rows'], 0, 25) as $row): ?>
                    <tr style="border-top:1px solid #eee;">
                        <td style="padding:.6rem .8rem;font-size:.78rem;"><?= (int)$row['row_number'] ?></td>
                        <?php foreach ($preview['headers'] as $header): ?>
                        <?php $value = $row['data'][$header] ?? ''; ?>
                        <td style="padding:.6rem .8rem;font-size:.78rem;"><?= htmlspecialchars(is_scalar($value) ? (string)$value : '') ?></td>
                        <?php endforeach; ?>
                        <td style="padding:.6rem .8rem;font-size:.78rem;color:<?= empty($row['errors']) ? '#166534' : '#991b1b' ?>;">
                            <?= empty($row['errors']) ? 'Valid' : htmlspecialchars(implode(' ', $row['errors'])) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (count($preview['rows']) > 25): ?>
        <p style="padding:.75rem 1rem;font-size:.78rem;color:#777;">Showing the first 25 of <?= (int)$preview['row_count'] ?> rows. All rows were validated.</p>
        <?php endif; ?>
        <?php if ((int)$preview['error_count'] === 0): ?>
        <form method="POST" action="/data-exchange/students/import/commit" style="padding:1rem 1.25rem;border-top:1px solid #d1e8dc;">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
            <button type="submit" style="background:#087A48;color:#fff;padding:.6rem 1rem;border:0;border-radius:6px;font-weight:700;cursor:pointer;">Import <?= (int)$preview['row_count'] ?> Students</button>
        </form>
        <?php else: ?>
        <p style="padding:.9rem 1.25rem;border-top:1px solid #d1e8dc;color:#991b1b;font-size:.82rem;">No records were imported. Correct the workbook and upload it again.</p>
        <?php endif; ?>
    </section>
    <?php endif; ?>
</div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
