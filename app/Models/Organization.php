<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Organization extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'synthetic'];

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'organization_memberships')->withPivot('role');
    }
}
