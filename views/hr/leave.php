<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$firstOfMonth = new DateTimeImmutable($month . '-01');
$daysInMonth = (int)$firstOfMonth->format('t');
$calendarCells = array_merge(array_fill(0, (int)$firstOfMonth->format('N') - 1, null), range(1, $daysInMonth));
while (count($calendarCells) % 7 !== 0) {
    $calendarCells[] = null;
}
$eventsByDay = [];
foreach ($calendarRequests as $request) {
    $start = max($request['start_date'], $firstOfMonth->format('Y-m-01'));
    $end = min($request['end_date'], $firstOfMonth->format('Y-m-t'));
    if ($start > $end) {
        continue;
    }
    for ($day = new DateTimeImmutable($start); $day <= new DateTimeImmutable($end); $day = $day->modify('+1 day')) {
        $eventsByDay[$day->format('j')][] = $request;
    }
}
$previousMonth = $firstOfMonth->modify('-1 month')->format('Y-m');
$nextMonth = $firstOfMonth->modify('+1 month')->format('Y-m');
?>
<style>
.leave-page{--leave-green:#087a48;--leave-border:#dfe9e3;--leave-ink:#1f2933;color:var(--leave-ink)}
.leave-page *{box-sizing:border-box}
.leave-header{display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:1.25rem}
.leave-title{display:flex;align-items:center;gap:.7rem}.leave-title h1{font-size:1.55rem;color:var(--leave-green);margin:0}.leave-title p{font-size:.86rem;color:#68756d;margin:.2rem 0 0}
.leave-icon{width:20px;height:20px;flex:none;stroke:currentColor;fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.leave-icon.large{width:24px;height:24px}
.leave-button{display:inline-flex;align-items:center;justify-content:center;gap:.45rem;border:1px solid transparent;border-radius:7px;padding:.6rem .9rem;font:inherit;font-size:.85rem;font-weight:600;text-decoration:none;cursor:pointer}
.leave-button.primary{background:var(--leave-green);color:#fff}.leave-button.outline{background:#fff;border-color:#cddbd1;color:#314239}.leave-button:hover{filter:brightness(.96)}
.leave-flash{padding:.75rem 1rem;border-radius:8px;margin-bottom:1rem;font-size:.88rem}.leave-flash.success{background:#e8f7ed;border:1px solid #b7e3c4;color:#17683d}.leave-flash.error{background:#fff1f0;border:1px solid #fecaca;color:#9b1c1c}
.leave-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.8rem;margin-bottom:1rem}.leave-stat{display:flex;align-items:center;gap:.75rem;background:#fff;border:1px solid var(--leave-border);border-radius:10px;padding:1rem}.leave-stat-icon{display:grid;place-items:center;width:40px;height:40px;border-radius:10px;background:#eaf6ee;color:var(--leave-green)}.leave-stat strong{display:block;font-size:1.35rem}.leave-stat span{font-size:.75rem;color:#6b7280}
.leave-toolbar,.leave-card{background:#fff;border:1px solid var(--leave-border);border-radius:10px;margin-bottom:1rem}.leave-toolbar{display:flex;align-items:center;justify-content:space-between;gap:.8rem;padding:.85rem;flex-wrap:wrap}.leave-filters,.leave-actions{display:flex;align-items:center;gap:.45rem;flex-wrap:wrap}.leave-filter{padding:.45rem .7rem;border-radius:7px;color:#46534a;text-decoration:none;font-size:.8rem;font-weight:650}.leave-filter.active{background:#eaf6ee;color:#087a48}
.leave-table-wrap{overflow-x:auto}.leave-table{width:100%;border-collapse:collapse;min-width:800px}.leave-table th{background:#f7faf8;color:#5a675f;font-size:.71rem;text-transform:uppercase;letter-spacing:.04em;text-align:left}.leave-table th,.leave-table td{padding:.75rem .85rem;border-bottom:1px solid #edf1ee}.leave-table td{font-size:.82rem}.leave-table tr:last-child td{border-bottom:0}.leave-sub{display:block;color:#808a83;font-size:.74rem;margin-top:.18rem}.leave-status{display:inline-flex;padding:.28rem .55rem;border-radius:999px;text-transform:capitalize;font-size:.72rem;font-weight:700}.leave-status.pending{background:#fff4d8;color:#885c00}.leave-status.approved{background:#e3f6e8;color:#17683d}.leave-status.rejected{background:#fee8e7;color:#9b1c1c}.leave-row-actions{display:flex;gap:.35rem}.leave-row-actions button{display:inline-flex;align-items:center;gap:.25rem;padding:.38rem .5rem;border:0;border-radius:6px;font-size:.72rem;font-weight:650;cursor:pointer}.leave-row-actions .approve{background:#e8f7ed;color:#17683d}.leave-row-actions .reject{background:#fff1f0;color:#9b1c1c}.leave-row-actions .leave-icon{width:14px;height:14px}
.leave-empty{text-align:center;padding:2.5rem 1rem;color:#768178}.leave-empty .leave-icon{display:block;margin:0 auto .65rem;width:30px;height:30px;color:#9ab7a4}
.leave-calendar-head{display:flex;align-items:center;justify-content:space-between;padding:1rem;border-bottom:1px solid #edf1ee}.leave-calendar-head h2{font-size:1rem;margin:0}.leave-month-nav{display:flex;align-items:center;gap:.8rem}.leave-month-nav a{color:var(--leave-green);text-decoration:none;font-weight:700}.leave-month-nav strong{min-width:115px;text-align:center}
.leave-calendar{display:grid;grid-template-columns:repeat(7,minmax(0,1fr))}.leave-weekday{padding:.55rem .35rem;text-align:center;background:#f7faf8;color:#68756d;font-size:.7rem;font-weight:700}.leave-day{min-height:100px;padding:.4rem;border-top:1px solid #edf1ee;border-right:1px solid #edf1ee}.leave-day:nth-child(7n){border-right:0}.leave-day.outside{background:#fafcfb}.leave-day-number{font-size:.75rem;font-weight:700;color:#526057}.leave-event{display:block;margin-top:.28rem;padding:.25rem .35rem;border-radius:4px;background:#eaf6ee;color:#17683d;font-size:.66rem;line-height:1.25;overflow-wrap:anywhere}.leave-event.pending{background:#fff4d8;color:#885c00}.leave-event.rejected{background:#fee8e7;color:#9b1c1c}
.leave-dialog{width:min(560px,calc(100% - 2rem));max-height:90vh;margin:auto;border:0;border-radius:12px;padding:0;box-shadow:0 20px 60px #10221940}.leave-dialog::backdrop{background:#14231cb3}.leave-dialog-head{display:flex;align-items:center;justify-content:space-between;padding:1rem 1.2rem;border-bottom:1px solid var(--leave-border)}.leave-dialog-head h2{font-size:1.05rem;margin:0;color:var(--leave-green)}.leave-dialog-body{padding:1.2rem;display:grid;grid-template-columns:1fr 1fr;gap:.85rem}.leave-field{display:flex;flex-direction:column;gap:.35rem}.leave-field.full{grid-column:1/-1}.leave-field label{font-size:.78rem;font-weight:650;color:#46534a}.leave-field input,.leave-field select,.leave-field textarea{width:100%;padding:.6rem .7rem;border:1px solid #cfd9d2;border-radius:7px;font:inherit;font-size:.86rem}.leave-field textarea{min-height:90px;resize:vertical}.leave-dialog-actions{display:flex;justify-content:flex-end;gap:.5rem;padding:0 1.2rem 1.2rem}
@media(max-width:850px){.leave-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.leave-calendar .leave-day{min-height:82px}}
@media(max-width:560px){.leave-header{align-items:flex-start;flex-direction:column}.leave-toolbar{align-items:flex-start}.leave-actions{width:100%}.leave-actions .leave-button{flex:1}.leave-stats{gap:.55rem}.leave-stat{padding:.7rem;gap:.5rem}.leave-stat-icon{width:34px;height:34px}.leave-calendar .leave-day{min-height:66px;padding:.25rem}.leave-event{font-size:.58rem}.leave-dialog-body{grid-template-columns:1fr}.leave-field.full{grid-column:auto}}
</style>

<div class="page-wrap">
<main class="page-content leave-page">
    <header class="leave-header">
        <div class="leave-title">
            <svg class="leave-icon large" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18m-9 4v4m-2-2h4"/></svg>
            <div><h1>Leave management</h1><p>Review and track staff leave requests.</p></div>
        </div>
        <button class="leave-button primary" type="button" onclick="document.getElementById('leaveRequestDialog').showModal()">
            <svg class="leave-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14m-7-7h14"/></svg>
            New request
        </button>
    </header>

    <nav aria-label="HR navigation" style="display:flex;gap:.45rem;flex-wrap:wrap;margin:-.55rem 0 1rem"><a href="/hr/staff" class="leave-button outline">Staff directory</a><a href="/hr/payroll" class="leave-button outline">Payroll</a><a href="/hr/leave" class="leave-button primary">Leave management</a></nav>

    <?php if ($flash): ?>
    <div class="leave-flash <?= $escape($flash['type'] ?? 'error') ?>" role="status"><?= $escape($flash['message'] ?? '') ?></div>
    <?php endif; ?>

    <section class="leave-stats" aria-label="Leave overview">
        <article class="leave-stat"><span class="leave-stat-icon"><svg class="leave-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg></span><div><strong><?= (int)($stats['pending_count'] ?? 0) ?></strong><span>Pending requests</span></div></article>
        <article class="leave-stat"><span class="leave-stat-icon"><svg class="leave-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7h-9m3 10H5m12-5H5m12-8H5m14 3-3-3 3-3"/></svg></span><div><strong><?= (int)($stats['approved_count'] ?? 0) ?></strong><span>Approved requests</span></div></article>
        <article class="leave-stat"><span class="leave-stat-icon"><svg class="leave-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m6-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm10 10v-2a4 4 0 0 0-3-3.87M17 3.13a4 4 0 0 1 0 7.75"/></svg></span><div><strong><?= (int)($stats['on_leave_today'] ?? 0) ?></strong><span>Staff on leave today</span></div></article>
        <article class="leave-stat"><span class="leave-stat-icon"><svg class="leave-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 2v4m8-4v4M3 10h18m-4 4h.01M8 14h.01M12 14h.01M8 18h.01M12 18h.01"/></svg></span><div><strong><?= (int)($stats['requested_days'] ?? 0) ?></strong><span>Calendar days requested</span></div></article>
    </section>

    <section class="leave-toolbar" aria-label="Request controls">
        <nav class="leave-filters" aria-label="Filter leave requests">
            <?php foreach (['all' => 'All requests', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $filter => $label): ?>
            <a class="leave-filter<?= $status === $filter ? ' active' : '' ?>" href="?status=<?= rawurlencode($filter) ?>"><?= $escape($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="leave-actions">
            <button type="button" class="leave-button outline" id="calendarToggle" aria-expanded="false">
                <svg class="leave-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                Calendar view
            </button>
            <a class="leave-button outline" href="/hr/leave/report.csv">
                <svg class="leave-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4m4-5 5 5 5-5m-5 5V3"/></svg>
                Download report
            </a>
        </div>
    </section>

    <section class="leave-card" id="requestsPanel" aria-label="Leave requests" <?= $viewMode === 'calendar' ? 'hidden' : '' ?>>
        <div class="leave-table-wrap">
            <table class="leave-table">
                <thead><tr><th>Staff member</th><th>Leave type</th><th>Dates</th><th>Days</th><th>Status</th><th>Review / actions</th></tr></thead>
                <tbody>
                <?php if (!$requests): ?>
                    <tr><td class="leave-empty" colspan="6"><svg class="leave-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18m5 5h.01"/></svg>No requests match this filter.</td></tr>
                <?php else: foreach ($requests as $request): ?>
                    <tr>
                        <td><strong><?= $escape($request['staff_name']) ?></strong><span class="leave-sub"><?= $escape($request['role_name']) ?></span></td>
                        <td><?= $escape($request['leave_type']) ?><span class="leave-sub"><?= $escape($request['reason']) ?></span></td>
                        <td><?= $escape(date('j M Y', strtotime($request['start_date']))) ?><span class="leave-sub">to <?= $escape(date('j M Y', strtotime($request['end_date']))) ?></span></td>
                        <td><?= (int)$request['days_count'] ?></td>
                        <td><span class="leave-status <?= $escape($request['status']) ?>"><?= $escape($request['status']) ?></span></td>
                        <td>
                            <?php if ($request['status'] === 'pending'): ?>
                            <div class="leave-row-actions">
                                <?php foreach (['approved' => 'Approve', 'rejected' => 'Reject'] as $decision => $decisionLabel): ?>
                                <form method="post" action="/hr/leave/<?= (int)$request['id'] ?>/decision">
                                    <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>">
                                    <input type="hidden" name="decision" value="<?= $escape($decision) ?>">
                                    <button class="<?= $decision === 'approved' ? 'approve' : 'reject' ?>" type="submit" aria-label="<?= $escape($decisionLabel) ?> <?= $escape($request['staff_name']) ?> leave request">
                                        <svg class="leave-icon" viewBox="0 0 24 24" aria-hidden="true"><?= $decision === 'approved' ? '<path d="m5 12 4 4L19 6"/>' : '<path d="M18 6 6 18M6 6l12 12"/>' ?></svg>
                                        <?= $escape($decisionLabel) ?>
                                    </button>
                                </form>
                                <?php endforeach; ?>
                            </div>
                            <?php else: ?>
                            <span class="leave-sub"><?= $request['reviewer_name'] ? 'Reviewed by ' . $escape($request['reviewer_name']) : '—' ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="leave-card" id="calendarPanel" <?= $viewMode !== 'calendar' ? 'hidden' : '' ?> aria-label="Leave calendar">
        <div class="leave-calendar-head">
            <h2>Leave calendar</h2>
            <div class="leave-month-nav">
                <a href="?view=calendar&month=<?= $escape($previousMonth) ?>&status=<?= $escape($status) ?>" aria-label="Previous month">‹</a>
                <strong><?= $escape($firstOfMonth->format('F Y')) ?></strong>
                <a href="?view=calendar&month=<?= $escape($nextMonth) ?>&status=<?= $escape($status) ?>" aria-label="Next month">›</a>
            </div>
        </div>
        <div class="leave-calendar">
            <?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday): ?><div class="leave-weekday"><?= $weekday ?></div><?php endforeach; ?>
            <?php foreach ($calendarCells as $day): ?>
            <div class="leave-day<?= $day === null ? ' outside' : '' ?>">
                <?php if ($day !== null): ?>
                    <span class="leave-day-number"><?= $day ?></span>
                    <?php foreach (array_slice($eventsByDay[$day] ?? [], 0, 3) as $event): ?>
                    <span class="leave-event <?= $escape($event['status']) ?>" title="<?= $escape($event['staff_name'] . ' · ' . $event['leave_type'] . ' · ' . $event['status']) ?>"><?= $escape($event['staff_name']) ?></span>
                    <?php endforeach; ?>
                    <?php if (count($eventsByDay[$day] ?? []) > 3): ?><span class="leave-sub">+<?= count($eventsByDay[$day]) - 3 ?> more</span><?php endif; ?>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
</main>
</div>

<dialog class="leave-dialog" id="leaveRequestDialog" aria-labelledby="leaveDialogTitle">
    <form method="post" action="/hr/leave">
        <div class="leave-dialog-head"><h2 id="leaveDialogTitle">New leave request</h2><button class="leave-button outline" type="button" onclick="document.getElementById('leaveRequestDialog').close()" aria-label="Close dialog"><svg class="leave-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg></button></div>
        <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>">
        <div class="leave-dialog-body">
            <div class="leave-field full"><label for="leaveStaff">Staff member</label><select id="leaveStaff" name="staff_user_id" required><option value="">Select staff member</option><?php foreach ($staff as $member): ?><option value="<?= (int)$member['id'] ?>"><?= $escape($member['first_name'] . ' ' . $member['last_name'] . ' · ' . $member['role_name']) ?></option><?php endforeach; ?></select></div>
            <div class="leave-field full"><label for="leaveType">Leave type</label><select id="leaveType" name="leave_type" required><option value="">Select leave type</option><?php foreach (['Annual', 'Sick', 'Maternity/Paternity', 'Compassionate', 'Unpaid', 'Other'] as $type): ?><option value="<?= $escape($type) ?>"><?= $escape($type) ?></option><?php endforeach; ?></select></div>
            <div class="leave-field"><label for="leaveStart">From</label><input id="leaveStart" type="date" name="start_date" required></div>
            <div class="leave-field"><label for="leaveEnd">To</label><input id="leaveEnd" type="date" name="end_date" required></div>
            <div class="leave-field full"><label for="leaveReason">Reason</label><textarea id="leaveReason" name="reason" maxlength="2000" required></textarea></div>
        </div>
        <div class="leave-dialog-actions"><button class="leave-button outline" type="button" onclick="document.getElementById('leaveRequestDialog').close()">Cancel</button><button class="leave-button primary" type="submit">Submit request</button></div>
    </form>
</dialog>

<script>
(() => {
    const toggle = document.getElementById('calendarToggle');
    const calendar = document.getElementById('calendarPanel');
    const requests = document.getElementById('requestsPanel');
    toggle.addEventListener('click', () => {
        const showCalendar = calendar.hidden;
        calendar.hidden = !showCalendar;
        requests.hidden = showCalendar;
        toggle.setAttribute('aria-expanded', String(showCalendar));
        toggle.lastChild.textContent = showCalendar ? ' Requests list' : ' Calendar view';
    });
})();
</script>
<?php
$content = ob_get_clean();
require BASE_PATH . '/views/layout/app.php';
?>
