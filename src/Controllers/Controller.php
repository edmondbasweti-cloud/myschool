<?php

declare(strict_types=1);

namespace E2060\Controllers;

/**
 * Base Controller
 * 
 * Provides common functionality for all controllers.
 */
abstract class Controller
{
    private ?\Closure $viewUserProvider = null;
    private ?\Closure $viewBillingDueProvider = null;
    private ?\Closure $viewNavigationAccessProvider = null;

    /**
     * Return the sub-folder base path derived from APP_URL.
     * e.g. APP_URL=http://localhost/myschool → "/myschool"
     *      APP_URL=http://myschool.com       → ""
     */
    protected static function basePath(): string
    {
        static $base = null;
        if ($base === null) {
            $appUrl = rtrim((string)($_ENV['APP_URL'] ?? ''), '/');
            $base   = rtrim((string)parse_url($appUrl, PHP_URL_PATH), '/');
        }
        return $base;
    }

    /**
     * Render a view
     */
    protected function view(string $view, array $data = []): string
    {
        $viewPath = BASE_PATH . '/views/' . $view . '.php';
        
        if (!file_exists($viewPath)) {
            throw new \Exception("View not found: {$view}");
        }

        if (!array_key_exists('user', $data) && $this->viewUserProvider !== null) {
            $data['user'] = ($this->viewUserProvider)();
        }
        if (!array_key_exists('billingPaymentDue', $data) && $this->viewBillingDueProvider !== null) {
            $user = is_array($data['user'] ?? null) ? $data['user'] : null;
            $data['billingPaymentDue'] = ($this->viewBillingDueProvider)($user);
        }
        
        extract($data);
        ob_start();
        require $viewPath;
        $html = ob_get_clean();

        if (is_string($html)) $html = $this->filterNavigationLinks($html);

        // Rewrite absolute paths to include the sub-folder base path.
        // e.g. with APP_URL=http://localhost/myschool:
        //   href="/login"           → href="/myschool/login"
        //   action="/login"         → action="/myschool/login"
        //   src="/assets/app.js"    → src="/myschool/assets/app.js"
        //   href="/manifest.json"   → href="/myschool/manifest.json"
        // Skips already-prefixed paths, external URLs, and bare "#" anchors.
        $base = self::basePath();
        if ($base !== '' && is_string($html)) {
            $html = preg_replace_callback(
                '/((?:href|action|src|data-url|data-href|data-action|data-src)\s*=\s*["\'])([^"\']*)(["\'])/',
                static function (array $m) use ($base): string {
                    $path = $m[2];
                    if (
                        str_starts_with($path, '/')
                        && !str_starts_with($path, '//')
                        && $path !== $base
                        && !str_starts_with($path, $base . '/')
                    ) {
                        $path = $base . $path;
                    }
                    return $m[1] . $path . $m[3];
                },
                $html
            ) ?? $html;
        }

        return $html;
    }

    public function setViewUserProvider(callable $provider): void
    {
        $this->viewUserProvider = \Closure::fromCallable($provider);
    }

    public function setViewBillingDueProvider(callable $provider): void
    {
        $this->viewBillingDueProvider = \Closure::fromCallable($provider);
    }

    public function setViewNavigationAccessProvider(callable $provider): void
    {
        $this->viewNavigationAccessProvider = \Closure::fromCallable($provider);
    }

    protected function filterNavigationLinks(string $html): string
    {
        if ($this->viewNavigationAccessProvider === null) return $html;

        $canNavigate = $this->viewNavigationAccessProvider;
        $filteredHtml = preg_replace_callback(
            '/<a\b[^>]*>.*?<\/a>/is',
            static function (array $match) use ($canNavigate): string {
                if (!preg_match('/^<a\b[^>]*>/i', $match[0], $openingTag)) {
                    return $match[0];
                }
                if (!preg_match('/\sclass\s*=\s*(["\'])(.*?)\1/i', $openingTag[0], $class)) {
                    return $match[0];
                }
                if (!preg_match('/(?:^|\s)(?:nav-item|portal-nav-link)(?:\s|$)/', $class[2])) {
                    return $match[0];
                }
                if (!preg_match('/\shref\s*=\s*(["\'])(.*?)\1/i', $openingTag[0], $href)) {
                    return $match[0];
                }

                $path = html_entity_decode($href[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                return $canNavigate($path) ? $match[0] : '';
            },
            $html
        );
        if ($filteredHtml === null) {
            throw new \RuntimeException('Unable to filter inaccessible navigation links.');
        }

        return $filteredHtml;
    }

    /**
     * Return JSON response
     */
    protected function json(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    /**
     * Redirect to an app-relative path, e.g. redirect('/login').
     * Automatically prepends the sub-folder base path so redirects work
     * whether the app runs at / or at /myschool/.
     */
    protected function redirect(string $path): void
    {
        header('Location: ' . self::basePath() . $path);
        exit;
    }

    /**
     * Get POST data
     */
    protected function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }
}
