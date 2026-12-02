<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$pageTitle = 'Library Members';
$pageDescription = 'Register eligible students, teachers, and school staff to borrow books.';
require BASE_PATH . '/views/library/_header.php';
?>
<section class="library-card" aria-labelledby="register-member-title">
    <div class="library-card-head"><div><h2 id="register-member-title">Register a member</h2><p>Members are selected from active school records. New records added to Students, Teachers, or Staff can be registered here.</p></div></div>
    <div class="library-card-body">
        <form method="POST" action="/library/members" class="library-form-grid">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <label class="library-field">Student, teacher, or staff member *
                <select class="library-select" name="candidate" required>
                    <option value="">Select a person</option>
                    <?php foreach ($candidates as $candidate): ?>
                        <option value="<?= htmlspecialchars($candidate['candidate_type'] . ':' . $candidate['candidate_id'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($candidate['candidate_name'] . ' (' . $candidate['candidate_type'] . ' - ' . $candidate['candidate_reference'] . ')', ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="library-button primary" type="submit">Register member</button>
        </form>
        <?php if (empty($candidates)): ?><p class="library-muted" style="margin-top:.7rem">There are no eligible people to register right now, or all active people already have library memberships.</p><?php endif; ?>
    </div>
</section>

<section class="library-card" aria-labelledby="members-title">
    <div class="library-card-head"><div><h2 id="members-title">Membership register</h2><p><?= number_format(count($members)) ?> registered member(s); there is no active-loan limit.</p></div></div>
    <div class="library-table-wrap">
        <table class="library-table">
            <thead><tr><th>Member</th><th>Type</th><th>School reference</th><th>Active loans</th><th>Membership</th><th>Action</th></tr></thead>
            <tbody>
            <?php if (empty($members)): ?>
                <tr><td class="library-empty" colspan="6">No library members have been registered yet.</td></tr>
            <?php else: foreach ($members as $member): ?>
                <tr>
                    <td class="library-primary"><?= htmlspecialchars($member['member_name'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($member['member_type'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($member['class_name'] ? $member['member_reference'] . ' · ' . $member['class_name'] : $member['member_reference'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= (int)$member['active_loan_count'] ?></td>
                    <td><span class="library-pill <?= (int)$member['is_active'] ? '' : 'neutral' ?>"><?= (int)$member['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                    <td>
                        <form method="POST" action="/library/members/status">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="member_id" value="<?= (int)$member['id'] ?>">
                            <input type="hidden" name="is_active" value="<?= (int)$member['is_active'] ? '0' : '1' ?>">
                            <button class="library-button small <?= (int)$member['is_active'] ? 'danger' : 'primary' ?>" type="submit"><?= (int)$member['is_active'] ? 'Deactivate' : 'Reactivate' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require BASE_PATH . '/views/library/_footer.php'; ?>
