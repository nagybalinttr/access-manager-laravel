<?php

namespace App\Modules\Identity\Models;

use App\Modules\Identity\Enums\SecurityEventType;
use Database\Factories\SecurityEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A security-relevant event of an account (D19). Stores who, what, when and
 * from where, never credentials, tokens or the email address that was typed.
 */
#[UseFactory(SecurityEventFactory::class)]
#[Fillable(['user_id', 'type', 'ip_address', 'user_agent'])]
class SecurityEvent extends Model
{
    /** @use HasFactory<SecurityEventFactory> */
    use HasFactory, MassPrunable;

    /** Days an event is kept; older events are pruned daily by the scheduler. */
    public const RETENTION_DAYS = 90;

    /** Events are never updated. */
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => SecurityEventType::class,
        ];
    }

    /**
     * The user the event belongs to, if the account is known.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The events that `php artisan model:prune` deletes.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays(self::RETENTION_DAYS));
    }
}
