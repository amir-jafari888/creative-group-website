<?php
declare(strict_types=1);

final class ActivityLogService
{
    public static function record(?int $userId, string $action, ?string $description = null, array $metadata = [], string $entityType = 'user', ?int $entityId = null): void
    {
        try {
            $pdo = DatabaseManager::connection();
            $statement = $pdo->prepare(
                'INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address, metadata)
                 VALUES (:user_id, :action, :entity_type, :entity_id, :description, :ip_address, :metadata)'
            );
            $statement->execute([
                'user_id' => $userId,
                'action' => substr($action, 0, 100),
                'entity_type' => substr($entityType, 0, 100),
                'entity_id' => $entityId,
                'description' => $description,
                'ip_address' => filter_var($_SERVER['REMOTE_ADDR'] ?? null, FILTER_VALIDATE_IP) ?: null,
                'metadata' => $metadata === [] ? null : json_encode($metadata, JSON_THROW_ON_ERROR),
            ]);
        } catch (Throwable $exception) {
            error_log('[CTG][activity] Failed to write security event: ' . $exception::class);
        }
    }
}
