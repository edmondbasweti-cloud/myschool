<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$pageTitle = 'Library Reports';
$pageDescription = 'Review circulation totals, popular titles, category stock, and individual lending history.';
require BASE_PATH . '/views/library/_header.php';
?>
<section class="library-card" aria-label="Report filters">
    <div class="library-card-body">
        <form method="GET" action="/library/reports" style="display:flex;align-items:end;gap:.65rem;flex-wrap:wrap">
            <label class="library-field">Checkout year
                <input class="library-input" type="number" name="year" min="2000" max="2100" value="<?= (int)$year ?>">
            </label>
            <button class="library-button primary" type="submit">Apply year</button>
        </form>
    </div>
</section>

<section class="library-grid" aria-label="Circulation summary">
    <article class="library-stat"><p class="library-stat-label">Loans issued in <?= (int)$year ?></p><p class="library-stat-value"><?= number_format($summary['issued']) ?></p></article>
    <article class="library-stat"><p class="library-stat-label">Books returned in <?= (int)$year ?></p><p class="library-stat-value"><?= number_format($summary['returned']) ?></p></article>
    <article class="library-stat"><p class="library-stat-label">Currently borrowed</p><p class="library-stat-value"><?= number_format($summary['currently_borrowed']) ?></p></article>
    <article class="library-stat overdue"><p class="library-stat-label">Currently overdue</p><p class="library-stat-value"><?= number_format($summary['overdue']) ?></p></article>
</section>

<section class="library-card" aria-labelledby="monthly-title">
    <div class="library-card-head"><div><h2 id="monthly-title">Monthly checkouts</h2><p>Loans issued during <?= (int)$year ?>.</p></div></div>
    <div class="library-table-wrap">
        <table class="library-table"><thead><tr><th>Month</th><th>Checkouts</th></tr></thead><tbody>
            <?php if (empty($monthly)): ?><tr><td colspan="2" class="library-empty">No checkouts were recorded for this year.</td></tr>
            <?php else: foreach ($monthly as $row): ?><tr><td class="library-primary"><?= htmlspecialchars($row['month_name'], ENT_QUOTES, 'UTF-8') ?></td><td><?= number_format((int)$row['loan_count']) ?></td></tr><?php endforeach; endif; ?>
        </tbody></table>
    </div>
</section>

<section class="library-card" aria-labelledby="popular-title">
    <div class="library-card-head"><div><h2 id="popular-title">Most borrowed titles</h2><p>Ranked by checkouts in <?= (int)$year ?>.</p></div></div>
    <div class="library-table-wrap">
        <table class="library-table"><thead><tr><th>Title</th><th>Author</th><th>Checkouts</th></tr></thead><tbody>
            <?php if (empty($popularBooks)): ?><tr><td colspan="3" class="library-empty">No title borrowing data is available for this year.</td></tr>
            <?php else: foreach ($popularBooks as $book): ?><tr><td class="library-primary"><?= htmlspecialchars($book['title'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($book['author'], ENT_QUOTES, 'UTF-8') ?></td><td><?= number_format((int)$book['loan_count']) ?></td></tr><?php endforeach; endif; ?>
        </tbody></table>
    </div>
</section>

<section class="library-card" aria-labelledby="category-report-title">
    <div class="library-card-head"><div><h2 id="category-report-title">Collection by category</h2><p>Titles and copy stock in each collection.</p></div></div>
    <div class="library-table-wrap">
        <table class="library-table"><thead><tr><th>Category</th><th>Titles</th><th>Copies</th><th>Currently borrowed</th></tr></thead><tbody>
            <?php if (empty($categories)): ?><tr><td colspan="4" class="library-empty">No book categories have been created.</td></tr>
            <?php else: foreach ($categories as $category): ?><tr><td class="library-primary"><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></td><td><?= (int)$category['book_titles'] ?></td><td><?= (int)$category['total_copies'] ?></td><td><?= (int)$category['borrowed_copies'] ?></td></tr><?php endforeach; endif; ?>
        </tbody></table>
    </div>
</section>

<section class="library-card" aria-labelledby="history-title">
    <div class="library-card-head"><div><h2 id="history-title">Loan history</h2><p>Most recent loans issued in <?= (int)$year ?> (up to 25 rows).</p></div></div>
    <?php $loanRows = $recent; $showReturn = false; $emptyMessage = 'No loan history is available for this year.'; require BASE_PATH . '/views/library/_loan_table.php'; ?>
</section>
<?php require BASE_PATH . '/views/library/_footer.php'; ?>
