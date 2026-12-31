<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ActivityLogger
{
    public function log(?User $user, string $action, ?Model $subject = null, array $properties = []): void
    {
        $familyId = $user?->current_family_id;

        if (! $familyId) {
            return;
        }

        ActivityLog::query()->create([
            'family_id' => $familyId,
            'user_id' => $user?->id,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'properties' => $properties,
            'ip_address' => request()->ip(),
        ]);
    }
}
