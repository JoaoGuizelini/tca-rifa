<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $auditInclude = ['name'];

    public $timestamps = false;

    protected $fillable = ['name'];

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }
}
