<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Organizer extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $auditInclude = ['public_name', 'status', 'reason'];

    protected $fillable = ['public_name', 'bio', 'document'];

    protected $primaryKey = 'user_id';
    public $incrementing = false;
    public $timestamps = false;
    protected $hidden = ['document'];

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
