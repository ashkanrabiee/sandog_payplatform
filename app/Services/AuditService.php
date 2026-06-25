<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Request;

class AuditService
{
    /**
     * Record an immutable audit log entry. Must be called from within Services,
     * never from controllers.
     *
     * @param  array<string, mixed>  $metadata
     * @param  array<string, mixed>|null  $oldSnapshot
     * @param  array<string, mixed>|null  $newSnapshot
     */
    public function log(
        string $action,
        Model $entity,
        ?User $actor = null,
        array $metadata = [],
        ?array $oldSnapshot = null,
        ?array $newSnapshot = null
    ): AuditLog {
        return AuditLog::create([
            'user_id'      => $actor?->id,
            'action'       => $action,
            'entity_type'  => $entity::class,
            'entity_id'    => $entity->getKey(),
            'old_snapshot' => $oldSnapshot,
            'new_snapshot' => $newSnapshot,
            'ip_address'   => $this->resolveIp(),
            'user_agent'   => $this->resolveUserAgent(),
            'metadata'     => $metadata,
        ]);
    }

    /**
     * Guard against CLI context where no request exists.
     */
    private function resolveIp(): ?string
    {
        return app()->runningInConsole() ? null : Request::ip();
    }

    private function resolveUserAgent(): ?string
    {
        return app()->runningInConsole() ? null : Request::userAgent();
    }
}
