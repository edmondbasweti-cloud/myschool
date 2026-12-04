<?php declare(strict_types=1);

namespace E2060\Core;

use PDO;
use PDOException;
use RuntimeException;
use E2060\Security\MpesaSettingsCipher;

/**
 * TenantManager — Single-Database Edition
 *
 * Resolves the current tenant from the HTTP request and loads its
 * record from the registry. All school data lives in one shared
 * database, isolated by tenant_id on every table.
 *
 * Resolution order:
 *   1. TENANT_SLUG env/config (single-school or local dev)
 *   2. Subdomain  (e.g. greenfield.tradexmarket.co.ke)
 *   3. Custom domain (e.g. portal.greenfield.ac.ke)
 *   4. Central-host login POST (resolves slug from credentials)
 *   5. Cookie  ebas_tenant_slug
 */
final class TenantManager
{
    private ?array  $tenant    = null;
    private ?PDO    $registryPdo = null;
    private array   $registryConfig;
    private ?string $centralLoginResolutionError = null;

    public function __construct(array $registryConfig)
    {
        $this->registryConfig = $registryConfig;
    }

    // ----------------------------------------------------------------
    // Public API
    // ----------------------------------------------------------------

    public function resolve(): void
    {
        $slug   = $this->resolveSlug();
        $tenant = $slug !== null ? $this->fetchBySlug($slug) : null;

        if ($tenant === null) {
            $host = $this->currentHost();
            if ($slug === null && ($host === '' || $host === 'localhost'
                || filter_var(trim($host, '[]'), FILTER_VALIDATE_IP))) {
                return;
            }
            $tenant = $this->fetchByDomain($host);
        }

        if ($tenant === null && $slug === null) {
            return; // platform / super-admin context
        }

        if ($tenant === null) {
            $selectedSlug = $_COOKIE['ebas_tenant_slug'] ?? null;
            if ($this->isCentralHost() && is_string($selectedSlug) && $selectedSlug === $slug) {
                $this->clearTenantCookie();
                return;
            }
            throw new TenantNotFoundException("No active tenant found for: {$slug}");
        }

        if (!(bool)$tenant['is_active']) {
            throw new TenantDeactivatedException('This school account is deactivated.');
        }

        $this->tenant = $tenant;
    }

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
        $base = strtolower(rtrim(trim((string)($this->registryConfig['saas_base_domain'] ?? '')), '.'));
        if ($base !== '' && in_array($host, [$base, 'www.' . $base], true)) {
            return true;
        }
        $appHost = strtolower((string)parse_url((string)($_ENV['APP_URL'] ?? ''), PHP_URL_HOST));
        return $appHost !== '' && $host === $appHost;
    }

    public function centralLoginResolutionError(): ?string
    {
        return $this->centralLoginResolutionError;
    }

    public function current(): array
    {
        if ($this->tenant === null) {
            throw new RuntimeException('No tenant resolved for this request.');
        }
        return $this->tenant;
    }

    /** Return the tenant_id integer for use in all queries. */
    public function tenantId(): int
    {
        return (int)$this->current()['id'];
    }

    public function slug(): string
    {
        return $this->tenant['slug'] ?? '';
    }

    public function name(): string
    {
        return $this->tenant['name'] ?? '';
    }

    public function allTenants(): array
    {
        return $this->registry()
            ->query('SELECT * FROM tenants ORDER BY name ASC')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function databaseConnection(): PDO
    {
        return $this->registry();
    }

    public function createTenant(array $data): int
    {
        $pdo  = $this->registry();
        $stmt = $pdo->prepare('
            INSERT INTO tenants (slug, name, domain, subdomain, plan, is_active, trial_ends_at)
            VALUES (:slug, :name, :domain, :subdomain, :plan, :is_active, :trial_ends_at)
        ');
        $stmt->execute([
            ':slug'          => $data['slug'],
            ':name'          => $data['name'],
            ':domain'        => $data['domain']        ?? null,
            ':subdomain'     => $data['subdomain']     ?? $data['slug'],
            ':plan'          => $data['plan']          ?? 'free_trial',
            ':is_active'     => $data['is_active']     ?? 1,
            ':trial_ends_at' => $data['trial_ends_at'] ?? null,
        ]);
        return (int)$pdo->lastInsertId();
    }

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

    private function resolveSlug(): ?string
    {
        $host    = $this->currentHost();
        $rawPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $path    = $this->stripBasePath($rawPath);

        $callbackSlug = $this->resolveMpesaCallbackSlug($path);
        if ($callbackSlug !== null) {
            return $callbackSlug;
        }

        // 1. Subdomain
        $saasBase = strtolower($this->registryConfig['saas_base_domain'] ?? '');
        if ($saasBase !== '' && str_ends_with($host, '.' . $saasBase)) {
            $sub = substr($host, 0, strlen($host) - strlen('.' . $saasBase));
            if ($sub !== '' && $sub !== 'www') {
                return $sub;
            }
        }

        // 2. Central-host login POST
        if ($this->isCentralHost()
            && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
            && $path === '/login') {
            $identifier = $_POST['identifier'] ?? '';
            $password   = $_POST['password']   ?? '';
            if (!is_string($identifier) || !is_string($password)) {
                return null;
            }
            if ($this->hasValidSuperAdminCredentials($identifier, $password)) {
                return null;
            }
            return $this->resolveTenantSlugForLogin($identifier, $password);
        }

        // 3. Cookie
        if ($this->isCentralHost()) {
            $selectedSlug = $_COOKIE['ebas_tenant_slug'] ?? '';
            if (is_string($selectedSlug) && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/i', $selectedSlug)) {
                return $selectedSlug;
            }
            if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)
                && in_array($path, ['/', '/login'], true)) {
                return null;
            }
        }

        // 4. ENV/config override
        $envSlug = $_ENV['TENANT_SLUG'] ?? getenv('TENANT_SLUG');
        if (is_string($envSlug) && $envSlug !== '') {
            return $envSlug;
        }

        // 5. URL path prefix /t/{slug}/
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
            throw new TenantNotFoundException('M-Pesa callback tenant signature is missing.');
        }
        $slug      = $_GET['tenant_slug'] ?? '';
        $signature = $_GET['tenant_sig']  ?? '';
        if (!is_string($slug) || !is_string($signature)
            || !(new MpesaSettingsCipher())->verifyTenantSlug($slug, $signature)) {
            throw new TenantNotFoundException('M-Pesa callback tenant signature is invalid.');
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

        // Single-DB: query users table directly with tenant join
        $db = $this->mainDb();
        if ($db === null) {
            return null;
        }

        try {
            $stmt = $db->prepare('
                SELECT t.slug, u.password_hash, t.is_active
                FROM users u
                JOIN tenants_map t ON t.id = u.tenant_id
                WHERE u.email = ? AND u.deleted_at IS NULL
                LIMIT 10
            ');
            // tenants_map is a view — fall back to direct join via registry
            $stmt->execute([$identifier]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException) {
            // Fall back: look up all tenants and check each
            $rows = $this->resolveLoginAcrossTenants($identifier);
        }

        $matches = array_filter(
            $rows,
            static fn($r) => password_verify($password, (string)($r['password_hash'] ?? ''))
        );
        $matches = array_values($matches);

        if (count($matches) === 1) {
            return $matches[0]['slug'];
        }
        if (count($matches) > 1) {
            $this->centralLoginResolutionError = 'ambiguous';
        }
        return null;
    }

    private function resolveLoginAcrossTenants(string $identifier): array
    {
        $tenants = $this->allTenants();
        $db      = $this->mainDb();
        if ($db === null || empty($tenants)) {
            return [];
        }

        $rows = [];
        foreach ($tenants as $tenant) {
            try {
                $stmt = $db->prepare(
                    'SELECT u.password_hash FROM users u
                     WHERE u.tenant_id = ? AND u.email = ? AND u.deleted_at IS NULL LIMIT 1'
                );
                $stmt->execute([(int)$tenant['id'], $identifier]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($user) {
                    $rows[] = [
                        'slug'          => $tenant['slug'],
                        'password_hash' => $user['password_hash'],
                        'is_active'     => $tenant['is_active'],
                    ];
                }
            } catch (PDOException) {
                $this->centralLoginResolutionError = 'unavailable';
            }
        }
        return $rows;
    }

    private function mainDb(): ?PDO
    {
        $host   = $_ENV['DB_HOST']     ?? 'localhost';
        $port   = (int)($_ENV['DB_PORT'] ?? 3306);
        $dbName = $_ENV['DB_DATABASE'] ?? '';
        $user   = $_ENV['DB_USERNAME'] ?? 'root';
        $pass   = $_ENV['DB_PASSWORD'] ?? '';

        if ($dbName === '') {
            return null;
        }

        try {
            return new PDO(
                "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4",
                $user,
                $pass,
                DatabaseConnectionOptions::forHost($host, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ])
            );
        } catch (PDOException) {
            return null;
        }
    }

    private function stripBasePath(string $path): string
    {
        $appUrl   = rtrim((string)($_ENV['APP_URL'] ?? ''), '/');
        $basePath = rtrim((string)parse_url($appUrl, PHP_URL_PATH), '/');
        if ($basePath !== '' && str_starts_with($path, $basePath)) {
            $path = substr($path, strlen($basePath));
        }
        return $path === '' ? '/' : $path;
    }

    private function currentHost(): string
    {
        $host = strtolower((string)parse_url('//' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST));
        return rtrim($host, '.');
    }

    private function clearTenantCookie(): void
    {
        setcookie('ebas_tenant_slug', '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'secure'   => isset($_SERVER['HTTPS'])
                && !in_array(strtolower((string)$_SERVER['HTTPS']), ['', 'off', '0'], true),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        unset($_COOKIE['ebas_tenant_slug']);
    }

    private function fetchBySlug(string $slug): ?array
    {
        $stmt = $this->registry()->prepare('SELECT * FROM tenants WHERE slug = ? LIMIT 1');
        $stmt->execute([$slug]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function fetchByDomain(string $domain): ?array
    {
        if ($domain === '') {
            return null;
        }
        $stmt = $this->registry()->prepare(
            'SELECT * FROM tenants WHERE domain = ? OR subdomain = ? LIMIT 1'
        );
        $stmt->execute([$domain, $domain]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function registry(): PDO
    {
        if ($this->registryPdo !== null) {
            return $this->registryPdo;
        }
        $cfg = $this->registryConfig;
        $host = $cfg['host'] ?? 'localhost';
        try {
            $this->registryPdo = new PDO(
                sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                    $host,
                    $cfg['port']     ?? 3306,
                    $cfg['database'] ?? ($_ENV['DB_DATABASE'] ?? 'e2060_school')
                ),
                $cfg['username'] ?? 'root',
                $cfg['password'] ?? '',
                DatabaseConnectionOptions::forHost($host, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ])
            );
        } catch (PDOException $e) {
            throw new RuntimeException('Registry database connection failed: ' . $e->getMessage());
        }
        return $this->registryPdo;
    }
}
