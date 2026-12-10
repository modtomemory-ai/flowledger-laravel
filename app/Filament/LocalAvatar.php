<?php

namespace App\Filament;

use App\Models\Organization;
use Filament\AvatarProviders\Contracts\AvatarProvider;
use Illuminate\Database\Eloquent\Model;

class LocalAvatar implements AvatarProvider
{
    public function get(Model $record): string
    {
        return asset($record instanceof Organization ? 'organization.svg' : 'operator.svg');
    }
}
