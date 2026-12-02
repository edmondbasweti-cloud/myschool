<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$pageTitle = 'Library Dashboard';
$pageDescription = 'A live overview of book stock, circulation, and recent borrowing activity.';
require BASE_PATH . '/views/library/_header.php';
?>
<style>
.library-dashboard-actions{display:flex;align-items:center;gap:.55rem;flex-wrap:wrap;margin:0 0 1rem}
@media(max-width:560px){.library-dashboard-actions .library-button{flex:1 1 calc(50% - .55rem)}}
</style>
<nav class="library-dashboard-actions" aria-label="Quick library actions">
    <a class="library-button primary" href="/library/books#add-book-title">＋ Add book</a>
    <a class="library-button" href="/library/inventory#add-copies-title">Add copies</a>
    <a class="library-button" href="/library/loans#checkout-title">Issue book</a>
    <a class="library-button" href="/library/loans#active-loans-title">Record return</a>
    <a class="library-button" href="/library/members">Add borrower</a>
    <a class="library-button" href="/library/categories#add-category-title">Manage categories</a>
</nav>
<section class="library-grid" aria-label="Library overview">
    <article class="library-stat"><p class="library-stat-label">Total book copies</p><p class="library-stat-value"><?= number_format((int)($stats['total_copies'] ?? 0)) ?></p></article>
    <article class="library-stat"><p class="library-stat-label">Available books</p><p class="library-stat-value"><?= number_format((int)($stats['available_copies'] ?? 0)) ?></p></article>
    <article class="library-stat"><p class="library-stat-label">Currently borrowed</p><p class="library-stat-value"><?= number_format((int)($stats['borrowed_copies'] ?? 0)) ?></p></article>
    <article class="library-stat overdue"><p class="library-stat-label">Overdue books</p><p class="library-stat-value"><?= number_format((int)($stats['overdue_copies'] ?? 0)) ?></p></article>
</section>

<section class="library-card" aria-labelledby="recent-loans-title">
    <div class="library-card-head"><div><h2 id="recent-loans-title">Recent borrowing activities</h2><p>Latest checkouts and returns recorded by the library.</p></div><a class="library-button" href="/library/loans">Open circulation</a></div>
    <?php $loanRows = $recent; $showReturn = false; $emptyMessage = 'No borrowing activity has been recorded yet.'; require BASE_PATH . '/views/library/_loan_table.php'; ?>
</section>
<?php require BASE_PATH . '/views/library/_footer.php'; ?>
