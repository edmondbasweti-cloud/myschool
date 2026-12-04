<?php
declare(strict_types=1);

namespace E2060\Services;

use E2060\Core\DatabaseConnectionOptions;
use PDO;
use RuntimeException;

class SchoolRegistrationService
{
    private ?PDO $pdo = null;

    public function create(array $data): int
    {
        if (!$this->slugIsAvailable($data['slug'])) {
            throw new RuntimeException('That school URL is already in use or awaiting review.');
        }

        $pdo = $this->registry();
        $stmt = $pdo->prepare(
            "INSERT INTO school_registration_requests
                (school_name, slug, admin_name, admin_email, student_count, teacher_count,
                 school_location, contact_person, contact_phone, plan_code, plan_name)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $data['school_name'],
            $data['slug'],
            $data['admin_name'],
            $data['admin_email'],
            $data['student_count'],
            $data['teacher_count'],
            $data['school_location'],
            $data['contact_person'],
            $data['contact_phone'],
            $data['plan_code'],
            $data['plan_name'],
        ]);
        return (int)$pdo->lastInsertId();
    }

    public function pending(?PDO $pdo = null): array
    {
        $stmt = ($pdo ?? $this->registry())->query(
            "SELECT * FROM school_registration_requests
             WHERE status = 'pending'
             ORDER BY created_at ASC, id ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->registry()->prepare(
            'SELECT * FROM school_registration_requests WHERE id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function claim(int $id): bool
    {
        $stmt = $this->registry()->prepare(
            "UPDATE school_registration_requests SET status = 'processing'
             WHERE id = ? AND status = 'pending'"
        );
        $stmt->execute([$id]);
        return $stmt->rowCount() === 1;
    }

    public function finish(int $id, string $status, string $reviewedBy, ?int $tenantId = null): void
    {
        if (!in_array($status, ['pending', 'approved', 'rejected'], true)) {
            throw new RuntimeException('Invalid school registration status.');
        }

        $stmt = $this->registry()->prepare(
            'UPDATE school_registration_requests
             SET status = ?,
                 reviewed_by = CASE WHEN ? = ? THEN NULL ELSE ? END,
                 reviewed_at = CASE WHEN ? = ? THEN NULL ELSE NOW() END,
                 tenant_id = ?
             WHERE id = ? AND status = ?'
        );
        $stmt->execute([$status, $status, 'pending', $reviewedBy, $status, 'pending', $tenantId, $id, 'processing']);
        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException('The registration status could not be updated. Refresh the queue and check its current state.');
        }
    }

    public function slugIsAvailable(string $slug): bool
    {
        $stmt = $this->registry()->prepare(
            "SELECT
                (SELECT COUNT(*) FROM tenants WHERE slug = ?) +
                (SELECT COUNT(*) FROM school_registration_requests WHERE slug = ? AND status IN ('pending', 'processing'))"
        );
        $stmt->execute([$slug, $slug]);
        return (int)$stmt->fetchColumn() === 0;
    }

    public function tenantSlugExists(string $slug): bool
    {
        $stmt = $this->registry()->prepare('SELECT COUNT(*) FROM tenants WHERE slug = ?');
        $stmt->execute([$slug]);
        return (int)$stmt->fetchColumn() > 0;
    }

    private function registry(): PDO
    {
        if ($this->pdo !== null) {
            return $this->pdo;
        }

        // Registry tables are in the same main database
        $host     = $_ENV['DB_HOST']     ?? 'localhost';
        $port     = (int)($_ENV['DB_PORT'] ?? 3306);
        $database = $_ENV['DB_DATABASE'] ?? '';
        $username = $_ENV['DB_USERNAME'] ?? 'root';
        $password = $_ENV['DB_PASSWORD'] ?? '';

        $this->pdo = new PDO(
            "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
            $username,
            $password,
            DatabaseConnectionOptions::forHost($host, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ])
        );
        return $this->pdo;
    }
}
