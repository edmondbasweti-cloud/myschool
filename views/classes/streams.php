<?php ob_start(); require BASE_PATH . '/views/layout/sidebar.php'; ?>
<div class="page-wrap"><div class="page-content" style="max-width:1000px;margin:0 auto;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;flex-wrap:wrap;gap:.75rem;">
        <div>
            <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;">Manage Streams</h1>
            <p style="font-size:.8rem;color:#666;">Streams are created under a grade, then selected when creating a class.</p>
        </div>
        <a href="/classes" style="color:#087A48;font-size:.85rem;font-weight:600;">Back to Classes</a>
    </div>

    <?php if (!empty($_SESSION['error'])): ?>
    <div role="alert" style="background:#fee2e2;border:1px solid #fca5a5;color:#991b1b;padding:.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.875rem;">
        <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
    </div>
    <?php endif; ?>
    <?php if (!empty($_SESSION['success'])): ?>
    <div role="status" style="background:#dcfce7;border:1px solid #86efac;color:#166534;padding:.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.875rem;">
        <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
    </div>
    <?php endif; ?>

    <div style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:1.25rem;margin-bottom:1.25rem;">
        <h2 style="font-size:1rem;font-weight:700;color:#087A48;margin-bottom:1rem;">Add Stream</h2>
        <?php if (empty($grades)): ?>
        <p style="color:#777;font-size:.875rem;">Add a grade before creating a stream.</p>
        <?php else: ?>
        <form method="POST" action="/classes/streams" style="display:flex;gap:.75rem;align-items:flex-end;flex-wrap:wrap;">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
            <div style="flex:1;min-width:200px;">
                <label for="grade_id" style="font-size:.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Grade *</label>
                <select id="grade_id" name="grade_id" required style="width:100%;padding:.55rem .75rem;border:1px solid #ccc;border-radius:6px;">
                    <option value="">Select Grade</option>
                    <?php foreach ($grades as $grade): ?>
                    <option value="<?= (int)$grade['id'] ?>"><?= htmlspecialchars($grade['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="flex:1;min-width:180px;">
                <label for="name" style="font-size:.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Stream Name *</label>
                <input id="name" type="text" name="name" maxlength="50" required placeholder="e.g. East" style="width:100%;padding:.55rem .75rem;border:1px solid #ccc;border-radius:6px;">
            </div>
            <div>
                <label for="capacity" style="font-size:.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Capacity</label>
                <input id="capacity" type="number" name="capacity" min="1" value="50" required style="width:100px;padding:.55rem .75rem;border:1px solid #ccc;border-radius:6px;">
            </div>
            <button type="submit" style="background:#087A48;color:#fff;padding:.6rem 1rem;border:0;border-radius:6px;font-weight:600;cursor:pointer;">Add Stream</button>
        </form>
        <?php endif; ?>
    </div>

    <div style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;overflow:hidden;">
        <div style="padding:1rem 1.25rem;border-bottom:1px solid #d1e8dc;">
            <h2 style="font-size:1rem;font-weight:700;color:#087A48;">Existing Streams</h2>
        </div>
        <?php if (empty($streams)): ?>
        <p style="padding:2rem;text-align:center;color:#888;font-size:.875rem;">No streams have been added yet.</p>
        <?php else: ?>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;">
                <thead>
                    <tr style="background:#f0faf5;">
                        <th style="padding:.7rem 1rem;text-align:left;font-size:.75rem;color:#087A48;">Grade</th>
                        <th style="padding:.7rem 1rem;text-align:left;font-size:.75rem;color:#087A48;">Stream</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($streams as $stream): ?>
                    <tr style="border-top:1px solid #f0f0f0;">
                        <td style="padding:.7rem 1rem;font-size:.875rem;"><?= htmlspecialchars($stream['grade_name']) ?></td>
                        <td style="padding:.7rem 1rem;font-size:.875rem;"><?= htmlspecialchars($stream['name']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
