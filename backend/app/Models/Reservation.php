<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reservation extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $auditInclude = ['user_id', 'campaign_id', 'numbers', 'total', 'expires', 'status'];

    protected $fillable = ['numbers'];

    protected function casts(): array
    {
        return ['numbers' => 'array'];
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function campaign(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function tickets(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
