<?php
declare(strict_types=1);

namespace E2060\Core;

use RuntimeException;

/**
 * Thrown when no active tenant can be resolved for the current request.
 */
class TenantNotFoundException extends RuntimeException {}
