<?php ob_start(); require BASE_PATH . '/views/layout/sidebar.php'; ?>
<div class="page-wrap"><div class="page-content"><div style="max-width:700px;margin:0 auto;">

<div style="margin-bottom:1.25rem;">
    <a href="/subjects" style="color:#087A48;font-size:.85rem;text-decoration:none;">← Back to Subjects</a>
    <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;margin-top:.5rem;">Add Subject</h1>
</div>

<div style="background:#fff;border-radius:8px;border:1px solid #d1e8dc;padding:1.5rem;">
<form method="POST" action="/subjects">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">

    <div style="display:grid;grid-template-columns:1fr 2fr;gap:1rem;margin-bottom:1rem;">
        <div>
            <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Subject Code *</label>
            <input type="text" name="code" required placeholder="e.g. MATH101"
                style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.875rem;">
        </div>
        <div>
            <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Subject Name *</label>
            <input type="text" name="name" required placeholder="e.g. Mathematics"
                style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.875rem;">
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem;">
        <div>
            <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Category</label>
            <select name="category" style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.875rem;">
                <option value="">Select Category</option>
                <option value="Core">Core</option>
                <option value="Sciences">Sciences</option>
                <option value="Humanities">Humanities</option>
                <option value="Languages">Languages</option>
                <option value="Technical">Technical</option>
                <option value="Arts">Arts</option>
                <option value="Physical Education">Physical Education</option>
            </select>
        </div>
        <div>
            <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Curriculum Level</label>
            <select name="department" style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.875rem;">
                <option value="">Select Curriculum Level</option>
                <option value="Pre-Primary">Pre-Primary</option>
                <option value="Lower Primary">Lower Primary</option>
                <option value="Upper Primary">Upper Primary</option>
                <option value="Junior School">Junior School</option>
                <option value="Other subjects">Other / General</option>
            </select>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem;">
        <div>
            <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Credit Hours</label>
            <input type="number" name="credit_hours" value="1" min="1" max="10"
                style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.875rem;">
        </div>
        <div style="display:flex;align-items:center;padding-top:1.5rem;">
            <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;font-size:.875rem;font-weight:500;">
                <input type="checkbox" name="is_compulsory" checked style="width:16px;height:16px;accent-color:#087A48;">
                Compulsory Subject
            </label>
        </div>
    </div>

    <div style="margin-bottom:1.25rem;">
        <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Description</label>
        <textarea name="description" rows="3" placeholder="Subject description..."
            style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.875rem;resize:vertical;"></textarea>
    </div>

    <div style="display:flex;gap:.75rem;">
        <button type="submit" style="background:#087A48;color:#fff;padding:.6rem 1.5rem;border:none;border-radius:7px;font-weight:600;cursor:pointer;font-size:.875rem;">Save Subject</button>
        <a href="/subjects" style="background:#f3f4f6;color:#444;padding:.6rem 1.25rem;border-radius:7px;text-decoration:none;font-size:.875rem;font-weight:500;">Cancel</a>
    </div>
</form>
</div>

</div></div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
