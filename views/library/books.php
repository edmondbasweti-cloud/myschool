<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$pageTitle = 'Book Catalogue';
$pageDescription = 'Maintain bibliographic records and find books across the school collection.';
require BASE_PATH . '/views/library/_header.php';
?>
<?php if (!empty($canRecordBooks)): ?><section class="library-card" aria-labelledby="add-book-title">
    <div class="library-card-head"><div><h2 id="add-book-title">Add a catalogue title</h2><p>Book copies are recorded separately in Book Inventory.</p></div></div>
    <div class="library-card-body">
        <form method="POST" action="/library/books" class="library-form-grid">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <label class="library-field">Title *
                <input class="library-input" name="title" maxlength="200" required>
            </label>
            <label class="library-field">Author *
                <input class="library-input" name="author" maxlength="150" required>
            </label>
            <label class="library-field">ISBN
                <input class="library-input" name="isbn" maxlength="20">
            </label>
            <label class="library-field">Category
                <select class="library-select" name="category_id"><option value="">Uncategorized</option>
                    <?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>"><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
                </select>
            </label>
            <label class="library-field">Publisher
                <input class="library-input" name="publisher" maxlength="150">
            </label>
            <label class="library-field">Publication year
                <input class="library-input" type="number" name="publication_year" min="1450" max="<?= (int)date('Y') + 1 ?>">
            </label>
            <label class="library-field">Shelf location
                <input class="library-input" name="shelf_location" maxlength="60" placeholder="e.g. A-03">
            </label>
            <label class="library-field">Description
                <input class="library-input" name="description" maxlength="1000">
            </label>
            <button class="library-button primary" type="submit">Add book</button>
        </form>
    </div>
</section><?php endif; ?>

<section class="library-card" aria-labelledby="catalogue-title">
    <div class="library-card-head">
        <div><h2 id="catalogue-title">Catalogue</h2><p><?= number_format(count($books)) ?> title(s)<?= $search !== '' ? ' matching your search' : '' ?>.</p></div>
        <form method="GET" action="/library/books" style="display:flex;gap:.45rem">
            <input class="library-input" style="margin:0;min-width:190px" type="search" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Title, author, or ISBN">
            <button class="library-button" type="submit">Search</button>
        </form>
    </div>
    <div class="library-table-wrap">
        <table class="library-table">
            <thead><tr><th>Title / ISBN</th><th>Author</th><th>Category</th><th>Copies</th><th>Available</th><th>Status / actions</th></tr></thead>
            <tbody>
            <?php if (empty($books)): ?>
                <tr><td class="library-empty" colspan="6"><?= $search !== '' ? 'No catalogue titles match that search.' : 'No books have been added to the catalogue yet.' ?></td></tr>
            <?php else: foreach ($books as $book): ?>
                <tr>
                    <td class="library-primary"><?= htmlspecialchars($book['title'], ENT_QUOTES, 'UTF-8') ?><span class="library-muted"><?= htmlspecialchars($book['isbn'] ?: 'No ISBN', ENT_QUOTES, 'UTF-8') ?><?= !empty($book['shelf_location']) ? ' · Shelf ' . htmlspecialchars($book['shelf_location'], ENT_QUOTES, 'UTF-8') : '' ?></span></td>
                    <td><?= htmlspecialchars($book['author'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($book['category_name'] ?? 'Uncategorized', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= (int)$book['total_copies'] ?><?php if ((int)$book['borrowed_copies'] > 0): ?><span class="library-muted"><?= (int)$book['borrowed_copies'] ?> borrowed</span><?php endif; ?></td>
                    <td><?= (int)$book['available_copies'] ?></td>
                    <td>
                        <span class="library-pill <?= (int)$book['is_active'] ? '' : 'neutral' ?>"><?= (int)$book['is_active'] ? 'Active' : 'Archived' ?></span>
                        <?php if (!empty($canManageLibrary)): ?><details>
                            <summary style="margin-top:.4rem;color:#087a48;font-size:.72rem;font-weight:700;cursor:pointer">Edit details</summary>
                            <form method="POST" action="/library/books/update" class="library-inline-form">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="book_id" value="<?= (int)$book['id'] ?>">
                                <label class="library-field">Title<input class="library-input" name="title" value="<?= htmlspecialchars($book['title'], ENT_QUOTES, 'UTF-8') ?>" maxlength="200" required></label>
                                <label class="library-field">Author<input class="library-input" name="author" value="<?= htmlspecialchars($book['author'], ENT_QUOTES, 'UTF-8') ?>" maxlength="150" required></label>
                                <label class="library-field">ISBN<input class="library-input" name="isbn" value="<?= htmlspecialchars($book['isbn'] ?? '', ENT_QUOTES, 'UTF-8') ?>" maxlength="20"></label>
                                <label class="library-field">Category<select class="library-select" name="category_id"><option value="">Uncategorized</option><?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= (int)$category['id'] === (int)$book['category_id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label>
                                <label class="library-field">Publisher<input class="library-input" name="publisher" value="<?= htmlspecialchars($book['publisher'] ?? '', ENT_QUOTES, 'UTF-8') ?>" maxlength="150"></label>
                                <label class="library-field">Year<input class="library-input" type="number" name="publication_year" min="1450" max="<?= (int)date('Y') + 1 ?>" value="<?= htmlspecialchars((string)($book['publication_year'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
                                <label class="library-field">Shelf<input class="library-input" name="shelf_location" value="<?= htmlspecialchars($book['shelf_location'] ?? '', ENT_QUOTES, 'UTF-8') ?>" maxlength="60"></label>
                                <label class="library-field">Description<input class="library-input" name="description" value="<?= htmlspecialchars($book['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>" maxlength="1000"></label>
                                <label class="library-field" style="display:flex;align-items:center;gap:.4rem"><input type="checkbox" name="is_active" value="1" <?= (int)$book['is_active'] ? 'checked' : '' ?>> Active title</label>
                                <button class="library-button primary small" type="submit">Save changes</button>
                            </form>
                        </details><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require BASE_PATH . '/views/library/_footer.php'; ?>
