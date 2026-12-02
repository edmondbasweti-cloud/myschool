<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$userName = htmlspecialchars($user['first_name'] ?? 'User');
?>
<div class="page-wrap">
<div class="page-content" style=width:100%;">

<!-- Page Header -->
<div style="margin-bottom:1.5rem;">
    <h1 style="font-size:1.8rem;font-weight:700;color:#087A48;margin-bottom:0.3rem;">System Settings</h1>
    <p style="color:#666;font-size:0.9rem;">Configure school, academic, communication, and payment settings</p>
</div>

<!-- Settings Navigation Tabs -->
<div style="display:flex;gap:0.5rem;margin-bottom:1.5rem;flex-wrap:wrap;border-bottom:2px solid #e5e7eb;padding-bottom:1rem;">
    <button onclick="switchTab('general')" id="tab-general" style="padding:0.6rem 1.2rem;border:none;border-bottom:3px solid #087A48;background:transparent;color:#087A48;font-weight:600;cursor:pointer;font-size:0.9rem;">General</button>
    <button onclick="switchTab('school')" id="tab-school" style="padding:0.6rem 1.2rem;border:none;border-bottom:3px solid transparent;background:transparent;color:#888;font-weight:600;cursor:pointer;font-size:0.9rem;">School Info</button>
    <button onclick="switchTab('academic')" id="tab-academic" style="padding:0.6rem 1.2rem;border:none;border-bottom:3px solid transparent;background:transparent;color:#888;font-weight:600;cursor:pointer;font-size:0.9rem;">Term Dates</button>
    <button onclick="switchTab('security')" id="tab-security" style="padding:0.6rem 1.2rem;border:none;border-bottom:3px solid transparent;background:transparent;color:#888;font-weight:600;cursor:pointer;font-size:0.9rem;">Security</button>
    <button onclick="switchTab('email')" id="tab-email" style="padding:0.6rem 1.2rem;border:none;border-bottom:3px solid transparent;background:transparent;color:#888;font-weight:600;cursor:pointer;font-size:0.9rem;">Email</button>
    <button onclick="switchTab('sms')" id="tab-sms" style="padding:0.6rem 1.2rem;border:none;border-bottom:3px solid transparent;background:transparent;color:#888;font-weight:600;cursor:pointer;font-size:0.9rem;">SMS</button>
    <button onclick="switchTab('mpesa')" id="tab-mpesa" style="padding:0.6rem 1.2rem;border:none;border-bottom:3px solid transparent;background:transparent;color:#888;font-weight:600;cursor:pointer;font-size:0.9rem;">M-Pesa</button>
</div>

<!-- General Settings Tab -->
<div id="content-general" style="display:block;">
    <div style="background:#fff;border-radius:10px;border:1px solid #e5e7eb;padding:1.5rem;">
        <h2 style="font-size:1.1rem;font-weight:700;color:#087A48;margin-bottom:1.5rem;">General Settings</h2>
        <form style="max-width:600px;">
            <div style="margin-bottom:1.5rem;">
                <label style="display:block;font-size:0.85rem;font-weight:600;color:#1a1a1a;margin-bottom:0.4rem;">System Name</label>
                <input type="text" value="EBAS SOFTWARES" style="width:100%;padding:0.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:0.9rem;">
            </div>
            <div style="margin-bottom:1.5rem;">
                <label style="display:block;font-size:0.85rem;font-weight:600;color:#1a1a1a;margin-bottom:0.4rem;">System Timezone</label>
                <select style="width:100%;padding:0.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:0.9rem;background:#fff;cursor:pointer;">
                    <option>Africa/Nairobi (GMT+3)</option>
                    <option>UTC</option>
                    <option>Africa/Johannesburg (GMT+2)</option>
                </select>
            </div>
            <div style="margin-bottom:1.5rem;">
                <label style="display:block;font-size:0.85rem;font-weight:600;color:#1a1a1a;margin-bottom:0.4rem;">System Language</label>
                <select style="width:100%;padding:0.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:0.9rem;background:#fff;cursor:pointer;">
                    <option>English</option>
                    <option>Swahili</option>
                    <option>French</option>
                </select>
            </div>
            <div style="margin-bottom:1.5rem;">
                <label style="display:block;font-size:0.85rem;font-weight:600;color:#1a1a1a;margin-bottom:0.4rem;">Currency</label>
                <select style="width:100%;padding:0.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:0.9rem;background:#fff;cursor:pointer;">
                    <option>Kenyan Shilling (KES)</option>
                    <option>US Dollar (USD)</option>
                    <option>Euro (EUR)</option>
                </select>
            </div>
            <button type="button" onclick="alert('Settings saved successfully')" style="background:#087A48;color:#fff;border:none;padding:0.7rem 1.5rem;border-radius:6px;font-weight:600;cursor:pointer;font-size:0.9rem;">Save Changes</button>
        </form>

    </div>
</div>

<!-- School Info Tab -->
<div id="content-school" style="display:none;">
    <div style="background:#fff;border-radius:10px;border:1px solid #e5e7eb;padding:1.5rem;">
        <h2 style="font-size:1.1rem;font-weight:700;color:#087A48;margin-bottom:1.5rem;">School Information</h2>
        <?php if (!empty($schoolInfoMessage)): ?>
        <div role="status" style="background:<?= str_contains(strtolower($schoolInfoMessage), 'successfully') ? '#dcfce7' : '#fee2e2' ?>;border:1px solid <?= str_contains(strtolower($schoolInfoMessage), 'successfully') ? '#86efac' : '#fca5a5' ?>;color:<?= str_contains(strtolower($schoolInfoMessage), 'successfully') ? '#166534' : '#991b1b' ?>;padding:.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.85rem;max-width:600px;">
            <?= htmlspecialchars($schoolInfoMessage) ?>
        </div>
        <?php endif; ?>
        <form method="POST" action="/system/settings/school-information" style="max-width:600px;">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
            <div style="margin-bottom:1.5rem;">
                <label style="display:block;font-size:0.85rem;font-weight:600;color:#1a1a1a;margin-bottom:0.4rem;">School Name</label>
                <input type="text" name="school_name" required maxlength="150" value="<?= htmlspecialchars($schoolInfo['name']) ?>" style="width:100%;padding:0.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:0.9rem;">
            </div>
            <div style="margin-bottom:1.5rem;">
                <label style="display:block;font-size:0.85rem;font-weight:600;color:#1a1a1a;margin-bottom:0.4rem;">School Code</label>
                <input type="text" name="school_code" maxlength="50" value="<?= htmlspecialchars($schoolInfo['code']) ?>" style="width:100%;padding:0.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:0.9rem;">
            </div>
            <div style="margin-bottom:1.5rem;">
                <label style="display:block;font-size:0.85rem;font-weight:600;color:#1a1a1a;margin-bottom:0.4rem;">School Motto</label>
                <input type="text" name="school_motto" maxlength="255" value="<?= htmlspecialchars($schoolInfo['motto']) ?>" placeholder="Enter your school motto" style="width:100%;padding:0.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:0.9rem;">
            </div>
            <div style="margin-bottom:1.5rem;">
                <label style="display:block;font-size:0.85rem;font-weight:600;color:#1a1a1a;margin-bottom:0.4rem;">Principal Name</label>
                <input type="text" name="principal_name" maxlength="150" value="<?= htmlspecialchars($schoolInfo['principal']) ?>" placeholder="Enter principal name" style="width:100%;padding:0.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:0.9rem;">
            </div>
            <div style="margin-bottom:1.5rem;">
                <label style="display:block;font-size:0.85rem;font-weight:600;color:#1a1a1a;margin-bottom:0.4rem;">Contact Email</label>
                <input type="email" name="contact_email" maxlength="254" value="<?= htmlspecialchars($schoolInfo['email']) ?>" placeholder="principal@school.example.com" style="width:100%;padding:0.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:0.9rem;">
            </div>
            <div style="margin-bottom:1.5rem;">
                <label style="display:block;font-size:0.85rem;font-weight:600;color:#1a1a1a;margin-bottom:0.4rem;">Phone Number</label>
                <input type="tel" name="phone_number" maxlength="40" value="<?= htmlspecialchars($schoolInfo['phone']) ?>" placeholder="+254 XXX XXX XXX" style="width:100%;padding:0.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:0.9rem;">
            </div>
            <div style="margin-bottom:1.5rem;">
                <label style="display:block;font-size:0.85rem;font-weight:600;color:#1a1a1a;margin-bottom:0.4rem;">School Address</label>
                <textarea name="school_address" maxlength="500" style="width:100%;padding:0.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:0.9rem;min-height:80px;" placeholder="Enter full school address"><?= htmlspecialchars($schoolInfo['address']) ?></textarea>
            </div>
            <button type="submit" style="background:#087A48;color:#fff;border:none;padding:0.7rem 1.5rem;border-radius:6px;font-weight:600;cursor:pointer;font-size:0.9rem;">Save School Information</button>
        </form>

        <div style="max-width:600px;margin-top:1.75rem;padding-top:1.5rem;border-top:1px solid #e5eee9;">
            <h3 style="font-size:1rem;font-weight:700;color:#087A48;margin-bottom:.5rem;">School Logo</h3>
            <p style="font-size:.82rem;color:#666;margin-bottom:1rem;">Upload a PNG or JPEG image up to 2 MB. The logo is used on generated school documents.</p>

            <?php if (!empty($schoolLogoMessage)): ?>
            <div role="status" style="background:<?= str_contains(strtolower($schoolLogoMessage), 'successfully') ? '#dcfce7' : '#fee2e2' ?>;border:1px solid <?= str_contains(strtolower($schoolLogoMessage), 'successfully') ? '#86efac' : '#fca5a5' ?>;color:<?= str_contains(strtolower($schoolLogoMessage), 'successfully') ? '#166534' : '#991b1b' ?>;padding:.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.85rem;">
                <?= htmlspecialchars($schoolLogoMessage) ?>
            </div>
            <?php endif; ?>

            <?php if (!empty($schoolLogoUrl)): ?>
            <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1rem;">
                <img src="<?= htmlspecialchars($schoolLogoUrl) ?>" alt="Current school logo" style="width:100px;height:80px;object-fit:contain;border:1px solid #d1e8dc;border-radius:6px;padding:.35rem;background:#fff;">
                <span style="font-size:.8rem;color:#555;">Current school logo</span>
            </div>
            <?php else: ?>
            <p style="font-size:.8rem;color:#777;margin-bottom:1rem;">No school logo has been uploaded.</p>
            <?php endif; ?>

            <form method="POST" action="/system/settings/school-logo" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                <div style="display:flex;gap:.75rem;align-items:center;flex-wrap:wrap;">
                    <input type="file" name="school_logo" accept="image/png,image/jpeg" required>
                    <button type="submit" style="background:#087A48;color:#fff;border:none;padding:.65rem 1rem;border-radius:6px;font-weight:600;cursor:pointer;font-size:.85rem;">Upload Logo</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Academic Settings Tab -->
<div id="content-academic" style="display:none;">
    <div style="background:#fff;border-radius:10px;border:1px solid #e5e7eb;padding:1.5rem;">
        <h2 style="font-size:1.1rem;font-weight:700;color:#087A48;margin-bottom:.4rem;">Academic Term Dates</h2>
        <p style="font-size:.82rem;color:#666;margin-bottom:1.25rem;">Set the start and end dates for each school term. Dates for different terms cannot overlap.</p>

        <?php if (!empty($termDatesMessage)): ?>
        <?php $termDatesSuccess = ($termDatesMessage['type'] ?? '') === 'success'; ?>
        <div role="<?= $termDatesSuccess ? 'status' : 'alert' ?>" style="background:<?= $termDatesSuccess ? '#dcfce7' : '#fee2e2' ?>;border:1px solid <?= $termDatesSuccess ? '#86efac' : '#fca5a5' ?>;color:<?= $termDatesSuccess ? '#166534' : '#991b1b' ?>;padding:.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.85rem;">
            <?= htmlspecialchars((string)($termDatesMessage['text'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
        </div>
        <?php endif; ?>

        <form method="GET" action="/system/settings" style="display:flex;align-items:flex-end;gap:.75rem;flex-wrap:wrap;margin-bottom:1.25rem;padding:.85rem;background:#f8fbf9;border:1px solid #e5eee9;border-radius:7px;">
            <input type="hidden" name="tab" value="academic">
            <label style="display:grid;gap:.3rem;font-size:.8rem;font-weight:700;color:#43564a;">Academic year
                <input type="text" name="academic_year" required maxlength="9" pattern="\d{4}([-/]\d{4})?" value="<?= htmlspecialchars($academicYear, ENT_QUOTES, 'UTF-8') ?>" placeholder="2026 or 2026-2027" style="min-height:40px;padding:.45rem .6rem;border:1px solid #ccd9d0;border-radius:6px;">
            </label>
            <button type="submit" style="min-height:40px;padding:.45rem .85rem;border:0;border-radius:6px;background:#e8f4ec;color:#087A48;font-weight:700;cursor:pointer;">Load year</button>
        </form>

        <form method="POST" action="/system/settings/term-dates" style="max-width:850px;">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="academic_year" value="<?= htmlspecialchars($academicYear, ENT_QUOTES, 'UTF-8') ?>">
            <div style="display:grid;grid-template-columns:minmax(100px,.5fr) minmax(150px,1fr) minmax(150px,1fr);gap:.65rem;align-items:center;margin-bottom:.6rem;padding:0 .25rem;color:#43564a;font-size:.78rem;font-weight:700;">
                <span>Term</span><span>Start date</span><span>End date</span>
            </div>
            <?php foreach ([1, 2, 3] as $term): ?>
            <div style="display:grid;grid-template-columns:minmax(100px,.5fr) minmax(150px,1fr) minmax(150px,1fr);gap:.65rem;align-items:center;margin-bottom:.65rem;padding:.7rem;background:#f8fbf9;border:1px solid #e5eee9;border-radius:7px;">
                <strong style="color:#244334;font-size:.85rem;">Term <?= $term ?></strong>
                <input aria-label="Term <?= $term ?> start date" type="date" name="term_start[<?= $term ?>]" value="<?= htmlspecialchars((string)($termDates[$term]['start_date'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" style="width:100%;min-height:40px;padding:.4rem .55rem;border:1px solid #ccd9d0;border-radius:6px;">
                <input aria-label="Term <?= $term ?> end date" type="date" name="term_end[<?= $term ?>]" value="<?= htmlspecialchars((string)($termDates[$term]['end_date'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" style="width:100%;min-height:40px;padding:.4rem .55rem;border:1px solid #ccd9d0;border-radius:6px;">
            </div>
            <?php endforeach; ?>
            <p style="font-size:.76rem;color:#68776e;margin:.5rem 0 1rem;">Leave both dates blank to remove a term’s dates. If the academic year spans two calendar years, enter it as 2026-2027.</p>
            <button type="submit" style="background:#087A48;color:#fff;border:none;padding:.7rem 1.1rem;border-radius:6px;font-weight:600;cursor:pointer;font-size:.9rem;">Save Term Dates</button>
        </form>
    </div>
</div>

<!-- Security Settings Tab -->
<div id="content-security" style="display:none;">
    <div style="background:#fff;border-radius:10px;border:1px solid #e5e7eb;padding:1.5rem;">
        <h2 style="font-size:1.1rem;font-weight:700;color:#087A48;margin-bottom:1.5rem;">Security Settings</h2>
        <form style="max-width:600px;">
            <div style="margin-bottom:1.5rem;">
                <label style="display:block;font-size:0.85rem;font-weight:600;color:#1a1a1a;margin-bottom:0.4rem;">Password Expiry (days)</label>
                <input type="number" value="90" style="width:100%;padding:0.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:0.9rem;">
            </div>
            <div style="margin-bottom:1.5rem;">
                <label style="display:block;font-size:0.85rem;font-weight:600;color:#1a1a1a;margin-bottom:0.4rem;">Session Timeout (minutes)</label>
                <input type="number" value="30" style="width:100%;padding:0.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:0.9rem;">
            </div>
            <div style="margin-bottom:1.5rem;">
                <label style="display:flex;align-items:center;gap:0.5rem;cursor:pointer;">
                    <input type="checkbox" checked style="cursor:pointer;">
                    <span style="font-size:0.85rem;font-weight:600;color:#1a1a1a;">Enable Two-Factor Authentication</span>
                </label>
            </div>
            <div style="margin-bottom:1.5rem;">
                <label style="display:flex;align-items:center;gap:0.5rem;cursor:pointer;">
                    <input type="checkbox" checked style="cursor:pointer;">
                    <span style="font-size:0.85rem;font-weight:600;color:#1a1a1a;">Enable Audit Logging</span>
                </label>
            </div>
            <button type="button" onclick="alert('Settings saved successfully')" style="background:#087A48;color:#fff;border:none;padding:0.7rem 1.5rem;border-radius:6px;font-weight:600;cursor:pointer;font-size:0.9rem;">Save Changes</button>
        </form>
    </div>
</div>

<!-- School M-Pesa Settings Tab -->
<div id="content-mpesa" style="display:none;">
    <div style="background:#fff;border-radius:10px;border:1px solid #e5e7eb;padding:1.5rem;">
        <h2 style="font-size:1.1rem;font-weight:700;color:#087A48;margin-bottom:.4rem;">School Fee Payments — M-Pesa</h2>
        <p style="font-size:.84rem;color:#59665f;line-height:1.6;margin-bottom:1.25rem;">
            These Daraja credentials belong to this school only. They are encrypted in this school's database and never shown again after saving.
            Leave credential fields blank to keep the saved values.
        </p>

        <?php if (!empty($mpesaSettingsMessage)): ?>
        <div role="status" style="background:#dcfce7;border:1px solid #86efac;color:#166534;padding:.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.875rem;">
            <?= htmlspecialchars((string)$mpesaSettingsMessage, ENT_QUOTES, 'UTF-8') ?>
        </div>
        <?php endif; ?>
        <?php if (!empty($mpesaSettingsError)): ?>
        <div role="alert" style="background:#fff1f0;border:1px solid #ffd5d1;color:#a23326;padding:.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.875rem;">
            <?= htmlspecialchars((string)$mpesaSettingsError, ENT_QUOTES, 'UTF-8') ?>
        </div>
        <?php endif; ?>

        <?php if (empty($mpesaSettings['encryption_available'])): ?>
        <div role="alert" style="background:#fff7ed;border:1px solid #fed7aa;color:#9a3412;padding:.85rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.84rem;line-height:1.5;">
            Server encryption is not configured. Set <code>MPESA_SETTINGS_ENCRYPTION_KEY</code> to a stable, randomly generated 64-character hexadecimal key in the server environment before saving or enabling credentials.
        </div>
        <?php endif; ?>

        <div role="status" style="background:#f8fbf9;border:1px solid #e5eee9;padding:.8rem 1rem;border-radius:7px;margin-bottom:1.25rem;font-size:.84rem;color:#43564a;">
            Integration is <strong><?= !empty($mpesaSettings['enabled']) ? 'enabled' : 'disabled' ?></strong>.
            <?= !empty($mpesaSettings['configured']) ? 'Credentials are saved.' : 'No complete credentials are saved yet.' ?>
            <?php if (!empty($mpesaSettings['updated_at'])): ?>
                Last updated <?= htmlspecialchars((string)$mpesaSettings['updated_at'], ENT_QUOTES, 'UTF-8') ?>.
            <?php endif; ?>
        </div>

        <form method="POST" action="/system/settings/mpesa" style="max-width:640px;">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <div style="margin-bottom:1.25rem;">
                <label style="display:flex;align-items:center;gap:.55rem;cursor:pointer;">
                    <input type="checkbox" name="enabled" value="1" <?= !empty($mpesaSettings['enabled']) ? 'checked' : '' ?>>
                    <span style="font-size:.88rem;font-weight:700;color:#1a1a1a;">Enable M-Pesa fee payments for this school</span>
                </label>
            </div>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));gap:1rem;margin-bottom:1.25rem;">
                <label style="display:grid;gap:.4rem;font-size:.85rem;font-weight:600;color:#1a1a1a;">
                    Environment
                    <select name="environment" required style="width:100%;padding:.65rem;border:1px solid #d1e8dc;border-radius:6px;font-size:.9rem;background:#fff;">
                        <option value="sandbox" <?= ($mpesaSettings['environment'] ?? 'sandbox') === 'sandbox' ? 'selected' : '' ?>>Sandbox</option>
                        <option value="production" <?= ($mpesaSettings['environment'] ?? '') === 'production' ? 'selected' : '' ?>>Production</option>
                    </select>
                </label>
                <label style="display:grid;gap:.4rem;font-size:.85rem;font-weight:600;color:#1a1a1a;">
                    Paybill shortcode
                    <input type="text" name="business_shortcode" inputmode="numeric" pattern="[0-9]{5,10}" maxlength="10" value="<?= htmlspecialchars((string)($mpesaSettings['business_shortcode'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="School Safaricom Paybill" style="width:100%;padding:.65rem;border:1px solid #d1e8dc;border-radius:6px;font-size:.9rem;">
                </label>
            </div>

            <div style="margin-bottom:1.15rem;">
                <label style="display:block;font-size:.85rem;font-weight:600;color:#1a1a1a;margin-bottom:.4rem;">Consumer Key</label>
                <input type="password" name="consumer_key" maxlength="512" autocomplete="new-password" placeholder="Leave blank to keep the saved Consumer Key" style="width:100%;padding:.65rem;border:1px solid #d1e8dc;border-radius:6px;font-size:.9rem;">
            </div>
            <div style="margin-bottom:1.15rem;">
                <label style="display:block;font-size:.85rem;font-weight:600;color:#1a1a1a;margin-bottom:.4rem;">Consumer Secret</label>
                <input type="password" name="consumer_secret" maxlength="512" autocomplete="new-password" placeholder="Leave blank to keep the saved Consumer Secret" style="width:100%;padding:.65rem;border:1px solid #d1e8dc;border-radius:6px;font-size:.9rem;">
            </div>
            <div style="margin-bottom:1.5rem;">
                <label style="display:block;font-size:.85rem;font-weight:600;color:#1a1a1a;margin-bottom:.4rem;">Lipa Na M-Pesa Passkey</label>
                <input type="password" name="passkey" maxlength="512" autocomplete="new-password" placeholder="Leave blank to keep the saved Passkey" style="width:100%;padding:.65rem;border:1px solid #d1e8dc;border-radius:6px;font-size:.9rem;">
            </div>

            <p style="font-size:.78rem;color:#66746b;line-height:1.55;margin-bottom:1.25rem;">
                Production callbacks require a publicly reachable HTTPS application URL. Sandbox callbacks are accepted without IP restrictions for testing; use sandbox credentials only in that environment.
            </p>
            <button type="submit" style="background:#087A48;color:#fff;border:none;padding:.7rem 1.2rem;border-radius:6px;font-weight:700;cursor:pointer;font-size:.9rem;">Save M-Pesa Settings</button>
        </form>
    </div>
</div>

<!-- SMS Settings Tab -->
<div id="content-sms" style="display:none;">
    <div style="background:#fff;border-radius:10px;border:1px solid #e5e7eb;padding:1.5rem;">
        <h2 style="font-size:1.1rem;font-weight:700;color:#087A48;margin-bottom:.4rem;">SMS Configuration</h2>
        <p style="font-size:.82rem;color:#666;margin-bottom:1.5rem;">Powered by <a href="https://quicksms.advantasms.com/" target="_blank" style="color:#087A48;">AdvantaSMS QuickSMS</a></p>
        <p role="status" style="font-size:.82rem;color:#52665a;margin-bottom:1rem;">
            SMS integration is <?= !empty($_ENV['SMS_API_KEY']) && !empty($_ENV['SMS_PARTNER_ID']) ? 'configured' : 'not configured' ?>. Saved credentials are never displayed; leave a field blank to keep its current value.
        </p>

        <?php if (!empty($_SESSION['sms_settings_saved'])): ?>
        <div style="background:#d1fae5;border:1px solid #6ee7b7;color:#065f46;padding:.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.875rem;">
            ✓ SMS settings saved. <?php unset($_SESSION['sms_settings_saved']); ?>
        </div>
        <?php endif; ?>
        <?php if (!empty($_SESSION['sms_settings_error'])): ?>
        <div role="alert" style="background:#fff1f0;border:1px solid #ffd5d1;color:#a23326;padding:.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.875rem;">
            <?= htmlspecialchars((string)$_SESSION['sms_settings_error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['sms_settings_error']); ?>
        </div>
        <?php endif; ?>
        <?php if (!empty($_SESSION['sms_test_result'])): $testResult = $_SESSION['sms_test_result']; unset($_SESSION['sms_test_result']); ?>
        <div role="status" style="background:<?= !empty($testResult['success']) ? '#eaf7ef' : '#fff1f0' ?>;border:1px solid <?= !empty($testResult['success']) ? '#b9e2c7' : '#ffd5d1' ?>;color:<?= !empty($testResult['success']) ? '#17683d' : '#a23326' ?>;padding:.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.875rem;">
            <?= htmlspecialchars((string)$testResult['message'], ENT_QUOTES, 'UTF-8') ?>
        </div>
        <?php endif; ?>

        <form method="POST" action="/system/settings/sms" style="max-width:600px;">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            <div style="margin-bottom:1.25rem;">
                <label style="display:block;font-size:0.85rem;font-weight:600;color:#1a1a1a;margin-bottom:0.4rem;">API Key</label>
                <input type="password" name="sms_api_key" placeholder="Enter a new API key to replace the saved one" autocomplete="new-password" style="width:100%;padding:0.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:0.9rem;">
            </div>
            <div style="margin-bottom:1.25rem;">
                <label style="display:block;font-size:0.85rem;font-weight:600;color:#1a1a1a;margin-bottom:0.4rem;">Partner ID</label>
                <input type="password" name="sms_partner_id" placeholder="Enter a new Partner ID to replace the saved one" autocomplete="new-password" style="width:100%;padding:0.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:0.9rem;">
            </div>
            <div style="margin-bottom:1.25rem;">
                <label style="display:block;font-size:0.85rem;font-weight:600;color:#1a1a1a;margin-bottom:0.4rem;">Sender ID / Shortcode</label>
                <input type="text" name="sms_sender_id" placeholder="Enter a new Sender ID to replace the saved one" maxlength="11" style="width:100%;padding:0.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:0.9rem;">
                <p style="font-size:.75rem;color:#888;margin-top:3px;">Max 11 characters. Must be registered with AdvantaSMS.</p>
            </div>
            <div style="margin-bottom:1.5rem;">
                <label style="display:block;font-size:0.85rem;font-weight:600;color:#1a1a1a;margin-bottom:0.4rem;">API URL</label>
                <input type="url" name="sms_api_url" placeholder="Leave blank to keep the saved URL" style="width:100%;padding:0.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:0.9rem;">
                <p style="font-size:.75rem;color:#888;margin-top:3px;">Only the official HTTPS AdvantaSMS sendsms endpoint is accepted.</p>
            </div>
            <div style="display:flex;gap:.75rem;align-items:center;">
                <button type="submit" name="sms_action" value="save" style="background:#087A48;color:#fff;border:none;padding:0.7rem 1.5rem;border-radius:6px;font-weight:600;cursor:pointer;font-size:0.9rem;">Save SMS Settings</button>
                <button type="submit" name="sms_action" value="test" style="background:#fff;color:#087A48;border:1px solid #b8d9c5;padding:0.7rem 1rem;border-radius:6px;font-weight:600;cursor:pointer;font-size:0.9rem;">Save &amp; test connection</button>
                <a href="/sms" style="font-size:.85rem;color:#087A48;">→ Go to SMS Composer</a>
            </div>
        </form>
    </div>
</div>

<!-- Email Settings Tab -->
<div id="content-email" style="display:none;">
    <div style="background:#fff;border-radius:10px;border:1px solid #e5e7eb;padding:1.5rem;">
        <h2 style="font-size:1.1rem;font-weight:700;color:#087A48;margin-bottom:.3rem;">Email Configuration</h2>
        <p style="font-size:.82rem;color:#666;margin-bottom:1.25rem;">Platform SMTP — used for password resets and system notifications. Schools inherit this sender; they can customise the <em>From name</em> in School Info.</p>

        <?php
        $mailConfigured = !empty($_ENV['MAIL_HOST']) && !empty($_ENV['MAIL_FROM_ADDRESS']);
        $mailEnabled    = strtolower((string)($_ENV['MAIL_ENABLED'] ?? 'false')) === 'true';
        ?>
        <p role="status" style="font-size:.82rem;color:#52665a;margin-bottom:1rem;">
            Email is <strong><?= $mailEnabled && $mailConfigured ? 'enabled and configured' : ($mailConfigured ? 'configured but disabled' : 'not configured') ?></strong>.
            Passwords are never displayed — leave the password field blank to keep the saved value.
        </p>

        <?php if (!empty($_SESSION['email_settings_saved'])): unset($_SESSION['email_settings_saved']); ?>
        <div style="background:#d1fae5;border:1px solid #6ee7b7;color:#065f46;padding:.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.875rem;">
            ✓ Email settings saved.
        </div>
        <?php endif; ?>
        <?php if (!empty($_SESSION['email_settings_error'])): ?>
        <div role="alert" style="background:#fff1f0;border:1px solid #ffd5d1;color:#a23326;padding:.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.875rem;">
            <?= htmlspecialchars((string)$_SESSION['email_settings_error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['email_settings_error']); ?>
        </div>
        <?php endif; ?>
        <?php if (!empty($_SESSION['email_test_result'])): $emailTestResult = $_SESSION['email_test_result']; unset($_SESSION['email_test_result']); ?>
        <div role="status" style="background:<?= !empty($emailTestResult['success']) ? '#eaf7ef' : '#fff1f0' ?>;border:1px solid <?= !empty($emailTestResult['success']) ? '#b9e2c7' : '#ffd5d1' ?>;color:<?= !empty($emailTestResult['success']) ? '#17683d' : '#a23326' ?>;padding:.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.875rem;">
            <?= htmlspecialchars((string)$emailTestResult['message'], ENT_QUOTES, 'UTF-8') ?>
        </div>
        <?php endif; ?>

        <form method="POST" action="/system/settings/email" style="max-width:600px;">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <div style="margin-bottom:1.25rem;">
                <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;">
                    <input type="checkbox" name="mail_enabled" value="true" <?= $mailEnabled ? 'checked' : '' ?>>
                    <span style="font-size:.85rem;font-weight:600;color:#1a1a1a;">Enable email sending</span>
                </label>
                <p style="font-size:.75rem;color:#888;margin-top:3px;">Uncheck to disable all outgoing email without removing credentials.</p>
            </div>

            <div style="display:grid;grid-template-columns:1fr auto;gap:.75rem;margin-bottom:1.25rem;align-items:end;">
                <label style="display:grid;gap:.4rem;font-size:.85rem;font-weight:600;color:#1a1a1a;">SMTP Host
                    <input type="text" name="mail_host" value="<?= htmlspecialchars((string)($_ENV['MAIL_HOST'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="smtp.gmail.com" style="padding:.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:.9rem;">
                </label>
                <label style="display:grid;gap:.4rem;font-size:.85rem;font-weight:600;color:#1a1a1a;width:100px;">Port
                    <input type="number" name="mail_port" value="<?= htmlspecialchars((string)($_ENV['MAIL_PORT'] ?? '587'), ENT_QUOTES, 'UTF-8') ?>" min="1" max="65535" style="padding:.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:.9rem;">
                </label>
            </div>

            <div style="margin-bottom:1.25rem;">
                <label style="display:block;font-size:.85rem;font-weight:600;color:#1a1a1a;margin-bottom:.4rem;">Encryption</label>
                <select name="mail_encryption" style="width:100%;padding:.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:.9rem;background:#fff;">
                    <option value="tls"  <?= (($_ENV['MAIL_ENCRYPTION'] ?? 'tls') === 'tls')  ? 'selected' : '' ?>>TLS (STARTTLS — port 587, recommended)</option>
                    <option value="ssl"  <?= (($_ENV['MAIL_ENCRYPTION'] ?? '') === 'ssl')  ? 'selected' : '' ?>>SSL (port 465)</option>
                    <option value="none" <?= (($_ENV['MAIL_ENCRYPTION'] ?? '') === 'none') ? 'selected' : '' ?>>None (not recommended)</option>
                </select>
            </div>

            <div style="margin-bottom:1.25rem;">
                <label style="display:block;font-size:.85rem;font-weight:600;color:#1a1a1a;margin-bottom:.4rem;">SMTP Username</label>
                <input type="text" name="mail_username" value="<?= htmlspecialchars((string)($_ENV['MAIL_USERNAME'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="your@gmail.com" autocomplete="username" style="width:100%;padding:.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:.9rem;">
            </div>

            <div style="margin-bottom:1.25rem;">
                <label style="display:block;font-size:.85rem;font-weight:600;color:#1a1a1a;margin-bottom:.4rem;">SMTP Password</label>
                <input type="password" name="mail_password" placeholder="Leave blank to keep the saved password" autocomplete="new-password" style="width:100%;padding:.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:.9rem;">
            </div>

            <div style="margin-bottom:1.25rem;">
                <label style="display:block;font-size:.85rem;font-weight:600;color:#1a1a1a;margin-bottom:.4rem;">From Address <span style="font-weight:400;color:#888;">(platform sender)</span></label>
                <input type="email" name="mail_from_address" value="<?= htmlspecialchars((string)($_ENV['MAIL_FROM_ADDRESS'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="noreply@ebas.co.ke" style="width:100%;padding:.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:.9rem;">
                <p style="font-size:.75rem;color:#888;margin-top:3px;">This is the platform-level sender. Schools can set their own display name in School Info.</p>
            </div>

            <div style="margin-bottom:1.5rem;">
                <label style="display:block;font-size:.85rem;font-weight:600;color:#1a1a1a;margin-bottom:.4rem;">From Name <span style="font-weight:400;color:#888;">(platform default)</span></label>
                <input type="text" name="mail_from_name" value="<?= htmlspecialchars((string)($_ENV['MAIL_FROM_NAME'] ?? 'EBAS SOFTWARES'), ENT_QUOTES, 'UTF-8') ?>" placeholder="EBAS SOFTWARES" maxlength="100" style="width:100%;padding:.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:.9rem;">
            </div>

            <div style="background:#f8fbf9;border:1px solid #e5eee9;border-radius:8px;padding:1rem;margin-bottom:1.5rem;">
                <label style="display:block;font-size:.85rem;font-weight:600;color:#1a1a1a;margin-bottom:.4rem;">Test recipient email</label>
                <input type="email" name="test_recipient" placeholder="your@email.com" style="width:100%;padding:.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:.9rem;margin-bottom:.6rem;">
                <p style="font-size:.75rem;color:#888;">Saves settings first, then sends a test email to this address.</p>
            </div>

            <div style="display:flex;gap:.75rem;align-items:center;flex-wrap:wrap;">
                <button type="submit" name="email_action" value="save" style="background:#087A48;color:#fff;border:none;padding:.7rem 1.5rem;border-radius:6px;font-weight:600;cursor:pointer;font-size:.9rem;">Save Email Settings</button>
                <button type="submit" name="email_action" value="test" style="background:#fff;color:#087A48;border:1px solid #b8d9c5;padding:.7rem 1rem;border-radius:6px;font-weight:600;cursor:pointer;font-size:.9rem;">Save &amp; send test email</button>
            </div>
        </form>

        <div style="margin-top:1.5rem;padding-top:1.25rem;border-top:1px solid #e5eee9;max-width:600px;">
            <h3 style="font-size:.9rem;font-weight:700;color:#087A48;margin-bottom:.5rem;">Per-school From Name</h3>
            <p style="font-size:.82rem;color:#666;line-height:1.6;">Each school can set its own <strong>From name</strong> (e.g. <em>Greenfield Academy</em>) in <a href="/system/settings?tab=school" style="color:#087A48;">School Info</a>. All email still routes through this platform SMTP — only the display name changes. This keeps deliverability centralised while giving schools their own branding.</p>
        </div>
    </div>
</div>

</div>
</div>

<script>
function switchTab(tab) {
    document.getElementById('content-general').style.display = 'none';
    document.getElementById('content-school').style.display = 'none';
    document.getElementById('content-academic').style.display = 'none';
    document.getElementById('content-security').style.display = 'none';
    document.getElementById('content-email').style.display = 'none';
    document.getElementById('content-sms').style.display = 'none';
    document.getElementById('content-mpesa').style.display = 'none';
    document.querySelectorAll('[id^="tab-"]').forEach(btn => {
        btn.style.borderBottomColor = 'transparent';
        btn.style.color = '#888';
    });
    document.getElementById('content-' + tab).style.display = 'block';
    document.getElementById('tab-' + tab).style.borderBottomColor = '#087A48';
    document.getElementById('tab-' + tab).style.color = '#087A48';
}
</script>

<?php if (($_GET['tab'] ?? '') === 'school'): ?>
<script>switchTab('school');</script>
<?php elseif (($_GET['tab'] ?? '') === 'sms'): ?>
<script>switchTab('sms');</script>
<?php elseif (($_GET['tab'] ?? '') === 'email'): ?>
<script>switchTab('email');</script>
<?php elseif (($_GET['tab'] ?? '') === 'mpesa'): ?>
<script>switchTab('mpesa');</script>
<?php elseif (($_GET['tab'] ?? '') === 'academic'): ?>
<script>switchTab('academic');</script>
<?php endif; ?>

<?php
$content = ob_get_clean();
require BASE_PATH . '/views/layout/app.php';
?>
