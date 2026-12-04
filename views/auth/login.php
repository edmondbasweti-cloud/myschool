<?php
// Initialize variables
$error_display = '';
if (!empty($error)) {
    $error_display = '
    <div style="background-color: #E0F7F4; border-left: 4px solid #087A48; padding: 1rem; margin-bottom: 1.5rem; border-radius: 0.5rem;">
        <p style="color: #087A48; font-size: 0.875rem;">Error: ' . htmlspecialchars($error) . '</p>
    </div>';
}
$success_display = '';
if (!empty($success)) {
    $success_display = '
    <div style="background-color: #F0FDF4; border-left: 4px solid #087A48; padding: 1rem; margin-bottom: 1.5rem; border-radius: 0.5rem;">
        <p style="color: #087A48; font-size: 0.875rem;">' . htmlspecialchars((string)$success, ENT_QUOTES, 'UTF-8') . '</p>
    </div>';
}

$csrf_token = $_SESSION['csrf_token'] ?? '';
$school_name_display = htmlspecialchars((string)($schoolName ?? 'School Name'), ENT_QUOTES, 'UTF-8');
$login_action = app_path('/login');
$forgot_password_action = app_path('/forgot-password');
$register_school_action = app_path('/register-school');
$logo_url = app_path('/assets/images/ebas-softwares-logo.jpg');
$user_manual_display = '';
if (!empty($showUserManual)) {
    $manual_expiry_display = (string)($userManualExpiresAt ?? '');
    ob_start();
    require BASE_PATH . '/views/auth/user-manual.php';
    $user_manual_display = (string)ob_get_clean();
}
$demo_login_panel = '';
$demoAppHost = strtolower((string)parse_url((string)($_ENV['APP_URL'] ?? ''), PHP_URL_HOST));
$demoAppEnvironment = strtolower((string)($_ENV['APP_ENV'] ?? ''));
$showDemoLogins = in_array($demoAppEnvironment, ['local', 'development'], true)
    && in_array($demoAppHost, ['localhost', '127.0.0.1', '::1'], true);
if ($showDemoLogins) {
    $demo_schools = [
        ['code' => 'north', 'name' => 'Demo North School'],
        ['code' => 'central', 'name' => 'Demo Central School'],
        ['code' => 'south', 'name' => 'Demo South School'],
    ];
    $demo_roles = [
        ['key' => 'superadmin', 'label' => 'School Superadmin'],
        ['key' => 'admin', 'label' => 'Admin'],
        ['key' => 'headteacher', 'label' => 'Headteacher'],
        ['key' => 'teacher', 'label' => 'Teacher'],
        ['key' => 'student', 'label' => 'Student'],
        ['key' => 'parent', 'label' => 'Parent'],
        ['key' => 'dean', 'label' => 'Dean of Studies'],
        ['key' => 'accounts', 'label' => 'Accounts'],
        ['key' => 'bursar', 'label' => 'Bursar'],
        ['key' => 'librarian', 'label' => 'Librarian'],
    ];
    $demo_logins = [];
    foreach ($demo_schools as $demo_school) {
        foreach ($demo_roles as $demo_role) {
            $demo_logins[] = [
                $demo_school['name'],
                $demo_role['label'],
                sprintf('demo.%s.%s@example.test', $demo_school['code'], $demo_role['key']),
            ];
        }
    }
    $demo_logins[] = ['Platform', 'Platform Super Admin', 'demo.platform@ebassoft.com'];
    ob_start();
    ?>
    <div style="margin-top:1rem;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:.75rem;padding:1rem;font-size:.82rem;color:#166534;">
        <div style="font-weight:700;color:#087A48;margin-bottom:.6rem;font-size:.88rem;">Local demo logins — click a row to sign in</div>
        <table style="width:100%;border-collapse:collapse;">
            <thead>
                <tr style="border-bottom:1px solid #bbf7d0;">
                    <th style="text-align:left;padding:.3rem .4rem;color:#065f38;font-weight:600;">School</th>
                    <th style="text-align:left;padding:.3rem .4rem;color:#065f38;font-weight:600;">Role</th>
                    <th style="text-align:left;padding:.3rem .4rem;color:#065f38;font-weight:600;">Login</th>
                    <th style="text-align:left;padding:.3rem .4rem;color:#065f38;font-weight:600;">Password</th>
                </tr>
            </thead>
            <tbody id="demoRows">
                <?php foreach ($demo_logins as [$demo_school, $demo_role, $demo_identifier]): ?>
                    <tr class="demo-row" data-id="<?= htmlspecialchars($demo_identifier, ENT_QUOTES, 'UTF-8') ?>" data-pw="2027EBAS!" tabindex="0" role="button" style="cursor:pointer;">
                        <td style="padding:.3rem .4rem;"><?= htmlspecialchars($demo_school, ENT_QUOTES, 'UTF-8') ?></td>
                        <td style="padding:.3rem .4rem;"><?= htmlspecialchars($demo_role, ENT_QUOTES, 'UTF-8') ?></td>
                        <td style="padding:.3rem .4rem;font-family:monospace;"><?= htmlspecialchars($demo_identifier, ENT_QUOTES, 'UTF-8') ?></td>
                        <td style="padding:.3rem .4rem;font-family:monospace;">2027EBAS!</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p style="margin:.5rem 0 0;color:#6b7280;font-size:.74rem;">These development-only accounts use the shared demo password shown above.</p>
    </div>
    <?php
    $demo_login_panel = (string)ob_get_clean();
}

$content = <<<HTML
<div style="min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 0.5rem; background-color: #FFFFFF;">
    <div style="max-width: 36rem; width: 100%;">
        <!-- Logo and Title -->
        <div style="text-align: center; margin-bottom: 0.5rem;">
            <h1 style="margin: 0 auto; max-width: 16rem;">
                <img src="{$logo_url}" alt="EBAS SOFTWARES — Innovative Solutions for a Smarter Tomorrow" width="1043" height="377" fetchpriority="high" decoding="async" style="display: block; width: 100%; max-height: 5.5rem; object-fit: contain;">
            </h1>
            <p style="font-size: 0.95rem; font-weight: 700; color: #087A48; margin: 0.2rem 0 0;">{$school_name_display}</p>
        </div>

        <!-- Login Form -->
        <div style="background-color: white; border-radius: 0.75rem; box-shadow: 0 12px 20px rgba(8,122,72,0.1); padding: 1rem; border: 1px solid #059669;">
            <h2 style="font-size: 1.125rem; font-weight: 600; color: #087A48; margin-bottom: 0.75rem;">Sign in to your account</h2>
            
            {$error_display}
            {$success_display}
            
            <form id="loginForm" method="POST" action="{$login_action}" style="display: flex; flex-direction: column; gap: 0.75rem;">
                <input type="hidden" name="csrf_token" value="{$csrf_token}">
                
                <!-- Login identifier -->
                <div>
                    <label for="identifier" style="display: block; font-size: 0.875rem; font-weight: 500; color: #087A48; margin-bottom: 0.25rem;">
                        Email or student admission number
                    </label>
                    <input 
                        id="identifier" 
                        name="identifier" 
                        type="text" 
                        required 
                        autocomplete="username"
                        style="width: 100%; padding: 0.6rem; border: 2px solid #059669; border-radius: 0.5rem; font-size: 1rem; transition: all 0.2s; color: #087A48;"
                        placeholder="Email or admission number"
                        onblur="this.style.borderColor='#059669';"
                        onfocus="this.style.borderColor='#087A48';"
                    >
                </div>

                <!-- Password Field -->
                <div>
                    <label for="password" style="display: block; font-size: 0.875rem; font-weight: 500; color: #087A48; margin-bottom: 0.25rem;">
                        Password
                    </label>
                    <div style="position: relative;">
                        <input 
                            id="password" 
                            name="password" 
                            type="password" 
                            required 
                            autocomplete="current-password"
                            style="width: 100%; padding: 0.6rem; border: 2px solid #059669; border-radius: 0.5rem; font-size: 1rem; transition: all 0.2s; color: #087A48; padding-right: 3rem;"
                            placeholder="••••••••"
                            onblur="this.style.borderColor='#059669';"
                            onfocus="this.style.borderColor='#087A48';"
                        >
                        <button 
                            type="button" 
                            id="togglePassword"
                            style="position: absolute; right: 0.75rem; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: #087A48; padding: 0.25rem; transition: all 0.2s; border-radius: 0.25rem;"
                            aria-label="Show password"
                            onmouseover="this.style.backgroundColor='rgba(8,122,72,0.1)';"
                            onmouseout="this.style.backgroundColor='transparent';"
                        >
                            <svg id="eyeIcon" style="width: 1.25rem; height: 1.25rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                        </button>
                    </div>
                </div>

                <div style="text-align: right; margin-top: -0.5rem;">
                    <a href="{$forgot_password_action}" style="font-size: 0.85rem; color: #087A48; font-weight: 600;">Forgot password?</a>
                </div>
                <div style="text-align: center; margin-top: 0.75rem;">
                    <a href="{$register_school_action}" style="font-size: 0.85rem; color: #087A48; font-weight: 600;">Register your school</a>
                </div>
                <div style="text-align: center; margin-top: 0.5rem; padding: 0.65rem; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 0.5rem;">
                    <p style="margin:0; font-size:0.85rem; color:#087A48; font-weight:700;">One sign-in for everyone. Enter your school or platform credentials and you will be sent to the right dashboard.</p>
                </div>
                <!-- Submit Button -->
                <button 
                    type="submit"
                    style="width: 100%; padding: 0.65rem; background-color: #087A48; color: white; font-weight: 600; border: none; border-radius: 0.5rem; cursor: pointer; transition: all 0.2s; box-shadow: 0 4px 6px rgba(8,122,72,0.15);"
                    onmouseover="this.style.backgroundColor='#059669'; this.style.boxShadow='0 10px 15px rgba(8,122,72,0.2)';"
                    onmouseout="this.style.backgroundColor='#087A48'; this.style.boxShadow='0 4px 6px rgba(8,122,72,0.15)';"
                >
                    Sign In
                </button>
            </form>

        </div>

        {$user_manual_display}

        {$demo_login_panel}

        <!-- Footer -->
        <div style="text-align: center; margin-top: 0.5rem; font-size: 0.75rem; color: #059669;">
            <p>&copy; EBAS SOFTWARES. All rights reserved.</p>
        </div>
    </div>
</div>
HTML;

// Add JavaScript after closing the heredoc
$content .= '
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const passwordInput = document.getElementById("password");
        const toggleButton = document.getElementById("togglePassword");
        const eyeIcon = document.getElementById("eyeIcon");
        
        // Eye icon paths for show/hide states
        const eyeShowPath = "M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z";
        const eyeHidePath = "M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.878 9.878L6.59 6.59m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21";
        
        toggleButton.addEventListener("click", function() {
            const type = passwordInput.getAttribute("type") === "password" ? "text" : "password";
            passwordInput.setAttribute("type", type);
            
            // Toggle the eye icon
            if (type === "text") {
                // Show password state - change to eye-slash icon
                eyeIcon.innerHTML = \'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="\' + eyeHidePath + \'"></path>\';
                toggleButton.setAttribute("aria-label", "Hide password");
                toggleButton.style.color = "#059669";
            } else {
                // Hide password state - change to eye icon
                eyeIcon.innerHTML = \'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="\' + eyeShowPath + \'"></path>\';
                toggleButton.setAttribute("aria-label", "Show password");
                toggleButton.style.color = "#087A48";
            }
        });
        
        // Add keyboard accessibility
        toggleButton.addEventListener("keydown", function(e) {
            if (e.key === "Enter" || e.key === " ") {
                e.preventDefault();
                this.click();
            }
        });
        // Click-to-fill demo login rows
        document.querySelectorAll(".demo-row").forEach(function(row) {
            const submitDemoLogin = function() {
                document.getElementById("identifier").value = this.dataset.id;
                document.getElementById("password").value = this.dataset.pw;
                document.getElementById("password").setAttribute("type", "password");
                document.getElementById("loginForm").requestSubmit();
            }.bind(row);
            row.addEventListener("click", submitDemoLogin);
            row.addEventListener("keydown", function(event) {
                if (event.key === "Enter" || event.key === " ") {
                    event.preventDefault();
                    submitDemoLogin();
                }
            });
        });
    });
</script>';

$loadPageExportScript = false;
require BASE_PATH . '/views/layout/app.php';
