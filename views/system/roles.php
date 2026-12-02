<?php
$title = 'Roles and permissions';
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$permissionGroups = [];
foreach ($permissions as $permission) {
    $category = trim((string)($permission['category'] ?? '')) ?: 'Other';
    $permissionGroups[$category][] = $permission;
}
?>
<style>
.roles-page{width:100%;max-width:1280px;margin:0 auto;padding:10px clamp(14px,2.4vw,30px) 38px;color:#172a22}
.roles-page *{box-sizing:border-box}
.roles-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:18px}
.roles-heading h1{margin:0 0 5px;color:#172a22;font-size:clamp(1.4rem,2.4vw,1.8rem);font-weight:800;letter-spacing:-.035em}
.roles-heading p{margin:0;color:#718078;font-size:.9rem;line-height:1.5}
.roles-header-actions{display:flex;align-items:center;gap:9px;flex:none}
.roles-link,.roles-btn{display:inline-flex;min-height:40px;align-items:center;justify-content:center;gap:7px;padding:9px 14px;border:1px solid #d5e2d9;border-radius:9px;background:#fff;color:#365344;text-decoration:none;font:inherit;font-size:.82rem;font-weight:750;cursor:pointer}
.roles-link:hover{background:#f5faf7;border-color:#aecbb8}
.roles-btn{border-color:#087a48;background:#087a48;color:#fff}
.roles-btn:hover{background:#06643b}
.roles-btn:focus-visible,.roles-link:focus-visible,.roles-role-summary:focus-visible{outline:3px solid #a9d8bb;outline-offset:2px}
.roles-alert{margin:0 0 16px;padding:12px 15px;border:1px solid #dfe9e3;border-radius:9px;background:#f2f7f4;color:#43564a;font-size:.88rem}
.roles-alert--success{background:#e8f6ee;color:#17633b;border:1px solid #cbe9d7}
.roles-alert--error{background:#fff1ed;color:#9a3e18;border:1px solid #f4d2c5}
.roles-card{background:#fff;border:1px solid #e1e9e4;border-radius:13px;margin-bottom:13px;box-shadow:0 3px 12px rgba(24,55,39,.045);overflow:hidden}
.roles-card-head{padding:16px 19px;border-bottom:1px solid #edf1ee}
.roles-card-head h2{margin:0;color:#173b2b;font-size:1rem;font-weight:800}
.roles-card-head p{margin:4px 0 0;color:#718078;font-size:.8rem}
.roles-card-body{padding:17px 19px}
.roles-create-form{display:grid;grid-template-columns:minmax(180px,.9fr) minmax(240px,1.5fr) auto;align-items:end;gap:12px}
.roles-field{min-width:0}
.roles-field label{display:block;margin-bottom:6px;color:#46564d;font-size:.78rem;font-weight:750}
.roles-field input{width:100%;min-height:41px;border:1px solid #d6e1da;border-radius:8px;padding:8px 11px;color:#20362a;background:#fff;font:inherit;font-size:.85rem}
.roles-field input:focus{outline:2px solid #b7ddc7;border-color:#087a48}
.roles-list{display:grid;gap:11px}
.roles-role{min-width:0;background:#fff;border:1px solid #e1e9e4;border-radius:12px;box-shadow:0 2px 8px rgba(24,55,39,.035);overflow:hidden}
.roles-role[open]{border-color:#c5ddcd;box-shadow:0 5px 16px rgba(24,55,39,.06)}
.roles-role-summary{display:flex;align-items:center;gap:12px;min-height:64px;padding:12px 16px;cursor:pointer;list-style:none}
.roles-role-summary::-webkit-details-marker{display:none}
.roles-role-summary:after{content:"";width:9px;height:9px;flex:none;margin-left:4px;border-right:2px solid #789083;border-bottom:2px solid #789083;transform:rotate(45deg) translateY(-2px);transition:transform .15s}
.roles-role[open]>.roles-role-summary:after{transform:rotate(225deg) translate(-2px,-1px)}
.roles-role-title{flex:1;min-width:0}
.roles-role-title strong{display:block;overflow-wrap:anywhere;color:#173b2b;font-size:.96rem;font-weight:800}
.roles-role-description{display:block;margin-top:3px;color:#718078;font-size:.76rem;line-height:1.4}
.roles-count{flex:none;padding:5px 9px;border-radius:99px;background:#eef7f1;color:#17683f;font-size:.71rem;font-weight:800;white-space:nowrap}
.roles-protected{display:block;margin-top:4px;color:#718078;font-size:.72rem;font-weight:600}
.roles-role-body{padding:0 16px 16px;border-top:1px solid #edf1ee}
.roles-groups{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,280px),1fr));gap:11px;margin-top:15px}
.roles-group{min-width:0;margin:0;border:1px solid #e1e9e4;border-radius:9px;padding:10px}
.roles-group legend{padding:0 6px;color:#087a48;font-size:.79rem;font-weight:800}
.roles-permission{display:flex;align-items:flex-start;gap:9px;padding:7px 5px;border-radius:6px;cursor:pointer}
.roles-permission:hover{background:#f5faf7}
.roles-permission input{width:15px;height:15px;flex:0 0 auto;margin:3px 0 0;accent-color:#087a48}
.roles-permission-name{display:block;color:#34473c;font-size:.8rem;font-weight:650;line-height:1.3}
.roles-permission-key{display:block;margin-top:3px;color:#85928a;font: .7rem ui-monospace,SFMono-Regular,Consolas,monospace;overflow-wrap:anywhere}
.roles-save-row{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:14px}
.roles-save-hint{margin:0;color:#718078;font-size:.75rem;line-height:1.45}
@media(max-width:680px){
  .roles-page{padding:2px 13px 28px}
  .roles-heading{flex-direction:column;align-items:stretch;gap:12px}
  .roles-header-actions{justify-content:flex-start}
  .roles-card-head,.roles-card-body{padding:14px}
  .roles-create-form{grid-template-columns:1fr}
  .roles-create-form .roles-btn{width:100%}
  .roles-role-summary{gap:9px;padding:12px}
  .roles-count{padding:5px 7px;font-size:.66rem}
  .roles-role-body{padding:0 12px 13px}
  .roles-groups{grid-template-columns:1fr}
  .roles-save-row{align-items:stretch;flex-direction:column}
  .roles-save-row .roles-btn{width:100%}
}
</style>
<div class="page-wrap">
  <main class="page-content roles-page">
    <header class="roles-heading">
      <div>
        <h1>Roles and permissions</h1>
        <p>Control which parts of the school system each role can access.</p>
      </div>
      <nav class="roles-header-actions" aria-label="System management">
        <a class="roles-link" href="<?= $escape(app_path('/system/users')) ?>">Manage users</a>
      </nav>
    </header>
    <?php if (!empty($_SESSION['user_message'])): $message = $_SESSION['user_message']; unset($_SESSION['user_message']); ?>
      <div class="roles-alert roles-alert--<?= ($message['type'] ?? '') === 'error' ? 'error' : 'success' ?>" role="<?= ($message['type'] ?? '') === 'error' ? 'alert' : 'status' ?>"><?= $escape($message['text'] ?? '') ?></div>
    <?php endif; ?>
    <?php if (!empty($canManageRoles)): ?>
      <section class="roles-card" aria-labelledby="create-role-heading">
        <div class="roles-card-head">
          <h2 id="create-role-heading">Create a role</h2>
          <p>New roles start with no permissions. Assign access below after creating one.</p>
        </div>
        <div class="roles-card-body">
          <form method="post" action="<?= $escape(app_path('/system/roles')) ?>" class="roles-create-form">
            <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>">
            <div class="roles-field"><label for="role-name">Role name</label><input id="role-name" name="name" maxlength="50" required placeholder="e.g. Deputy Headteacher"></div>
            <div class="roles-field"><label for="role-description">Description <span aria-hidden="true">(optional)</span></label><input id="role-description" name="description" maxlength="255" placeholder="What this role is responsible for"></div>
            <button class="roles-btn" type="submit">Create role</button>
          </form>
        </div>
      </section>
    <?php else: ?>
      <p class="roles-alert" role="status">You have view-only access to roles and permissions.</p>
    <?php endif; ?>
    <div class="roles-list" aria-label="Available roles">
      <?php foreach ($roles as $role):
        $roleId = (int)$role['id'];
        $protected = in_array(strtolower((string)$role['name']), ['superadmin', 'super admin'], true);
        $assignedCount = count($assigned[$roleId] ?? []);
      ?>
        <details class="roles-role" id="role-<?= $roleId ?>">
          <summary class="roles-role-summary">
            <span class="roles-role-title">
              <strong><?= $escape($role['name']) ?></strong>
              <?php if (!empty($role['description'])): ?><span class="roles-role-description"><?= $escape($role['description']) ?></span><?php endif; ?>
              <?php if ($protected): ?><span class="roles-protected">Protected system role · permissions cannot be changed</span><?php endif; ?>
            </span>
            <span class="roles-count"><?= $protected ? 'Protected' : $assignedCount . ' / ' . count($permissions) . ' permissions' ?></span>
          </summary>
          <?php if (!$protected): ?>
            <div class="roles-role-body">
              <?php if (!empty($canManageRoles)): ?>
                <form method="post" action="<?= $escape(app_path('/system/roles/' . $roleId . '/permissions')) ?>">
                  <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>">
              <?php endif; ?>
              <div class="roles-groups">
                <?php foreach ($permissionGroups as $category => $items): ?>
                  <fieldset class="roles-group"><legend><?= $escape($category) ?></legend>
                    <?php foreach ($items as $permission):
                      $checked = in_array((int)$permission['id'], $assigned[$roleId] ?? [], true);
                    ?>
                      <label class="roles-permission">
                        <input type="checkbox" name="permission_ids[]" value="<?= (int)$permission['id'] ?>" <?= $checked ? 'checked' : '' ?> <?= empty($canManageRoles) ? 'disabled' : '' ?>>
                        <span><span class="roles-permission-name"><?= $escape($permission['name']) ?></span><span class="roles-permission-key"><?= $escape($permission['permission_key']) ?></span></span>
                      </label>
                    <?php endforeach; ?>
                  </fieldset>
                <?php endforeach; ?>
              </div>
              <?php if (!empty($canManageRoles)): ?>
                <div class="roles-save-row">
                  <p class="roles-save-hint">Role management access itself is reserved for Superadmin.</p>
                  <button class="roles-btn" type="submit">Save permissions</button>
                </div>
                </form>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </details>
      <?php endforeach; ?>
      <?php if (empty($roles)): ?>
        <p class="roles-alert" role="status">No roles are available.</p>
      <?php endif; ?>
    </div>
  </main>
</div>
<?php
$content = ob_get_clean();
require BASE_PATH . '/views/layout/app.php';
