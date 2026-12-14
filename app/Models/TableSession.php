<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TableSession extends Model
{
    protected $fillable = [
        'table_id',
        'reservation_id',
        'join_code',
        'status',
        'opened_at',
        'closed_at',
        'closed_by',
    ];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(Table::class);
    }

    public function tables(): BelongsToMany
    {
        return $this->belongsToMany(Table::class, 'table_session_tables')->withTimestamps();
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public static function activeForTable(int $tableId, bool $lock = false): ?self
    {
        $query = static::query()
            ->where('status', 'active')
            ->where(function ($q) use ($tableId) {
                $q->where('table_id', $tableId)
                    ->orWhereHas('tables', fn ($tq) => $tq->where('tables.id', $tableId));
            })
            ->latest('id');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    public static function generateJoinCode(): string
    {
        return str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
    }
}
