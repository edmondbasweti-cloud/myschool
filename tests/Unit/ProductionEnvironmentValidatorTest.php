<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Security\ProductionEnvironmentValidator;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class ProductionEnvironmentValidatorTest extends TestCase
{
    public function testAcceptsSecureProductionConfiguration(): void
    {
        self::assertNull(ProductionEnvironmentValidator::validate($this->validProductionEnvironment()));
    }

    public function testRejectsUnsafeProductionConfiguration(): void
    {
        $environment = $this->validProductionEnvironment();
        $environment['APP_DEBUG'] = 'true';
        $environment['APP_URL'] = 'http://school.example';
        $environment['DB_USERNAME'] = 'root';
        $environment['DB_PASSWORD'] = '';
        $environment['APP_KEY'] = 'generate-a-random-32-character-key-here';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('APP_DEBUG must be false');
        ProductionEnvironmentValidator::validate($environment);
    }

    public function testRejectsPlaceholderDatabaseCredentials(): void
    {
        $environment = $this->validProductionEnvironment();
        $environment['DB_PASSWORD'] = 'your_database_password';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('DB_PASSWORD must be nonblank and not a placeholder');
        ProductionEnvironmentValidator::validate($environment);
    }

    public function testRejectsUnsupportedProductionSessionDriver(): void
    {
        $environment = $this->validProductionEnvironment();
        $environment['SESSION_DRIVER'] = 'local-filesystem';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('SESSION_DRIVER must be database or file');
        ProductionEnvironmentValidator::validate($environment);
    }

    public function testDoesNotApplyProductionRequirementsToDevelopment(): void
    {
        self::assertNull(ProductionEnvironmentValidator::validate(['APP_ENV' => 'development']));
    }

    private function validProductionEnvironment(): array
    {
        return [
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'false',
            'APP_URL' => 'https://school.example',
            'SESSION_SECURE' => 'true',
            'SESSION_HTTPONLY' => 'true',
            'SESSION_SAMESITE' => 'Strict',
            'APP_KEY' => bin2hex(random_bytes(32)),
            'DB_USERNAME' => 'school_app',
            'DB_PASSWORD' => 'app-secret',
        ];
    }
}
