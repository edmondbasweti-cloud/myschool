<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$statusColors = [
    'Paid' => ['#e5f6ec', '#167445'],
    'Unpaid' => ['#fff0ed', '#a44224'],
    'Partial' => ['#fff6df', '#8a5b08'],
    'Partially Paid' => ['#fff6df', '#8a5b08'],
    'Overdue' => ['#fee9e7', '#9c3025'],
    'Waived' => ['#edf0ee', '#5a6c61'],
    'Cancelled' => ['#edf0ee', '#5a6c61'],
];
?>
<style>
    .finance-page{--green:#087a48;--ink:#19392c;--muted:#718078;--line:#e4ece7;width:100%;max-width:none;margin:0;color:var(--ink)}.finance-page *{box-sizing:border-box}
    .fin-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;margin-bottom:1rem;flex-wrap:wrap}.fin-head h1{font-size:1.55rem;margin:0;color:#17382a}.fin-head p{margin:.35rem 0 0;color:var(--muted);font-size:.86rem}
    .fin-nav{display:flex;gap:.45rem;flex-wrap:wrap}.fin-btn{display:inline-flex;align-items:center;justify-content:center;border:1px solid var(--line);border-radius:8px;padding:.56rem .8rem;background:#fff;color:#355448;text-decoration:none;font-size:.79rem;font-weight:700;cursor:pointer}.fin-btn.primary{background:var(--green);border-color:var(--green);color:#fff}
    .fin-card{background:#fff;border:1px solid var(--line);border-radius:11px;overflow:hidden;margin-bottom:1rem}.fin-card-head{padding:.9rem 1rem;border-bottom:1px solid var(--line)}.fin-card-head h2{font-size:.94rem;margin:0;color:#1e3b2e}.fin-card-head p{font-size:.76rem;color:var(--muted);margin:.25rem 0 0}.fin-card-body{padding:1rem}
    .fin-alert{padding:.72rem .9rem;border-radius:8px;margin:.7rem 0 1rem;font-size:.83rem}.fin-alert.success{background:#e8f6ec;color:#17633b}.fin-alert.error{background:#fff1eb;color:#9a3e18}
    .fin-kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.8rem;margin-bottom:1rem}.fin-kpi{background:#fff;border:1px solid var(--line);border-radius:10px;padding:.9rem 1rem}.fin-kpi span{display:block;color:var(--muted);font-size:.73rem;margin-bottom:.3rem}.fin-kpi strong{font-size:1.05rem;color:#193b2c}
    .fin-form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:.7rem;align-items:end}.fin-label{display:block;font-size:.72rem;font-weight:700;color:#506259}.fin-input,.fin-select{display:block;width:100%;margin-top:.3rem;padding:.58rem .65rem;border:1px solid #dce6df;border-radius:7px;background:#fff;font-size:.81rem}
    .fin-table-wrap{overflow:auto}.fin-table{width:100%;border-collapse:collapse;min-width:850px}.fin-table th{padding:.68rem .8rem;background:#f7faf8;text-align:left;font-size:.66rem;text-transform:uppercase;letter-spacing:.04em;color:#6d7e74;white-space:nowrap}.fin-table td{padding:.72rem .8rem;border-top:1px solid #edf2ee;font-size:.79rem;color:#43544a;white-space:nowrap}.fin-table tbody tr:hover{background:#fbfdfb}
    .fin-pill{display:inline-block;border-radius:99px;padding:.23rem .52rem;font-size:.68rem;font-weight:700}.fin-strong{font-weight:750;color:#203d30!important}.fin-link{color:var(--green);font-weight:700;text-decoration:none}.fin-empty{text-align:center;color:#829087!important;padding:2rem!important}
    .fin-pagination{display:flex;justify-content:center;align-items:center;gap:.6rem;padding:1rem;color:#627369;font-size:.8rem}.fin-pagination a{color:var(--green);text-decoration:none;font-weight:700}
    .payment-search-results{display:grid;gap:.45rem;margin-top:.55rem}.payment-search-result{display:flex;justify-content:space-between;align-items:center;gap:1rem;padding:.7rem .8rem;border:1px solid var(--line);border-radius:8px;background:#fff;text-decoration:none;color:var(--ink)}.payment-search-result:hover{border-color:#9bcab0;background:#f8fcf9}.payment-search-result small{display:block;color:var(--muted);font-size:.72rem;margin-top:.18rem}.payment-search-result strong{white-space:nowrap;color:var(--green);font-size:.82rem}.payment-search-message{color:var(--muted);font-size:.78rem;padding:.45rem 0}
    .student-directory{width:100%;max-width:1240px;margin:0 auto 1rem;box-shadow:0 5px 18px rgba(25,57,44,.045);min-width:0}.student-directory .fin-card-body{min-width:0}.student-filter-form{grid-template-columns:minmax(220px,2fr) repeat(3,minmax(130px,1fr)) auto}.student-table{min-width:850px}.student-table th:first-child{width:28px}.student-table th:nth-child(2){width:24%}.student-table td{white-space:normal}.student-table td:nth-child(2){min-width:180px}.student-row-number{width:28px;text-align:center;color:#7b8a81!important;font-size:.72rem!important}.student-balance{font-weight:750;color:#b42318!important;white-space:nowrap!important}.collapsible-finance-action>summary{list-style:none;display:flex;align-items:center;justify-content:space-between;gap:.8rem;cursor:pointer}.collapsible-finance-action>summary::-webkit-details-marker{display:none}.collapsible-finance-action>summary strong{color:#1e3b2e;font-size:.9rem}.collapsible-finance-action>summary span{margin-left:auto;color:var(--muted);font-size:.75rem}.collapsible-finance-action>summary:after{content:'+';display:grid;place-items:center;width:24px;height:24px;border:1px solid var(--line);border-radius:50%;color:var(--green);font-weight:800}.collapsible-finance-action[open]>summary:after{content:'−'}.collapsible-finance-action .fin-card-body{padding:1rem}
    .student-actions{display:flex;align-items:center;gap:.5rem;flex-wrap:wrap}
    @media(min-width:1200px){.student-table{min-width:0;table-layout:fixed}.student-table th:first-child{width:42px}.student-table th:nth-child(2){width:22%}.student-table th:nth-child(3){width:15%}.student-table th:nth-child(4){width:15%}.student-table th:nth-child(5){width:15%}.student-table th:nth-child(6){width:16%}.student-table th:nth-child(7){width:145px}}
    @media(max-width:850px){.student-filter-form{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:650px){.fin-kpis{grid-template-columns:1fr}.fin-nav{width:100%}.fin-btn{flex:1}.fin-card-body{padding:.75rem}.student-filter-form{grid-template-columns:1fr}}
    @media print{
        @page{size:landscape;margin:16mm 12mm}
        .finance-invoices-page>.fin-head,.finance-invoices-page>.fin-alert,.finance-invoices-page>.fin-kpis,.finance-invoices-page>.finance-actions,.finance-invoices-page>.student-directory>.fin-card-body,.finance-invoices-page>#studentSearchStatus,.finance-invoices-page>.collapsible-finance-action{display:none!important}
        .finance-invoices-page{width:100%!important;max-width:none!important;margin:0!important}
        .student-directory{max-width:none!important;margin:0!important;border:0!important;box-shadow:none!important;overflow:visible!important}
        .student-directory>.fin-card-head{padding:0 0 8px!important;border-bottom:1px solid #777!important}
        .student-directory>.fin-card-head h2{font-size:15pt!important;color:#111!important}
        .student-directory>.fin-card-head p{font-size:8pt!important;color:#444!important}
        .student-directory .fin-table-wrap{overflow:visible!important}
        .student-table{width:100%!important;min-width:0!important;table-layout:fixed!important;border-collapse:collapse!important}
        .student-table th,.student-table td{border:1px solid #777!important;padding:5px!important;color:#111!important;font-size:8.5pt!important;white-space:normal!important}
        .student-table th{background:#eee!important}
        .student-table th:last-child,.student-table td:last-child{display:none!important}
    }
    .finance-invoices-page{width:100%;max-width:none;margin:0}
    .finance-invoices-page .student-directory{width:100%;max-width:none;margin:0 0 1rem;box-shadow:none}
    .finance-actions{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.45rem;margin:0 0 .75rem}
    .finance-action-link{display:flex;min-width:0;min-height:44px;align-items:center;justify-content:space-between;gap:.45rem;padding:.48rem .65rem;border:1px solid var(--line);border-radius:8px;background:#fff;color:var(--ink);text-decoration:none}
    .finance-action-link:hover,.finance-action-link:focus-visible{border-color:#9bcab0;background:#f7fcf8;outline:2px solid #9bcab0;outline-offset:1px}
    .finance-action-link strong{display:block;overflow:hidden;font-size:.74rem;line-height:1.2;text-overflow:ellipsis;white-space:nowrap;color:#1e3b2e}
    .finance-action-link b{flex:none;display:grid;place-items:center;width:22px;height:22px;border-radius:6px;background:rgba(255,255,255,.72);font-size:1rem}
    .finance-action-link--cheque{border-color:#afd8bf;background:#eaf6ee}.finance-action-link--cheque strong,.finance-action-link--cheque b{color:#087a48}
    .finance-action-link--scholarship{border-color:#d6c8f2;background:#f3effb}.finance-action-link--scholarship strong,.finance-action-link--scholarship b{color:#6941a5}
    .finance-action-link--cheque:hover,.finance-action-link--cheque:focus-visible{border-color:#79bd94;background:#def0e4;outline-color:#79bd94}
    .finance-action-link--scholarship:hover,.finance-action-link--scholarship:focus-visible{border-color:#ad91d9;background:#eae1f7;outline-color:#ad91d9}
    .finance-action-link--payment{border-color:#b9d8ef;background:#edf6fc}.finance-action-link--payment strong,.finance-action-link--payment b{color:#17659a}
    .finance-action-link--accounts{border-color:#a9ddd7;background:#e9f7f5}.finance-action-link--accounts strong,.finance-action-link--accounts b{color:#08786e}
    .finance-action-link--fees{border-color:#f0d7a4;background:#fff7e7}.finance-action-link--fees strong,.finance-action-link--fees b{color:#92610d}
    .finance-action-link--history{border-color:#ccd5dc;background:#f0f3f5}.finance-action-link--history strong,.finance-action-link--history b{color:#506171}
    @media(max-width:650px){.finance-actions{grid-template-columns:repeat(2,minmax(0,1fr));gap:.4rem}.finance-action-link{padding:.45rem .55rem}}
</style>
<div class="page-wrap"><div class="page-content" style="width:100%;padding:clamp(12px,2vw,28px)">
<main class="finance-page finance-invoices-page">
    <header class="fin-head">
        <div><h1>Fee payments</h1><p>Find a student, check their outstanding balance, and record a payment.</p></div>
        <nav class="fin-nav" aria-label="Finance navigation"><?php if ($canManage): ?><a class="fin-btn primary" href="#studentDirectory">Record payment</a><?php endif; ?><a class="fin-btn" href="/finance">Finance overview</a><?php if ($canManageFees): ?><a class="fin-btn" href="/finance/fees">Fee structures</a><?php endif; ?><a class="fin-btn" href="/finance/accounts">Student accounts</a><?php if ($canViewPaymentHistory): ?><a class="fin-btn" href="/finance/payments">Payment history</a><?php endif; ?><?php if ($canManage): ?><a class="fin-btn" href="/finance/reports">Reports</a><?php endif; ?></nav>
    </header>
    <?php if (false && $canManage): ?>
    <section class="fin-card" id="paymentSearchPanel" hidden>
        <div class="fin-card-head"><h2>Find student to record payment</h2><p>Type a student name or admission number. Choose a result to open their oldest unpaid invoice.</p></div>
        <div class="fin-card-body">
            <label class="fin-label" for="paymentStudentSearch">Student search</label>
            <input class="fin-input" id="paymentStudentSearch" type="search" autocomplete="off" placeholder="Start typing a name or admission number…" aria-controls="paymentSearchResults">
            <div class="payment-search-message" id="paymentSearchMessage" aria-live="polite">Enter at least 2 characters.</div>
            <div class="payment-search-results" id="paymentSearchResults" role="listbox"></div>
        </div>
    </section>
    <script>
    (() => {
        const trigger = document.getElementById('openPaymentSearch');
        const panel = document.getElementById('paymentSearchPanel');
        const input = document.getElementById('paymentStudentSearch');
        const results = document.getElementById('paymentSearchResults');
        const message = document.getElementById('paymentSearchMessage');
        let timer;
        let request;
        const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, character => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[character]));

        trigger.addEventListener('click', () => {
            panel.hidden = false;
            input.focus();
            panel.scrollIntoView({behavior:'smooth', block:'nearest'});
        });
        input.addEventListener('input', () => {
            clearTimeout(timer);
            if (request) request.abort();
            results.replaceChildren();
            const query = input.value.trim();
            if (query.length < 2) {
                message.textContent = 'Enter at least 2 characters.';
                return;
            }
            message.textContent = 'Searching students…';
            timer = setTimeout(async () => {
                request = new AbortController();
                try {
                    const response = await fetch('/finance/payment-students/search?q=' + encodeURIComponent(query), {headers:{'Accept':'application/json'}, signal:request.signal});
                    const data = await response.json();
                    if (!response.ok) throw new Error(data.error || 'Student search failed.');
                    const students = data.students || [];
                    if (!students.length) {
                        message.textContent = 'No students with an outstanding invoice balance matched.';
                        return;
                    }
                    message.textContent = students.length + ' student(s) found. Select one to continue.';
                    results.innerHTML = students.map(student => {
                        const name = [student.first_name, student.middle_name, student.last_name].filter(Boolean).join(' ');
                        const className = [student.grade_name, student.stream_name].filter(Boolean).join(' · ') || 'Class not assigned';
                        const balance = Number(student.outstanding || 0).toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2});
                        return '<a class="payment-search-result" role="option" href="/finance/invoices/' + encodeURIComponent(student.invoice_id) + '"><span><b>' + escapeHtml(name) + '</b><small>' + escapeHtml(student.admission_number) + ' · ' + escapeHtml(className) + '</small></span><strong>KES ' + balance + '</strong></a>';
                    }).join('');
                } catch (error) {
                    if (error.name !== 'AbortError') message.textContent = error.message || 'Student search failed.';
                }
            }, 220);
        });
    })();
    </script>
    <?php endif; ?>
    <?php if ($flash): ?><div class="fin-alert <?= $escape($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= $escape($flash['message']) ?></div><?php endif; ?>
    <section class="fin-kpis" aria-label="Invoice totals">
        <article class="fin-kpi"><span>Total billed</span><strong>KES <?= number_format((float)($summary['billed'] ?? 0), 2) ?></strong></article>
        <article class="fin-kpi"><span>Settled</span><strong>KES <?= number_format((float)($summary['paid'] ?? 0), 2) ?></strong></article>
        <article class="fin-kpi"><span>Outstanding</span><strong>KES <?= number_format((float)($summary['balance'] ?? 0), 2) ?></strong></article>
    </section>

    <?php if ($canManage): ?>
    <nav class="finance-actions" aria-label="Finance recording actions">
        <a class="finance-action-link finance-action-link--cheque" href="/finance/payments/bulk-cheque"><strong>Bulk cheque</strong><b aria-hidden="true">›</b></a>
        <a class="finance-action-link finance-action-link--scholarship" href="/finance/scholarships"><strong>Scholarships</strong><b aria-hidden="true">›</b></a>
        <a class="finance-action-link finance-action-link--payment" href="#studentDirectory"><strong>Record payment</strong><b aria-hidden="true">›</b></a>
        <a class="finance-action-link finance-action-link--accounts" href="/finance/accounts"><strong>Student accounts</strong><b aria-hidden="true">›</b></a>
        <?php if ($canManageFees): ?><a class="finance-action-link finance-action-link--fees" href="/finance/fees"><strong>Fee structures</strong><b aria-hidden="true">›</b></a><?php endif; ?>
        <?php if ($canViewPaymentHistory): ?><a class="finance-action-link finance-action-link--history" href="/finance/payments"><strong>Payment history</strong><b aria-hidden="true">›</b></a><?php endif; ?>
    </nav>
    <?php endif; ?>

    <section class="fin-card student-directory" id="studentDirectory">
        <div class="fin-card-head"><h2>Students</h2><p><?= number_format(count($students)) ?> student(s)<?= count($students) >= 500 ? ' shown (search to narrow the list)' : '' ?>. Balances include all non-cancelled invoices.</p></div>
        <div class="fin-card-body">
            <form method="GET" action="/finance/invoices" class="fin-form-grid student-filter-form">
                <label class="fin-label" style="min-width:220px;flex:1">Search student<input class="fin-input" id="studentNameSearch" type="search" name="search" value="<?= $escape($search) ?>" placeholder="Student name or admission number" autocomplete="off"></label>
                <label class="fin-label">Grade<select class="fin-select" name="grade" id="studentGradeFilter"><option value="0">All grades</option><?php foreach ($grades as $grade): ?><option value="<?= (int)$grade['id'] ?>" <?= $gradeFilter === (int)$grade['id'] ? 'selected' : '' ?>><?= $escape($grade['name']) ?></option><?php endforeach; ?></select></label>
                <label class="fin-label">Stream<select class="fin-select" name="stream" id="studentStreamFilter"><option value="0">All streams</option><?php foreach ($streams as $stream): ?><option value="<?= (int)$stream['id'] ?>" data-grade="<?= (int)$stream['grade_id'] ?>" <?= $streamFilter === (int)$stream['id'] ? 'selected' : '' ?>><?= $escape($stream['name']) ?></option><?php endforeach; ?></select></label>
                <label class="fin-label">Balance<select class="fin-select" name="balance"><option value="">All balances</option><option value="balance" <?= $balanceFilter === 'balance' ? 'selected' : '' ?>>Outstanding only</option><option value="clear" <?= $balanceFilter === 'clear' ? 'selected' : '' ?>>No balance</option></select></label>
                <div style="display:flex;gap:.45rem"><button class="fin-btn primary" type="submit">Search</button><a class="fin-btn" href="/finance/invoices#studentDirectory">Clear</a></div>
            </form>
        </div>
        <?php if ($canManage): ?><div id="studentSearchStatus" class="payment-search-message" aria-live="polite">Type at least 2 characters to search as you type.</div><?php endif; ?>
        <div class="fin-table-wrap"><table class="fin-table student-table"><thead><tr><th>#</th><th>Student</th><th>Admission No.</th><th>Class / Stream</th><th>Paid Amount (KES)</th><th>Outstanding (KES)</th><th>Actions</th></tr></thead><tbody id="studentDirectoryRows">
            <?php if (!$students): ?><tr><td class="fin-empty" colspan="7">No students match these filters.</td></tr><?php else: foreach ($students as $studentIndex => $student): $openInvoiceId = (int)($student['open_invoice_id'] ?? 0); ?>
                <tr><td class="student-row-number"><?= $studentIndex + 1 ?></td><td class="fin-strong"><?= $escape(trim(($student['first_name'] ?? '') . ' ' . ($student['middle_name'] ?? '') . ' ' . ($student['last_name'] ?? ''))) ?></td><td><?= $escape($student['admission_number']) ?></td><td><?= $escape(trim(($student['grade_name'] ?? '') . ' · ' . ($student['stream_name'] ?? '')) ?: '—') ?></td><td>KES <?= number_format((float)$student['paid_amount'], 2) ?></td><td class="<?= (float)$student['outstanding'] > 0 ? 'student-balance' : '' ?>">KES <?= number_format((float)$student['outstanding'], 2) ?></td><td><div class="student-actions"><?php if ($canManage && $openInvoiceId): ?><a class="fin-btn primary" style="padding:.4rem .7rem" href="/finance/invoices/<?= $openInvoiceId ?>#record-payment">Pay</a><?php elseif (!$canManage): ?><span class="fin-muted">Read only</span><?php else: ?><span class="fin-muted">No balance</span><?php endif; ?><a class="fin-link" href="/finance/accounts/<?= (int)$student['id'] ?>"><?= $canManage ? 'Payment history' : 'Account' ?></a></div></td></tr>
            <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>
    <?php if ($canManage): ?>
    <script>
    (() => {
        const input = document.getElementById('studentNameSearch');
        const grade = document.getElementById('studentGradeFilter');
        const stream = document.getElementById('studentStreamFilter');
        const balance = document.querySelector('.student-filter-form select[name="balance"]');
        const rows = document.getElementById('studentDirectoryRows');
        const status = document.getElementById('studentSearchStatus');
        const initialRows = rows.innerHTML;
        const canPay = <?= $canManage ? 'true' : 'false' ?>;
        let timer;
        let controller;
        const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[ch]));

        input.addEventListener('input', () => {
            clearTimeout(timer);
            if (controller) controller.abort();
            const query = input.value.trim();
            if (query.length < 2) {
                rows.innerHTML = initialRows;
                status.textContent = 'Type at least 2 characters to search as you type.';
                return;
            }
            status.textContent = 'Searching students…';
            timer = setTimeout(async () => {
                controller = new AbortController();
                const params = new URLSearchParams({q:query, grade:grade.value, stream:stream.value, balance:balance.value});
                try {
                    const response = await fetch('/finance/payment-students/search?' + params.toString(), {headers:{'Accept':'application/json'}, signal:controller.signal});
                    const data = await response.json();
                    if (!response.ok) throw new Error(data.error || 'Student search failed.');
                    const students = data.students || [];
                    rows.innerHTML = students.length ? students.map((student, index) => {
                        const name = [student.first_name, student.middle_name, student.last_name].filter(Boolean).join(' ');
                        const className = [student.grade_name, student.stream_name].filter(Boolean).join(' · ') || 'Class not assigned';
                        const invoiceId = Number(student.invoice_id || 0);
                        let action = '<div class="student-actions">';
                        if (canPay) action += invoiceId ? '<a class="fin-btn primary" style="padding:.4rem .7rem" href="/finance/invoices/' + invoiceId + '#record-payment">Pay</a>' : '<span class="fin-muted">No balance</span>';
                        else action += '<span class="fin-muted">Read only</span>';
                        action += '<a class="fin-link" href="/finance/accounts/' + Number(student.id) + '">' + (canPay ? 'Payment history' : 'Account') + '</a>';
                        action += '</div>';
                        const paid = Number(student.paid_amount || 0).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2});
                        const outstanding = Number(student.outstanding || 0);
                        return '<tr><td class="student-row-number">' + (index + 1) + '</td><td class="fin-strong">' + escapeHtml(name) + '</td><td>' + escapeHtml(student.admission_number) + '</td><td>' + escapeHtml(className) + '</td><td>KES ' + paid + '</td><td class="' + (outstanding > 0 ? 'student-balance' : '') + '">KES ' + outstanding.toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2}) + '</td><td>' + action + '</td></tr>';
                    }).join('') : '<tr><td class="fin-empty" colspan="7">No students match this search.</td></tr>';
                    status.textContent = students.length + ' student(s) found.';
                } catch (error) {
                    if (error.name !== 'AbortError') status.textContent = error.message || 'Student search failed.';
                }
            }, 220);
        });
    })();
    </script>
    <?php endif; ?>

    <?php if ($canManage): ?>
    <details class="fin-card collapsible-finance-action">
        <summary class="fin-card-head"><strong>Generate invoices</strong><span>Bill students from configured fee structures</span></summary>
        <div class="fin-card-body">
            <form method="POST" action="/finance/invoices/generate" class="fin-form-grid">
                <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>">
                <label class="fin-label">Grade<select class="fin-select" name="grade_id"><option value="">Choose grade</option><?php foreach ($grades as $grade): ?><option value="<?= (int)$grade['id'] ?>"><?= $escape($grade['name']) ?></option><?php endforeach; ?></select></label>
                <label class="fin-label">Stream<select class="fin-select" name="stream_id"><option value="">All streams</option><?php foreach ($streams as $stream): ?><option value="<?= (int)$stream['id'] ?>"><?= $escape($stream['name']) ?></option><?php endforeach; ?></select></label>
                <label class="fin-label">Category<select class="fin-select" name="category_id"><option value="">All categories</option><?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>"><?= $escape($category['name']) ?></option><?php endforeach; ?></select></label>
                <label class="fin-label">Academic year<input class="fin-input" name="academic_year" required pattern="[0-9]{4}/[0-9]{4}" value="<?= date('Y') ?>/<?= date('Y') + 1 ?>"></label>
                <label class="fin-label">Term<select class="fin-select" name="term" required><?php for ($term = 1; $term <= 3; $term++): ?><option value="<?= $term ?>">Term <?= $term ?></option><?php endfor; ?></select></label>
                <button class="fin-btn primary" type="submit">Generate matching invoices</button>
            </form>
            <p style="font-size:.73rem;color:#76847c;margin:.7rem 0 0">To generate one student's invoice, open that student's account and use “Generate individual invoice”.</p>
        </div>
    </details>
    <?php endif; ?>

    <details class="fin-card collapsible-finance-action">
        <summary class="fin-card-head"><strong>Invoice register</strong><span><?= number_format($total) ?> matching records</span></summary>
        <div class="fin-card-body">
            <form method="GET" action="/finance/invoices" class="fin-form-grid">
                <label class="fin-label" style="min-width:220px;flex:1">Search<input class="fin-input" type="search" name="search" value="<?= $escape($search) ?>" placeholder="Student, admission or invoice number"></label>
                <label class="fin-label">Status<select class="fin-select" name="status"><option value="">All statuses</option><?php foreach (['Unpaid','Partially Paid','Paid','Overdue','Waived','Cancelled'] as $value): ?><option value="<?= $value ?>" <?= $status === $value ? 'selected' : '' ?>><?= $value ?></option><?php endforeach; ?></select></label>
                <div style="display:flex;gap:.45rem"><button class="fin-btn primary" type="submit">Filter</button><a class="fin-btn" href="/finance/invoices">Clear</a></div>
            </form>
        </div>
        <div class="fin-table-wrap"><table class="fin-table"><thead><tr><th>Invoice</th><th>Student</th><th>Admission</th><th>Class</th><th>Academic year</th><th>Total</th><th>Settled</th><th>Balance</th><th>Due</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        <?php if (!$invoices): ?><tr><td class="fin-empty" colspan="11">No invoices found.</td></tr><?php else: foreach ($invoices as $invoice): $statusLabel = $invoice['status'] === 'Partial' ? 'Partially Paid' : $invoice['status']; [$bg, $fg] = $statusColors[$invoice['status']] ?? ['#edf0ee','#5a6c61']; ?>
            <tr>
                <td class="fin-strong"><?= $escape($invoice['invoice_number']) ?></td>
                <td><?= $escape($invoice['first_name'] . ' ' . $invoice['last_name']) ?></td>
                <td><?= $escape($invoice['admission_number']) ?></td>
                <td><?= $escape($invoice['class_name'] ?? '—') ?></td>
                <td><?= $escape($invoice['academic_year']) ?> · T<?= (int)$invoice['term'] ?></td>
                <td>KES <?= number_format((float)$invoice['total_amount'], 2) ?></td>
                <td>KES <?= number_format((float)$invoice['paid_amount'], 2) ?></td>
                <td>KES <?= number_format((float)$invoice['balance'], 2) ?></td>
                <td><?= $escape($invoice['due_date'] ?? '—') ?></td>
                <td><span class="fin-pill" style="background:<?= $bg ?>;color:<?= $fg ?>"><?= $escape($statusLabel) ?></span></td>
                <td><a class="fin-link" href="/finance/invoices/<?= (int)$invoice['id'] ?>">View</a> · <a class="fin-link" href="/finance/invoices/<?= (int)$invoice['id'] ?>/pdf">PDF</a></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
        <?php if ($totalPages > 1): ?><div class="fin-pagination">
            <?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>&amp;search=<?= urlencode($search) ?>&amp;status=<?= urlencode($status) ?>">← Previous</a><?php endif; ?>
            <span>Page <?= $page ?> of <?= $totalPages ?></span>
            <?php if ($page < $totalPages): ?><a href="?page=<?= $page + 1 ?>&amp;search=<?= urlencode($search) ?>&amp;status=<?= urlencode($status) ?>">Next →</a><?php endif; ?>
        </div><?php endif; ?>
    </details>
</main>
</div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
