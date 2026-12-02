<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
?>
<div class="page-wrap">
    <main class="page-content">
        <section style="max-width:720px;margin:2rem auto;background:#fff;border:1px solid #d1e8dc;border-radius:12px;padding:2rem;">
            <p style="color:#087A48;font-size:.75rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;margin-bottom:.5rem;">School Operations</p>
            <h1 style="font-size:1.5rem;color:#1a1a1a;margin-bottom:.75rem;"><?= htmlspecialchars($module) ?></h1>
            <p style="color:#555;line-height:1.6;">The <?= htmlspecialchars(strtolower($module)) ?> module is not available yet. Its navigation is in place, and the module functionality can be added next.</p>
        </section>
    </main>
</div>
