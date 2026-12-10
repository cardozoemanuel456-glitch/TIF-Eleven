<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tecnologia extends Model
{
    protected $table = 'tecnologias';

    protected $fillable = ['nombre'];

    public function tifs(): BelongsToMany
    {
        return $this->belongsToMany(Tif::class);
    }
}
