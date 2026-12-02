<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
?>
<div class="page-wrap"><div class="page-content" style="max-width:1000px;margin:0 auto;">
    <div style="margin-bottom:1.25rem;">
        <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;">Data Exports &amp; Imports</h1>
        <p style="font-size:.85rem;color:#666;">Downloads and imports are limited by your role permissions.</p>
    </div>

    <?php if (!$canExportStudents && !$canImportStudents && !$canExportFinance): ?>
    <div role="status" style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:1.5rem;color:#666;">
        Your role does not currently have data export or import permissions. Contact a system administrator if you need access.
    </div>
    <?php endif; ?>

    <?php if ($canExportStudents || $canImportStudents): ?>
    <section style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:1.25rem;margin-bottom:1rem;">
        <h2 style="font-size:1rem;font-weight:700;color:#087A48;margin-bottom:.5rem;">Student Records</h2>
        <p style="font-size:.8rem;color:#666;margin-bottom:1rem;">Exports contain the roster fields authorized for student administration.</p>
        <div style="display:flex;gap:.6rem;flex-wrap:wrap;">
            <?php if ($canExportStudents): ?>
            <a href="/data-exchange/students.xlsx" style="background:#087A48;color:#fff;padding:.55rem .9rem;border-radius:6px;font-size:.85rem;font-weight:600;">Export Excel</a>
            <a href="/data-exchange/students.pdf" style="background:#fff;color:#087A48;border:1px solid #087A48;padding:.55rem .9rem;border-radius:6px;font-size:.85rem;font-weight:600;">Export PDF</a>
            <?php endif; ?>
            <?php if ($canImportStudents): ?>
            <a href="/data-exchange/students/import" style="background:#f0faf5;color:#087A48;border:1px solid #d1e8dc;padding:.55rem .9rem;border-radius:6px;font-size:.85rem;font-weight:600;">Import Students</a>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($canExportFinance): ?>
    <section style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:1.25rem;">
        <h2 style="font-size:1rem;font-weight:700;color:#087A48;margin-bottom:.5rem;">Financial Records</h2>
        <p style="font-size:.8rem;color:#666;margin-bottom:1rem;">Financial exports include invoices, payments, and expenses. Access is restricted to roles with finance export permission.</p>
        <div style="display:flex;gap:.6rem;flex-wrap:wrap;">
            <a href="/data-exchange/finance.xlsx" style="background:#087A48;color:#fff;padding:.55rem .9rem;border-radius:6px;font-size:.85rem;font-weight:600;">Export Excel Workbook</a>
            <a href="/data-exchange/finance.pdf" style="background:#fff;color:#087A48;border:1px solid #087A48;padding:.55rem .9rem;border-radius:6px;font-size:.85rem;font-weight:600;">Export PDF Summary</a>
        </div>
    </section>
    <?php endif; ?>
</div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
