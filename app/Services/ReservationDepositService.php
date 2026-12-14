<?php

namespace App\Services;

use App\Models\ReservationDepositRule;
use App\Models\Setting;
use App\Models\Table;

class ReservationDepositService
{
    /**
     * Calculate the authoritative reservation deposit from active
     * party-size + duration rules, with optional explicit fallback
     * only when zero rules match.
     *
     * @return array{
     *     matched: bool,
     *     rule: ?ReservationDepositRule,
     *     deposit_amount: ?float,
     *     rule_label: ?string,
     *     status: string,
     *     error: ?string
     * }
     */
    public function calculateDeposit(int $partySize, int $durationMinutes): array
    {
        $matches = ReservationDepositRule::query()
            ->active()
            ->where('min_party_size', '<=', $partySize)
            ->where('max_party_size', '>=', $partySize)
            ->where('min_duration_minutes', '<=', $durationMinutes)
            ->where('max_duration_minutes', '>=', $durationMinutes)
            ->get();

        if ($matches->count() === 1) {
            /** @var ReservationDepositRule $rule */
            $rule = $matches->first();

            return [
                'matched' => true,
                'rule' => $rule,
                'deposit_amount' => (float) $rule->deposit_amount,
                'rule_label' => $rule->displayLabel(),
                'status' => 'matched',
                'error' => null,
            ];
        }

        if ($matches->count() > 1) {
            return [
                'matched' => false,
                'rule' => null,
                'deposit_amount' => null,
                'rule_label' => null,
                'status' => 'ambiguous',
                'error' => 'Multiple deposit rules matched this party size and duration. Please contact the restaurant to complete your booking.',
            ];
        }

        if (Setting::isReservationFallbackDepositEnabled()) {
            return [
                'matched' => true,
                'rule' => null,
                'deposit_amount' => Setting::reservationFallbackDepositAmount(),
                'rule_label' => 'Default Fallback Deposit',
                'status' => 'fallback',
                'error' => null,
            ];
        }

        return [
            'matched' => false,
            'rule' => null,
            'deposit_amount' => null,
            'rule_label' => null,
            'status' => 'missing',
            'error' => 'Online booking is unavailable for this party size and duration because no deposit rule is configured. Please contact the restaurant directly.',
        ];
    }

    /**
     * Detect guest-count gaps across active reservable tables for the default duration.
     *
     * @return array{max_capacity: int, default_duration: int, uncovered_ranges: array<int, string>}
     */
    public function coverageGaps(): array
    {
        $maxCapacity = (int) Table::query()
            ->where('is_active', true)
            ->where('is_reservable', true)
            ->max('capacity');
        $defaultDuration = Setting::reservationDurationMinutes();

        if ($maxCapacity < 1) {
            return [
                'max_capacity' => 0,
                'default_duration' => $defaultDuration,
                'uncovered_ranges' => [],
            ];
        }

        $rules = ReservationDepositRule::query()
            ->active()
            ->where('min_duration_minutes', '<=', $defaultDuration)
            ->where('max_duration_minutes', '>=', $defaultDuration)
            ->get();

        $uncovered = [];
        for ($size = 1; $size <= $maxCapacity; $size++) {
            $covered = $rules->contains(
                fn (ReservationDepositRule $r) => $r->min_party_size <= $size && $r->max_party_size >= $size
            );
            if (! $covered) {
                $uncovered[] = $size;
            }
        }

        if ($uncovered === []) {
            return [
                'max_capacity' => $maxCapacity,
                'default_duration' => $defaultDuration,
                'uncovered_ranges' => [],
            ];
        }

        $ranges = [];
        $start = $uncovered[0];
        $prev = $uncovered[0];
        for ($i = 1; $i < count($uncovered); $i++) {
            if ($uncovered[$i] === $prev + 1) {
                $prev = $uncovered[$i];
                continue;
            }
            $ranges[] = $start === $prev ? "{$start} guests" : "{$start}–{$prev} guests";
            $start = $uncovered[$i];
            $prev = $uncovered[$i];
        }
        $ranges[] = $start === $prev ? "{$start} guests" : "{$start}–{$prev} guests";

        return [
            'max_capacity' => $maxCapacity,
            'default_duration' => $defaultDuration,
            'uncovered_ranges' => $ranges,
        ];
    }
}
