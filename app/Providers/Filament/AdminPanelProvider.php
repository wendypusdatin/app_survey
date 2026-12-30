<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Analytics\CrossTabNarrativePage;
use App\Filament\Pages\Analytics\ReportExportPage;
use App\Filament\Pages\Analytics\SurveyStatisticsPage;
use App\Filament\Pages\Auth\CustomLogin;
use App\Filament\Pages\Frontpage\ManageBrandingPage;
use App\Filament\Pages\Frontpage\ManageFooterPage;
use App\Filament\Pages\Frontpage\ManageHeaderPage;
use App\Filament\Pages\Frontpage\ManageHomepagePage;
use App\Filament\Resources\AppModuleResource;
use App\Filament\Resources\AssessmentStandardResource;
use App\Filament\Resources\OrganizationResource;
use App\Filament\Resources\RegionResource;
use App\Filament\Resources\ReusableLabelResource;
use App\Filament\Resources\SurveyGroupResource;
use App\Filament\Resources\SurveyResource;
use App\Filament\Resources\SurveyResponseResource;
use App\Filament\Resources\UserResource;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use BezhanSalleh\FilamentShield\Resources\RoleResource;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;
class AdminPanelProvider extends PanelProvider
{
    public function boot(): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::SCRIPTS_AFTER,
            fn (): HtmlString => new HtmlString(
                '<script src="' . asset('js/chart.umd.min.js') . '"></script>'
            ),
        );
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(CustomLogin::class)
            ->sidebarCollapsibleOnDesktop()
            ->colors([
                'primary' => Color::Teal,
            ])
            ->navigation(function (NavigationBuilder $builder): NavigationBuilder {
                return $builder
                    ->items([
                        NavigationItem::make('Dashboard')
                            ->icon('heroicon-o-home')
                            ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.pages.dashboard'))
                            ->url(fn (): string => Pages\Dashboard::getUrl()),
                    ])
                    ->groups([
                        NavigationGroup::make('Manajemen Instrumen')
                            ->items([
                                ...SurveyGroupResource::getNavigationItems(),
                                ...SurveyResource::getNavigationItems(),
                            ]),
                        NavigationGroup::make('Data Respons & Analisis')
                            ->items([
                                ...SurveyResponseResource::getNavigationItems(),
                                ...SurveyStatisticsPage::getNavigationItems(),
                                ...CrossTabNarrativePage::getNavigationItems(),
                                ...ReportExportPage::getNavigationItems(),
                            ]),
                        NavigationGroup::make('Data Master Referensi')
                            ->collapsed()
                            ->items([
                                ...AppModuleResource::getNavigationItems(),
                                ...RegionResource::getNavigationItems(),
                                ...OrganizationResource::getNavigationItems(),
                                ...AssessmentStandardResource::getNavigationItems(),
                                ...ReusableLabelResource::getNavigationItems(),
                            ]),
                        NavigationGroup::make('Pengaturan Tampilan')
                            ->collapsed()
                            ->items([
                                ...ManageBrandingPage::getNavigationItems(),
                                ...ManageHeaderPage::getNavigationItems(),
                                ...ManageHomepagePage::getNavigationItems(),
                                ...ManageFooterPage::getNavigationItems(),
                            ]),
                        NavigationGroup::make('Manajemen Akses & Keamanan')
                            ->collapsed()
                            ->items([
                                ...UserResource::getNavigationItems(),
                                ...RoleResource::getNavigationItems(),
                            ]),
                    ]);
            })
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
                Widgets\FilamentInfoWidget::class,
            ])
            ->plugins([
                FilamentShieldPlugin::make(),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
