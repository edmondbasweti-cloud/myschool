<?php
$title = 'Search the school system';
$safe = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
?>
<div class="page-wrap"><main class="page-content">
<div class="search-page">
    <div class="search-page-head"><div><span class="search-eyebrow">SCHOOL DIRECTORY</span><h1>Search results</h1><p>Records and modules matching “<?= $safe($query) ?>”</p></div><form action="/search" method="get"><input type="search" name="q" value="<?= $safe($query) ?>" placeholder="Search students, records, modules…"><button type="submit">Search</button></form></div>
    <?php if (mb_strlen($query) < 2): ?><div class="search-empty">Enter at least two characters to search the school system.</div>
    <?php elseif (!$results): ?><div class="search-empty"><strong>No close matches found.</strong><br>Try a shorter word, a student admission number, or a module name.</div>
    <?php else: ?><div class="search-results-count"><?= count($results) ?> matching record<?= count($results) === 1 ? '' : 's' ?></div><div class="search-results-grid">
        <?php foreach ($results as $result): ?><a class="search-result-card" href="<?= $safe($result['url']) ?>"><span class="search-result-type"><?= $safe($result['type']) ?></span><strong><?= $safe($result['label']) ?></strong><span><?= $safe($result['detail']) ?></span><b>Open →</b></a><?php endforeach; ?>
    </div><?php endif; ?>
</div>
 </main></div>
<style>
.search-page{max-width:1200px;margin:0 auto;color:#173226}.search-page-head{display:flex;align-items:end;justify-content:space-between;gap:1rem;padding:1.5rem 0 1.25rem;border-bottom:1px solid #dce8e0}.search-eyebrow{font-size:.68rem;letter-spacing:.12em;font-weight:800;color:#087a48}.search-page h1{font-size:1.8rem;margin:.35rem 0}.search-page-head p{color:#63756b}.search-page-head form{display:flex;gap:.5rem;width:min(440px,100%)}.search-page-head input{min-width:0;flex:1;padding:.75rem .9rem;border:1px solid #cbd9d0;border-radius:10px;font:inherit}.search-page-head button{border:0;border-radius:10px;background:#087a48;color:#fff;padding:0 1rem;font-weight:700}.search-results-count{padding:1rem 0;color:#607267;font-size:.85rem}.search-results-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:.8rem}.search-result-card{display:flex;flex-direction:column;gap:.45rem;padding:1rem;background:white;border:1px solid #e0e9e3;border-radius:13px;text-decoration:none;color:#173226;box-shadow:0 2px 8px #16392308}.search-result-card:hover{border-color:#83c29e;transform:translateY(-1px)}.search-result-card strong{font-size:1rem}.search-result-card>span:not(.search-result-type){font-size:.82rem;color:#617267}.search-result-type{align-self:flex-start;padding:.2rem .5rem;border-radius:20px;background:#e9f5ee;color:#087a48;font-size:.67rem;font-weight:800}.search-result-card b{margin-top:.35rem;color:#087a48;font-size:.78rem}.search-empty{margin-top:1.5rem;background:#fff;border:1px solid #e1ebe4;padding:1.5rem;border-radius:12px;color:#607267}.search-empty strong{color:#173226}@media(max-width:700px){.search-page-head{align-items:stretch;flex-direction:column}.search-page-head form{width:100%}}
</style>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
