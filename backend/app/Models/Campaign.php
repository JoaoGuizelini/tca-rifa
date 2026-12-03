<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Campaign extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $auditInclude = [
        'title',
        'prize',
        'quantity',
        'price',
        'starts',
        'ends',
        'category_id',
        'owner_id',
        'status',
        'reason',
        'winner',
    ];

    protected $fillable = [
        'title',
        'description',
        'prize',
        'rules',
        'quantity',
        'price',
        'starts',
        'ends',
        'category_id',
        'photos',
    ];

    protected function casts(): array
    {
        return ['photos' => 'array'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function reservations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function tickets(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
