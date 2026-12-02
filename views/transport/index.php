<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$title = 'Transport Management - EBAS SOFTWARES';
$e = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$tab = in_array($activeTab, ['overview','vehicles','routes','staff','allocations','trips','costs','fees','messages','school-trips','reports'], true) ? $activeTab : 'overview';
$tabs = [
    'overview' => 'Overview',
    'vehicles' => 'Vehicles',
    'routes' => 'Routes & stops',
    'staff' => 'Drivers & conductors',
    'allocations' => 'Student allocations',
    'trips' => 'Trips & attendance',
    'costs' => 'Fuel & maintenance',
    'fees' => 'Transport fees',
    'messages' => 'Message parents',
    'school-trips' => 'School trips',
    'reports' => 'Reports',
];
$token = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');
$activeVehicles = array_values(array_filter($vehicles, static fn(array $v): bool => $v['status'] === 'Active'));
$activeDrivers = array_values(array_filter($staff, static fn(array $p): bool => $p['staff_type'] === 'Driver' && $p['status'] === 'Active'));
$activeConductors = array_values(array_filter($staff, static fn(array $p): bool => $p['staff_type'] === 'Conductor' && $p['status'] === 'Active'));
$money = static fn(mixed $amount): string => 'KES ' . number_format((float)$amount, 2);
?>
<style>
.transport{--ink:#172a22;--muted:#718078;--line:#e4ece7;--green:#087a48;--pale:#eaf5ee;width:100%;max-width:1540px;min-width:0;margin:0 auto;color:var(--ink)}
.transport *{box-sizing:border-box}.transport a{color:inherit;text-decoration:none}
.tr-head{display:flex;justify-content:space-between;align-items:flex-start;gap:14px;margin-bottom:18px}.tr-eyebrow{font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:var(--green);font-weight:800}.tr-head h1{font-size:clamp(23px,3vw,30px);letter-spacing:-.04em;margin:4px 0}.tr-head p{margin:0;color:var(--muted);font-size:13px;line-height:1.5}.tr-actions{display:flex;gap:8px;flex-wrap:wrap}
.tr-btn{display:inline-flex;align-items:center;justify-content:center;padding:9px 13px;border:1px solid var(--line);border-radius:9px;background:#fff;color:var(--ink);font-weight:750;font-size:12px;cursor:pointer}.tr-btn.primary{background:var(--green);border-color:var(--green);color:white}.tr-btn.danger{color:#a63b34}.tr-btn:hover{filter:brightness(.97)}
.tr-flash{padding:12px 14px;border:1px solid #b9ddc7;border-radius:10px;background:#eff9f2;color:#17633f;margin:0 0 14px;font-size:13px}.tr-flash.error{border-color:#f0c7c2;background:#fff4f2;color:#a33b32}
.tr-tabs{display:flex;flex-wrap:wrap;gap:6px;border-bottom:1px solid var(--line);margin:0 0 16px;padding:0 0 10px}.tr-tabs a{flex:0 1 auto;max-width:100%;padding:9px 11px;border:1px solid transparent;border-radius:8px;color:#65736b;font-size:12px;font-weight:750;text-align:center}.tr-tabs a.active{border-color:#d6e8dc;background:var(--pale);color:var(--green)}
.tr-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:11px;margin-bottom:13px}.tr-kpi,.tr-panel{min-width:0;background:white;border:1px solid var(--line);border-radius:13px}.tr-kpi{padding:15px 16px}.tr-kpi span{display:block;color:var(--muted);font-size:11px;font-weight:700}.tr-kpi strong{display:block;font-size:clamp(17px,2vw,23px);margin-top:8px;letter-spacing:-.035em;overflow-wrap:anywhere}.tr-kpi small{display:block;color:var(--muted);font-size:10px;margin-top:4px;line-height:1.45}
.tr-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:13px}.tr-grid>*{min-width:0}.tr-panel{overflow:hidden;margin-bottom:13px}.tr-panel-head{min-width:0;padding:14px 16px;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;gap:12px}.tr-panel-head>div{min-width:0}.tr-panel-head h2{font-size:14px;margin:0}.tr-panel-head p{font-size:11px;color:var(--muted);margin:4px 0 0;line-height:1.45}.tr-panel-body{min-width:0;padding:15px}.tr-table-wrap{width:100%;min-width:0}.tr-table{width:100%;min-width:0;table-layout:fixed;border-collapse:collapse}.tr-table th{font-size:10px;text-transform:uppercase;letter-spacing:.05em;text-align:left;background:#f8fbf9;color:#65736b;padding:10px;overflow-wrap:anywhere}.tr-table td{border-top:1px solid #edf1ee;padding:10px;font-size:12px;vertical-align:top;overflow-wrap:anywhere}.tr-table td small{display:block;color:var(--muted);margin-top:3px;line-height:1.4}.tr-table td form,.tr-table td input,.tr-table td select,.tr-table td button,.tr-table td .tr-btn{max-width:100%}.tr-empty{text-align:center!important;color:var(--muted);padding:22px!important}.tr-pill{display:inline-flex;border-radius:99px;background:var(--pale);color:#17683f;padding:4px 8px;font-size:10px;font-weight:800}.tr-pill.warn{background:#fff5e3;color:#936111}.tr-pill.off{background:#f1f3f2;color:#65736b}
.tr-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.tr-field{display:flex;flex-direction:column;gap:5px;min-width:0}.tr-field.wide{grid-column:1/-1}.tr-field label{font-size:10px;color:#637168;font-weight:800}.tr-field input,.tr-field select,.tr-field textarea{width:100%;min-height:37px;border:1px solid #dfe8e2;border-radius:8px;padding:8px 9px;background:#fff;color:var(--ink);font:inherit;font-size:12px}.tr-field textarea{min-height:72px;resize:vertical}.tr-form-actions{grid-column:1/-1;display:flex;justify-content:flex-end;gap:8px;margin-top:2px}.tr-hint{font-size:10px;color:var(--muted);line-height:1.45}.tr-route-stop{border:1px solid var(--line);border-radius:10px;padding:11px;margin:8px 0}.tr-route-stop h3{margin:0 0 8px;font-size:11px;color:var(--green)}.tr-route-stop-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.tr-route-stop-grid input{width:100%;min-height:34px;border:1px solid #dfe8e2;border-radius:7px;padding:7px;font:inherit;font-size:11px}.tr-stop-label{display:block;font-size:9px;color:var(--muted);font-weight:750;margin:0 0 3px}
.tr-inline{display:flex;align-items:center;gap:6px;flex-wrap:wrap}.tr-inline select,.tr-inline input{min-height:32px;border:1px solid #dfe8e2;border-radius:7px;padding:6px;font:inherit;font-size:10px;max-width:150px}.tr-stop-schedule{display:grid;grid-template-columns:repeat(4,minmax(130px,1fr));gap:8px}.tr-empty-note{font-size:12px;color:var(--muted);padding:10px 0}
.tr-gps{border:1px solid #e4ece7;background:#f7faf8;border-radius:9px;padding:11px;color:#64736a;font-size:11px}
@media(max-width:980px){.tr-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.tr-grid{grid-template-columns:1fr}}
@media(max-width:760px){.tr-tabs{border-bottom:0;padding-bottom:0}.tr-tabs a{flex:1 1 145px;border-color:var(--line);background:#fff}.tr-tabs a.active{border-color:#cfe3d5}.tr-route-stop-grid,.tr-stop-schedule{grid-template-columns:repeat(2,minmax(0,1fr))}.tr-table-wrap{overflow:visible}.tr-table,.tr-table tbody,.tr-table tbody tr,.tr-table tbody td{display:block;width:100%}.tr-table{border-collapse:separate;border-spacing:0}.tr-table thead{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}.tr-table tbody{display:grid;gap:8px;padding:8px}.tr-table tbody tr{overflow:hidden;border:1px solid var(--line);border-radius:10px;background:#fff}.tr-table tbody td{display:grid;grid-template-columns:minmax(88px,31%) minmax(0,1fr);gap:9px;align-items:start;border:0;padding:8px 10px;font-size:12px}.tr-table tbody td:before{content:attr(data-label);color:#65736b;font-size:9px;font-weight:800;letter-spacing:.04em;text-transform:uppercase;line-height:1.45}.tr-table tbody td.tr-empty{display:block;padding:18px!important;text-align:center!important}.tr-table tbody td.tr-empty:before{display:none}.tr-table td .tr-inline{display:grid;width:100%;grid-template-columns:minmax(0,1fr);align-items:stretch}.tr-table td .tr-inline input:not([type=hidden]),.tr-table td .tr-inline select,.tr-table td .tr-inline button{width:100%;max-width:100%}.tr-table td .tr-inline input[type=hidden]{display:none}}
@media(max-width:650px){.tr-head{display:block}.tr-actions{margin-top:12px}.tr-kpis{gap:7px}.tr-kpi{padding:12px}.tr-kpi strong{font-size:19px}.tr-form{grid-template-columns:1fr}.tr-field.wide,.tr-form-actions{grid-column:auto}.tr-route-stop-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.tr-stop-schedule{grid-template-columns:repeat(2,minmax(0,1fr))}.tr-panel-head{align-items:flex-start}.tr-panel-head>.tr-btn{flex:0 0 auto}}
</style>
<div class="page-wrap"><div class="page-content"><main class="transport">
    <header class="tr-head">
        <div><div class="tr-eyebrow">School operations</div><h1>Transport management</h1><p>Fleet, routes, student allocations, trips, and transport finances in one place.</p></div>
        <div class="tr-actions">
            <?php if ($canExport): ?><a class="tr-btn" href="/transport/reports.pdf">Print / PDF</a><a class="tr-btn" href="/transport/reports.xlsx">Export Excel</a><?php endif; ?>
            <a class="tr-btn primary" href="/transport/driver">Driver portal</a>
        </div>
    </header>
    <?php if ($flash): ?><div class="tr-flash<?= $flash['type'] === 'error' ? ' error' : '' ?>" role="status"><?= $e($flash['message']) ?></div><?php endif; ?>
    <nav class="tr-tabs" aria-label="Transport sections">
        <?php foreach ($tabs as $key => $label): ?><a class="<?= $tab === $key ? 'active' : '' ?>" href="/transport?tab=<?= $e($key) ?>"><?= $e($label) ?></a><?php endforeach; ?>
    </nav>

    <?php if ($tab === 'overview'): ?>
        <section class="tr-kpis" aria-label="Transport summary">
            <article class="tr-kpi"><span>Total vehicles</span><strong><?= number_format($dashboard['summary']['vehicles']) ?></strong><small><?= number_format($dashboard['summary']['active_vehicles']) ?> active · <?= number_format($dashboard['summary']['maintenance_vehicles']) ?> in maintenance</small></article>
            <article class="tr-kpi"><span>Students using transport</span><strong><?= number_format($dashboard['summary']['students']) ?></strong><small>Active student allocations</small></article>
            <article class="tr-kpi"><span>Routes and drivers</span><strong><?= number_format($dashboard['summary']['routes']) ?> / <?= number_format($dashboard['summary']['drivers']) ?></strong><small>Active routes / drivers</small></article>
            <article class="tr-kpi"><span>Transport fees outstanding</span><strong><?= $money($dashboard['summary']['fees_outstanding']) ?></strong><small><?= $money($dashboard['summary']['fees_collected']) ?> collected through Finance</small></article>
        </section>
        <div class="tr-grid">
            <section class="tr-panel"><header class="tr-panel-head"><div><h2>Recent trips</h2><p>Latest scheduled and completed routes</p></div><a class="tr-btn" href="/transport?tab=trips">View trips</a></header><div class="tr-table-wrap"><table class="tr-table"><thead><tr><th>Date / shift</th><th>Vehicle / route</th><th>Driver</th><th>Status</th></tr></thead><tbody>
                <?php if (!$dashboard['recentTrips']): ?><tr><td class="tr-empty" colspan="4">No trips have been scheduled.</td></tr><?php else: foreach ($dashboard['recentTrips'] as $trip): ?><tr><td><?= $e($trip['trip_date']) ?><small><?= $e($trip['shift']) ?></small></td><td><?= $e($trip['registration_number']) ?><small><?= $e($trip['route_name']) ?></small></td><td><?= $e($trip['driver_name']) ?></td><td><span class="tr-pill<?= $trip['status'] === 'Cancelled' ? ' off' : '' ?>"><?= $e($trip['status']) ?></span></td></tr><?php endforeach; endif; ?>
            </tbody></table></div></section>
            <section class="tr-panel"><header class="tr-panel-head"><div><h2>Upcoming document expiries</h2><p>Items expiring within 60 days</p></div></header><div class="tr-table-wrap"><table class="tr-table"><thead><tr><th>Document</th><th>Vehicle / person</th><th>Expiry</th></tr></thead><tbody>
                <?php if (!$dashboard['expiries']): ?><tr><td class="tr-empty" colspan="3">No upcoming expiries recorded.</td></tr><?php else: foreach ($dashboard['expiries'] as $expiry): ?><tr><td><?= $e($expiry['item_type']) ?></td><td><?= $e($expiry['label']) ?></td><td><span class="tr-pill warn"><?= $e($expiry['expiry_date']) ?></span></td></tr><?php endforeach; endif; ?>
            </tbody></table></div></section>
        </div>
        <div class="tr-grid">
            <section class="tr-panel"><header class="tr-panel-head"><div><h2>Recent transport activity</h2><p>Important changes are recorded in the system audit log.</p></div></header><div class="tr-table-wrap"><table class="tr-table"><thead><tr><th>Action</th><th>Details</th><th>By / date</th></tr></thead><tbody>
                <?php if (!$dashboard['activities']): ?><tr><td class="tr-empty" colspan="3">No transport activity has been recorded.</td></tr><?php else: foreach ($dashboard['activities'] as $activity): ?><tr><td><?= $e($activity['action']) ?></td><td><?= $e($activity['description']) ?></td><td><?= $e(trim(($activity['first_name'] ?? '') . ' ' . ($activity['last_name'] ?? '')) ?: 'System') ?><small><?= $e($activity['created_at']) ?></small></td></tr><?php endforeach; endif; ?>
            </tbody></table></div></section>
            <section class="tr-panel"><header class="tr-panel-head"><div><h2>GPS status</h2><p>Location data is shown only when a provider is configured.</p></div></header><div class="tr-panel-body"><div class="tr-gps">No GPS provider is configured. Live vehicle locations are not displayed.</div></div></section>
        </div>
        <section class="tr-panel"><header class="tr-panel-head"><div><h2>SMS-ready parent notifications</h2><p>Queued messages are not sent until an SMS provider is configured.</p></div></header><div class="tr-table-wrap"><table class="tr-table"><thead><tr><th>Student</th><th>Event</th><th>Message</th><th>Queue status</th></tr></thead><tbody><?php if (!$notifications): ?><tr><td class="tr-empty" colspan="4">No parent notifications have been queued.</td></tr><?php else: foreach ($notifications as $notification): ?><tr><td><?= $e($notification['first_name'] . ' ' . $notification['last_name']) ?><small><?= $e($notification['admission_number']) ?></small></td><td><?= $e($notification['event_type']) ?></td><td><?= $e($notification['message']) ?><small><?= $e($notification['created_at']) ?></small></td><td><span class="tr-pill warn"><?= $e($notification['status']) ?></span></td></tr><?php endforeach; endif; ?></tbody></table></div></section>

    <?php elseif ($tab === 'vehicles'): ?>
        <?php if ($canManage): $vehicleForm = $editVehicle ?? []; ?>
        <section class="tr-panel"><header class="tr-panel-head"><div><h2><?= $editVehicle ? 'Edit vehicle' : 'Register a vehicle' ?></h2><p>Manage buses, vans, and minibuses, including compliance dates and assigned staff.</p></div></header><div class="tr-panel-body">
            <form method="POST" action="/transport/vehicles" class="tr-form">
                <input type="hidden" name="csrf_token" value="<?= $token ?>"><input type="hidden" name="vehicle_id" value="<?= (int)($vehicleForm['id'] ?? 0) ?>">
                <div class="tr-field"><label>Registration number</label><input name="registration_number" maxlength="30" required value="<?= $e($vehicleForm['registration_number'] ?? '') ?>"></div>
                <div class="tr-field"><label>Vehicle type</label><select name="vehicle_type" required><?php foreach (['Bus','Van','Minibus'] as $type): ?><option <?= ($vehicleForm['vehicle_type'] ?? '') === $type ? 'selected' : '' ?>><?= $type ?></option><?php endforeach; ?></select></div>
                <div class="tr-field"><label>Make and model</label><input name="make_model" maxlength="120" required value="<?= $e($vehicleForm['make_model'] ?? '') ?>"></div>
                <div class="tr-field"><label>Seating capacity</label><input type="number" name="seating_capacity" min="1" max="500" required value="<?= $e($vehicleForm['seating_capacity'] ?? '') ?>"></div>
                <div class="tr-field"><label>Year of manufacture</label><input type="number" name="manufacture_year" min="1950" max="<?= (int)date('Y') + 1 ?>" value="<?= $e($vehicleForm['manufacture_year'] ?? '') ?>"></div>
                <div class="tr-field"><label>Fuel type</label><select name="fuel_type"><?php foreach (['Diesel','Petrol','Electric','Hybrid','Other'] as $fuelType): ?><option <?= ($vehicleForm['fuel_type'] ?? 'Diesel') === $fuelType ? 'selected' : '' ?>><?= $fuelType ?></option><?php endforeach; ?></select></div>
                <div class="tr-field"><label>Insurance provider</label><input name="insurance_provider" maxlength="150" value="<?= $e($vehicleForm['insurance_provider'] ?? '') ?>"></div>
                <div class="tr-field"><label>Policy number</label><input name="insurance_policy_number" maxlength="100" value="<?= $e($vehicleForm['insurance_policy_number'] ?? '') ?>"></div>
                <div class="tr-field"><label>Insurance expiry</label><input type="date" name="insurance_expiry" value="<?= $e($vehicleForm['insurance_expiry'] ?? '') ?>"></div>
                <div class="tr-field"><label>Inspection details</label><input name="inspection_details" maxlength="255" value="<?= $e($vehicleForm['inspection_details'] ?? '') ?>"></div>
                <div class="tr-field"><label>Inspection expiry</label><input type="date" name="inspection_expiry" value="<?= $e($vehicleForm['inspection_expiry'] ?? '') ?>"></div>
                <div class="tr-field"><label>Status</label><select name="status"><?php foreach (['Active','Maintenance','Inactive','Retired'] as $state): ?><option <?= ($vehicleForm['status'] ?? 'Active') === $state ? 'selected' : '' ?>><?= $state ?></option><?php endforeach; ?></select></div>
                <div class="tr-field"><label>Assigned driver</label><select name="assigned_driver_id"><option value="">Unassigned</option><?php foreach ($activeDrivers as $person): ?><option value="<?= (int)$person['id'] ?>" <?= (int)($vehicleForm['assigned_driver_id'] ?? 0) === (int)$person['id'] ? 'selected' : '' ?>><?= $e($person['first_name'] . ' ' . $person['last_name']) ?></option><?php endforeach; ?></select></div>
                <div class="tr-field"><label>Assigned conductor</label><select name="assigned_conductor_id"><option value="">Unassigned</option><?php foreach ($activeConductors as $person): ?><option value="<?= (int)$person['id'] ?>" <?= (int)($vehicleForm['assigned_conductor_id'] ?? 0) === (int)$person['id'] ? 'selected' : '' ?>><?= $e($person['first_name'] . ' ' . $person['last_name']) ?></option><?php endforeach; ?></select></div>
                <div class="tr-form-actions"><a class="tr-btn" href="/transport?tab=vehicles">Clear</a><button class="tr-btn primary" type="submit"><?= $editVehicle ? 'Save changes' : 'Register vehicle' ?></button></div>
            </form>
        </div></section><?php endif; ?>
        <section class="tr-panel"><header class="tr-panel-head"><div><h2>Vehicle register</h2><p>Capacity includes currently active student allocations.</p></div></header><div class="tr-table-wrap"><table class="tr-table"><thead><tr><th>Vehicle</th><th>Capacity / allocated</th><th>Compliance</th><th>Driver</th><th>Status</th><?php if ($canManage): ?><th>Action</th><?php endif; ?></tr></thead><tbody>
            <?php if (!$vehicles): ?><tr><td class="tr-empty" colspan="<?= $canManage ? 6 : 5 ?>">No vehicles registered.</td></tr><?php else: foreach ($vehicles as $vehicle): ?><tr><td><strong><?= $e($vehicle['registration_number']) ?></strong><small><?= $e($vehicle['vehicle_type'] . ' · ' . $vehicle['make_model']) ?> · <?= $e($vehicle['fuel_type']) ?></small></td><td><?= (int)$vehicle['allocated_students'] ?> / <?= (int)$vehicle['seating_capacity'] ?></td><td>Insurance: <?= $e($vehicle['insurance_expiry'] ?? 'Not recorded') ?><small>Inspection: <?= $e($vehicle['inspection_expiry'] ?? 'Not recorded') ?></small></td><td><?= $e($vehicle['driver_name'] ?? 'Unassigned') ?><small>Conductor: <?= $e($vehicle['conductor_name'] ?? 'Unassigned') ?></small></td><td><span class="tr-pill<?= $vehicle['status'] === 'Active' ? '' : ' off' ?>"><?= $e($vehicle['status']) ?></span></td><?php if ($canManage): ?><td><a class="tr-btn" href="/transport?tab=vehicles&amp;edit_vehicle=<?= (int)$vehicle['id'] ?>">Edit</a></td><?php endif; ?></tr><?php endforeach; endif; ?>
        </tbody></table></div></section>
        <section class="tr-panel"><header class="tr-panel-head"><div><h2>Vehicle documents and images</h2><p>Files are stored outside the public web root and require an authenticated transport account to open.</p></div></header><div class="tr-panel-body">
            <?php if ($canManage): ?>
            <?php foreach ($vehicles as $vehicle): ?><form method="POST" action="/transport/vehicles/documents" enctype="multipart/form-data" class="tr-inline" style="padding:8px 0;border-bottom:1px solid #edf1ee">
                <input type="hidden" name="csrf_token" value="<?= $token ?>"><input type="hidden" name="vehicle_id" value="<?= (int)$vehicle['id'] ?>"><strong><?= $e($vehicle['registration_number']) ?></strong>
                <select name="document_type"><option>Insurance</option><option>Inspection</option><option>Registration</option><option>Vehicle image</option><option>Other</option></select>
                <input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp" required><button class="tr-btn primary" type="submit">Upload</button>
            </form><?php endforeach; ?>
            <?php if (!$vehicles): ?><p class="tr-empty-note">Register a vehicle before uploading documents.</p><?php endif; ?>
            <?php endif; ?>
            <div class="tr-table-wrap"><table class="tr-table"><thead><tr><th>Vehicle</th><th>Type</th><th>Document</th><th>Uploaded</th></tr></thead><tbody>
                <?php if (!$vehicleDocuments): ?><tr><td class="tr-empty" colspan="4">No vehicle documents uploaded.</td></tr><?php else: foreach ($vehicleDocuments as $document): ?><tr><td><?= $e($document['registration_number']) ?></td><td><?= $e($document['document_type']) ?></td><td><a href="/transport/vehicles/documents/<?= (int)$document['id'] ?>"><?= $e($document['file_name']) ?></a></td><td><?= $e(trim(($document['first_name'] ?? '') . ' ' . ($document['last_name'] ?? '')) ?: 'System') ?><small><?= $e($document['created_at']) ?></small></td></tr><?php endforeach; endif; ?>
            </tbody></table></div>
        </div></section>

    <?php elseif ($tab === 'routes'): ?>
        <?php if ($canManage): ?>
        <section class="tr-panel"><header class="tr-panel-head"><div><h2>Create a route</h2><p>Set ordered stops and separate morning and afternoon times.</p></div></header><div class="tr-panel-body">
            <form method="POST" action="/transport/routes" class="tr-form route-form">
                <input type="hidden" name="csrf_token" value="<?= $token ?>">
                <div class="tr-field"><label>Route name</label><input name="name" maxlength="120" required></div>
                <div class="tr-field"><label>Status</label><select name="status"><option>Active</option><option>Inactive</option></select></div>
                <div class="tr-field wide"><label>Description</label><input name="description" maxlength="500"></div>
                <div class="tr-field wide"><label>Ordered stops</label><div class="route-stop-list"></div><button type="button" class="tr-btn add-stop">Add stop</button><span class="tr-hint">Add stops in travel order; GPS coordinates are optional.</span></div>
                <div class="tr-form-actions"><button class="tr-btn primary" type="submit">Create route</button></div>
            </form>
        </div></section>
        <template id="route-stop-template"><div class="tr-route-stop"><input type="hidden" name="stop_id[]" value=""><h3>Stop <span class="stop-number"></span></h3><div class="tr-route-stop-grid">
            <label><span class="tr-stop-label">Stop name</span><input name="stop_name[]" maxlength="120" required></label>
            <label><span class="tr-stop-label">Address / location</span><input name="stop_address[]" maxlength="255"></label>
            <label><span class="tr-stop-label">Transport charge (KES)</span><input type="number" min="0" step="0.01" name="transport_charge[]" value="0"></label>
            <label><span class="tr-stop-label">Morning pickup</span><input type="time" name="morning_pickup_time[]"></label>
            <label><span class="tr-stop-label">Morning drop-off</span><input type="time" name="morning_dropoff_time[]"></label>
            <label><span class="tr-stop-label">Afternoon pickup</span><input type="time" name="afternoon_pickup_time[]"></label>
            <label><span class="tr-stop-label">Afternoon drop-off</span><input type="time" name="afternoon_dropoff_time[]"></label>
            <label><span class="tr-stop-label">Latitude</span><input type="number" step="0.0000001" min="-90" max="90" name="latitude[]"></label>
            <label><span class="tr-stop-label">Longitude</span><input type="number" step="0.0000001" min="-180" max="180" name="longitude[]"></label>
            </div><button type="button" class="tr-btn danger remove-stop" style="margin-top:8px">Remove stop</button></div></template>
        <?php endif; ?>
        <section class="tr-panel"><header class="tr-panel-head"><div><h2>Routes and ordered stops</h2><p>Schedules show local school pickup and drop-off times.</p></div></header><div class="tr-panel-body">
            <?php if (!$routes): ?><p class="tr-empty-note">No routes have been created.</p><?php else: foreach ($routes as $route): ?>
                <details class="tr-route-stop" <?= $canManage ? '' : 'open' ?>><summary><strong><?= $e($route['name']) ?></strong> <span class="tr-pill<?= $route['status'] === 'Active' ? '' : ' off' ?>"><?= $e($route['status']) ?></span><small><?= $e($route['description'] ?? '') ?></small></summary>
                    <?php if ($canManage): ?><form method="POST" action="/transport/routes" class="route-form" style="padding-top:10px">
                        <input type="hidden" name="csrf_token" value="<?= $token ?>"><input type="hidden" name="route_id" value="<?= (int)$route['id'] ?>">
                        <div class="tr-form"><div class="tr-field"><label>Route name</label><input name="name" maxlength="120" required value="<?= $e($route['name']) ?>"></div><div class="tr-field"><label>Status</label><select name="status"><option <?= $route['status'] === 'Active' ? 'selected' : '' ?>>Active</option><option <?= $route['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option></select></div><div class="tr-field wide"><label>Description</label><input name="description" maxlength="500" value="<?= $e($route['description'] ?? '') ?>"></div></div>
                        <div class="tr-field" style="margin-top:10px"><label>Ordered stops</label><div class="route-stop-list">
                            <?php foreach ($route['stops'] as $stop): ?><div class="tr-route-stop"><input type="hidden" name="stop_id[]" value="<?= (int)$stop['id'] ?>"><h3>Stop <span class="stop-number"><?= (int)$stop['stop_order'] ?></span></h3><div class="tr-route-stop-grid">
                                <label><span class="tr-stop-label">Stop name</span><input name="stop_name[]" maxlength="120" required value="<?= $e($stop['name']) ?>"></label>
                                <label><span class="tr-stop-label">Address / location</span><input name="stop_address[]" maxlength="255" value="<?= $e($stop['address'] ?? '') ?>"></label>
                                <label><span class="tr-stop-label">Transport charge (KES)</span><input type="number" min="0" step="0.01" name="transport_charge[]" value="<?= $e($stop['transport_charge']) ?>"></label>
                                <label><span class="tr-stop-label">Morning pickup</span><input type="time" name="morning_pickup_time[]" value="<?= $e($stop['morning_pickup_time'] ? substr($stop['morning_pickup_time'],0,5) : '') ?>"></label>
                                <label><span class="tr-stop-label">Morning drop-off</span><input type="time" name="morning_dropoff_time[]" value="<?= $e($stop['morning_dropoff_time'] ? substr($stop['morning_dropoff_time'],0,5) : '') ?>"></label>
                                <label><span class="tr-stop-label">Afternoon pickup</span><input type="time" name="afternoon_pickup_time[]" value="<?= $e($stop['afternoon_pickup_time'] ? substr($stop['afternoon_pickup_time'],0,5) : '') ?>"></label>
                                <label><span class="tr-stop-label">Afternoon drop-off</span><input type="time" name="afternoon_dropoff_time[]" value="<?= $e($stop['afternoon_dropoff_time'] ? substr($stop['afternoon_dropoff_time'],0,5) : '') ?>"></label>
                                <label><span class="tr-stop-label">Latitude</span><input type="number" step="0.0000001" min="-90" max="90" name="latitude[]" value="<?= $e($stop['latitude'] ?? '') ?>"></label>
                                <label><span class="tr-stop-label">Longitude</span><input type="number" step="0.0000001" min="-180" max="180" name="longitude[]" value="<?= $e($stop['longitude'] ?? '') ?>"></label>
                            </div><button type="button" class="tr-btn danger remove-stop" style="margin-top:8px">Remove stop</button></div><?php endforeach; ?>
                        </div><button type="button" class="tr-btn add-stop">Add stop</button></div>
                        <div class="tr-form-actions"><button class="tr-btn primary" type="submit">Save route and stops</button></div>
                    </form><?php else: ?>
                        <ol style="padding:10px 0 0 20px"><?php foreach ($route['stops'] as $stop): ?><li style="padding:6px 0;font-size:12px"><strong><?= $e($stop['name']) ?></strong> — <?= $e($stop['address'] ?? 'Address not set') ?> · <?= $money($stop['transport_charge']) ?><small style="display:block;color:#718078">AM pickup/drop: <?= $e($stop['morning_pickup_time'] ?? '—') ?> / <?= $e($stop['morning_dropoff_time'] ?? '—') ?> · PM pickup/drop: <?= $e($stop['afternoon_pickup_time'] ?? '—') ?> / <?= $e($stop['afternoon_dropoff_time'] ?? '—') ?></small></li><?php endforeach; ?></ol>
                    <?php endif; ?>
                </details>
            <?php endforeach; endif; ?>
        </div></section>

    <?php elseif ($tab === 'staff'): ?>
        <?php if ($canManage): $staffForm = $editStaff ?? []; ?>
        <section class="tr-panel"><header class="tr-panel-head"><div><h2><?= $editStaff ? 'Edit transport staff' : 'Add driver or conductor' ?></h2><p>Link an existing teacher/staff record where applicable, or enter a transport-only profile.</p></div></header><div class="tr-panel-body">
            <form method="POST" action="/transport/staff" class="tr-form">
                <input type="hidden" name="csrf_token" value="<?= $token ?>"><input type="hidden" name="staff_id" value="<?= (int)($staffForm['id'] ?? 0) ?>">
                <div class="tr-field"><label>Staff type</label><select name="staff_type"><?php foreach (['Driver','Conductor'] as $type): ?><option <?= ($staffForm['staff_type'] ?? '') === $type ? 'selected' : '' ?>><?= $type ?></option><?php endforeach; ?></select></div>
                <div class="tr-field"><label>Link existing staff member (optional)</label><select name="teacher_id"><option value="" data-user-id="">Transport-only profile</option><?php foreach ($teachers as $teacher): ?><option value="<?= (int)$teacher['id'] ?>" data-user-id="<?= (int)$teacher['user_id'] ?>" <?= (int)($staffForm['teacher_id'] ?? 0) === (int)$teacher['id'] ? 'selected' : '' ?>><?= $e($teacher['first_name'] . ' ' . $teacher['last_name'] . ' · ' . $teacher['employee_number']) ?></option><?php endforeach; ?></select></div>
                <div class="tr-field"><label>Portal login account (optional)</label><select id="transport-portal-user" name="portal_user_id"><option value="">No portal login linked</option><?php foreach (($transportAccounts ?? []) as $account): ?><option value="<?= (int)$account['id'] ?>" <?= (int)($staffForm['user_id'] ?? 0) === (int)$account['id'] ? 'selected' : '' ?>><?= $e($account['first_name'] . ' ' . $account['last_name'] . ' · ' . $account['email'] . ' · ' . $account['role_name']) ?></option><?php endforeach; ?></select><span class="tr-hint">Link the active account this driver or conductor uses to sign in. Existing staff profiles automatically use their linked school account.</span></div>
                <div class="tr-field"><label>First name</label><input name="first_name" maxlength="100" required value="<?= $e($staffForm['first_name'] ?? '') ?>"></div>
                <div class="tr-field"><label>Last name</label><input name="last_name" maxlength="100" required value="<?= $e($staffForm['last_name'] ?? '') ?>"></div>
                <div class="tr-field"><label>Phone</label><input name="phone" maxlength="30" required value="<?= $e($staffForm['phone'] ?? '') ?>"></div>
                <div class="tr-field"><label>Email</label><input type="email" name="email" maxlength="255" value="<?= $e($staffForm['email'] ?? '') ?>"></div>
                <div class="tr-field"><label>Licence number (required for drivers)</label><input name="licence_number" maxlength="80" value="<?= $e($staffForm['licence_number'] ?? '') ?>"></div>
                <div class="tr-field"><label>Licence expiry</label><input type="date" name="licence_expiry" value="<?= $e($staffForm['licence_expiry'] ?? '') ?>"></div>
                <div class="tr-field"><label>Emergency contact name</label><input name="emergency_contact_name" maxlength="150" value="<?= $e($staffForm['emergency_contact_name'] ?? '') ?>"></div>
                <div class="tr-field"><label>Emergency contact phone</label><input name="emergency_contact_phone" maxlength="30" value="<?= $e($staffForm['emergency_contact_phone'] ?? '') ?>"></div>
                <div class="tr-field"><label>Status</label><select name="status"><?php foreach (['Active','Inactive','Suspended'] as $status): ?><option <?= ($staffForm['status'] ?? 'Active') === $status ? 'selected' : '' ?>><?= $status ?></option><?php endforeach; ?></select></div>
                <div class="tr-form-actions"><a class="tr-btn" href="/transport?tab=staff">Clear</a><button class="tr-btn primary" type="submit"><?= $editStaff ? 'Save changes' : 'Add staff profile' ?></button></div>
            </form>
        </div></section><?php endif; ?>
        <section class="tr-panel"><header class="tr-panel-head"><div><h2>Drivers and conductors</h2><p>Licence expiry dates and driver-portal links are shown here.</p></div></header><div class="tr-table-wrap"><table class="tr-table"><thead><tr><th>Name / type</th><th>Contact</th><th>Licence</th><th>Emergency contact</th><th>Status</th><?php if ($canManage): ?><th>Portal login</th><th>Action</th><?php endif; ?></tr></thead><tbody>
            <?php if (!$staff): ?><tr><td class="tr-empty" colspan="<?= $canManage ? 7 : 5 ?>">No transport staff profiles.</td></tr><?php else: foreach ($staff as $person): ?><tr><td><strong><?= $e($person['first_name'] . ' ' . $person['last_name']) ?></strong><small><?= $e($person['staff_type']) ?><?= $person['employee_number'] ? ' · ' . $e($person['employee_number']) : '' ?></small></td><td><?= $e($person['phone']) ?><small><?= $e($person['email'] ?? '') ?></small></td><td><?= $e($person['licence_number'] ?? '—') ?><small>Expires <?= $e($person['licence_expiry'] ?? 'not recorded') ?></small></td><td><?= $e($person['emergency_contact_name'] ?? '—') ?><small><?= $e($person['emergency_contact_phone'] ?? '') ?></small></td><td><span class="tr-pill<?= $person['status'] === 'Active' ? '' : ' off' ?>"><?= $e($person['status']) ?></span></td><?php if ($canManage): ?><td><?php if (!empty($person['user_id']) && (bool)$person['portal_user_active']): ?><span class="tr-pill">Linked</span><small><?= $e($person['portal_email']) ?></small><?php elseif (!empty($person['user_id'])): ?><span class="tr-pill warn">Login inactive</span><?php else: ?><span class="tr-pill off">Not linked</span><small>Driver portal unavailable</small><?php endif; ?></td><td><a class="tr-btn" href="/transport?tab=staff&amp;edit_staff=<?= (int)$person['id'] ?>">Edit</a></td><?php endif; ?></tr><?php endforeach; endif; ?>
        </tbody></table></div></section>

    <?php elseif ($tab === 'allocations'): ?>
        <?php if ($canManage): ?><section class="tr-panel"><header class="tr-panel-head"><div><h2>Allocate a student</h2><p>Uses existing student records and checks for active duplicates and vehicle capacity.</p></div></header><div class="tr-panel-body">
            <form method="POST" action="/transport/allocations" class="tr-form">
                <input type="hidden" name="csrf_token" value="<?= $token ?>">
                <div class="tr-field wide"><label>Existing student</label><select name="student_id" required><option value="">Choose student</option><?php foreach ($studentsForAllocation as $student): ?><option value="<?= (int)$student['id'] ?>"><?= $e($student['admission_number'] . ' · ' . $student['first_name'] . ' ' . $student['last_name']) ?></option><?php endforeach; ?></select></div>
                <div class="tr-field"><label>Vehicle</label><select name="vehicle_id" required><option value="">Choose active vehicle</option><?php foreach ($activeVehicles as $vehicle): ?><option value="<?= (int)$vehicle['id'] ?>"><?= $e($vehicle['registration_number'] . ' · ' . $vehicle['make_model'] . ' (' . $vehicle['allocated_students'] . '/' . $vehicle['seating_capacity'] . ')') ?></option><?php endforeach; ?></select></div>
                <div class="tr-field"><label>Route</label><select name="route_id" class="allocation-route" required><option value="">Choose route</option><?php foreach ($routes as $route): if ($route['status'] !== 'Active') continue; ?><option value="<?= (int)$route['id'] ?>"><?= $e($route['name']) ?></option><?php endforeach; ?></select></div>
                <div class="tr-field"><label>Pickup stop</label><select name="pickup_stop_id" class="route-stop-select allocation-pickup" required><option value="">Choose pickup stop</option><?php foreach ($routes as $route): foreach ($route['stops'] as $stop): ?><option value="<?= (int)$stop['id'] ?>" data-route="<?= (int)$route['id'] ?>" data-charge="<?= $e($stop['transport_charge']) ?>"><?= $e($route['name'] . ' · ' . $stop['stop_order'] . '. ' . $stop['name']) ?></option><?php endforeach; endforeach; ?></select></div>
                <div class="tr-field"><label>Drop-off stop</label><select name="dropoff_stop_id" class="route-stop-select" required><option value="">Choose drop-off stop</option><?php foreach ($routes as $route): foreach ($route['stops'] as $stop): ?><option value="<?= (int)$stop['id'] ?>" data-route="<?= (int)$route['id'] ?>"><?= $e($route['name'] . ' · ' . $stop['stop_order'] . '. ' . $stop['name']) ?></option><?php endforeach; endforeach; ?></select></div>
                <div class="tr-field"><label>Schedule</label><select name="schedule"><option>Morning</option><option>Afternoon</option><option>Both</option></select></div>
                <div class="tr-field"><label>Transport fee (KES / term)</label><input type="number" name="transport_fee" class="allocation-fee" min="0" step="0.01" placeholder="Use pickup stop charge"></div>
                <div class="tr-field"><label>Start date</label><input type="date" name="start_date" required value="<?= date('Y-m-d') ?>"></div>
                <div class="tr-field"><label>End date (optional)</label><input type="date" name="end_date"></div>
                <div class="tr-form-actions"><button class="tr-btn primary" type="submit">Create allocation</button></div>
            </form>
        </div></section><?php endif; ?>
        <section class="tr-panel"><header class="tr-panel-head"><div><h2>Student allocation register</h2><p>Student balances remain in the existing Finance ledger.</p></div></header><div class="tr-table-wrap"><table class="tr-table"><thead><tr><th>Student</th><th>Vehicle / route</th><th>Stops</th><th>Schedule / fee</th><th>Dates</th><th>Status</th><?php if ($canManage): ?><th>Change status</th><?php endif; ?></tr></thead><tbody>
            <?php if (!$allocations): ?><tr><td class="tr-empty" colspan="<?= $canManage ? 7 : 6 ?>">No transport allocations recorded.</td></tr><?php else: foreach ($allocations as $allocation): ?><tr><td><strong><?= $e($allocation['first_name'] . ' ' . $allocation['last_name']) ?></strong><small><?= $e($allocation['admission_number']) ?></small></td><td><?= $e($allocation['registration_number']) ?><small><?= $e($allocation['route_name']) ?></small></td><td><?= $e($allocation['pickup_stop']) ?><small>To <?= $e($allocation['dropoff_stop']) ?></small></td><td><?= $e($allocation['schedule']) ?><small><?= $money($allocation['transport_fee']) ?></small></td><td><?= $e($allocation['start_date']) ?><small><?= $e($allocation['end_date'] ?? 'No end date') ?></small></td><td><span class="tr-pill<?= $allocation['status'] === 'Active' ? '' : ' off' ?>"><?= $e($allocation['status']) ?></span></td><?php if ($canManage): ?><td><form method="POST" action="/transport/allocations/status" class="tr-inline"><input type="hidden" name="csrf_token" value="<?= $token ?>"><input type="hidden" name="allocation_id" value="<?= (int)$allocation['id'] ?>"><select name="status"><?php foreach (['Active','Suspended','Ended'] as $status): ?><option <?= $allocation['status'] === $status ? 'selected' : '' ?>><?= $status ?></option><?php endforeach; ?></select><button class="tr-btn" type="submit">Save</button></form></td><?php endif; ?></tr><?php endforeach; endif; ?>
        </tbody></table></div></section>

    <?php elseif ($tab === 'messages'): ?>
        <?php if ($canManage): ?>
        <section class="tr-panel"><header class="tr-panel-head"><div><h2>Message transport parents</h2><p>Send an SMS to parents of students with a current allocation on the selected route or assigned driver.</p></div></header><div class="tr-panel-body">
            <form method="POST" action="/transport/messages/parents" class="tr-form" onsubmit="return confirm('Send this SMS to the parents matched by the selected route or driver?')">
                <input type="hidden" name="csrf_token" value="<?= $token ?>">
                <div class="tr-field"><label>Recipient group</label><select name="target_type" id="transport-message-target-type"><option value="route">Route</option><option value="driver">Driver</option></select></div>
                <div class="tr-field" id="transport-message-route-field"><label>Route</label><select name="route_target_id" required><?php foreach ($routes as $route): ?><option value="<?= (int)$route['id'] ?>"><?= $e($route['name']) ?></option><?php endforeach; ?></select></div>
                <div class="tr-field" id="transport-message-driver-field" hidden><label>Driver</label><select name="driver_target_id" disabled><?php foreach ($staff as $person): if ($person['staff_type'] === 'Driver'): ?><option value="<?= (int)$person['id'] ?>"><?= $e($person['first_name'] . ' ' . $person['last_name']) ?><?= $person['status'] === 'Active' ? '' : ' (Inactive)' ?></option><?php endif; endforeach; ?></select></div>
                <div class="tr-field wide"><label>SMS message</label><textarea name="message" maxlength="1000" rows="4" required placeholder="Write a transport update for parents"></textarea><span class="tr-hint">Recipients are deduplicated by phone number. Only active students with current transport allocations and a recorded guardian, father, or mother phone number are included.</span></div>
                <div class="tr-form-actions"><button class="tr-btn primary" type="submit">Send parent SMS</button></div>
            </form>
        </div></section>
        <script>
        (()=>{const type=document.getElementById('transport-message-target-type'),route=document.getElementById('transport-message-route-field'),driver=document.getElementById('transport-message-driver-field'),routeSelect=route.querySelector('select'),driverSelect=driver.querySelector('select');function update(){const isDriver=type.value==='driver';route.hidden=isDriver;driver.hidden=!isDriver;routeSelect.disabled=isDriver;routeSelect.required=!isDriver;driverSelect.disabled=!isDriver;driverSelect.required=isDriver;}type.addEventListener('change',update);update();})();
        </script>
        <?php else: ?><section class="tr-panel"><div class="tr-panel-body"><p class="tr-empty-note">You do not have permission to send transport messages.</p></div></section><?php endif; ?>

    <?php elseif ($tab === 'trips'): ?>
        <?php if ($canAttend): ?><section class="tr-panel"><header class="tr-panel-head"><div><h2>Schedule a daily route trip</h2><p>Expected students are loaded from active allocations for the date and shift.</p></div></header><div class="tr-panel-body">
            <form method="POST" action="/transport/trips" class="tr-form">
                <input type="hidden" name="csrf_token" value="<?= $token ?>">
                <div class="tr-field"><label>Vehicle</label><select name="vehicle_id" required><option value="">Choose vehicle</option><?php foreach ($activeVehicles as $vehicle): ?><option value="<?= (int)$vehicle['id'] ?>"><?= $e($vehicle['registration_number'] . ' · ' . $vehicle['make_model']) ?></option><?php endforeach; ?></select></div>
                <div class="tr-field"><label>Route</label><select name="route_id" required><option value="">Choose route</option><?php foreach ($routes as $route): if ($route['status'] !== 'Active') continue; ?><option value="<?= (int)$route['id'] ?>"><?= $e($route['name']) ?></option><?php endforeach; ?></select></div>
                <div class="tr-field"><label>Driver</label><select name="driver_id" required><option value="">Choose driver</option><?php foreach ($activeDrivers as $driver): ?><option value="<?= (int)$driver['id'] ?>"><?= $e($driver['first_name'] . ' ' . $driver['last_name']) ?></option><?php endforeach; ?></select></div>
                <div class="tr-field"><label>Date</label><input type="date" name="trip_date" required value="<?= date('Y-m-d') ?>"></div>
                <div class="tr-field"><label>Shift</label><select name="shift"><option>Morning</option><option>Afternoon</option></select></div>
                <div class="tr-form-actions"><button class="tr-btn primary" type="submit">Create trip and roster</button></div>
            </form>
        </div></section><?php endif; ?>
        <?php if ($trip): ?><section class="tr-panel"><header class="tr-panel-head"><div><h2><?= $e($trip['shift']) ?> trip · <?= $e($trip['route_name']) ?></h2><p><?= $e($trip['trip_date']) ?> · <?= $e($trip['registration_number']) ?> · Driver <?= $e($trip['driver_name']) ?> · <?= $e($trip['status']) ?></p></div><a class="tr-btn" href="/transport?tab=trips">Close roster</a></header>
            <?php if ($canAttend): ?><div class="tr-panel-body tr-inline">
                <?php if ($trip['status'] === 'Scheduled'): ?><form method="POST" action="/transport/trips/update" class="tr-inline"><input type="hidden" name="csrf_token" value="<?= $token ?>"><input type="hidden" name="trip_id" value="<?= (int)$trip['id'] ?>"><input type="hidden" name="action" value="start"><input type="number" name="odometer" min="0" step=".1" placeholder="Start odometer"><button class="tr-btn primary">Start trip</button></form><?php endif; ?>
                <?php if ($trip['status'] === 'In Progress'): ?><form method="POST" action="/transport/trips/update" class="tr-inline"><input type="hidden" name="csrf_token" value="<?= $token ?>"><input type="hidden" name="trip_id" value="<?= (int)$trip['id'] ?>"><input type="hidden" name="action" value="complete"><input type="number" name="odometer" min="0" step=".1" placeholder="End odometer"><button class="tr-btn primary">Complete trip</button></form><?php endif; ?>
                <?php if (in_array($trip['status'], ['Scheduled','In Progress'], true)): ?><form method="POST" action="/transport/trips/update" class="tr-inline"><input type="hidden" name="csrf_token" value="<?= $token ?>"><input type="hidden" name="trip_id" value="<?= (int)$trip['id'] ?>"><input type="hidden" name="action" value="incident"><select name="notification_type"><option value="Incident">Incident notice</option><option value="Delay">Delay notice</option><option value="Route Change">Route change notice</option></select><input name="incident_notes" maxlength="5000" required placeholder="Incident / delay details"><button class="tr-btn">Record &amp; queue notice</button></form><?php endif; ?>
            </div><?php endif; ?>
            <div class="tr-table-wrap"><table class="tr-table"><thead><tr><th>Student</th><th>Pickup / drop-off</th><?php if ($canAttend): ?><th>Parent contact</th><th>Attendance</th><?php else: ?><th>Status</th><?php endif; ?></tr></thead><tbody>
                <?php if (!$tripAttendance): ?><tr><td class="tr-empty" colspan="4">No students are allocated to this route, vehicle, date, and shift.</td></tr><?php else: foreach ($tripAttendance as $attendance): ?><tr><td><strong><?= $e($attendance['first_name'] . ' ' . $attendance['last_name']) ?></strong><small><?= $e($attendance['admission_number']) ?></small></td><td><?= $e($attendance['pickup_stop']) ?><small>To <?= $e($attendance['dropoff_stop']) ?></small></td><?php if ($canAttend): ?><td><?= $e($attendance['parent_phone'] ?? 'Not recorded') ?></td><td><form method="POST" action="/transport/trips/attendance" class="tr-inline"><input type="hidden" name="csrf_token" value="<?= $token ?>"><input type="hidden" name="trip_id" value="<?= (int)$trip['id'] ?>"><input type="hidden" name="attendance_id" value="<?= (int)$attendance['id'] ?>"><select name="status"><?php foreach (['Not Boarded','Boarded','Dropped Off','Absent'] as $status): ?><option <?= $attendance['status'] === $status ? 'selected' : '' ?>><?= $status ?></option><?php endforeach; ?></select><input name="notes" maxlength="500" placeholder="Note"><button class="tr-btn" type="submit">Save</button><small><?= $e($attendance['boarded_at'] ?? $attendance['dropped_off_at'] ?? '') ?></small></form></td><?php else: ?><td><?= $e($attendance['status']) ?></td><?php endif; ?></tr><?php endforeach; endif; ?>
            </tbody></table></div>
            <section class="tr-panel" style="margin:12px"><header class="tr-panel-head"><div><h2>Attendance change history</h2><p>Each status change is retained with its timestamp and actor.</p></div></header><div class="tr-table-wrap"><table class="tr-table"><thead><tr><th>Student</th><th>Change</th><th>Time / user</th><th>Note</th></tr></thead><tbody><?php if (!$tripAttendanceHistory): ?><tr><td class="tr-empty" colspan="4">No attendance changes have been recorded.</td></tr><?php else: foreach ($tripAttendanceHistory as $event): ?><tr><td><?= $e($event['first_name'] . ' ' . $event['last_name']) ?><small><?= $e($event['admission_number']) ?></small></td><td><?= $e($event['previous_status'] ?? 'Not recorded') ?> → <?= $e($event['new_status']) ?></td><td><?= $e($event['changed_at']) ?><small><?= $e(trim(($event['actor_first_name'] ?? '') . ' ' . ($event['actor_last_name'] ?? '')) ?: 'System') ?></small></td><td><?= $e($event['notes'] ?? '') ?></td></tr><?php endforeach; endif; ?></tbody></table></div></section>
        </section><?php endif; ?>
        <section class="tr-panel"><header class="tr-panel-head"><div><h2>Trip history</h2><p>Trip lifecycle and incident notes.</p></div></header><div class="tr-table-wrap"><table class="tr-table"><thead><tr><th>Date / shift</th><th>Vehicle / route</th><th>Driver</th><th>Students</th><th>Status</th><th>Incident</th><th>Roster</th></tr></thead><tbody>
            <?php if (!$trips): ?><tr><td class="tr-empty" colspan="7">No trips scheduled.</td></tr><?php else: foreach ($trips as $row): ?><tr><td><?= $e($row['trip_date']) ?><small><?= $e($row['shift']) ?></small></td><td><?= $e($row['registration_number']) ?><small><?= $e($row['route_name']) ?></small></td><td><?= $e($row['driver_name']) ?></td><td><?= (int)$row['boarded_students'] ?> / <?= (int)$row['expected_students'] ?> boarded</td><td><?= $e($row['status']) ?></td><td><?= $e($row['incident_notes'] ?? '—') ?></td><td><a class="tr-btn" href="/transport?tab=trips&amp;trip_id=<?= (int)$row['id'] ?>">Open roster</a></td></tr><?php endforeach; endif; ?>
        </tbody></table></div></section>

    <?php elseif ($tab === 'costs'): ?>
        <?php if ($canManage): ?><div class="tr-grid">
            <section class="tr-panel"><header class="tr-panel-head"><div><h2>Record fuel purchase</h2><p>Capture litres, cost, supplier, and odometer reading.</p></div></header><div class="tr-panel-body"><form method="POST" action="/transport/fuel" class="tr-form"><input type="hidden" name="csrf_token" value="<?= $token ?>">
                <div class="tr-field"><label>Vehicle</label><select name="vehicle_id" required><option value="">Choose vehicle</option><?php foreach ($vehicles as $vehicle): ?><option value="<?= (int)$vehicle['id'] ?>"><?= $e($vehicle['registration_number']) ?></option><?php endforeach; ?></select></div>
                <div class="tr-field"><label>Purchase date</label><input type="date" name="purchase_date" required value="<?= date('Y-m-d') ?>"></div>
                <div class="tr-field"><label>Litres</label><input type="number" name="litres" min=".01" step=".01" required></div>
                <div class="tr-field"><label>Cost (KES)</label><input type="number" name="cost" min=".01" step=".01" required></div>
                <div class="tr-field"><label>Odometer</label><input type="number" name="odometer" min="0" step=".1"></div>
                <div class="tr-field"><label>Supplier</label><input name="supplier" maxlength="150"></div>
                <div class="tr-field"><label>Reference</label><input name="reference_number" maxlength="100"></div>
                <div class="tr-field"><label>Notes</label><input name="notes" maxlength="500"></div>
                <div class="tr-form-actions"><button class="tr-btn primary">Save fuel record</button></div>
            </form></div></section>
            <section class="tr-panel"><header class="tr-panel-head"><div><h2>Record maintenance / service</h2><p>Schedule service dates and track repairs and spare-part costs.</p></div></header><div class="tr-panel-body"><form method="POST" action="/transport/maintenance" class="tr-form"><input type="hidden" name="csrf_token" value="<?= $token ?>">
                <div class="tr-field"><label>Vehicle</label><select name="vehicle_id" required><option value="">Choose vehicle</option><?php foreach ($vehicles as $vehicle): ?><option value="<?= (int)$vehicle['id'] ?>"><?= $e($vehicle['registration_number']) ?></option><?php endforeach; ?></select></div>
                <div class="tr-field"><label>Type</label><input name="maintenance_type" maxlength="100" required placeholder="Service, repair, tyres"></div>
                <div class="tr-field"><label>Service date</label><input type="date" name="service_date" required value="<?= date('Y-m-d') ?>"></div>
                <div class="tr-field"><label>Next service date</label><input type="date" name="next_service_date"></div>
                <div class="tr-field"><label>Odometer</label><input type="number" name="odometer" min="0" step=".1"></div>
                <div class="tr-field"><label>Cost (KES)</label><input type="number" name="cost" min="0" step=".01" value="0"></div>
                <div class="tr-field"><label>Status</label><select name="status"><option>Completed</option><option>Scheduled</option><option>Cancelled</option></select></div>
                <div class="tr-field"><label>Supplier</label><input name="supplier" maxlength="150"></div>
                <div class="tr-field wide"><label>Work details</label><textarea name="description" maxlength="5000" required></textarea></div>
                <div class="tr-form-actions"><button class="tr-btn primary">Save service record</button></div>
            </form></div></section>
        </div><?php endif; ?>
        <div class="tr-grid"><section class="tr-panel"><header class="tr-panel-head"><div><h2>Fuel register</h2><p>Recent purchases and consumption.</p></div></header><div class="tr-table-wrap"><table class="tr-table"><thead><tr><th>Date / vehicle</th><th>Litres</th><th>Cost</th><th>Odometer / supplier</th></tr></thead><tbody><?php if (!$fuel): ?><tr><td class="tr-empty" colspan="4">No fuel purchases recorded.</td></tr><?php else: foreach ($fuel as $record): ?><tr><td><?= $e($record['purchase_date']) ?><small><?= $e($record['registration_number']) ?></small></td><td><?= number_format((float)$record['litres'], 2) ?></td><td><?= $money($record['cost']) ?></td><td><?= $e($record['odometer'] ?? '—') ?><small><?= $e($record['supplier'] ?? '') ?></small></td></tr><?php endforeach; endif; ?></tbody></table></div></section>
        <section class="tr-panel"><header class="tr-panel-head"><div><h2>Maintenance history and reminders</h2><p>Upcoming service dates appear on the list below.</p></div></header><div class="tr-table-wrap"><table class="tr-table"><thead><tr><th>Vehicle / service</th><th>Date</th><th>Next service</th><th>Cost / status</th></tr></thead><tbody><?php if (!$maintenance): ?><tr><td class="tr-empty" colspan="4">No service records.</td></tr><?php else: foreach ($maintenance as $record): ?><tr><td><?= $e($record['registration_number']) ?><small><?= $e($record['maintenance_type']) ?> · <?= $e($record['description']) ?></small></td><td><?= $e($record['service_date']) ?></td><td><?= $e($record['next_service_date'] ?? '—') ?></td><td><?= $money($record['cost']) ?><small><?= $e($record['status']) ?></small></td></tr><?php endforeach; endif; ?></tbody></table></div></section></div>

    <?php elseif ($tab === 'fees'): ?>
        <?php if ($canManage): ?><section class="tr-panel"><header class="tr-panel-head"><div><h2>Generate transport charges</h2><p>Charges are added to the existing student invoice and finance ledger; duplicate allocation/period billing is prevented.</p></div></header><div class="tr-panel-body"><form method="POST" action="/transport/fees/generate" class="tr-form">
            <input type="hidden" name="csrf_token" value="<?= $token ?>"><div class="tr-field"><label>Academic year (e.g. 2026/2027)</label><input name="academic_year" pattern="\d{4}/\d{4}" required value="<?= (int)date('Y') . '/' . ((int)date('Y') + 1) ?>"></div>
            <div class="tr-field"><label>Term</label><select name="term"><option value="1">Term 1</option><option value="2">Term 2</option><option value="3">Term 3</option></select></div>
            <div class="tr-form-actions"><button class="tr-btn primary">Generate eligible charges</button></div>
        </form></div></section><?php endif; ?>
        <section class="tr-panel"><header class="tr-panel-head"><div><h2>Transport fee ledger summary</h2><p>Outstanding values derive from existing invoice items and approved payment allocations.</p></div></header><div class="tr-table-wrap"><table class="tr-table"><thead><tr><th>Academic year / term</th><th>Charges</th><th>Billed</th><th>Collected</th><th>Outstanding</th></tr></thead><tbody><?php if (!$feeSummary): ?><tr><td class="tr-empty" colspan="5">No transport charges have been generated.</td></tr><?php else: foreach ($feeSummary as $fee): ?><tr><td><?= $e($fee['academic_year']) ?> · Term <?= (int)$fee['term'] ?></td><td><?= (int)$fee['charges'] ?></td><td><?= $money($fee['billed']) ?></td><td><?= $money($fee['collected']) ?></td><td><?= $money(max(0,(float)$fee['billed']-(float)$fee['collected'])) ?></td></tr><?php endforeach; endif; ?></tbody></table></div></section>

    <?php elseif ($tab === 'school-trips'): ?>
        <?php if ($canManage || $canApprove || $user): ?><section class="tr-panel"><header class="tr-panel-head"><div><h2>Request a school trip</h2><p>Requests require authorized review before a vehicle assignment is confirmed.</p></div></header><div class="tr-panel-body"><form method="POST" action="/transport/school-trips" class="tr-form">
            <input type="hidden" name="csrf_token" value="<?= $token ?>"><div class="tr-field"><label>Trip title</label><input name="title" maxlength="150" required></div><div class="tr-field"><label>Destination</label><input name="destination" maxlength="255" required></div>
            <div class="tr-field"><label>Departure</label><input type="datetime-local" name="departure_at" required></div><div class="tr-field"><label>Return</label><input type="datetime-local" name="return_at" required></div>
            <div class="tr-field"><label>Passengers</label><input type="number" name="passengers" min="1" max="500" required></div><div class="tr-field"><label>Estimated cost (KES)</label><input type="number" name="estimated_cost" min="0" step=".01" value="0"></div>
            <div class="tr-field wide"><label>Purpose / details</label><textarea name="purpose" maxlength="5000" required></textarea></div><div class="tr-form-actions"><button class="tr-btn primary">Submit trip request</button></div>
        </form></div></section><?php endif; ?>
        <section class="tr-panel"><header class="tr-panel-head"><div><h2>School trip requests</h2><p>Approvals check vehicle capacity and overlapping vehicle bookings.</p></div></header><div class="tr-table-wrap"><table class="tr-table"><thead><tr><th>Trip / destination</th><th>Dates / passengers</th><th>Request / cost</th><th>Status / assignment</th><?php if ($canApprove): ?><th>Decision</th><?php endif; ?></tr></thead><tbody>
            <?php if (!$schoolTrips): ?><tr><td class="tr-empty" colspan="<?= $canApprove ? 5 : 4 ?>">No school trip requests.</td></tr><?php else: foreach ($schoolTrips as $request): ?><tr><td><strong><?= $e($request['title']) ?></strong><small><?= $e($request['destination']) ?> · <?= $e($request['purpose']) ?></small></td><td><?= $e($request['departure_at']) ?><small>Return <?= $e($request['return_at']) ?> · <?= (int)$request['passengers'] ?> passengers</small></td><td><?= $e($request['requester_name'] ?? 'Unknown') ?><small><?= $money($request['estimated_cost']) ?></small></td><td><span class="tr-pill<?= $request['status'] === 'Pending' ? ' warn' : ($request['status'] === 'Rejected' ? ' off' : '') ?>"><?= $e($request['status']) ?></span><small><?= $e(($request['registration_number'] ?? '') . ' ' . ($request['driver_name'] ?? '')) ?></small></td><?php if ($canApprove): ?><td>            <?php if ($request['status'] === 'Pending'): ?><form method="POST" action="/transport/school-trips/decision" class="tr-inline"><input type="hidden" name="csrf_token" value="<?= $token ?>"><input type="hidden" name="request_id" value="<?= (int)$request['id'] ?>"><select name="vehicle_id"><option value="">Vehicle (approve only)</option><?php foreach ($activeVehicles as $vehicle): ?><option value="<?= (int)$vehicle['id'] ?>"><?= $e($vehicle['registration_number']) ?></option><?php endforeach; ?></select><select name="driver_id"><option value="">Driver (approve only)</option><?php foreach ($activeDrivers as $driver): ?><option value="<?= (int)$driver['id'] ?>"><?= $e($driver['first_name'] . ' ' . $driver['last_name']) ?></option><?php endforeach; ?></select><input name="decision_notes" maxlength="500" placeholder="Notes"><button class="tr-btn primary" name="decision" value="Approved">Approve</button><button class="tr-btn danger" name="decision" value="Rejected">Reject</button></form><?php else: ?><?= $e($request['decision_notes'] ?? '') ?><?php endif; ?></td><?php endif; ?></tr><?php endforeach; endif; ?>
        </tbody></table></div></section>

    <?php elseif ($tab === 'reports'): ?>
        <section class="tr-panel"><header class="tr-panel-head"><div><h2>Transport reports</h2><p>Registers and operational summaries for vehicles, routes, students, attendance, costs, and fees.</p></div></header><div class="tr-panel-body">
            <div class="tr-grid"><div><h3 style="font-size:12px;margin:0 0 9px">Available registers</h3><ul style="padding-left:18px;color:#53645a;font-size:12px;line-height:1.9"><li>Vehicle register and utilisation</li><li>Student allocations and route-wise student list</li><li>Daily boarding attendance and trip history</li><li>Fuel and maintenance history</li><li>Transport charges, approved collections, and outstanding balances</li><li>School trip requests and driver trip data</li></ul></div><div><h3 style="font-size:12px;margin:0 0 9px">Exports</h3><p class="tr-hint">Export permissions are enforced server-side. The PDF is formatted for printing; the Excel workbook contains separate sheets for each register.</p><div class="tr-actions" style="margin-top:10px"><?php if ($canExport): ?><a class="tr-btn primary" href="/transport/reports.pdf">Print / download PDF</a><a class="tr-btn" href="/transport/reports.xlsx">Download Excel workbook</a><?php else: ?><span class="tr-pill off">Ask an administrator for transport.export access</span><?php endif; ?></div></div></div>
        </div></section>
    <?php endif; ?>
</main></div></div>
<script>
(() => {
    const teacherSelect = document.querySelector('select[name="teacher_id"]');
    const portalUserSelect = document.getElementById('transport-portal-user');
    if (teacherSelect && portalUserSelect) {
        const syncPortalUser = (clearWhenUnlinked) => {
            const teacherOption = teacherSelect.options[teacherSelect.selectedIndex];
            const teacherUserId = teacherOption ? teacherOption.dataset.userId : '';
            if (teacherSelect.value !== '') {
                portalUserSelect.value = teacherUserId;
                portalUserSelect.disabled = true;
            } else {
                portalUserSelect.disabled = false;
                if (clearWhenUnlinked) portalUserSelect.value = '';
            }
        };
        teacherSelect.addEventListener('change', () => syncPortalUser(true));
        syncPortalUser(false);
    }
    document.querySelectorAll('.tr-table').forEach((table) => {
        const headings = Array.from(table.querySelectorAll('thead th'), (heading) => heading.textContent.trim());
        table.querySelectorAll('tbody tr').forEach((row) => {
            if (row.cells.length !== headings.length) return;
            Array.from(row.cells).forEach((cell, index) => {
                cell.dataset.label = headings[index];
            });
        });
    });
    const template = document.getElementById('route-stop-template');
    document.querySelectorAll('.route-form').forEach((form) => {
        const list = form.querySelector('.route-stop-list');
        const addButton = form.querySelector('.add-stop');
        const renumber = () => list.querySelectorAll('.tr-route-stop').forEach((stop, index) => {
            stop.querySelector('.stop-number').textContent = String(index + 1);
        });
        const addStop = () => {
            if (!template || list.querySelectorAll('.tr-route-stop').length >= 100) return;
            list.appendChild(template.content.cloneNode(true));
            renumber();
        };
        addButton.addEventListener('click', addStop);
        list.addEventListener('click', (event) => {
            if (event.target.classList.contains('remove-stop')) {
                event.target.closest('.tr-route-stop').remove();
                renumber();
            }
        });
        if (list.querySelectorAll('.tr-route-stop').length === 0) addStop();
    });
    document.querySelectorAll('.allocation-route').forEach((routeSelect) => {
        const form = routeSelect.closest('form');
        const feeInput = form.querySelector('.allocation-fee');
        const pickup = form.querySelector('.allocation-pickup');
        const updateStops = () => form.querySelectorAll('.route-stop-select').forEach((stopSelect) => {
            stopSelect.value = '';
            Array.from(stopSelect.options).forEach((option) => {
                if (option.dataset.route) option.hidden = option.dataset.route !== routeSelect.value;
            });
        });
        routeSelect.addEventListener('change', () => {
            if (feeInput.dataset.manual !== 'true') feeInput.value = '';
        });
        pickup.addEventListener('change', () => {
            if (feeInput.dataset.manual !== 'true') {
                const selected = pickup.options[pickup.selectedIndex];
                feeInput.value = selected ? selected.dataset.charge || '' : '';
            }
        });
        feeInput.addEventListener('input', () => {
            feeInput.dataset.manual = feeInput.value === '' ? 'false' : 'true';
        });
        routeSelect.addEventListener('change', updateStops);
        updateStops();
    });
})();
</script>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
