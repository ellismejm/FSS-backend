<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogger
{
    public function __construct(private Request $request) {}

    /**
     * @param  array<string, mixed>|null  $metadata
     */
    public function record(
        string $action,
        string $subjectType,
        ?string $subjectId,
        string $description,
        ?User $actor = null,
        ?array $metadata = null,
    ): AuditLog {
        if ($actor === null && $this->request->user() instanceof User) {
            $actor = $this->request->user();
        }

        return AuditLog::create([
            'user_id' => $actor?->id,
            'actor_name' => $actor?->name,
            'actor_email' => $actor?->email,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'description' => $description,
            'metadata' => $metadata,
            'ip_address' => $this->request->ip(),
            'user_agent' => mb_substr((string) $this->request->userAgent(), 0, 2000),
            'created_at' => now(),
        ]);
    }
}
