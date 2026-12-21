<?php

namespace App\Modules\Secrets\Models;

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Encryption\EncryptedWithSecretsKey;
use App\Modules\Secrets\Policies\SecretPolicy;
use Database\Factories\SecretFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(SecretFactory::class)]
#[UsePolicy(SecretPolicy::class)]
#[Fillable(['title', 'username', 'password', 'notes'])]
#[Hidden(['username', 'password', 'notes'])]
class Secret extends Model
{
    /** @use HasFactory<SecretFactory> */
    use HasFactory;

    /**
     * Sensitive fields are encrypted with SECRETS_KEY before they are stored (D5).
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'username' => EncryptedWithSecretsKey::class,
            'password' => EncryptedWithSecretsKey::class,
            'notes' => EncryptedWithSecretsKey::class,
        ];
    }

    /**
     * The user who owns the secret.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The optional category of the secret (D1).
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
