<?php
declare(strict_types=1);

namespace E2060\Controllers;

use E2060\Core\Session;
use E2060\Services\RegistryInstallerService;
use Throwable;

class SetupController extends Controller
{
    public function __construct(
        private Session $session,
        private RegistryInstallerService $installer
    ) {}

    public static function isLocalAccessAllowed(): bool
    {
        if (strtolower($_ENV['APP_ENV'] ?? 'local') === 'production') {
            return false;
        }

        $host = strtolower((string)parse_url(
            'http://' . ($_SERVER['HTTP_HOST'] ?? ''),
            PHP_URL_HOST
        ));
        $host = trim($host, '[]');
        $remoteAddress = strtolower($_SERVER['REMOTE_ADDR'] ?? '');

        return in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            && in_array($remoteAddress, ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true);
    }

    public function showRegistryInstaller(): string
    {
        $this->requireLocalAccess();

        return $this->view('setup/registry-install', [
            'title' => 'Install Platform Tables',
            'database' => $_ENV['DB_DATABASE'] ?? 'e2060_school',
            'success' => $this->session->getFlash('success'),
            'error' => $this->session->getFlash('error'),
        ]);
    }

    public function installRegistry(): void
    {
        $this->requireLocalAccess();

        if (($_POST['confirm_install'] ?? '') !== 'yes') {
            $this->session->flash('error', 'Confirm the installation before continuing.');
            $this->redirect('/setup/registry');
        }

        try {
            $result = $this->installer->install();
            $statementCount = array_sum($result['files']);
            $this->session->flash(
                'success',
                "Tenant registry tables in '{$result['database']}' are ready. Applied {$statementCount} SQL statements. Change the seeded super-admin password before using the platform."
            );
        } catch (Throwable $e) {
            error_log('Local registry installation failed: ' . $e->getMessage());
            $this->session->flash('error', 'Installation failed: ' . $e->getMessage());
        }

        $this->redirect('/setup/registry');
    }

    private function requireLocalAccess(): void
    {
        if (!self::isLocalAccessAllowed()) {
            http_response_code(404);
            echo \E2060\Core\ErrorPage::respond(404);
            exit;
        }
    }
}
