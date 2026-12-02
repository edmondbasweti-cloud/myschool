<div class="library-table-wrap">
    <table class="library-table">
        <thead><tr>
            <th>Book / copy</th>
            <th>Borrower</th>
            <th>Checked out</th>
            <th>Due date</th>
            <?php if ($showReturn ?? false): ?><th>Action</th><?php else: ?><th>Loan status</th><?php endif; ?>
        </tr></thead>
        <tbody>
        <?php if (empty($loanRows)): ?>
            <tr><td class="library-empty" colspan="5"><?= htmlspecialchars($emptyMessage ?? 'No loans to display.', ENT_QUOTES, 'UTF-8') ?></td></tr>
        <?php else: foreach ($loanRows as $loan):
            $isOverdue = $loan['returned_at'] === null && $loan['status'] === 'Borrowed' && (int)$loan['overdue_days'] > 0;
        ?>
            <tr>
                <td class="library-primary"><?= htmlspecialchars($loan['title'], ENT_QUOTES, 'UTF-8') ?><span class="library-muted"><?= htmlspecialchars($loan['accession_number'], ENT_QUOTES, 'UTF-8') ?></span></td>
                <td><?= htmlspecialchars($loan['borrower_name'], ENT_QUOTES, 'UTF-8') ?><span class="library-muted"><?= htmlspecialchars($loan['member_type'] . ' · ' . $loan['borrower_reference'], ENT_QUOTES, 'UTF-8') ?></span></td>
                <td><?= htmlspecialchars($loan['checkout_date'], ENT_QUOTES, 'UTF-8') ?><span class="library-muted">Issued by <?= htmlspecialchars(trim(($loan['issuer_first_name'] ?? '') . ' ' . ($loan['issuer_last_name'] ?? '')) ?: 'Unknown', ENT_QUOTES, 'UTF-8') ?></span></td>
                <td><?= htmlspecialchars($loan['due_date'], ENT_QUOTES, 'UTF-8') ?>
                    <?php if ($isOverdue): ?><span class="library-muted" style="color:#ad3e30"><?= (int)$loan['overdue_days'] ?> day(s) overdue</span><?php endif; ?>
                    <?php if ($loan['returned_at'] !== null): ?><span class="library-muted">Returned by <?= htmlspecialchars(trim(($loan['returner_first_name'] ?? '') . ' ' . ($loan['returner_last_name'] ?? '')) ?: 'Unknown', ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                </td>
                <td>
                    <?php if ($showReturn ?? false): ?>
                        <form method="POST" action="/library/loans/return">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="loan_id" value="<?= (int)$loan['id'] ?>">
                            <button class="library-button small primary" type="submit">Record return</button>
                        </form>
                    <?php elseif ($loan['returned_at'] !== null): ?>
                        <span class="library-pill neutral">Returned</span>
                    <?php elseif ($isOverdue): ?>
                        <span class="library-pill danger">Overdue</span>
                    <?php else: ?>
                        <span class="library-pill">Borrowed</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
