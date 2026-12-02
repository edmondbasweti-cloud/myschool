<?php
declare(strict_types=1);

namespace E2060\Controllers;

use E2060\Core\TenantManager;
use E2060\Core\Session;
use E2060\Services\SchoolInformationService;
use E2060\Services\TenantAnalyticsService;
use E2060\Services\BackupService;
use E2060\Services\SslService;
use E2060\Services\SchoolRegistrationService;
use E2060\Services\EmailService;
use E2060\Services\PlatformSecurityService;
use E2060\Services\PlatformSettingsService;
use E2060\Services\UserGuideEmailService;
use RuntimeException;
use Throwable;

/**
 * SuperAdminController
 *
 * Manages the platform-level super-admin portal.
 * Handles tenant listing, creation, activation/deactivation.
 * These routes are only accessible from the platform domain (no school tenant resolved).
 */
class SuperAdminController extends Controller
{
    private TenantAnalyticsService $analytics;
    private BackupService $backups;
    private SslService $ssl;
    private SchoolRegistrationService $registrations;
    private EmailService $emailService;
    private PlatformSettingsService $platformSettings;
    private PlatformSecurityService $platformSecurity;
    private UserGuideEmailService $userGuideEmails;

    public function __construct(
        private TenantManager $tenantManager,
        private Session $session,
        private ?\E2060\Services\BillingService $billing = null,
        private ?\E2060\Services\BillingMpesaService $billingMpesa = null,
        ?TenantAnalyticsService $analytics = null,
        ?BackupService $backups = null,
        ?SslService $ssl = null,
        ?SchoolRegistrationService $registrations = null,
        ?EmailService $emailService = null,
        ?PlatformSettingsService $platformSettings = null,
        ?PlatformSecurityService $platformSecurity = null,
        ?UserGuideEmailService $userGuideEmails = null
    ) {
        $this->billing = $billing ?? new \E2060\Services\BillingService();
        $this->billingMpesa = $billingMpesa ?? new \E2060\Services\BillingMpesaService($this->billing);
        $this->analytics = $analytics ?? new TenantAnalyticsService($tenantManager);
        $this->backups = $backups ?? new BackupService();
        $this->ssl = $ssl ?? new SslService();
        $this->registrations = $registrations ?? new SchoolRegistrationService();
        $this->emailService = $emailService ?? new EmailService();
        $this->platformSettings = $platformSettings ?? new PlatformSettingsService();
        $this->platformSecurity = $platformSecurity ?? new PlatformSecurityService();
        $this->userGuideEmails = $userGuideEmails ?? new UserGuideEmailService($this->emailService);
    }

    /**
     * Super-admin login form
     */
    public function showLogin(): string
    {
        if ($this->session->get('super_admin_authenticated')) {
            $this->redirect('/super-admin/dashboard');
        }

        return $this->view('super-admin/login', [
            'title' => 'Platform Administration — EBAS',
            'error' => $this->session->getFlash('error'),
        ]);
    }

    /**
     * Handle super-admin login
     */
    public function login(): void
    {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$this->authenticateSuperAdmin($email, $password)) {
            $this->recordSecurityLogin(true, false, $email);
            $this->session->flash('error', 'Invalid credentials.');
            $this->redirect('/super-admin/login');
        }

        $this->recordSecurityLogin(true, true, $email);
        $this->session->clear();
        $this->session->regenerate();
        setcookie('ebas_tenant_slug', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => isset($_SERVER['HTTPS'])
                && !in_array(strtolower((string)$_SERVER['HTTPS']), ['', 'off', '0'], true),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $this->session->set('super_admin_email', $email);
        $this->session->set('super_admin_authenticated', true);
        $this->redirect('/super-admin/dashboard');
    }

    /**
     * Logout super admin
     */
    public function logout(): void
    {
        $this->recordSecurityEvent(
            'super_admin.logout',
            'info',
            (string)$this->session->get('super_admin_email', ''),
            'Platform administrator signed out.'
        );
        $this->session->clear();
        $this->session->regenerate();
        $this->redirect('/super-admin/login');
    }

    public function profile(): string
    {
        $this->requireSuperAdmin();
        $email = (string)$this->session->get('super_admin_email', '');
        $profile = (new \E2060\Services\TenantProvisioningService())->getSuperAdminProfile($email);

        if ($profile === null) {
            $this->session->clear();
            $this->session->regenerate();
            $this->redirect('/super-admin/login');
        }

        return $this->view('super-admin/profile', [
            'title' => 'My Profile — EBAS Platform',
            'profile' => $profile,
            'success' => $this->session->getFlash('success'),
            'error' => $this->session->getFlash('error'),
        ]);
    }

    public function updateProfile(): void
    {
        $this->requireSuperAdmin();

        $fullName = $_POST['full_name'] ?? null;
        $email = $_POST['email'] ?? null;
        $currentPassword = $_POST['current_password'] ?? null;
        $newPassword = $_POST['new_password'] ?? null;
        $confirmation = $_POST['new_password_confirmation'] ?? null;

        if (
            !is_string($fullName)
            || !is_string($email)
            || !is_string($currentPassword)
            || !is_string($newPassword)
            || !is_string($confirmation)
        ) {
            $this->session->flash('error', 'Enter valid profile details and try again.');
            $this->redirect('/super-admin/profile');
        }

        $fullName = trim($fullName);
        $email = strtolower(trim($email));
        if ($fullName === '' || mb_strlen($fullName) > 255) {
            $this->session->flash('error', 'Enter a name between 1 and 255 characters.');
            $this->redirect('/super-admin/profile');
        }
        if (mb_strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->session->flash('error', 'Enter a valid email address (maximum 254 characters).');
            $this->redirect('/super-admin/profile');
        }
        if ($currentPassword === '' || strlen($currentPassword) > 1024) {
            $this->session->flash('error', 'Enter your current password to confirm profile changes.');
            $this->redirect('/super-admin/profile');
        }

        $newPassword = $newPassword === '' ? null : $newPassword;
        if ($newPassword !== null) {
            if (mb_strlen($newPassword) < 8 || mb_strlen($newPassword) > 128) {
                $this->session->flash('error', 'Use a new password between 8 and 128 characters.');
                $this->redirect('/super-admin/profile');
            }
            if ($newPassword !== $confirmation) {
                $this->session->flash('error', 'The new password confirmation does not match.');
                $this->redirect('/super-admin/profile');
            }
            if (hash_equals($currentPassword, $newPassword)) {
                $this->session->flash('error', 'Choose a password different from your current password.');
                $this->redirect('/super-admin/profile');
            }
        } elseif ($confirmation !== '') {
            $this->session->flash('error', 'Enter a new password to confirm it.');
            $this->redirect('/super-admin/profile');
        }

        $currentEmail = (string)$this->session->get('super_admin_email', '');
        try {
            (new \E2060\Services\TenantProvisioningService())->updateSuperAdminProfile(
                $currentEmail,
                $currentPassword,
                $email,
                $fullName,
                $newPassword
            );
        } catch (\InvalidArgumentException $exception) {
            $this->session->flash('error', $exception->getMessage());
            $this->redirect('/super-admin/profile');
        }

        $this->session->set('super_admin_email', $email);
        $this->session->regenerate();
        $this->recordSecurityEvent(
            'super_admin.profile_updated',
            'info',
            $email,
            'Platform administrator updated their own profile.'
        );
        $this->session->flash('success', 'Your profile has been updated.');
        $this->redirect('/super-admin/profile');
    }

    public function dashboard(): string
    {
        $this->requireSuperAdmin();
        $tenants         = $this->tenantManager->allTenants();
        $totalSchools    = count($tenants);
        $activeSchools   = 0;
        $trialSchools    = 0;
        $activeStudents  = 0;
        $totalStudents   = 0;
        $feesBilled      = 0.0;
        $feesCollected   = 0.0;
        $feesOutstanding = 0.0;
        $connectedDbs    = 0;
        $planMix         = [];
        $enrollmentLeaders = [];
        $recentSchools   = [];
        $feeLeaders      = [];
        $collectionRates = [];

        foreach ($tenants as $tenant) {
            if ((bool)$tenant['is_active']) $activeSchools++;
            $planCode = strtolower(trim((string)($tenant['plan'] ?? 'free_trial')));
            if (in_array($planCode, ['trial', 'free_trial'], true)) $trialSchools++;
            $planMix[$planCode] = ($planMix[$planCode] ?? 0) + 1;
            $metrics = $this->analytics->getSchoolOverview($tenant);
            if ($metrics['connection_available']) $connectedDbs++;
            if ($metrics['students_available']) {
                $activeStudents += (int)$metrics['students_active'];
                $totalStudents  += (int)$metrics['students_total'];
                if ((int)$metrics['students_active'] > 0) {
                    $enrollmentLeaders[] = ['name' => $tenant['name'], 'slug' => $tenant['slug'], 'students' => (int)$metrics['students_active']];
                }
            }
            if ($metrics['finance_available']) {
                $billed    = (float)$metrics['fees_billed'];
                $collected = (float)$metrics['fees_collected'];
                $feesBilled      += $billed;
                $feesCollected   += $collected;
                $feesOutstanding += (float)$metrics['fees_outstanding'];
                if ($billed > 0) {
                    $feeLeaders[] = ['name' => $tenant['name'], 'slug' => $tenant['slug'], 'collected' => $collected];
                    $collectionRates[] = ['name' => $tenant['name'], 'rate' => (int)round($collected / $billed * 100)];
                }
            }
            $recentSchools[] = ['name' => $tenant['name'], 'slug' => $tenant['slug'], 'plan' => $planCode, 'is_active' => $tenant['is_active'], 'created_at' => $tenant['created_at']];
        }

        arsort($planMix);
        usort($enrollmentLeaders, static fn($a, $b) => $b['students'] <=> $a['students']);
        usort($feeLeaders, static fn($a, $b) => $b['collected'] <=> $a['collected']);
        usort($collectionRates, static fn($a, $b) => $b['rate'] <=> $a['rate']);
        usort($recentSchools, static fn($a, $b) => strcmp((string)$b['created_at'], (string)$a['created_at']));

        $billingSummary = $this->billing->getBillingSummary();
        $usageData      = $this->analytics->getAllTenantsUsage();
        $pendingRegs    = count($this->registrations->pending());
        $totalRequests  = array_sum(array_column($usageData, 'total_requests'));
        $totalStorageMb = array_sum(array_column($usageData, 'storage_mb'));
        $topByRequests  = array_slice($usageData, 0, 5);

        return $this->view('super-admin/dashboard', [
            'title'            => 'Dashboard \xe2\x80\x94 EBAS Platform',
            'totalSchools'     => $totalSchools,
            'activeSchools'    => $activeSchools,
            'inactiveSchools'  => $totalSchools - $activeSchools,
            'trialSchools'     => $trialSchools,
            'activeStudents'   => $activeStudents,
            'totalStudents'    => $totalStudents,
            'feesBilled'       => $feesBilled,
            'feesCollected'    => $feesCollected,
            'feesOutstanding'  => $feesOutstanding,
            'connectedDbs'     => $connectedDbs,
            'planMix'          => $planMix,
            'enrollmentLeaders' => array_slice($enrollmentLeaders, 0, 6),
            'feeLeaders'       => array_slice($feeLeaders, 0, 5),
            'collectionRates'  => array_slice($collectionRates, 0, 5),
            'recentSchools'    => array_slice($recentSchools, 0, 8),
            'billingSummary'   => $billingSummary,
            'totalRequests'    => $totalRequests,
            'totalStorageMb'   => $totalStorageMb,
            'topByRequests'    => $topByRequests,
            'pendingRegs'      => $pendingRegs,
        ]);
    }

    /**
     * List all tenants
     */
    public function tenants(): string
    {
        return $this->renderTenantPage(false);
    }

    private function renderTenantPage(bool $dashboardOnly): string
    {
        $this->requireSuperAdmin();
        $tenants = $this->tenantManager->allTenants();
        $studentReports = 0;
        $financeReports = 0;
        $connectedDatabases = 0;
        $activeStudents = 0;
        $feesBilled = 0.0;
        $feesCollected = 0.0;
        $feesOutstanding = 0.0;
        foreach ($tenants as &$tenant) {
            $tenant['school_email'] = $this->getSchoolEmail($tenant);
            $tenant['school_metrics'] = $this->analytics->getSchoolOverview($tenant);
            $metrics = $tenant['school_metrics'];
            if ($metrics['connection_available']) {
                $connectedDatabases++;
            }
            if ($metrics['students_available']) {
                $studentReports++;
                $activeStudents += (int)$metrics['students_active'];
            }
            if ($metrics['finance_available']) {
                $financeReports++;
                $feesBilled += (float)$metrics['fees_billed'];
                $feesCollected += (float)$metrics['fees_collected'];
                $feesOutstanding += (float)$metrics['fees_outstanding'];
            }
        }
        unset($tenant);

        $summary = [
            'total' => count($tenants),
            'active' => count(array_filter($tenants, static fn(array $tenant): bool => (bool)$tenant['is_active'])),
            'inactive' => count(array_filter($tenants, static fn(array $tenant): bool => !(bool)$tenant['is_active'])),
            'trial' => count(array_filter(
                $tenants,
                static fn(array $tenant): bool => in_array(strtolower((string)($tenant['plan'] ?? '')), ['trial', 'free_trial'], true)
            )),
            'connected_databases' => $connectedDatabases,
            'active_students' => $activeStudents,
            'student_reports' => $studentReports,
            'fees_billed' => $feesBilled,
            'fees_collected' => $feesCollected,
            'fees_outstanding' => $feesOutstanding,
            'finance_reports' => $financeReports,
        ];

        return $this->view('super-admin/tenants', [
            'title'   => $dashboardOnly ? 'Dashboard — EBAS Platform' : 'Schools — EBAS Platform',
            'platformDashboard' => $dashboardOnly,
            'tenants' => $tenants,
            'summary' => $summary,
            'baseDomain' => $_ENV['SAAS_BASE_DOMAIN'] ?? '',
            'success' => $this->session->getFlash('success'),
            'error'   => $this->session->getFlash('error'),
            'credential' => $this->session->getFlash('credential'),
        ]);
    }

    public function editTenant(): string
    {
        $this->requireSuperAdmin();

        $tenantId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if ($tenantId === false || $tenantId === null || $tenantId < 1) {
            $this->session->flash('error', 'Select a valid school to edit.');
            $this->redirect('/super-admin/tenants');
        }

        $tenant = null;
        foreach ($this->tenantManager->allTenants() as $candidate) {
            if ((int)$candidate['id'] === (int)$tenantId) {
                $tenant = $candidate;
                break;
            }
        }
        if ($tenant === null) {
            $this->session->flash('error', 'The selected school could not be found.');
            $this->redirect('/super-admin/tenants');
        }

        $slug = (string)($tenant['slug'] ?? '');
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/i', $slug)) {
            throw new RuntimeException('Unable to edit school information because its tenant slug is invalid.');
        }

        $profileService = new SchoolInformationService(
            BASE_PATH . '/storage/tenants/' . $slug . '/config/school.json'
        );
        $profile = array_replace([
            'name' => (string)($tenant['name'] ?? ''),
            'code' => '',
            'motto' => '',
            'principal' => '',
            'email' => '',
            'phone' => '',
            'address' => '',
        ], $profileService->get());
        $plans = array_values(array_filter(
            array_map(
                fn(array $plan): array => $plan + ['code' => $this->planCode($plan['name'])],
                $this->billing->getAllPlans()
            ),
            static fn(array $plan): bool => (bool)($plan['is_active'] ?? false)
        ));

        return $this->view('super-admin/edit-tenant', [
            'title' => 'Edit School — EBAS Platform',
            'tenant' => $tenant,
            'profile' => $profile,
            'plans' => $plans,
            'success' => $this->session->getFlash('success'),
            'error' => $this->session->getFlash('error'),
        ]);
    }

    public function updateTenantDetails(): void
    {
        $this->requireSuperAdmin();

        $tenantId = filter_var($this->postString('tenant_id'), FILTER_VALIDATE_INT);
        if ($tenantId === false || $tenantId === null || $tenantId < 1) {
            $this->session->flash('error', 'Select a valid school to edit.');
            $this->redirect('/super-admin/tenants');
        }

        $tenant = null;
        foreach ($this->tenantManager->allTenants() as $candidate) {
            if ((int)$candidate['id'] === (int)$tenantId) {
                $tenant = $candidate;
                break;
            }
        }
        if ($tenant === null) {
            $this->session->flash('error', 'The selected school could not be found.');
            $this->redirect('/super-admin/tenants');
        }

        $name = trim($this->postString('name'));
        $code = trim($this->postString('code'));
        $motto = trim($this->postString('motto'));
        $principal = trim($this->postString('principal'));
        $phone = trim($this->postString('phone'));
        $address = trim($this->postString('address'));
        $domain = trim($this->postString('domain'));
        $planCode = $this->postString('plan');
        $editUrl = '/super-admin/tenants/edit?id=' . (int)$tenantId;

        if (
            mb_strlen($name) < 2
            || mb_strlen($name) > 255
            || mb_strlen($code) > 50
            || mb_strlen($motto) > 255
            || mb_strlen($principal) > 200
            || mb_strlen($phone) > 40
            || mb_strlen($address) > 1000
        ) {
            $this->session->flash('error', 'Check the school details and keep each field within its allowed length.');
            $this->redirect($editUrl);
        }

        $currentPlan = strtolower((string)($tenant['plan'] ?? ''));
        $selectedPlan = $this->activePlan($planCode);
        if ($selectedPlan === null && strtolower($planCode) !== $currentPlan) {
            $this->session->flash('error', 'Choose an active plan before saving the school details.');
            $this->redirect($editUrl);
        }
        $currentPlanDetails = $this->billing->getPlanByCode($currentPlan);
        $planChanged = $selectedPlan !== null
            && (!$currentPlanDetails || (int)$currentPlanDetails['id'] !== (int)$selectedPlan['id']);

        try {
            $normalizedDomain = $domain === '' ? null : SslService::normalizeDomain($domain);
        } catch (Throwable $exception) {
            $this->session->flash('error', 'Enter a valid custom domain, or leave it blank to use the platform subdomain.');
            $this->redirect($editUrl);
        }

        $slug = (string)($tenant['slug'] ?? '');
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/i', $slug)) {
            throw new RuntimeException('Unable to update school information because its tenant slug is invalid.');
        }

        $profileService = new SchoolInformationService(
            BASE_PATH . '/storage/tenants/' . $slug . '/config/school.json'
        );
        $previousProfile = array_replace([
            'name' => (string)($tenant['name'] ?? ''),
            'code' => '',
            'motto' => '',
            'principal' => '',
            'email' => '',
            'phone' => '',
            'address' => '',
        ], $profileService->get());
        $setupComplete = $profileService->isSetupComplete();
        $updatedProfile = array_replace($previousProfile, [
            'name' => $name,
            'code' => $code,
            'motto' => $motto,
            'principal' => $principal,
            'phone' => $phone,
            'address' => $address,
        ]);

        try {
            $profileService->save($updatedProfile, $setupComplete);
            if (!$this->tenantManager->updateTenantDetails(
                (int)$tenantId,
                $name,
                $normalizedDomain,
                $planCode
            )) {
                throw new RuntimeException('The selected school no longer exists in the platform registry.');
            }
        } catch (Throwable $exception) {
            try {
                $profileService->save($previousProfile);
            } catch (Throwable $restoreException) {
                throw new RuntimeException(
                    'School details could not be fully restored after an update failure: '
                    . $restoreException->getMessage(),
                    0,
                    $exception
                );
            }
            $this->session->flash('error', 'School details were not saved: ' . $exception->getMessage());
            $this->redirect($editUrl);
        }

        $this->recordSecurityEvent(
            'school.details_updated',
            'info',
            (string)$this->session->get('super_admin_email', ''),
            "Updated platform details for tenant #{$tenantId}."
        );
        $successMessage = 'School details updated successfully.';
        $invoiceResult = $planChanged
            ? $this->generatePlanAssignmentInvoice((int)$tenantId, $planCode)
            : [];
        if (isset($invoiceResult['invoice'])) {
            $successMessage .= " Invoice {$invoiceResult['invoice']['invoice_number']} was generated and is due {$invoiceResult['invoice']['due_date']}.";
        }
        $this->session->flash('success', $successMessage);
        if (isset($invoiceResult['error'])) {
            $this->session->flash('error', 'The school details were saved, but its plan invoice could not be generated: ' . $invoiceResult['error']);
        }
        $this->redirect('/super-admin/tenants');
    }

    /**
     * Show create-tenant form
     */
    public function createTenantForm(): string
    {
        $this->requireSuperAdmin();
        $plans = array_map(
            fn(array $plan): array => $plan + ['code' => $this->planCode($plan['name'])],
            $this->billing->getAllPlans()
        );

        return $this->view('super-admin/create-tenant', [
            'title' => 'Add New School — EBAS Platform',
            'plans' => $plans,
            'error' => $this->session->getFlash('error'),
        ]);
    }

    /**
     * Handle create-tenant form submission
     */
    public function createTenant(): void
    {
        $this->requireSuperAdmin();

        $name     = trim($_POST['name'] ?? '');
        $slug     = strtolower(preg_replace('/[^a-z0-9]+/i', '-', trim($_POST['slug'] ?? '')));
        $plan     = $this->postString('plan') ?: 'free_trial';
        $adminName = trim($this->postString('admin_name'));
        $adminEmail = strtolower(trim($this->postString('admin_email')));
        $phone = trim($this->postString('phone'));
        $dbHost   = trim($_POST['db_host'] ?? 'localhost');
        $dbUser   = trim($_POST['db_username'] ?? 'root');
        $dbPass   = $_POST['db_password'] ?? '';

        if (!$this->validSchoolDetails($name, $slug, $adminName, $adminEmail)) {
            $this->session->flash('error', 'Enter a valid school name, URL slug, school administrator name, and login email.');
            $this->redirect('/super-admin/tenants/create');
        }

        $selectedPlan = $this->activePlan($plan);
        if ($selectedPlan === null) {
            $this->session->flash('error', 'Choose an active plan before creating the school.');
            $this->redirect('/super-admin/tenants/create');
        }

        try {
            $result = $this->provisionSchool([
                'name' => $name,
                'slug' => $slug,
                'plan' => $plan,
                'admin_name' => $adminName,
                'admin_email' => $adminEmail,
                'phone' => $phone,
                'db_host' => $dbHost,
                'db_username' => $dbUser,
                'db_password' => $dbPass,
            ]);
            $guideDelivery = $this->userGuideEmails->send(
                $adminEmail,
                $adminName,
                'Superadmin',
                $name,
                $slug
            );
            $this->recordSecurityEvent(
                'school.created',
                'success',
                (string)$this->session->get('super_admin_email', ''),
                "Created tenant #{$result['tenant_id']} ({$slug})."
            );
            $invoiceResult = $this->generatePlanAssignmentInvoice((int)$result['tenant_id'], $plan);
            $successMessage = "School '{$name}' created successfully. Access: {$slug}.yoursaas.com";
            if (isset($invoiceResult['invoice'])) {
                $successMessage .= " Invoice {$invoiceResult['invoice']['invoice_number']} was generated and is due {$invoiceResult['invoice']['due_date']}.";
            }
            $successMessage .= !empty($guideDelivery['success'])
                ? ' The full system guide was emailed to the school administrator.'
                : ' The school was created, but its guide email was not sent: ' . (string)($guideDelivery['message'] ?? 'Email delivery failed.');
            $this->session->flash('success', $successMessage);
            if (isset($invoiceResult['error'])) {
                $this->session->flash('error', 'The school was created, but its plan invoice could not be generated: ' . $invoiceResult['error']);
            }
            $this->session->flash('credential', [
                'school' => $name,
                'email' => $adminEmail,
                'password' => $result['temporary_password'],
            ]);
        } catch (Throwable $e) {
            $this->session->flash('error', 'Failed to create school: ' . $e->getMessage());
        }

        $this->redirect('/super-admin/tenants');
    }

    public function registrationForm(): string
    {
        $plans = array_map(
            fn(array $plan): array => $plan + ['code' => $this->planCode($plan['name'])],
            $this->billing->getAllPlans()
        );
        try {
            $companyDetails = $this->platformSettings->get();
        } catch (Throwable $exception) {
            error_log('Unable to load public company details: ' . $exception->getMessage());
            $companyDetails = $this->platformSettings->defaults();
        }

        return $this->view('school-registration', [
            'title' => 'Register Your School',
            'plans' => $plans,
            'companyDetails' => $companyDetails,
            'error' => $this->session->getFlash('error'),
            'success' => $this->session->getFlash('success'),
        ]);
    }

    public function submitRegistration(): void
    {
        $schoolName = trim($this->postString('school_name'));
        $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', trim($this->postString('slug'))));
        $adminName = trim($this->postString('admin_name'));
        $adminEmail = strtolower(trim($this->postString('admin_email')));
        $planCode = $this->postString('plan');
        $studentCount = filter_var($this->postString('student_count'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0, 'max_range' => 1000000],
        ]);
        $teacherCount = filter_var($this->postString('teacher_count'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0, 'max_range' => 100000],
        ]);
        $schoolLocation = trim($this->postString('school_location'));
        $contactPerson = trim($this->postString('contact_person'));
        $contactPhone = trim($this->postString('contact_phone'));
        $phoneDigits = preg_replace('/\D+/', '', $contactPhone) ?? '';

        if (!$this->validSchoolDetails($schoolName, $slug, $adminName, $adminEmail)) {
            $this->session->flash('error', 'Complete all school and administrator fields with valid details.');
            $this->redirect('/register-school');
        }

        if ($studentCount === false || $teacherCount === false
            || mb_strlen($schoolLocation) < 2 || mb_strlen($schoolLocation) > 255
            || mb_strlen($contactPerson) < 2 || mb_strlen($contactPerson) > 200
            || preg_match('/^\+?[0-9][0-9\s().-]*$/D', $contactPhone) !== 1
            || strlen($contactPhone) > 30
            || strlen($phoneDigits) < 7 || strlen($phoneDigits) > 15) {
            $this->session->flash('error', 'Provide valid student and teacher counts, the school location, and the school contact person\'s name and phone number.');
            $this->redirect('/register-school');
        }

        $plan = $this->activePlan($planCode);
        if ($plan === null) {
            $this->session->flash('error', 'Choose an available school plan.');
            $this->redirect('/register-school');
        }

        try {
            $this->registrations->create([
                'school_name' => $schoolName,
                'slug' => $slug,
                'admin_name' => $adminName,
                'admin_email' => $adminEmail,
                'student_count' => $studentCount,
                'teacher_count' => $teacherCount,
                'school_location' => $schoolLocation,
                'contact_person' => $contactPerson,
                'contact_phone' => $contactPhone,
                'plan_code' => $planCode,
                'plan_name' => (string)$plan['name'],
            ]);
            $this->session->flash('success', 'Your school registration has been submitted. It will be reviewed by the platform administrator before an account is created.');
        } catch (Throwable $e) {
            error_log('Public school registration submission failed: ' . $e->getMessage());
            $this->session->flash('error', 'Registration could not be saved right now. Please try again later or contact support.');
        }
        $this->redirect('/register-school');
    }

    public function registrations(): string
    {
        $this->requireSuperAdmin();
        return $this->view('super-admin/registrations', [
            'title' => 'School Registrations — EBAS Platform',
            'requests' => $this->registrations->pending(),
            'success' => $this->session->getFlash('success'),
            'error' => $this->session->getFlash('error'),
            'credential' => $this->session->getFlash('credential'),
        ]);
    }

    public function approveRegistration(): void
    {
        $this->requireSuperAdmin();
        $id = filter_var($this->postString('request_id'), FILTER_VALIDATE_INT);
        if ($id === false || $id === null || $id < 1 || !$this->registrations->claim((int)$id)) {
            $this->session->flash('error', 'This registration is no longer pending. Refresh the queue and try again.');
            $this->redirect('/super-admin/registrations');
        }

        $request = $this->registrations->find((int)$id);
        if ($request === null) {
            $this->registrations->finish((int)$id, 'pending', (string)$this->session->get('super_admin_email'));
            $this->session->flash('error', 'The registration could not be found.');
            $this->redirect('/super-admin/registrations');
        }

        $plan = $this->activePlan((string)$request['plan_code']);
        if ($plan === null) {
            $this->registrations->finish((int)$id, 'pending', (string)$this->session->get('super_admin_email'));
            $this->session->flash('error', 'The selected plan is no longer active. Reactivate it before approving this request.');
            $this->redirect('/super-admin/registrations');
        }

        try {
            $result = $this->provisionSchool([
                'name' => (string)$request['school_name'],
                'slug' => (string)$request['slug'],
                'plan' => (string)$request['plan_code'],
                'admin_name' => (string)$request['admin_name'],
                'admin_email' => (string)$request['admin_email'],
                'phone' => '',
                'db_host' => $_ENV['DB_HOST'] ?? 'localhost',
                'db_username' => $_ENV['DB_USERNAME'] ?? 'root',
                'db_password' => $_ENV['DB_PASSWORD'] ?? '',
                'registration_approval' => true,
            ]);
        } catch (Throwable $e) {
            $this->registrations->finish((int)$id, 'pending', (string)$this->session->get('super_admin_email'));
            $this->session->flash('error', 'School provisioning failed: ' . $e->getMessage());
            $this->redirect('/super-admin/registrations');
        }

        $guideDelivery = $this->userGuideEmails->send(
            (string)$request['admin_email'],
            (string)$request['admin_name'],
            'Superadmin',
            (string)$request['school_name'],
            (string)$request['slug']
        );

        try {
            $this->registrations->finish(
                (int)$id,
                'approved',
                (string)$this->session->get('super_admin_email'),
                (int)$result['tenant_id']
            );
        } catch (Throwable $e) {
            $this->session->flash('credential', [
                'school' => (string)$request['school_name'],
                'email' => (string)$request['admin_email'],
                'password' => $result['temporary_password'],
            ]);
            $this->session->flash('error', 'The school was provisioned, but the request status could not be finalized. Contact support with the new school slug. ' . $e->getMessage());
            $this->redirect('/super-admin/registrations');
        }

        $this->recordSecurityEvent(
            'registration.approved',
            'success',
            (string)$this->session->get('super_admin_email', ''),
            "Approved registration #{$id} and provisioned tenant #{$result['tenant_id']}."
        );
        $successMessage = "School '{$request['school_name']}' approved and provisioned.";
        $invoiceResult = $this->generatePlanAssignmentInvoice(
            (int)$result['tenant_id'],
            (string)$request['plan_code']
        );
        if (isset($invoiceResult['invoice'])) {
            $successMessage .= " Invoice {$invoiceResult['invoice']['invoice_number']} was generated and is due {$invoiceResult['invoice']['due_date']}.";
        } elseif (isset($invoiceResult['error'])) {
            $this->session->flash(
                'error',
                'The school was approved, but its plan invoice could not be generated: ' . $invoiceResult['error']
            );
        }
        $successMessage .= !empty($guideDelivery['success'])
            ? ' The full system guide was emailed to the school administrator.'
            : ' The school guide email was not sent: ' . (string)($guideDelivery['message'] ?? 'Email delivery failed.');
        $this->session->flash('success', $successMessage);
        $this->session->flash('credential', [
            'school' => (string)$request['school_name'],
            'email' => (string)$request['admin_email'],
            'password' => $result['temporary_password'],
        ]);
        $this->redirect('/super-admin/registrations');
    }

    public function rejectRegistration(): void
    {
        $this->requireSuperAdmin();
        $id = filter_var($this->postString('request_id'), FILTER_VALIDATE_INT);
        if ($id === false || $id === null || $id < 1 || !$this->registrations->claim((int)$id)) {
            $this->session->flash('error', 'This registration is no longer pending. Refresh the queue and try again.');
            $this->redirect('/super-admin/registrations');
        }

        try {
            $this->registrations->finish(
                (int)$id,
                'rejected',
                (string)$this->session->get('super_admin_email')
            );
            $this->session->flash('success', 'Registration rejected. No school account or database was created.');
        } catch (Throwable $e) {
            $this->registrations->finish((int)$id, 'pending', (string)$this->session->get('super_admin_email'));
            $this->session->flash('error', 'Registration could not be rejected: ' . $e->getMessage());
        }
        $this->redirect('/super-admin/registrations');
    }

    /**
     * Toggle tenant active status
     */
    public function toggleTenant(): void
    {
        $this->requireSuperAdmin();

        $id     = (int)($_POST['id'] ?? 0);
        $active = (int)($_POST['is_active'] ?? 0);

        // Direct registry update
        $provisioner = new \E2060\Services\TenantProvisioningService();
        $provisioner->setActive($id, (bool)$active);

        $this->recordSecurityEvent(
            'school.status_changed',
            'info',
            (string)$this->session->get('super_admin_email', ''),
            "Changed tenant #{$id} active status to " . ($active ? 'active.' : 'inactive.')
        );
        $this->session->flash('success', 'School status updated.');
        $this->redirect('/super-admin/tenants');
    }

    public function deleteTenant(): void
    {
        $this->requireSuperAdmin();

        $tenantId = filter_var($this->postString('tenant_id'), FILTER_VALIDATE_INT);
        if ($tenantId === false || $tenantId === null || $tenantId < 1) {
            $this->session->flash('error', 'Select a valid school to delete.');
            $this->redirect('/super-admin/tenants');
        }

        if (!$this->tenantManager->deleteTenantRecord($tenantId)) {
            $this->session->flash('error', 'The selected school no longer exists in the platform registry.');
            $this->redirect('/super-admin/tenants');
        }

        $this->recordSecurityEvent(
            'school.deleted',
            'warning',
            (string)$this->session->get('super_admin_email', ''),
            "Removed tenant #{$tenantId} from the platform registry."
        );
        $this->session->flash(
            'success',
            'The school was permanently removed from the platform registry. Its school database and stored files were preserved; linked billing and analytics records were deleted.'
        );
        $this->redirect('/super-admin/tenants');
    }

    public function resetSchoolAdminPassword(): void
    {
        $this->requireSuperAdmin();
        $tenantId = filter_var($this->postString('tenant_id'), FILTER_VALIDATE_INT);
        if ($tenantId === false || $tenantId === null || $tenantId < 1) {
            $this->session->flash('error', 'Select a valid school before resetting its administrator password.');
            $this->redirect('/super-admin/tenants');
        }

        $tenant = null;
        foreach ($this->tenantManager->allTenants() as $candidate) {
            if ((int)$candidate['id'] === (int)$tenantId) {
                $tenant = $candidate;
                break;
            }
        }
        if ($tenant === null) {
            $this->session->flash('error', 'The selected school could not be found.');
            $this->redirect('/super-admin/tenants');
        }

        try {
            $email = trim($this->getSchoolEmail($tenant));
        } catch (Throwable $exception) {
            $this->session->flash('error', 'Could not read the saved school email. Verify the school contact details before resetting the administrator password.');
            $this->redirect('/super-admin/tenants');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->session->flash('error', 'This school has no valid saved email address. Update its school email before resetting the administrator password.');
            $this->redirect('/super-admin/tenants');
        }

        try {
            $temporaryPassword = (new \E2060\Services\TenantProvisioningService())
                ->resetSchoolAdminPassword($tenant, $email);
        } catch (Throwable $exception) {
            $this->session->flash('error', 'Could not reset the school administrator password: ' . $exception->getMessage());
            $this->redirect('/super-admin/tenants');
        }

        $this->recordSecurityEvent(
            'school_admin.password_reset',
            'warning',
            (string)$this->session->get('super_admin_email', ''),
            "Reset the school administrator password for tenant #{$tenantId}."
        );
        $schoolName = (string)($tenant['name'] ?? 'your school');
        $escapedSchool = htmlspecialchars($schoolName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $escapedEmail = htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $escapedPassword = htmlspecialchars($temporaryPassword, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $emailBody = '<p>Hello,</p>'
            . '<p>The school administrator password for <strong>' . $escapedSchool . '</strong> was reset by the platform administrator.</p>'
            . '<p>Login email: <strong>' . $escapedEmail . '</strong><br>'
            . 'Temporary password: <code>' . $escapedPassword . '</code></p>'
            . '<p>Sign in through your school login page. You will be required to change this temporary password before continuing.</p>'
            . '<p>If you did not expect this reset, contact your school administrator or platform support.</p>';

        $delivery = ['success' => false, 'configured' => false];
        try {
            $delivery = $this->emailService->send(
                $email,
                'Your school administrator password was reset',
                $emailBody
            );
        } catch (Throwable $exception) {
            error_log('School administrator password reset email failed for tenant ' . (int)$tenantId . ': ' . $exception->getMessage());
        }

        $this->session->flash('credential', [
            'school' => $schoolName,
            'email' => $email,
            'password' => $temporaryPassword,
            'action' => 'password_reset',
        ]);
        if (!empty($delivery['success'])) {
            $this->session->flash('success', "A temporary password was emailed to {$email}. Copy it below if needed; it must be changed at the next login.");
        } else {
            $reason = empty($delivery['configured'])
                ? 'SMTP email is not enabled or configured.'
                : 'SMTP delivery failed; check the application logs.';
            $this->session->flash('error', "The password was reset, but the email to {$email} was not sent. {$reason} Copy the temporary password below and share it securely.");
        }
        $this->redirect('/super-admin/tenants');
    }

    // ----------------------------------------------------------------
    // Billing & Payments
    // ----------------------------------------------------------------

    public function settings(): string
    {
        $this->requireSuperAdmin();
        $settingsError = null;
        try {
            $settings = $this->platformSettings->get();
        } catch (Throwable $exception) {
            error_log('Unable to load platform settings: ' . $exception->getMessage());
            $settings = $this->platformSettings->defaults();
            $settingsError = 'Platform settings storage is unavailable. Apply the latest registry migrations and verify the database connection.';
        }

        return $this->view('super-admin/settings', [
            'title' => 'Platform Settings — EBAS',
            'settings' => $settings,
            'success' => $this->session->getFlash('success'),
            'error' => $this->session->getFlash('error'),
            'settingsError' => $settingsError,
        ]);
    }

    public function savePlatformSettings(): void
    {
        $this->requireSuperAdmin();

        $limits = [
            'company_name' => 120,
            'company_email' => 254,
            'support_email' => 254,
            'support_phone' => 40,
            'company_address' => 500,
            'company_website' => 255,
            'business_registration' => 100,
            'mpesa_paybill' => 40,
            'mpesa_account_name' => 120,
            'mpesa_phone' => 40,
        ];
        $settings = [];
        foreach ($limits as $key => $maximumLength) {
            $value = trim($this->postString($key));
            if (mb_strlen($value) > $maximumLength) {
                $this->session->flash('error', ucfirst(str_replace('_', ' ', $key)) . ' is too long.');
                $this->redirect('/super-admin/settings');
            }
            $settings[$key] = $value;
        }

        if ($settings['company_name'] === '') {
            $this->session->flash('error', 'Company name is required.');
            $this->redirect('/super-admin/settings');
        }
        foreach (['company_email', 'support_email'] as $emailField) {
            if ($settings[$emailField] !== '' && filter_var($settings[$emailField], FILTER_VALIDATE_EMAIL) === false) {
                $this->session->flash('error', 'Enter a valid ' . str_replace('_', ' ', $emailField) . '.');
                $this->redirect('/super-admin/settings');
            }
        }
        if (
            $settings['company_website'] !== ''
            && (
                filter_var($settings['company_website'], FILTER_VALIDATE_URL) === false
                || !in_array(strtolower((string)parse_url($settings['company_website'], PHP_URL_SCHEME)), ['http', 'https'], true)
            )
        ) {
            $this->session->flash('error', 'Enter a valid company website starting with http:// or https://.');
            $this->redirect('/super-admin/settings');
        }
        if (
            $settings['mpesa_paybill'] !== ''
            && !preg_match('/^[A-Za-z0-9][A-Za-z0-9 -]{0,39}$/D', $settings['mpesa_paybill'])
        ) {
            $this->session->flash('error', 'Enter a valid Paybill identifier.');
            $this->redirect('/super-admin/settings');
        }

        $dueDays = filter_var($this->postString('invoice_due_days'), FILTER_VALIDATE_INT);
        if ($dueDays === false || $dueDays < 1 || $dueDays > 90) {
            $this->session->flash('error', 'Invoice due days must be between 1 and 90.');
            $this->redirect('/super-admin/settings');
        }
        $settings['invoice_due_days'] = (string)$dueDays;

        try {
            $this->platformSettings->save(
                $settings,
                (string)$this->session->get('super_admin_email', '')
            );
            $this->session->flash('success', 'Platform company, invoice, and payment settings were saved.');
        } catch (Throwable $exception) {
            error_log('Unable to save platform settings: ' . $exception->getMessage());
            $this->session->flash('error', 'Platform settings could not be saved. Apply the latest registry migrations and verify the database connection.');
        }
        $this->redirect('/super-admin/settings');
    }

    public function security(): string
    {
        $this->requireSuperAdmin();
        $period = is_string($_GET['period'] ?? null) ? $_GET['period'] : '7d';
        $outcome = is_string($_GET['outcome'] ?? null) ? $_GET['outcome'] : 'all';
        $search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
        $securityError = null;

        try {
            $dashboard = $this->platformSecurity->dashboard($period, $outcome, $search);
        } catch (Throwable $exception) {
            error_log('Unable to load platform security monitor: ' . $exception->getMessage());
            $dashboard = [
                'summary' => [],
                'events' => [],
                'total' => 0,
                'period' => in_array($period, ['24h', '7d', '30d', 'all'], true) ? $period : '7d',
                'outcome' => in_array($outcome, ['all', 'success', 'failure', 'warning', 'info'], true) ? $outcome : 'all',
                'search' => mb_substr($search, 0, 100),
                'checks' => [],
            ];
            $securityError = 'Security monitoring storage is unavailable. Apply the latest registry migrations and verify the database connection.';
        }

        return $this->view('super-admin/security', [
            'title' => 'Security Monitor — EBAS',
            'dashboard' => $dashboard,
            'securityError' => $securityError,
            'success' => $this->session->getFlash('success'),
            'error' => $this->session->getFlash('error'),
        ]);
    }

    public function blockSecurityIp(): void
    {
        $this->requireSuperAdmin();
        $ipAddress = is_string($_POST['ip_address'] ?? null) ? trim($_POST['ip_address']) : '';
        $reason = is_string($_POST['reason'] ?? null) ? trim($_POST['reason']) : '';
        $durationHours = filter_var($_POST['duration_hours'] ?? null, FILTER_VALIDATE_INT);

        try {
            if ($durationHours === false) {
                throw new \InvalidArgumentException('Choose a valid block duration.');
            }
            $this->platformSecurity->blockIp(
                $ipAddress,
                $reason,
                $durationHours,
                (string)$this->session->get('super_admin_email', '')
            );
            $this->session->flash('success', "Sign-in attempts from {$ipAddress} are blocked temporarily.");
        } catch (\InvalidArgumentException $exception) {
            $this->session->flash('error', $exception->getMessage());
        } catch (Throwable $exception) {
            error_log('Unable to block security IP address: ' . $exception->getMessage());
            $this->session->flash('error', 'The IP address could not be blocked. Verify security storage and try again.');
        }

        $this->redirect('/super-admin/security');
    }

    public function unblockSecurityIp(): void
    {
        $this->requireSuperAdmin();
        $ipAddress = is_string($_POST['ip_address'] ?? null) ? trim($_POST['ip_address']) : '';

        try {
            $this->platformSecurity->unblockIp(
                $ipAddress,
                (string)$this->session->get('super_admin_email', '')
            );
            $this->session->flash('success', "The sign-in block for {$ipAddress} was removed.");
        } catch (\InvalidArgumentException | RuntimeException $exception) {
            $this->session->flash('error', $exception->getMessage());
        } catch (Throwable $exception) {
            error_log('Unable to unblock security IP address: ' . $exception->getMessage());
            $this->session->flash('error', 'The IP address could not be unblocked. Verify security storage and try again.');
        }

        $this->redirect('/super-admin/security');
    }

    /**
     * Show billing dashboard
     */
    public function billing(): string
    {
        $this->requireSuperAdmin();

        $payments      = $this->billing->getRecentPaymentsForAdmin();
        $invoices      = $this->billing->getInvoicesForAdmin();
        $subscriptions = $this->billing->getSubscriptionsForAdmin();
        $summary       = $this->billing->getBillingSummary();
        $tenants       = $this->tenantManager->allTenants();

        return $this->view('super-admin/billing', [
            'title'         => 'Billing & Payments — EBAS Platform',
            'payments'      => $payments,
            'invoices'      => $invoices,
            'subscriptions' => $subscriptions,
            'summary'       => $summary,
            'tenants'       => $tenants,
            'invoiceDueDays' => $this->invoiceDueDays(),
            'success'       => $this->session->getFlash('success'),
            'error'         => $this->session->getFlash('error'),
        ]);
    }

    public function tenantBilling(): string
    {
        $this->requireSuperAdmin();

        $tenantId = filter_var($_GET['tenantId'] ?? null, FILTER_VALIDATE_INT);
        if ($tenantId === false || $tenantId === null || $tenantId < 1) {
            return \E2060\Core\ErrorPage::respond(404, 'The requested school billing record could not be found.', [
                'title' => 'School not found',
                'primary_action' => '/super-admin/billing',
                'primary_label' => 'Back to billing',
            ]);
        }

        $tenant = null;
        foreach ($this->tenantManager->allTenants() as $candidate) {
            if ((int)$candidate['id'] === (int)$tenantId) {
                $tenant = [
                    'id' => (int)$candidate['id'],
                    'name' => (string)$candidate['name'],
                    'slug' => (string)$candidate['slug'],
                    'plan' => (string)($candidate['plan'] ?? ''),
                ];
                break;
            }
        }
        if ($tenant === null) {
            return \E2060\Core\ErrorPage::respond(404, 'The requested school billing record could not be found.', [
                'title' => 'School not found',
                'primary_action' => '/super-admin/billing',
                'primary_label' => 'Back to billing',
            ]);
        }

        return $this->view('super-admin/tenant-billing', [
            'title' => 'School Billing — ' . $tenant['name'],
            'school' => $tenant,
            'subscription' => $this->billing->getActiveSubscription((int)$tenantId),
            'invoices' => $this->billing->getInvoicesForTenant((int)$tenantId),
            'payments' => $this->billing->getSchoolSubscriptionPayments((int)$tenantId),
            'paymentDue' => $this->billing->hasPaymentDue((int)$tenantId),
        ]);
    }

    public function markInvoicePaid(): void
    {
        $this->requireSuperAdmin();

        $invoiceId = filter_var($this->postString('invoice_id'), FILTER_VALIDATE_INT);
        if ($invoiceId === false || $invoiceId === null || $invoiceId < 1) {
            $this->session->flash('error', 'Choose a valid invoice.');
            $this->redirect('/super-admin/billing');
        }

        try {
            $invoice = $this->billing->markInvoicePaid((int)$invoiceId);
            $this->recordSecurityEvent(
                'billing.invoice_marked_paid',
                'info',
                (string)$this->session->get('super_admin_email', ''),
                "Marked invoice {$invoice['invoice_number']} paid for tenant #{$invoice['tenant_id']}; recorded payment #{$invoice['payment_id']}."
            );
            $this->session->flash(
                'success',
                "Invoice {$invoice['invoice_number']} marked paid and recorded as a manual payment."
            );
        } catch (\DomainException|\InvalidArgumentException $exception) {
            $this->session->flash('error', $exception->getMessage());
        } catch (Throwable $exception) {
            error_log('Unable to mark billing invoice paid: ' . $exception->getMessage());
            $this->session->flash('error', 'The invoice could not be marked paid. Please try again.');
        }

        $this->redirect('/super-admin/billing');
    }

    public function issueInvoice(): void
    {
        $this->requireSuperAdmin();

        $tenantId = filter_var($this->postString('tenant_id'), FILTER_VALIDATE_INT);
        $dueDays = filter_var($this->postString('due_days'), FILTER_VALIDATE_INT);
        if ($tenantId === false || $tenantId === null || $tenantId < 1) {
            $this->session->flash('error', 'Select a valid school before issuing an invoice.');
            $this->redirect('/super-admin/billing');
        }
        if ($dueDays === false || $dueDays === null || $dueDays < 1 || $dueDays > 90) {
            $this->session->flash('error', 'Set an invoice due date between 1 and 90 days.');
            $this->redirect('/super-admin/billing');
        }

        try {
            $invoice = $this->billing->issueInvoiceForTenant((int)$tenantId, (int)$dueDays);
            $this->recordSecurityEvent(
                'billing.invoice_issued',
                'info',
                (string)$this->session->get('super_admin_email', ''),
                "Issued or reused invoice {$invoice['invoice_number']} for tenant #{$tenantId}."
            );
            $this->session->flash(
                'success',
                "Invoice {$invoice['invoice_number']} is available to the school and due {$invoice['due_date']}."
            );
        } catch (Throwable $exception) {
            $this->session->flash('error', 'The invoice could not be issued: ' . $exception->getMessage());
        }

        $this->redirect('/super-admin/billing');
    }

    public function issueInvoicesForAllAssignedPlans(): void
    {
        $this->requireSuperAdmin();

        try {
            $report = $this->billing->issueMissingInvoicesForAssignedPlans($this->invoiceDueDays());
        } catch (Throwable $exception) {
            $this->session->flash('error', 'Invoices could not be generated for assigned plans: ' . $exception->getMessage());
            $this->redirect('/super-admin/billing');
        }

        $this->recordSecurityEvent(
            'billing.invoice_batch',
            'info',
            (string)$this->session->get('super_admin_email', ''),
            sprintf(
                'Generated %d invoices; %d were already present and %d free plans were skipped.',
                count($report['issued']),
                count($report['already_invoiced']),
                count($report['free_plans'])
            )
        );
        $this->session->flash(
            'success',
            sprintf(
                'Generated %d invoice(s). %d school(s) already had an invoice; %d free-plan school(s) were skipped.',
                count($report['issued']),
                count($report['already_invoiced']),
                count($report['free_plans'])
            )
        );

        $problems = [];
        foreach ($report['failed'] as $failure) {
            $problems[] = $failure['school'] . ': ' . $failure['reason'];
        }
        foreach ($report['unknown_plans'] as $unknown) {
            $problems[] = $unknown['school'] . ': unknown assigned plan "' . $unknown['plan'] . '"';
        }
        if ($problems !== []) {
            $visibleProblems = array_slice($problems, 0, 5);
            $remaining = count($problems) - count($visibleProblems);
            $details = implode('; ', $visibleProblems);
            if ($remaining > 0) {
                $details .= "; and {$remaining} more issue(s)";
            }
            $this->session->flash('error', 'Some plan invoices need attention: ' . $details);
        }

        $this->redirect('/super-admin/billing');
    }

    public function plans(): string
    {
        $this->requireSuperAdmin();

        return $this->view('super-admin/plans', [
            'title' => 'Plan Management — EBAS Platform',
            'plans' => $this->billing->getPlansForAdmin(),
            'success' => $this->session->getFlash('success'),
            'error' => $this->session->getFlash('error'),
        ]);
    }

    public function updatePlan(): void
    {
        $this->requireSuperAdmin();

        $planId = filter_var($this->postString('plan_id'), FILTER_VALIDATE_INT);
        if ($planId === false || $planId === null || $planId < 1 || !$this->billing->getPlan((int)$planId)) {
            $this->session->flash('error', 'Select a valid plan to update.');
            $this->redirect('/super-admin/plans');
        }

        $description = trim($this->postString('description'));
        if (strlen($description) > 255) {
            $this->session->flash('error', 'Plan description must be 255 characters or fewer.');
            $this->redirect('/super-admin/plans');
        }

        $featuresText = str_replace("\r", '', $this->postString('features'));
        $features = array_values(array_filter(
            array_map('trim', explode("\n", $featuresText)),
            static fn(string $feature): bool => $feature !== ''
        ));
        $oversizedFeatures = array_filter($features, static fn(string $feature): bool => strlen($feature) > 255);
        if (count($features) > 50 || $oversizedFeatures !== []) {
            $this->session->flash('error', 'Enter no more than 50 features, with each feature at most 255 characters.');
            $this->redirect('/super-admin/plans');
        }

        try {
            $this->billing->updatePlan(
                (int)$planId,
                $description === '' ? null : $description,
                $this->validatePlanPrice($this->postString('price_monthly')),
                $this->validatePlanPrice($this->postString('price_annually')),
                $this->validatePlanPrice($this->postString('setup_fee')),
                $this->validatePlanLimit($this->postString('max_students'), 'student'),
                $this->validatePlanLimit($this->postString('max_users'), 'user'),
                $this->validatePlanLimit($this->postString('max_storage_gb'), 'storage'),
                $features,
                $this->postString('is_active') === '1'
            );
        } catch (\InvalidArgumentException $e) {
            $this->session->flash('error', $e->getMessage());
            $this->redirect('/super-admin/plans');
        }

        $this->recordSecurityEvent(
            'plan.updated',
            'info',
            (string)$this->session->get('super_admin_email', ''),
            "Updated billing plan #{$planId}."
        );
        $this->session->flash('success', 'Plan pricing and limits updated.');
        $this->redirect('/super-admin/plans');
    }

    public function deletePlan(): void
    {
        $this->requireSuperAdmin();

        $planId = filter_var($this->postString('plan_id'), FILTER_VALIDATE_INT);
        if ($planId === false || $planId === null || $planId < 1 || !$this->billing->getPlan((int)$planId)) {
            $this->session->flash('error', 'Select a valid plan to delete.');
            $this->redirect('/super-admin/plans');
        }

        try {
            $this->billing->deletePlan((int)$planId);
            $this->recordSecurityEvent(
                'plan.deleted',
                'warning',
                (string)$this->session->get('super_admin_email', ''),
                "Deleted billing plan #{$planId}."
            );
            $this->session->flash('success', 'Plan deleted.');
        } catch (\RuntimeException $e) {
            $this->session->flash('error', $e->getMessage());
        }

        $this->redirect('/super-admin/plans');
    }

    /**
     * Record M-Pesa payment from SMS
     */
    public function recordPayment(): void
    {
        $this->requireSuperAdmin();

        $tenantId      = (int)($_POST['tenant_id'] ?? 0);
        $mpesaMessage  = trim($_POST['mpesa_message'] ?? '');

        if ($tenantId === 0 || $mpesaMessage === '') {
            $this->session->flash('error', 'Please select a school and paste the M-Pesa message.');
            $this->redirect('/super-admin/billing');
        }

        // Parse M-Pesa SMS
        $parsed = $this->billing->parseMpesaSms($mpesaMessage);

        if (!$parsed) {
            $this->session->flash('error', 'Could not parse M-Pesa message. Please check the format.');
            $this->redirect('/super-admin/billing');
        }

        // Get or create subscription
        $subscription = $this->billing->getActiveSubscription($tenantId);
        if (!$subscription) {
            // Create trial subscription
            $subscriptionId = $this->billing->createSubscription($tenantId, 1, 'monthly');
        } else {
            $subscriptionId = (int)$subscription['id'];
        }

        try {
            $this->billing->recordMpesaPayment(
                $tenantId,
                $subscriptionId,
                $parsed['amount'],
                $parsed['code'],
                $parsed['phone'] ?? 'N/A',
                $parsed['message'],
                'mpesa_till'
            );

            $this->recordSecurityEvent(
                'billing.payment_recorded',
                'info',
                (string)$this->session->get('super_admin_email', ''),
                "Recorded a KES {$parsed['amount']} payment for tenant #{$tenantId}."
            );
            $this->session->flash('success', "Payment recorded: KES {$parsed['amount']} (Code: {$parsed['code']})");
        } catch (\Throwable $e) {
            $this->session->flash('error', 'Failed to record payment: ' . $e->getMessage());
        }

        $this->redirect('/super-admin/billing');
    }

    public function analytics(): string
    {
        $this->requireSuperAdmin();
        $usage = $this->analytics->getAllTenantsUsage();

        return $this->view('super-admin/analytics', [
            'title' => 'Platform Analytics — EBAS Platform',
            'usage' => $usage,
            'success' => $this->session->getFlash('success'),
            'error' => $this->session->getFlash('error'),
        ]);
    }

    public function backups(): string
    {
        $this->requireSuperAdmin();
        $tenants = $this->tenantManager->allTenants();
        foreach ($tenants as &$tenant) {
            $tenant['backups'] = $this->backups->listBackups($tenant['slug']);
        }
        unset($tenant);

        return $this->view('super-admin/backups', [
            'title' => 'School Backups — EBAS Platform',
            'tenants' => $tenants,
            'success' => $this->session->getFlash('success'),
            'error' => $this->session->getFlash('error'),
        ]);
    }

    public function createBackup(): void
    {
        $this->requireSuperAdmin();
        $tenantId = (int)($_POST['tenant_id'] ?? 0);
        $tenant = null;
        foreach ($this->tenantManager->allTenants() as $candidate) {
            if ((int)$candidate['id'] === $tenantId) {
                $tenant = $candidate;
                break;
            }
        }

        if ($tenant === null) {
            $this->session->flash('error', 'Select a valid school before creating a backup.');
            $this->redirect('/super-admin/backups');
        }

        $result = $this->backups->backupSchool($tenant['slug'], $tenant['db_name'], $tenant);
        $failures = [];
        if (isset($result['db_error'])) {
            $failures[] = 'Database: ' . $result['db_error'];
        }
        if (isset($result['files_error'])) {
            $failures[] = 'Files: ' . $result['files_error'];
        }

        if ($failures === []) {
            $this->recordSecurityEvent(
                'backup.created',
                'success',
                (string)$this->session->get('super_admin_email', ''),
                "Created a backup for tenant #{$tenantId} ({$tenant['slug']})."
            );
            $this->session->flash('success', "Backup created for {$tenant['name']}.");
        } else {
            $this->recordSecurityEvent(
                'backup.incomplete',
                'warning',
                (string)$this->session->get('super_admin_email', ''),
                "Backup for tenant #{$tenantId} was incomplete."
            );
            $this->session->flash('error', 'Backup was incomplete: ' . implode(' | ', $failures));
        }
        $this->redirect('/super-admin/backups');
    }

    public function domains(): string
    {
        $this->requireSuperAdmin();
        $tenants = $this->tenantManager->allTenants();
        foreach ($tenants as &$tenant) {
            $tenant['certificate'] = empty($tenant['domain'])
                ? ['status' => 'not configured', 'expires_at' => null]
                : $this->ssl->certificateStatus($tenant['domain']);
        }
        unset($tenant);

        return $this->view('super-admin/domains', [
            'title' => 'Domains & SSL — EBAS Platform',
            'tenants' => $tenants,
            'success' => $this->session->getFlash('success'),
            'error' => $this->session->getFlash('error'),
        ]);
    }

    public function updateDomain(): void
    {
        $this->requireSuperAdmin();
        $tenantId = (int)($_POST['tenant_id'] ?? 0);
        $domain = trim($_POST['domain'] ?? '');
        $tenant = null;
        foreach ($this->tenantManager->allTenants() as $candidate) {
            if ((int)$candidate['id'] === $tenantId) {
                $tenant = $candidate;
                break;
            }
        }

        if ($tenant === null) {
            $this->session->flash('error', 'Select a valid school.');
            $this->redirect('/super-admin/domains');
        }

        try {
            $this->tenantManager->setCustomDomain(
                $tenantId,
                $domain === '' ? null : SslService::normalizeDomain($domain)
            );
            $this->recordSecurityEvent(
                'school.domain_updated',
                'info',
                (string)$this->session->get('super_admin_email', ''),
                "Updated the custom domain for tenant #{$tenantId}."
            );
            $this->session->flash('success', 'Custom domain updated. Point its DNS to this server, then provision SSL from the CLI.');
        } catch (\Throwable $e) {
            $this->session->flash('error', 'Could not update domain: ' . $e->getMessage());
        }
        $this->redirect('/super-admin/domains');
    }

    // ----------------------------------------------------------------
    // Billing M-Pesa STK Push
    // ----------------------------------------------------------------

    public function saveBillingMpesaSettings(): void
    {
        $this->requireSuperAdmin();
        try {
            $this->billingMpesa->saveSettings($_POST);
            $this->recordSecurityEvent('billing.mpesa_settings_saved', 'info',
                (string)$this->session->get('super_admin_email', ''), 'Updated platform M-Pesa STK Push settings.');
            $this->session->flash('success', 'M-Pesa STK Push settings saved.');
        } catch (\Throwable $e) {
            $this->session->flash('error', $e->getMessage());
        }
        $this->redirect('/super-admin/billing');
    }

    public function billingMpesaInitiate(): void
    {
        $this->requireSuperAdmin();
        header('Content-Type: application/json');

        $tenantId = filter_var($_POST['tenant_id'] ?? '', FILTER_VALIDATE_INT);
        $phone    = trim((string)($_POST['phone'] ?? ''));
        $amount   = filter_var($_POST['amount'] ?? '', FILTER_VALIDATE_FLOAT);
        $invoiceId = filter_var($_POST['invoice_id'] ?? '', FILTER_VALIDATE_INT) ?: null;

        if (!$tenantId || !$amount || $amount <= 0 || $phone === '') {
            echo json_encode(['success' => false, 'message' => 'Provide a school, phone number, and amount.']);
            exit;
        }

        try {
            $checkoutId = $this->billingMpesa->stkPush((int)$tenantId, $phone, (float)$amount, $invoiceId ?: null);
            echo json_encode(['success' => true, 'checkout_id' => $checkoutId]);
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    public function billingMpesaStatus(): void
    {
        $this->requireSuperAdmin();
        header('Content-Type: application/json');
        $checkoutId = trim((string)($_GET['checkout_id'] ?? ''));
        $tenantId   = filter_var($_GET['tenant_id'] ?? '', FILTER_VALIDATE_INT);
        if (!$checkoutId || !$tenantId) {
            echo json_encode(['status' => 'NotFound']);
            exit;
        }
        echo json_encode($this->billingMpesa->queryStatus($checkoutId, (int)$tenantId));
        exit;
    }

    public function billingMpesaCallback(): void
    {
        $sig  = trim((string)($_GET['sig'] ?? ''));
        $raw  = (string)file_get_contents('php://input');
        $data = json_decode($raw, true) ?? [];
        try {
            $this->billingMpesa->processCallback($data, $sig);
        } catch (\Throwable $e) {
            error_log('BillingMpesa callback error: ' . $e->getMessage());
        }
        header('Content-Type: application/json');
        echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
        exit;
    }

    // ----------------------------------------------------------------
    // Private
    // ----------------------------------------------------------------

    private function validSchoolDetails(string $schoolName, string $slug, string $adminName, string $adminEmail): bool
    {
        $nameParts = preg_split('/\s+/', trim($adminName), 2) ?: [];
        $firstName = $nameParts[0] ?? '';
        $lastName = $nameParts[1] ?? 'School Admin';

        return mb_strlen($schoolName) >= 2
            && mb_strlen($schoolName) <= 255
            && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug) === 1
            && strlen($slug) <= 59
            && mb_strlen($adminName) >= 2
            && mb_strlen($adminName) <= 200
            && mb_strlen($firstName) <= 100
            && mb_strlen($lastName) <= 100
            && strlen($adminEmail) <= 255
            && filter_var($adminEmail, FILTER_VALIDATE_EMAIL) !== false;
    }

    private function activePlan(string $code): ?array
    {
        foreach ($this->billing->getAllPlans() as $plan) {
            $plan['code'] = $this->planCode((string)$plan['name']);
            if ($plan['code'] === $code) {
                return $plan;
            }
        }
        return null;
    }

    private function provisionSchool(array $data): array
    {
        $slug = (string)$data['slug'];
        $available = !empty($data['registration_approval'])
            ? !$this->registrations->tenantSlugExists($slug)
            : $this->registrations->slugIsAvailable($slug);
        if (!$available) {
            throw new RuntimeException('That school URL is already assigned to another school or registration.');
        }

        $dbName = 'ebas_' . str_replace('-', '_', $slug);
        $tenantId = $this->tenantManager->createTenant([
            'slug' => $slug,
            'name' => (string)$data['name'],
            'db_name' => $dbName,
            'db_host' => (string)$data['db_host'],
            'db_username' => (string)$data['db_username'],
            'db_password' => (string)$data['db_password'],
            'subdomain' => $slug,
            'plan' => (string)$data['plan'],
            'is_active' => 1,
        ]);

        try {
            $provisioner = new \E2060\Services\TenantProvisioningService();
            $temporaryPassword = $provisioner->provision(
                $slug,
                $dbName,
                (string)$data['db_host'],
                (string)$data['db_username'],
                (string)$data['db_password'],
                [
                    'email' => (string)$data['admin_email'],
                    'name' => (string)$data['admin_name'],
                    'school_name' => (string)$data['name'],
                    'phone' => (string)($data['phone'] ?? ''),
                ]
            );
            if ($temporaryPassword === null) {
                throw new RuntimeException('A temporary administrator password was not generated.');
            }
        } catch (Throwable $provisioningError) {
            try {
                $this->tenantManager->deleteTenantRecord($tenantId);
            } catch (Throwable $cleanupError) {
                throw new RuntimeException(
                    'School provisioning failed: ' . $provisioningError->getMessage()
                    . ' Registry cleanup also failed: ' . $cleanupError->getMessage(),
                    0,
                    $provisioningError
                );
            }
            throw $provisioningError;
        }

        return ['tenant_id' => $tenantId, 'temporary_password' => $temporaryPassword];
    }

    private function postString(string $key): string
    {
        return is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
    }

    private function planCode(string $name): string
    {
        return trim(strtolower((string)preg_replace('/[^a-z0-9]+/i', '_', $name)), '_');
    }

    private function generatePlanAssignmentInvoice(int $tenantId, string $planCode): array
    {
        try {
            $plan = $this->billing->getPlanByCode($planCode);
            if ($plan === null) {
                return ['error' => 'The assigned plan could not be found in billing settings.'];
            }
            if ((float)$plan['price_monthly'] <= 0 && (float)$plan['price_annually'] <= 0) {
                return [];
            }

            $invoice = $this->billing->issueInvoiceForTenant($tenantId, $this->invoiceDueDays());
            $this->recordSecurityEvent(
                'billing.invoice_generated',
                'info',
                (string)$this->session->get('super_admin_email', ''),
                "Generated or reused invoice {$invoice['invoice_number']} after plan assignment for tenant #{$tenantId}."
            );
            return ['invoice' => $invoice];
        } catch (Throwable $exception) {
            $this->recordSecurityEvent(
                'billing.invoice_generation_failed',
                'warning',
                (string)$this->session->get('super_admin_email', ''),
                "Invoice generation failed after plan assignment for tenant #{$tenantId}."
            );
            error_log("Automatic invoice generation failed for tenant {$tenantId}: " . $exception->getMessage());
            return ['error' => $exception->getMessage()];
        }
    }

    private function recordSecurityLogin(bool $isSuperAdmin, bool $succeeded, string $identifier): void
    {
        try {
            $this->platformSecurity->recordLogin($isSuperAdmin, $succeeded, $identifier);
        } catch (Throwable $exception) {
            error_log('Unable to record platform login event: ' . $exception->getMessage());
        }
    }

    private function recordSecurityEvent(
        string $eventType,
        string $outcome,
        ?string $actorEmail,
        string $details
    ): void {
        try {
            $this->platformSecurity->record($eventType, $outcome, $actorEmail, $details);
        } catch (Throwable $exception) {
            error_log('Unable to record platform security event: ' . $exception->getMessage());
        }
    }

    private function invoiceDueDays(): int
    {
        try {
            $settings = $this->platformSettings->get();
            $dueDays = filter_var($settings['invoice_due_days'] ?? null, FILTER_VALIDATE_INT);
            if ($dueDays !== false && $dueDays >= 1 && $dueDays <= 90) {
                return $dueDays;
            }
        } catch (Throwable $exception) {
            error_log('Unable to read default invoice due period: ' . $exception->getMessage());
        }

        return 7;
    }

    private function validatePlanPrice(string $value): string
    {
        if (!preg_match('/^(0|[1-9]\d{0,7})(?:\.(\d{1,2}))?$/D', trim($value), $matches)) {
            throw new \InvalidArgumentException('Enter a valid plan amount with up to two decimal places.');
        }

        return $matches[1] . '.' . str_pad($matches[2] ?? '', 2, '0');
    }

    private function validatePlanLimit(string $value, string $label): int
    {
        $limit = filter_var(trim($value), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 4294967295],
        ]);
        if ($limit === false) {
            throw new \InvalidArgumentException('Enter a whole-number ' . $label . ' limit greater than zero.');
        }

        return $limit;
    }

    private function getSchoolEmail(array $tenant): string
    {
        $slug = (string)($tenant['slug'] ?? '');
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/i', $slug)) {
            throw new \RuntimeException('Unable to read school contact information because its tenant slug is invalid.');
        }

        $profilePath = BASE_PATH . '/storage/tenants/' . $slug . '/config/school.json';
        $profile = (new SchoolInformationService($profilePath))->get();
        return (string)($profile['email'] ?? '');
    }

    private function requireSuperAdmin(): void
    {
        if (!$this->session->get('super_admin_authenticated')) {
            $this->redirect('/super-admin/login');
        }
    }

    private function authenticateSuperAdmin(string $email, string $password): bool
    {
        // Query the registry DB directly
        try {
            $provisioner = new \E2060\Services\TenantProvisioningService();
            return $provisioner->verifySuperAdmin($email, $password);
        } catch (\Throwable) {
            return false;
        }
    }
}
