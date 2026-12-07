<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class District extends Model
{
    protected $fillable = ['region', 'name'];

    public function institutions(): HasMany
    {
        return $this->hasMany(Institution::class);
    }
}
