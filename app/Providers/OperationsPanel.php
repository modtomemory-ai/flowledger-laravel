<?php

namespace App\Providers;

use App\Filament\LocalAvatar;
use App\Filament\RegisterOrganization;
use App\Models\Organization;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class OperationsPanel extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel->default()->id('ops')->path('ops')->brandName('FlowLedger')->defaultAvatarProvider(LocalAvatar::class)
            ->login()->registration()->passwordReset()->tenant(Organization::class)->tenantRegistration(RegisterOrganization::class)
            ->colors(['primary' => Color::Teal, 'gray' => Color::Slate])->sidebarCollapsibleOnDesktop()
            ->font('Inter', provider: LocalFontProvider::class, url: asset('ledger.css'))
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->middleware([EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class, AuthenticateSession::class,
                ShareErrorsFromSession::class, VerifyCsrfToken::class, SubstituteBindings::class, DisableBladeIconComponents::class, DispatchServingFilamentEvent::class])
            ->authMiddleware([Authenticate::class], isPersistent: true);
    }
}
