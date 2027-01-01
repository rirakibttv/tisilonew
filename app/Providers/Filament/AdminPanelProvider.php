<?php

namespace App\Providers\Filament;

use App\Enums\AdminNavigationGroup;
use App\Filament\Pages\ApiIntegrationSettings;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\FraudChecker;
use App\Filament\Pages\GeneralSettings;
use App\Filament\Pages\ModuleOverview;
use App\Filament\Pages\OfferSettings;
use App\Filament\Pages\PosSystem;
use App\Filament\Pages\SeoOverview;
use App\Filament\Auth\EmployeeLogin;
use App\Filament\Resources\Coupons\CouponResource;
use App\Filament\Resources\Coupons\Pages\CreateCoupon;
use App\Filament\Resources\Coupons\Pages\ListCoupons;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Expenses\ExpenseResource;
use App\Filament\Resources\Expenses\Pages\ListExpenses;
use App\Filament\Resources\ExpenseHeads\ExpenseHeadResource;
use App\Filament\Resources\ExpenseHeads\Pages\ListExpenseHeads;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\Employees\Pages\ListEmployees;
use App\Filament\Resources\Attendances\AttendanceResource;
use App\Filament\Resources\Attendances\Pages\ListAttendances;
use App\Filament\Resources\Leaves\LeaveResource;
use App\Filament\Resources\Leaves\Pages\ListLeaves;
use App\Filament\Resources\Salaries\SalaryResource;
use App\Filament\Resources\Salaries\Pages\ListSalaries;
use App\Filament\Resources\Bonuses\BonusResource;
use App\Filament\Resources\Bonuses\Pages\ListBonuses;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\ContactMessages\Pages\ListContactMessages;
use App\Filament\Resources\NewsletterSubscribers\NewsletterSubscriberResource;
use App\Filament\Resources\NewsletterSubscribers\Pages\ListNewsletterSubscribers;
use App\Filament\Resources\Departments\DepartmentResource;
use App\Filament\Resources\Departments\Pages\ListDepartments;
use App\Filament\Resources\FlashSaleResource;
use App\Filament\Resources\FundAccounts\FundAccountResource;
use App\Filament\Resources\FundAccounts\Pages\ListFundAccounts;
use App\Filament\Resources\IncompleteOrders\Pages\ListIncompleteOrders;
use App\Filament\Resources\Investors\InvestorResource;
use App\Filament\Resources\Investors\Pages\ListInvestors;
use App\Filament\Resources\LandingPages\Pages\CreateLandingPage;
use App\Filament\Resources\LandingPageGroups\Pages\ListLandingPageGroups;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ListPendingOrders;
use App\Filament\Resources\Orders\Pages\ListVendorOrders;
use App\Filament\Resources\Permissions\Pages\ListPermissions;
use App\Filament\Resources\PopupOffers\Pages\ListPopupOffers;
use App\Filament\Resources\ProductReviews\Pages\CreateProductReview;
use App\Filament\Resources\ProductReviews\Pages\ListPendingProductReviews;
use App\Filament\Resources\ProductReviews\Pages\ListProductReviews;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\Pages\PendingProducts;
use App\Filament\Resources\Purchases\Pages\ListPurchases;
use App\Filament\Resources\Purchases\PurchaseResource;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\SliderGroups\Pages\ListSliderGroups;
use App\Filament\Resources\Suppliers\Pages\ListSuppliers;
use App\Filament\Resources\Suppliers\SupplierResource;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Support\SiteBranding;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(EmployeeLogin::class)
            ->passwordReset()
            ->brandName('TISILO ERP')
            ->favicon(fn (): string => SiteBranding::faviconUrl())
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('15.5rem')
            ->maxContentWidth(Width::Full)
            ->darkMode()
            ->defaultThemeMode(ThemeMode::System)
            ->themeSwitcher(false)
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->renderHook(
                PanelsRenderHook::HEAD_START,
                fn () => view('filament.partials.system-theme'),
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_START,
                fn () => view('filament.partials.visit-site'),
            )
            ->renderHook(
                PanelsRenderHook::SCRIPTS_AFTER,
                fn () => view('filament.partials.sidebar-accordion'),
            )
            ->colors([
                'primary' => Color::Indigo,
            ])

            ->navigationGroups(AdminNavigationGroup::class)

            ->discoverResources(
                in: app_path('Filament/Resources'),
                for: 'App\Filament\Resources'
            )

            ->discoverPages(
                in: app_path('Filament/Pages'),
                for: 'App\Filament\Pages'
            )

            ->pages([
                Dashboard::class,
            ])

            ->navigationItems([
                ...array_map(
                    fn (AdminNavigationGroup $group): NavigationItem => NavigationItem::make('Overview')
                        ->key('module-overview-'.$group->name)
                        ->group($group)
                        ->icon($group->getIcon())
                        ->sort(-100)
                        ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.pages.module-overview')
                            && request()->string('module')->toString() === $group->slug())
                        ->url(fn (): string => ModuleOverview::getUrl(['module' => $group->slug()])),
                    array_values(array_filter(
                        AdminNavigationGroup::cases(),
                        fn (AdminNavigationGroup $group): bool => ! in_array($group, [
                            AdminNavigationGroup::PosSystem,
                            AdminNavigationGroup::FraudCheckerApi,
                            AdminNavigationGroup::ProductsInfo,
                            AdminNavigationGroup::OrderPanel,
                            AdminNavigationGroup::Shipping,
                            AdminNavigationGroup::OfferPanel,
                            AdminNavigationGroup::Coupons,
                            AdminNavigationGroup::Accounts,
                            AdminNavigationGroup::LandingPage,
                            AdminNavigationGroup::Reviews,
                            AdminNavigationGroup::SeoOverview,
                            AdminNavigationGroup::ApiIntegration,
                            AdminNavigationGroup::User,
                            AdminNavigationGroup::Pages,
                            AdminNavigationGroup::GeneralSettings,
                            AdminNavigationGroup::Marketing,
                        ], true),
                    )),
                ),

                NavigationItem::make('POS System')
                    ->key('pos-system-direct')
                    ->icon(Heroicon::OutlinedCalculator)
                    ->sort(-1)
                    ->visible(fn (): bool => PosSystem::canAccess())
                    ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.pages.pos'))
                    ->url(fn (): string => PosSystem::getUrl()),

                NavigationItem::make('Fraud Checker API')
                    ->key('fraud-checker-direct')
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->sort(0)
                    ->visible(fn (): bool => FraudChecker::canAccess())
                    ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.pages.fraud-checker'))
                    ->url(fn (): string => FraudChecker::getUrl()),

                ...$this->orderPanelNavigationItems(),

                ...$this->offerPanelNavigationItems(),

                ...$this->couponNavigationItems(),

                ...$this->accountsNavigationItems(),

                ...$this->blogNavigationItems(),

                ...$this->crmHrNavigationItems(),

                ...$this->marketingNavigationItems(),

                ...$this->landingPageNavigationItems(),

                ...$this->reviewNavigationItems(),

                ...$this->apiIntegrationNavigationItems(),

                ...$this->userNavigationItems(),

                ...$this->contentPageNavigationItems(),

                ...$this->generalSettingsNavigationItems(),

                NavigationItem::make('Visitor Analytics')
                    ->key('seo-overview-master')
                    ->group(AdminNavigationGroup::SeoOverview)
                    ->icon(Heroicon::OutlinedChartBarSquare)
                    ->sort(-100)
                    ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.pages.seo-overview')
                        && request()->string('platform', 'all')->toString() === 'all')
                    ->url(fn (): string => SeoOverview::getUrl(['platform' => 'all', 'period' => 1])),

                NavigationItem::make('Facebook Overview')
                    ->key('seo-overview-facebook')
                    ->group(AdminNavigationGroup::SeoOverview)
                    ->icon(Heroicon::OutlinedShare)
                    ->sort(-99)
                    ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.pages.seo-overview')
                        && request()->string('platform')->toString() === 'facebook')
                    ->url(fn (): string => SeoOverview::getUrl(['platform' => 'facebook'])),

                NavigationItem::make('Google Overview')
                    ->key('seo-overview-google')
                    ->group(AdminNavigationGroup::SeoOverview)
                    ->icon(Heroicon::OutlinedMagnifyingGlass)
                    ->sort(-98)
                    ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.pages.seo-overview')
                        && request()->string('platform')->toString() === 'google')
                    ->url(fn (): string => SeoOverview::getUrl(['platform' => 'google'])),

                NavigationItem::make('Add New Product')
                    ->group(AdminNavigationGroup::ProductsInfo)
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->sort(1)
                    ->url(fn (): string => CreateProduct::getUrl()),

                NavigationItem::make('Pending Products')
                    ->group(AdminNavigationGroup::ProductsInfo)
                    ->icon(Heroicon::OutlinedClock)
                    ->sort(2)
                    ->url(fn (): string => PendingProducts::getUrl()),

                NavigationItem::make('All Products')
                    ->group(AdminNavigationGroup::ProductsInfo)
                    ->icon(Heroicon::OutlinedShoppingBag)
                    ->sort(3)
                    ->url(fn (): string => ListProducts::getUrl()),
            ])

            ->discoverWidgets(
                in: app_path('Filament/Widgets'),
                for: 'App\Filament\Widgets'
            )

            ->widgets([
                AccountWidget::class,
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

    /** @return array<NavigationItem> */
    private function couponNavigationItems(): array
    {
        return [
            NavigationItem::make('Add New Coupon')
                ->key('coupon-create')
                ->group(AdminNavigationGroup::Coupons)
                ->icon(Heroicon::OutlinedPlusCircle)
                ->sort(0)
                ->visible(fn (): bool => CouponResource::canCreate())
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.coupons.create'))
                ->url(fn (): string => CreateCoupon::getUrl()),

            NavigationItem::make('All Coupon')
                ->key('coupon-all')
                ->group(AdminNavigationGroup::Coupons)
                ->icon(Heroicon::OutlinedTicket)
                ->sort(1)
                ->visible(fn (): bool => CouponResource::canViewAny())
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.coupons.index')
                    || request()->routeIs('filament.admin.resources.coupons.edit'))
                ->url(fn (): string => ListCoupons::getUrl()),
        ];
    }

    /** @return array<NavigationItem> */
    private function accountsNavigationItems(): array
    {
        return [
            NavigationItem::make('Purchases')
                ->key('accounts-purchases')
                ->group(AdminNavigationGroup::Accounts)
                ->icon(Heroicon::OutlinedReceiptPercent)
                ->sort(0)
                ->visible(fn (): bool => PurchaseResource::canViewAny())
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.purchases.*'))
                ->url(fn (): string => ListPurchases::getUrl()),

            NavigationItem::make('Suppliers')
                ->key('accounts-suppliers')
                ->group(AdminNavigationGroup::Accounts)
                ->icon(Heroicon::OutlinedTruck)
                ->sort(1)
                ->visible(fn (): bool => SupplierResource::canViewAny())
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.suppliers.*'))
                ->url(fn (): string => ListSuppliers::getUrl()),

            NavigationItem::make('Investors')
                ->key('accounts-investors')
                ->group(AdminNavigationGroup::Accounts)
                ->icon(Heroicon::OutlinedUserGroup)
                ->sort(2)
                ->visible(fn (): bool => InvestorResource::canViewAny())
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.investors.*'))
                ->url(fn (): string => ListInvestors::getUrl()),

            NavigationItem::make('Bank Accounts')
                ->key('accounts-fund-accounts')
                ->group(AdminNavigationGroup::Accounts)
                ->icon(Heroicon::OutlinedBuildingLibrary)
                ->sort(3)
                ->visible(fn (): bool => FundAccountResource::canViewAny())
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.fund-accounts.*'))
                ->url(fn (): string => ListFundAccounts::getUrl()),

            NavigationItem::make('Expenses')
                ->key('accounts-expenses')
                ->group(AdminNavigationGroup::Accounts)
                ->icon(Heroicon::OutlinedBanknotes)
                ->sort(4)
                ->visible(fn (): bool => ExpenseResource::canViewAny())
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.expenses.*'))
                ->url(fn (): string => ListExpenses::getUrl()),

            NavigationItem::make('General Information')
                ->key('accounts-general-information')
                ->group(AdminNavigationGroup::Accounts)
                ->icon(Heroicon::OutlinedRectangleStack)
                ->sort(5)
                ->visible(fn (): bool => ExpenseHeadResource::canViewAny())
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.expense-heads.*'))
                ->url(fn (): string => ListExpenseHeads::getUrl()),
        ];
    }

    /** @return array<NavigationItem> */
    private function crmHrNavigationItems(): array
    {
        return [
            NavigationItem::make('Employees')
                ->key('crm-hr-employees')
                ->group(AdminNavigationGroup::CrmHr)
                ->icon(Heroicon::OutlinedUserGroup)
                ->sort(0)
                ->visible(fn (): bool => EmployeeResource::canViewAny())
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.employees.*'))
                ->url(fn (): string => ListEmployees::getUrl()),

            NavigationItem::make('Departments')
                ->key('crm-hr-departments')
                ->group(AdminNavigationGroup::CrmHr)
                ->icon(Heroicon::OutlinedBuildingOffice2)
                ->sort(5)
                ->visible(fn (): bool => DepartmentResource::canViewAny())
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.departments.*'))
                ->url(fn (): string => ListDepartments::getUrl()),

            NavigationItem::make('Attendance')
                ->key('crm-hr-attendance')
                ->group(AdminNavigationGroup::CrmHr)
                ->icon(Heroicon::OutlinedClock)
                ->sort(1)
                ->visible(fn (): bool => AttendanceResource::canViewAny())
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.attendances.*'))
                ->url(fn (): string => ListAttendances::getUrl()),

            NavigationItem::make('Leaves')
                ->key('crm-hr-leaves')
                ->group(AdminNavigationGroup::CrmHr)
                ->icon(Heroicon::OutlinedCalendarDays)
                ->sort(2)
                ->visible(fn (): bool => LeaveResource::canViewAny())
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.leaves.*'))
                ->url(fn (): string => ListLeaves::getUrl()),

            NavigationItem::make('Salaries')
                ->key('crm-hr-salaries')
                ->group(AdminNavigationGroup::CrmHr)
                ->icon(Heroicon::OutlinedBanknotes)
                ->sort(3)
                ->visible(fn (): bool => SalaryResource::canViewAny())
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.salaries.*'))
                ->url(fn (): string => ListSalaries::getUrl()),

            NavigationItem::make('Bonuses')
                ->key('crm-hr-bonuses')
                ->group(AdminNavigationGroup::CrmHr)
                ->icon(Heroicon::OutlinedGift)
                ->sort(4)
                ->visible(fn (): bool => BonusResource::canViewAny())
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.bonuses.*'))
                ->url(fn (): string => ListBonuses::getUrl()),
        ];
    }

    /** @return array<NavigationItem> */
    private function marketingNavigationItems(): array
    {
        return [
            NavigationItem::make('Messages')
                ->key('marketing-messages')
                ->group(AdminNavigationGroup::Marketing)
                ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->sort(0)
                ->visible(fn (): bool => ContactMessageResource::canViewAny())
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.contact-messages.*'))
                ->url(fn (): string => ListContactMessages::getUrl()),

            NavigationItem::make('Newsletter Subscribers')
                ->key('marketing-newsletter-subscribers')
                ->group(AdminNavigationGroup::Marketing)
                ->icon(Heroicon::OutlinedEnvelope)
                ->sort(1)
                ->visible(fn (): bool => NewsletterSubscriberResource::canViewAny())
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.newsletter-subscribers.*'))
                ->url(fn (): string => ListNewsletterSubscribers::getUrl()),
        ];
    }

    /** @return array<NavigationItem> */
    private function landingPageNavigationItems(): array
    {
        return [
            NavigationItem::make('Create Landing Page')
                ->key('landing-page-create')
                ->group(AdminNavigationGroup::LandingPage)
                ->icon(Heroicon::OutlinedPlusCircle)
                ->sort(0)
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.landing-pages.create'))
                ->url(fn (): string => CreateLandingPage::getUrl()),

            NavigationItem::make('All Landing Pages')
                ->key('landing-page-all')
                ->group(AdminNavigationGroup::LandingPage)
                ->icon(Heroicon::OutlinedWindow)
                ->sort(1)
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.landing-page-groups.*', 'filament.admin.resources.landing-pages.*'))
                ->url(fn (): string => ListLandingPageGroups::getUrl()),
        ];
    }

    /** @return array<NavigationItem> */
    private function offerPanelNavigationItems(): array
    {
        return [
            NavigationItem::make('Banner & Slider')
                ->key('offer-panel-banner-slider')
                ->group(AdminNavigationGroup::OfferPanel)
                ->icon(Heroicon::OutlinedPhoto)
                ->sort(0)
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.slider-groups.*'))
                ->url(fn (): string => ListSliderGroups::getUrl()),

            NavigationItem::make('PopUp Offer')
                ->key('offer-panel-popup')
                ->group(AdminNavigationGroup::OfferPanel)
                ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
                ->sort(1)
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.popup-offers.*'))
                ->url(fn (): string => ListPopupOffers::getUrl()),

            NavigationItem::make('Flash Sale')
                ->key('offer-panel-flash-sale')
                ->group(AdminNavigationGroup::OfferPanel)
                ->icon(Heroicon::OutlinedBolt)
                ->sort(2)
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.flash-sales.*'))
                ->url(fn (): string => FlashSaleResource::getUrl('index')),

            NavigationItem::make('Offer Settings')
                ->key('offer-panel-settings')
                ->group(AdminNavigationGroup::OfferPanel)
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->sort(4)
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.pages.offer-settings'))
                ->url(fn (): string => OfferSettings::getUrl()),
        ];
    }

    /** @return array<NavigationItem> */
    private function reviewNavigationItems(): array
    {
        return [
            NavigationItem::make('Create Review')
                ->key('review-create')
                ->group(AdminNavigationGroup::Reviews)
                ->icon(Heroicon::OutlinedPlusCircle)
                ->sort(0)
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.product-reviews.create'))
                ->url(fn (): string => CreateProductReview::getUrl()),

            NavigationItem::make('Pending Review')
                ->key('review-pending')
                ->group(AdminNavigationGroup::Reviews)
                ->icon(Heroicon::OutlinedClock)
                ->sort(1)
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.product-reviews.pending'))
                ->url(fn (): string => ListPendingProductReviews::getUrl()),

            NavigationItem::make('All Review')
                ->key('review-all')
                ->group(AdminNavigationGroup::Reviews)
                ->icon(Heroicon::OutlinedStar)
                ->sort(2)
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.product-reviews.index'))
                ->url(fn (): string => ListProductReviews::getUrl()),
        ];
    }

    /** @return array<NavigationItem> */
    private function orderPanelNavigationItems(): array
    {
        return [
            NavigationItem::make('Pending Order')
                ->key('order-panel-pending')
                ->group(AdminNavigationGroup::OrderPanel)
                ->icon(Heroicon::OutlinedClock)
                ->sort(0)
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.orders.pending'))
                ->url(fn (): string => ListPendingOrders::getUrl()),

            NavigationItem::make('Incomplete Order')
                ->key('order-panel-incomplete')
                ->group(AdminNavigationGroup::OrderPanel)
                ->icon(Heroicon::OutlinedExclamationTriangle)
                ->sort(1)
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.incomplete-orders.*'))
                ->url(fn (): string => ListIncompleteOrders::getUrl()),

            NavigationItem::make('Vendor Order')
                ->key('order-panel-vendor')
                ->group(AdminNavigationGroup::OrderPanel)
                ->icon(Heroicon::OutlinedBuildingStorefront)
                ->sort(2)
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.orders.vendor'))
                ->url(fn (): string => ListVendorOrders::getUrl()),

            NavigationItem::make('All Order')
                ->key('order-panel-all')
                ->group(AdminNavigationGroup::OrderPanel)
                ->icon(Heroicon::OutlinedClipboardDocumentList)
                ->sort(3)
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.orders.index'))
                ->url(fn (): string => ListOrders::getUrl()),
        ];
    }

    /** @return array<NavigationItem> */
    private function apiIntegrationNavigationItems(): array
    {
        $items = [
            ['payment', 'Payment Gateway', Heroicon::OutlinedCreditCard],
            ['sms', 'SMS Gateway', Heroicon::OutlinedChatBubbleLeftRight],
            ['courier', 'Courier API', Heroicon::OutlinedTruck],
            ['facebook_capi', 'Facebook CAPI', Heroicon::OutlinedShare],
            ['facebook_catalog', 'Meta Catalog', Heroicon::OutlinedShoppingBag],
            ['facebook_auto_post', 'FB Auto Post', Heroicon::OutlinedPaperAirplane],
            ['search_console', 'Google Search Console', Heroicon::OutlinedMagnifyingGlass],
            ['fraud', 'Manage Fraud Checker', Heroicon::OutlinedShieldCheck],
            ['google_analytics', 'Google Analytics', Heroicon::OutlinedChartBarSquare],
            ['google_tag_manager', 'Google Tag Manager', Heroicon::OutlinedTag],
            ['cloudflare', 'Cloudflare API', Heroicon::OutlinedGlobeAlt],
        ];

        return array_map(
            fn (array $item, int $sort): NavigationItem => NavigationItem::make($item[1])
                ->key('api-integration-'.$item[0])
                ->group(AdminNavigationGroup::ApiIntegration)
                ->icon($item[2])
                ->sort($sort)
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.pages.api-integrations')
                    && request()->string('section', 'payment')->toString() === $item[0])
                ->url(fn (): string => ApiIntegrationSettings::getUrl(['section' => $item[0]])),
            $items,
            array_keys($items),
        );
    }

    /** @return array<NavigationItem> */
    private function generalSettingsNavigationItems(): array
    {
        $items = [
            ['general', 'General Setting', Heroicon::OutlinedCog6Tooth],
            ['business_logic', 'Business Logic', Heroicon::OutlinedAdjustmentsHorizontal],
            ['social', 'Social Media', Heroicon::OutlinedShare],
            ['contact', 'Contact Numbers', Heroicon::OutlinedPhone],
            ['order_restriction', 'Order Restriction', Heroicon::OutlinedAdjustmentsHorizontal],
            ['email', 'Email Settings', Heroicon::OutlinedEnvelope],
            ['cronjob', 'Cronjob', Heroicon::OutlinedClock],
        ];

        return array_map(
            fn (array $item, int $sort): NavigationItem => NavigationItem::make($item[1])
                ->key('general-settings-'.$item[0])
                ->group(AdminNavigationGroup::GeneralSettings)
                ->icon($item[2])
                ->sort($sort)
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.pages.general-settings')
                    && request()->string('section', 'general')->toString() === $item[0])
                ->url(fn (): string => GeneralSettings::getUrl(['section' => $item[0]])),
            $items,
            array_keys($items),
        );
    }

    /** @return array<NavigationItem> */
    private function contentPageNavigationItems(): array
    {
        $items = [
            ['create', 'Create Page', Heroicon::OutlinedDocumentPlus],
            [null, 'All Pages', Heroicon::OutlinedDocumentText],
            ['contact-us', 'Contact Us', Heroicon::OutlinedPhone],
            ['about-us', 'About Us', Heroicon::OutlinedInformationCircle],
            ['policies-and-notes', 'Policies and Notes', Heroicon::OutlinedDocumentText],
            ['order-policy', 'Order Policy', Heroicon::OutlinedDocumentText],
        ];

        return array_map(
            fn (array $item, int $sort): NavigationItem => NavigationItem::make($item[1])
                ->key('content-pages-'.($item[0] ?? 'all'))
                ->group(AdminNavigationGroup::Pages)
                ->icon($item[2])
                ->sort($sort)
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.pages.general-settings')
                    && request()->string('section')->toString() === 'pages'
                    && request()->string('page')->toString() === ($item[0] ?? ''))
                ->url(fn (): string => GeneralSettings::getUrl(array_filter([
                    'section' => 'pages',
                    'page' => $item[0],
                ]))),
            $items,
            array_keys($items),
        );
    }

    /** @return array<NavigationItem> */
    private function blogNavigationItems(): array
    {
        return [
            NavigationItem::make('Add New Blog')
                ->key('blog-create')
                ->group(AdminNavigationGroup::Blog)
                ->icon(Heroicon::OutlinedDocumentPlus)
                ->sort(0)
                ->visible(fn (): bool => \App\Filament\Resources\BlogPosts\BlogPostResource::canCreate())
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.blogs.create'))
                ->url(fn (): string => \App\Filament\Resources\BlogPosts\BlogPostResource::getUrl('create')),
            NavigationItem::make('All Blogs')
                ->key('blog-all')
                ->group(AdminNavigationGroup::Blog)
                ->icon(Heroicon::OutlinedBookOpen)
                ->sort(1)
                ->visible(fn (): bool => \App\Filament\Resources\BlogPosts\BlogPostResource::canViewAny())
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.blogs.index', 'filament.admin.resources.blogs.edit'))
                ->url(fn (): string => \App\Filament\Resources\BlogPosts\BlogPostResource::getUrl('index')),
        ];
    }

    /** @return array<NavigationItem> */
    private function userNavigationItems(): array
    {
        return [
            NavigationItem::make('User')
                ->key('user-all')
                ->group(AdminNavigationGroup::User)
                ->icon(Heroicon::OutlinedUser)
                ->sort(0)
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.users.*'))
                ->url(fn (): string => ListUsers::getUrl()),

            NavigationItem::make('Roles')
                ->key('user-roles')
                ->group(AdminNavigationGroup::User)
                ->icon(Heroicon::OutlinedIdentification)
                ->sort(1)
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.roles.*'))
                ->url(fn (): string => ListRoles::getUrl()),

            NavigationItem::make('Permission')
                ->key('user-permissions')
                ->group(AdminNavigationGroup::User)
                ->icon(Heroicon::OutlinedKey)
                ->sort(2)
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.permissions.*'))
                ->url(fn (): string => ListPermissions::getUrl()),

            NavigationItem::make('Customer')
                ->key('user-customers')
                ->group(AdminNavigationGroup::User)
                ->icon(Heroicon::OutlinedUsers)
                ->sort(3)
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.customers.*'))
                ->url(fn (): string => ListCustomers::getUrl()),
        ];
    }
}
