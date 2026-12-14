<?php

namespace App\Models;

use App\Services\ReservationDepositService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReservationDepositRule extends Model
{
    protected $fillable = [
        'label',
        'min_party_size',
        'max_party_size',
        'duration_minutes',
        'min_duration_minutes',
        'max_duration_minutes',
        'deposit_amount',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'min_party_size' => 'integer',
            'max_party_size' => 'integer',
            'duration_minutes' => 'integer',
            'min_duration_minutes' => 'integer',
            'max_duration_minutes' => 'integer',
            'deposit_amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (ReservationDepositRule $rule) {
            $minDur = $rule->min_duration_minutes ?? $rule->duration_minutes ?? 90;
            $maxDur = $rule->max_duration_minutes ?? $rule->duration_minutes ?? $minDur;
            $rule->min_duration_minutes = (int) $minDur;
            $rule->max_duration_minutes = (int) $maxDur;
            $rule->duration_minutes = (int) $minDur;
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'deposit_rule_id');
    }

    public function displayLabel(): string
    {
        if (filled($this->label)) {
            return $this->label;
        }

        $partyRange = $this->min_party_size === $this->max_party_size
            ? "{$this->min_party_size} guests"
            : "{$this->min_party_size}–{$this->max_party_size} guests";

        $minDur = (int) ($this->min_duration_minutes ?: $this->duration_minutes);
        $maxDur = (int) ($this->max_duration_minutes ?: $this->duration_minutes);
        $durationLabel = $minDur === $maxDur
            ? "{$minDur} min"
            : "{$minDur}–{$maxDur} min";

        return "{$partyRange} · {$durationLabel}";
    }

    /**
     * Check whether an active rule overlaps with the given party-size and duration ranges.
     */
    public static function hasActiveOverlap(
        int $minPartySize,
        int $maxPartySize,
        int $minDurationMinutes,
        ?int $maxDurationMinutes = null,
        ?int $ignoreRuleId = null,
    ): bool {
        $maxDurationMinutes ??= $minDurationMinutes;

        return static::query()
            ->active()
            ->where('min_party_size', '<=', $maxPartySize)
            ->where('max_party_size', '>=', $minPartySize)
            ->where('min_duration_minutes', '<=', $maxDurationMinutes)
            ->where('max_duration_minutes', '>=', $minDurationMinutes)
            ->when($ignoreRuleId !== null, fn (Builder $q) => $q->where('id', '!=', $ignoreRuleId))
            ->exists();
    }

    /**
     * @return array{rule: ?self, error: ?string}
     */
    public static function matchSingleRule(int $partySize, int $durationMinutes): array
    {
        $result = app(ReservationDepositService::class)->calculateDeposit($partySize, $durationMinutes);

        return [
            'rule' => $result['rule'],
            'error' => $result['error'],
        ];
    }
}
