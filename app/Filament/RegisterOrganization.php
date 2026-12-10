<?php

namespace App\Filament;

use App\Models\Organization;
use App\Services\Audit;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Tenancy\RegisterTenant;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;

class RegisterOrganization extends RegisterTenant
{
    public static function getLabel(): string
    {
        return 'Create organization';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([TextInput::make('name')->required()->maxLength(100)]);
    }

    protected function handleRegistration(array $data): Organization
    {
        return DB::transaction(function () use ($data) {
            $org = Organization::create(['name' => $data['name']]);
            $org->members()->attach(auth()->id(), ['role' => 'owner']);
            Audit::record($org->id, 'organization.created', (string) $org->id, auth()->id());

            return $org;
        });
    }
}
