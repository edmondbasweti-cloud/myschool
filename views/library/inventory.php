<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$pageTitle = 'Book Inventory';
$pageDescription = 'Track each physical copy by accession number, barcode, condition, and stock status.';
require BASE_PATH . '/views/library/_header.php';
?>
<section class="library-card" aria-labelledby="add-copies-title">
    <div class="library-card-head"><div><h2 id="add-copies-title">Add stock</h2><p>Each copy receives a unique accession number that is also used as its barcode.</p></div></div>
    <div class="library-card-body">
        <form method="POST" action="/library/inventory" class="library-form-grid">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <label class="library-field">Catalogue title *
                <select class="library-select" name="book_id" required><option value="">Select a book</option><?php foreach ($books as $book): ?><option value="<?= (int)$book['id'] ?>"><?= htmlspecialchars($book['title'] . ' - ' . $book['author'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select>
            </label>
            <label class="library-field">Number of copies *
                <input class="library-input" type="number" name="copy_count" min="1" max="50" value="1" required>
            </label>
            <label class="library-field">Acquisition date
                <input class="library-input" type="date" name="acquired_on">
            </label>
            <label class="library-field">Inventory note
                <input class="library-input" name="notes" maxlength="255" placeholder="Optional">
            </label>
            <button class="library-button primary" type="submit">Add copies</button>
        </form>
        <?php if (empty($books)): ?><p class="library-muted" style="margin-top:.7rem">Add an active title in the Book Catalogue before adding stock.</p><?php endif; ?>
    </div>
</section>

<section class="library-card" aria-labelledby="inventory-title">
    <div class="library-card-head"><div><h2 id="inventory-title">Copy register</h2><p><?= number_format(count($copies)) ?> physical copy/copies recorded.</p></div></div>
    <div class="library-table-wrap">
        <table class="library-table">
            <thead><tr><th>Title</th><th>Accession / barcode</th><th>Condition</th><th>Status</th><th>Borrower</th><th>Update</th></tr></thead>
            <tbody>
            <?php if (empty($copies)): ?>
                <tr><td class="library-empty" colspan="6">No physical copies have been added to inventory.</td></tr>
            <?php else: foreach ($copies as $copy): ?>
                <tr>
                    <td class="library-primary"><?= htmlspecialchars($copy['title'], ENT_QUOTES, 'UTF-8') ?><span class="library-muted"><?= htmlspecialchars($copy['author'], ENT_QUOTES, 'UTF-8') ?><?= !empty($copy['shelf_location']) ? ' · Shelf ' . htmlspecialchars($copy['shelf_location'], ENT_QUOTES, 'UTF-8') : '' ?></span></td>
                    <td><?= htmlspecialchars($copy['accession_number'], ENT_QUOTES, 'UTF-8') ?><span class="library-muted"><?= htmlspecialchars($copy['barcode'] ?? 'No separate barcode', ENT_QUOTES, 'UTF-8') ?></span></td>
                    <td><?= htmlspecialchars($copy['condition_status'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <span class="library-pill <?= !empty($copy['borrower_name']) || $copy['status'] === 'Lost' ? 'danger' : ($copy['status'] === 'Withdrawn' ? 'neutral' : '') ?>"><?= !empty($copy['borrower_name']) ? 'On loan' : htmlspecialchars($copy['status'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php if (!empty($copy['borrower_name'])): ?><span class="library-muted">On loan until <?= htmlspecialchars($copy['due_date'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($copy['borrower_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <details>
                            <summary style="color:#087a48;font-size:.72rem;font-weight:700;cursor:pointer">Edit stock record</summary>
                            <form method="POST" action="/library/inventory/update" class="library-inline-form">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="copy_id" value="<?= (int)$copy['id'] ?>">
                                <label class="library-field">Condition<select class="library-select" name="condition_status"><?php foreach (['Good', 'Fair', 'Damaged', 'Lost'] as $condition): ?><option value="<?= $condition ?>" <?= $condition === $copy['condition_status'] ? 'selected' : '' ?>><?= $condition ?></option><?php endforeach; ?></select></label>
                                <label class="library-field">Stock status<select class="library-select" name="status"><?php foreach (['Available', 'Withdrawn', 'Lost'] as $status): ?><option value="<?= $status ?>" <?= $status === $copy['status'] ? 'selected' : '' ?>><?= $status ?></option><?php endforeach; ?></select></label>
                                <button class="library-button primary small" type="submit">Save</button>
                            </form>
                        </details>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require BASE_PATH . '/views/library/_footer.php'; ?>
