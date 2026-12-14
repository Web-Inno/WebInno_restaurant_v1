<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Table extends Model
{
    // Legacy `tables.deposit_amount` column is retained temporarily in schema for compatibility,
    // but intentionally excluded from fillable/casts and never used in reservation calculations.
    protected $fillable = ['name', 'capacity', 'status', 'is_active', 'is_reservable'];
    protected $appends = ['menu_url', 'qr_url'];
    protected $hidden = ['qr_code_path'];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'is_active' => 'boolean',
            'is_reservable' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Table $table) {
            $table->public_token ??= (string) Str::uuid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_token';
    }

    public function getMenuUrlAttribute(): string
    {
        return route('guest.menu', $this->public_token);
    }

    public function getQrUrlAttribute(): string
    {
        return $this->qr_code_url ?? route('tables.qr', $this->public_token);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function sessions()
    {
        return $this->hasMany(TableSession::class);
    }

    public function activeSession()
    {
        return $this->hasOne(TableSession::class)->where('status', 'active')->latestOfMany('id');
    }

    public function sessionLinks(): BelongsToMany
    {
        return $this->belongsToMany(TableSession::class, 'table_session_tables')->withTimestamps();
    }

    public function resolveActiveSession(): ?TableSession
    {
        return TableSession::activeForTable($this->id);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    public function multiTableReservations(): BelongsToMany
    {
        return $this->belongsToMany(Reservation::class, 'reservation_tables')->withTimestamps();
    }

    public function blocks()
    {
        return $this->hasMany(TableBlock::class);
    }
}
