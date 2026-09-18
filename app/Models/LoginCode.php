<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A one-time 6-digit verification code emailed to a user.
 *
 * Only the HMAC of the code is stored — see LoginCodeService. Nothing in this
 * model issues or checks codes; go through LoginCodeService so the throttles
 * and the "newest code wins" rule are always applied.
 *
 * @property int $user_id
 * @property string $purpose
 * @property string $code_hash
 * @property int $attempts
 */
class LoginCode extends Model
{
    use Prunable;

    protected $table = 'login_codes';

    /**
     * attempts, consumed_at and voided_at are deliberately NOT fillable.
     * They are the security state of the code and are only ever moved by
     * LoginCodeService, never by a mass-assigned array.
     */
    protected $fillable = [
        'user_id',
        'purpose',
        'code_hash',
        'sent_to',
        'request_ip',
        'expires_at',
    ];

    protected $hidden = [
        'code_hash',
    ];

    protected function casts(): array
    {
        return [
            'expires_at'  => 'datetime',
            'consumed_at' => 'datetime',
            'voided_at'   => 'datetime',
            'attempts'    => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Codes that could still be verified right now. */
    public function scopeUsable(Builder $query): Builder
    {
        return $query->whereNull('consumed_at')
            ->whereNull('voided_at')
            ->where('expires_at', '>', now());
    }

    /** Codes not yet used or replaced — may still be expired. */
    public function scopeOutstanding(Builder $query): Builder
    {
        return $query->whereNull('consumed_at')->whereNull('voided_at');
    }

    public function isUsable(): bool
    {
        return $this->consumed_at === null
            && $this->voided_at === null
            && $this->expires_at !== null
            && $this->expires_at->isFuture();
    }

    /**
     * Codes are short-lived; a week is enough history to answer "did we send
     * it?" without the table growing forever. Pruned nightly — see
     * routes/console.php.
     */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDays(7));
    }
}
