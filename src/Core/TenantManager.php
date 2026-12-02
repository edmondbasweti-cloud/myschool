<?php
declare(strict_types=1);

namespace E2060\Core;

use PDO;
use PDOException;
use RuntimeException;
use E2060\Security\MpesaSettingsCipher;

/**
 * TenantManager
 *
 * Resolves the current tenant from the HTTP request (subdomain or custom domain),
 * loads its database configuration from the central registry, and makes it
 * available to the rest of the application for the duration of the request.
 *
 * Resolution order:
 *   1. Central-host login credentials or remembered tenant cookie
 *   2. Custom domain   (e.g. portal.greenfield.ac.ke)
 *   3. Subdomain       (e.g. greenfield.yoursaas.com)
 *   4. TENANT env var  (useful for local development / single-school hosting)
 */
final class TenantManager
{
    /** @var array<string,mixed>|null */
    private ?array $tenant = null;

    /** PDO connection to the registry database */
    private ?PDO $registryPdo = null;

    private array $registryConfig;
    private ?string $centralLoginResolutionError = null;

    public function __construct(array $registryConfig)
    {
        $this->registryConfig = $registryConfig;
    }

    // ----------------------------------------------------------------
    // Public API
    // ----------------------------------------------------------------

    /**
     * Resolve and load the current tenant.
     * Call this once, early in the bootstrap.
     *
     * @throws TenantNotFoundException
     */
    public function resolve(): void
    {
        $slug = $this->resolveSlug();

        $tenant = $slug !== null ? $this->fetchBySlug($slug) : null;
        if ($tenant === null) {
            $host = $this->currentHost();
            if (
                $slug === null
                && ($host === '' || $host === 'localhost' || filter_var(trim($host, '[]'), FILTER_VALIDATE_IP))
            ) {
                return;
            }
            $tenant = $this->fetchByDomain($host);
        }

        if ($tenant === null && $slug === null) {
            // No tenant context — show the platform landing/super-admin login.
            return;
        }

        if ($tenant === null) {
            throw new TenantNotFoundException("No active tenant found for: {$slug}");
        }

        if (!(bool)$tenant['is_active']) {
            throw new TenantDeactivatedException('The tenant is deactivated.');
        }

        $this->tenant = $tenant;
    }

    /**
     * Whether a tenant has been resolved for this request.
     */
    public function hasTenant(): bool
    {
        return $this->tenant !== null;
    }

    public function isCentralHost(): bool
    {
        $host = $this->currentHost();
        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return true;
        }

        $baseDomain = strtolower(rtrim(trim((string)($this->registryConfig['saas_base_domain'] ?? '')), '.'));
        if ($baseDomain !== '' && in_array($host, [$baseDomain, 'www.' . $baseDomain], true)) {
            return true;
        }

        $appHost = strtolower((string)parse_url((string)($_ENV['APP_URL'] ?? ''), PHP_URL_HOST));
        return $appHost !== '' && $host === $appHost;
    }

    public function centralLoginResolutionError(): ?string
    {
        return $this->centralLoginResolutionError;
    }

    /**
     * Return the full tenant record.
     *
     * @throws RuntimeException if called before resolve()
     */
    public function current(): array
    {
        if ($this->tenant === null) {
            throw new RuntimeException('No tenant resolved for this request.');
        }
        return $this->tenant;
    }

    /**
     * Return the database config array for the current tenant.
     * Compatible with the existing Database class constructor.
     */
    public function tenantDbConfig(): array
    {
        $t = $this->current();
        $username = (string)($t['db_username'] ?? '');
        $password = (string)($t['db_password'] ?? '');
        if (strtolower((string)($_ENV['APP_ENV'] ?? '')) === 'production'
            && (trim($username) === '' || strtolower(trim($username)) === 'root' || trim($password) === '')) {
            throw new RuntimeException('Production tenant databases must use dedicated non-root accounts with nonblank passwords.');
        }

        return [
            'connection' => 'mysql',
            'host'       => $t['db_host'],
            'port'       => (int)$t['db_port'],
            'database'   => $t['db_name'],
            'username'   => $username,
            'password'   => $password,
            'charset'    => 'utf8mb4',
            'collation'  => 'utf8mb4_unicode_ci',
        ];
    }

    /**
     * Return the current tenant slug (or empty string when no tenant).
     */
    public function slug(): string
    {
        return $this->tenant['slug'] ?? '';
    }

    /**
     * Return the current tenant name.
     */
    public function name(): string
    {
        return $this->tenant['name'] ?? '';
    }

    /**
     * Fetch all tenant records from the registry.
     */
    public function allTenants(): array
    {
        return $this->registry()->query(
            "SELECT * FROM tenants ORDER BY name ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create a new tenant record in the registry.
     */
    public function createTenant(array $data): int
    {
        $pdo  = $this->registry();
        $stmt = $pdo->prepare("
            INSERT INTO tenants
                (slug, name, db_name, db_host, db_port, db_username, db_password,
                 domain, subdomain, plan, is_active, trial_ends_at)
            VALUES
                (:slug, :name, :db_name, :db_host, :db_port, :db_username, :db_password,
                 :domain, :subdomain, :plan, :is_active, :trial_ends_at)
        ");
        $stmt->execute([
            ':slug'          => $data['slug'],
            ':name'          => $data['name'],
            ':db_name'       => $data['db_name'],
            ':db_host'       => $data['db_host']       ?? 'localhost',
            ':db_port'       => $data['db_port']       ?? 3306,
            ':db_username'   => $data['db_username']   ?? 'root',
            ':db_password'   => $data['db_password']   ?? '',
            ':domain'        => $data['domain']        ?? null,
            ':subdomain'     => $data['subdomain']     ?? $data['slug'],
            ':plan'          => $data['plan']          ?? 'trial',
            ':is_active'     => $data['is_active']     ?? 1,
            ':trial_ends_at' => $data['trial_ends_at'] ?? null,
        ]);
        return (int)$pdo->lastInsertId();
    }

    /**
     * Remove a tenant registry row without deleting its database or stored files.
     *
     * @return bool Whether a registry row was removed
     */
    public function deleteTenantRecord(int $tenantId): bool
    {
        $stmt = $this->registry()->prepare('DELETE FROM tenants WHERE id = ?');
        $stmt->execute([$tenantId]);
        return $stmt->rowCount() === 1;
    }

    public function updateTenantDetails(int $tenantId, string $name, ?string $domain, string $plan): bool
    {
        $stmt = $this->registry()->prepare(
            'UPDATE tenants SET name = ?, domain = ?, plan = ? WHERE id = ?'
        );
        $stmt->execute([$name, $domain, $plan, $tenantId]);

        if ($stmt->rowCount() > 0) {
            return true;
        }

        $check = $this->registry()->prepare('SELECT id FROM tenants WHERE id = ?');
        $check->execute([$tenantId]);
        return (bool)$check->fetchColumn();
    }

    /**
     * Set or remove a tenant's custom hostname.
     */
    public function setCustomDomain(int $tenantId, ?string $domain): void
    {
        $stmt = $this->registry()->prepare('UPDATE tenants SET domain = ? WHERE id = ?');
        $stmt->execute([$domain, $tenantId]);

        if ($stmt->rowCount() === 0) {
            $check = $this->registry()->prepare('SELECT id FROM tenants WHERE id = ?');
            $check->execute([$tenantId]);
            if (!$check->fetchColumn()) {
                throw new RuntimeException("Tenant not found: {$tenantId}");
            }
        }
    }

    // ----------------------------------------------------------------
    // Private helpers
    // ----------------------------------------------------------------

    /**
     * Strip the sub-folder base path (e.g. /myschool) from a URI path
     * so that comparisons against '/' and '/login' work regardless of
     * whether the app is served from the domain root or a sub-folder.
     */
    private function stripBasePath(string $path): string
    {
        $appUrl   = rtrim((string)($_ENV['APP_URL'] ?? ''), '/');
        $basePath = rtrim((string)parse_url($appUrl, PHP_URL_PATH), '/');
        if ($basePath !== '' && str_starts_with($path, $basePath)) {
            $path = substr($path, strlen($basePath));
        }
        return $path === '' ? '/' : $path;
    }

    private function resolveSlug(): ?string
    {
        $host = $this->currentHost();
        $rawPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $path = $this->stripBasePath($rawPath);
        $callbackSlug = $this->resolveMpesaCallbackSlug($path);
        if ($callbackSlug !== null) {
            return $callbackSlug;
        }

        // 1. Exact custom domain match (fetch handled in resolve())
        // 2. Subdomain
        $saasBase = strtolower($this->registryConfig['saas_base_domain'] ?? '');
        if ($saasBase !== '' && str_ends_with($host, '.' . $saasBase)) {
            $sub = substr($host, 0, strlen($host) - strlen('.' . $saasBase));
            if ($sub !== '' && $sub !== 'www') {
                return $sub;
            }
        }

        if (
            $this->isCentralHost()
            && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
            && $path === '/login'
        ) {
            $identifier = $_POST['identifier'] ?? '';
            $password = $_POST['password'] ?? '';
            if (!is_string($identifier) || !is_string($password)) {
                return null;
            }

            if ($this->hasValidSuperAdminCredentials($identifier, $password)) {
                return null;
            }

            return $this->resolveTenantSlugForLogin($identifier, $password);
        }

        if ($this->isCentralHost()) {
            $selectedSlug = $_COOKIE['ebas_tenant_slug'] ?? '';
            if (is_string($selectedSlug) && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/i', $selectedSlug)) {
                return $selectedSlug;
            }

            if (
                in_array($host, ['localhost', '127.0.0.1', '::1'], true)
                && in_array($path, ['/', '/login'], true)
            ) {
                return null;
            }
        }

        // 3. ENV override (local dev or dedicated single-school deploy)
        $envSlug = $_ENV['TENANT_SLUG'] ?? getenv('TENANT_SLUG');
        if (is_string($envSlug) && $envSlug !== '') {
            return $envSlug;
        }

        // 4. URL path prefix: /t/{slug}/...
        if (preg_match('#^/t/([a-z0-9\-]+)(/|$)#i', $path, $m)) {
            return $m[1];
        }

        return null;
    }

    private function resolveMpesaCallbackSlug(string $path): ?string
    {
        if ($path !== '/mpesa/callback' || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return null;
        }

        if (!array_key_exists('tenant_slug', $_GET) || !array_key_exists('tenant_sig', $_GET)) {
            throw new TenantNotFoundException('The M-Pesa callback tenant signature is missing.');
        }

        $slug = $_GET['tenant_slug'] ?? '';
        $signature = $_GET['tenant_sig'] ?? '';
        if (!is_string($slug) || !is_string($signature)
            || !(new MpesaSettingsCipher())->verifyTenantSlug($slug, $signature)) {
            throw new TenantNotFoundException('The M-Pesa callback tenant signature is invalid.');
        }

        return $slug;
    }

    private function hasValidSuperAdminCredentials(string $identifier, string $password): bool
    {
        if (!filter_var($identifier, FILTER_VALIDATE_EMAIL) || $password === '') {
            return false;
        }

        $stmt = $this->registry()->prepare(
            'SELECT password_hash FROM tenant_admins WHERE email = ? AND is_active = 1 LIMIT 1'
        );
        $stmt->execute([$identifier]);
        $hash = $stmt->fetchColumn();

        return is_string($hash) && password_verify($password, $hash);
    }

    private function resolveTenantSlugForLogin(string $identifier, string $password): ?string
    {
        $identifier = trim($identifier);
        if ($identifier === '' || strlen($identifier) > 255) {
            return null;
        }

        $candidates = [];
        $unavailableTenant = false;
        foreach ($this->allTenants() as $tenant) {
            $slug = (string)($tenant['slug'] ?? '');
            $dbName = (string)($tenant['db_name'] ?? '');
            $host = (string)($tenant['db_host'] ?? 'localhost');
            $port = (int)($tenant['db_port'] ?? 3306);
            $username = (string)($tenant['db_username'] ?? 'root');
            $dbPassword = (string)($tenant['db_password'] ?? '');
            if (
                !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/i', $slug)
                || !preg_match('/^[A-Za-z0-9_]{1,64}$/D', $dbName)
                || $port < 1
                || $port > 65535
            ) {
                error_log('Central login skipped tenant with invalid database metadata: ' . $slug);
                $unavailableTenant = true;
                continue;
            }

            try {
                $pdo = new PDO(
                    "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4",
                    $username,
                    $dbPassword,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    ]
                );

                $find = $pdo->prepare(
                    'SELECT u.password_hash
                     FROM users u
                     WHERE u.email = ? AND u.deleted_at IS NULL
                     LIMIT 1'
                );
                $find->execute([$identifier]);
                $user = $find->fetch();
                if (!$user) {
                    $find = $pdo->prepare(
                        "SELECT u.password_hash
                         FROM users u
                         JOIN students s ON s.portal_user_id = u.id
                         JOIN roles r ON r.id = u.role_id
                         WHERE s.admission_number = ?
                           AND s.status = 'Active'
                           AND s.is_active = 1
                           AND s.deleted_at IS NULL
                           AND u.is_active = 1
                           AND u.deleted_at IS NULL
                           AND LOWER(r.name) = 'student'
                         LIMIT 1"
                    );
                    $find->execute([$identifier]);
                    $user = $find->fetch();
                }

                if ($user && is_string($user['password_hash'] ?? null)) {
                    $candidates[] = [
                        'slug' => $slug,
                        'password_hash' => $user['password_hash'],
                        'is_active' => (bool)($tenant['is_active'] ?? false),
                    ];
                }
            } catch (PDOException $exception) {
                error_log('Central login lookup failed for tenant ' . $slug . ': ' . $exception->getMessage());
                $unavailableTenant = true;
            }
        }

        if ($unavailableTenant) {
            $this->centralLoginResolutionError = 'unavailable';
            return null;
        }

        if (count($candidates) === 1) {
            if (
                !$candidates[0]['is_active']
                && !password_verify($password, $candidates[0]['password_hash'])
            ) {
                return null;
            }
            return $candidates[0]['slug'];
        }

        if (count($candidates) > 1) {
            $matchingPasswords = array_values(array_filter(
                $candidates,
                static fn(array $candidate): bool => password_verify($password, $candidate['password_hash'])
            ));
            if (count($matchingPasswords) === 1) {
                return $matchingPasswords[0]['slug'];
            }

            if (count($matchingPasswords) > 1) {
                $this->centralLoginResolutionError = 'ambiguous';
            }
            return null;
        }

        return null;
    }

    private function currentHost(): string
    {
        $host = strtolower((string)parse_url('//' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST));
        return rtrim($host, '.');
    }

    private function fetchBySlug(string $slug): ?array
    {
        $stmt = $this->registry()->prepare(
            "SELECT * FROM tenants WHERE slug = ? LIMIT 1"
        );
        $stmt->execute([$slug]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function fetchByDomain(string $domain): ?array
    {
        if ($domain === '') {
            return null;
        }
        $stmt = $this->registry()->prepare(
            "SELECT * FROM tenants WHERE (domain = ? OR subdomain = ?) LIMIT 1"
        );
        $stmt->execute([$domain, $domain]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Lazy-open the registry PDO connection.
     */
    private function registry(): PDO
    {
        if ($this->registryPdo !== null) {
            return $this->registryPdo;
        }

        $cfg = $this->registryConfig;
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $cfg['host']     ?? 'localhost',
            $cfg['port']     ?? 3306,
            $cfg['database'] ?? 'ebas_registry'
        );

        try {
            $this->registryPdo = new PDO(
                $dsn,
                $cfg['username'] ?? 'root',
                $cfg['password'] ?? '',
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            throw new RuntimeException(
                'Registry database connection failed: ' . $e->getMessage()
            );
        }

        return $this->registryPdo;
    }
}
