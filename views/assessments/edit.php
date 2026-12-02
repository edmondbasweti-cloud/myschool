<?php
ob_start();
$user = $user ?? ['first_name' => $_SESSION['first_name'] ?? 'User'];
require BASE_PATH . '/views/layout/sidebar.php';
?>
<div class="page-wrap"><div class="page-content" style="max-width:900px;margin:0 auto;">
    <div style="margin-bottom:1.25rem;">
        <a href="/assessments/<?= (int)$assessment['id'] ?>" style="color:#087A48;font-size:.85rem;">&larr; Back to Assessment</a>
        <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;margin-top:.5rem;">Edit Assessment</h1>
        <p style="margin-top:.35rem;color:#64746b;font-size:.82rem;">Changes apply to all subject mark sheets in this assessment event.</p>
    </div>

    <form method="POST" action="/assessments/<?= (int)$assessment['id'] ?>"
          style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:1.25rem;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
        <div style="margin-bottom:1rem;">
            <label for="assessment-title" style="display:block;font-size:.8rem;font-weight:600;color:#444;margin-bottom:.35rem;">Title</label>
            <input id="assessment-title" type="text" name="title" required maxlength="255"
                   value="<?= htmlspecialchars($assessment['title'] ?? '') ?>"
                   style="width:100%;padding:.55rem .7rem;border:1px solid #cbd5d0;border-radius:6px;">
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:.9rem;margin-bottom:1rem;">
            <div>
                <label for="assessment-date" style="display:block;font-size:.8rem;font-weight:600;color:#444;margin-bottom:.35rem;">Assessment Date</label>
                <input id="assessment-date" type="date" name="assessment_date" required
                       value="<?= htmlspecialchars($assessment['assessment_date'] ?? '') ?>"
                       style="width:100%;padding:.55rem .7rem;border:1px solid #cbd5d0;border-radius:6px;">
            </div>
            <div>
                <label for="due-date" style="display:block;font-size:.8rem;font-weight:600;color:#444;margin-bottom:.35rem;">Due Date</label>
                <input id="due-date" type="date" name="due_date"
                       value="<?= htmlspecialchars($assessment['due_date'] ?? '') ?>"
                       style="width:100%;padding:.55rem .7rem;border:1px solid #cbd5d0;border-radius:6px;">
            </div>
            <div>
                <label for="assessment-status" style="display:block;font-size:.8rem;font-weight:600;color:#444;margin-bottom:.35rem;">Status</label>
                <select id="assessment-status" name="status" required
                        style="width:100%;padding:.55rem .7rem;border:1px solid #cbd5d0;border-radius:6px;">
                    <?php foreach (['Scheduled', 'Active', 'Completed', 'Cancelled'] as $status): ?>
                    <option value="<?= $status ?>" <?= ($assessment['status'] ?? '') === $status ? 'selected' : '' ?>>
                        <?= $status ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div style="margin-bottom:1.1rem;">
            <label for="assessment-description" style="display:block;font-size:.8rem;font-weight:600;color:#444;margin-bottom:.35rem;">Description</label>
            <textarea id="assessment-description" name="description" rows="4"
                      style="width:100%;padding:.55rem .7rem;border:1px solid #cbd5d0;border-radius:6px;resize:vertical;"><?= htmlspecialchars($assessment['description'] ?? '') ?></textarea>
        </div>
        <div style="display:flex;gap:.6rem;flex-wrap:wrap;">
            <button type="submit" style="background:#087A48;color:#fff;padding:.6rem 1rem;border:0;border-radius:6px;font-size:.85rem;font-weight:600;cursor:pointer;">Save Changes</button>
            <a href="/assessments/<?= (int)$assessment['id'] ?>" style="background:#f3f4f6;color:#444;padding:.6rem 1rem;border-radius:6px;font-size:.85rem;">Cancel</a>
        </div>
    </form>
</div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
