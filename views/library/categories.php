<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$pageTitle = 'Book Categories';
$pageDescription = 'Organize the catalogue into collections that are easy to browse and report on.';
require BASE_PATH . '/views/library/_header.php';
?>
<section class="library-card" aria-labelledby="add-category-title">
    <div class="library-card-head"><div><h2 id="add-category-title">Add a category</h2><p>Examples: Fiction, Science, Reference, and Languages.</p></div></div>
    <div class="library-card-body">
        <form method="POST" action="/library/categories" class="library-form-grid">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <label class="library-field">Category name *
                <input class="library-input" name="name" maxlength="100" required>
            </label>
            <label class="library-field">Description
                <input class="library-input" name="description" maxlength="255">
            </label>
            <button class="library-button primary" type="submit">Add category</button>
        </form>
    </div>
</section>

<section class="library-card" aria-labelledby="categories-title">
    <div class="library-card-head"><div><h2 id="categories-title">Categories</h2><p><?= number_format(count($categories)) ?> categor(ies) in the catalogue.</p></div></div>
    <div class="library-table-wrap">
        <table class="library-table">
            <thead><tr><th>Category</th><th>Description</th><th>Book titles</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (empty($categories)): ?>
                <tr><td class="library-empty" colspan="4">No categories have been created yet.</td></tr>
            <?php else: foreach ($categories as $category): ?>
                <tr>
                    <td class="library-primary"><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($category['description'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= (int)$category['book_count'] ?></td>
                    <td>
                        <details>
                            <summary style="color:#087a48;font-size:.72rem;font-weight:700;cursor:pointer">Edit</summary>
                            <form method="POST" action="/library/categories/update" class="library-inline-form">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="category_id" value="<?= (int)$category['id'] ?>">
                                <label class="library-field">Name<input class="library-input" name="name" maxlength="100" value="<?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?>" required></label>
                                <label class="library-field">Description<input class="library-input" name="description" maxlength="255" value="<?= htmlspecialchars($category['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></label>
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
