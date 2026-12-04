<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Relations\HasMany;

#
class MuscleGroup extends Model
{
    protected $fillable = [
        'name',
        'description',
        'image',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean',];
    }

    public function exercises(): HasMany
    {
        return $this->hasMany(Exercise::class, 'muscle_group_id');
    }
}
