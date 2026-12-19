<?php

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Models\SecurityEvent;
use App\Modules\Identity\Models\User;

class RecordSecurityEvent
{
    public function handle(SecurityEventType $type, ?User $user, ?string $ipAddress, ?string $userAgent): SecurityEvent
    {
        return SecurityEvent::create([
            'user_id' => $user?->id,
            'type' => $type,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent === null ? null : mb_substr($userAgent, 0, 512),
        ]);
    }
}
