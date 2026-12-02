<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$pageTitle = 'Overdue Books';
$pageDescription = 'Identify unreturned copies whose due dates have passed and record them when returned.';
require BASE_PATH . '/views/library/_header.php';
?>
<section class="library-grid" aria-label="Overdue book summary" style="grid-template-columns:repeat(2,minmax(0,1fr))">
    <article class="library-stat overdue"><p class="library-stat-label">Overdue loans</p><p class="library-stat-value"><?= number_format(count($overdueLoans)) ?></p></article>
    <article class="library-stat"><p class="library-stat-label">Policy</p><p class="library-stat-value" style="font-size:1rem">No fines configured</p></article>
</section>
<section class="library-card" aria-labelledby="overdue-title">
    <div class="library-card-head"><div><h2 id="overdue-title">Items past due</h2><p>Overdue status is calculated from today's date; no fines are charged.</p></div></div>
    <?php $loanRows = $overdueLoans; $showReturn = true; $emptyMessage = 'There are no overdue books at this time.'; require BASE_PATH . '/views/library/_loan_table.php'; ?>
</section>
<?php require BASE_PATH . '/views/library/_footer.php'; ?>
