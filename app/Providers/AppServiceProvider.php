<?php

namespace App\Providers;

use App\Models\Customer;
use App\Models\WebsiteSetting;
use App\Services\OpenWaSessionManager;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        View::composer(['layouts.admin', 'layouts.storefront'], function ($view): void {
            $websiteSetting = WebsiteSetting::query()->first();

            $view->with([
                'websiteBrandName' => $websiteSetting?->business_name ?? config('app.name'),
                'websiteBrandLogoUrl' => $websiteSetting?->logo_path
                    ? Storage::disk('public')->url($websiteSetting->logo_path)
                    : null,
                'websiteMetaTitle' => $websiteSetting?->meta_title,
                'websiteMetaDescription' => $websiteSetting?->meta_description,
                ...($view->name() === 'layouts.admin' ? [
                    'whatsAppHeaderStatus' => app(OpenWaSessionManager::class)->cachedOverview(),
                ] : []),
            ]);
        });

        ResetPassword::createUrlUsing(function (mixed $notifiable, string $token): string {
            if ($notifiable instanceof Customer) {
                return route('customer.password.reset', [
                    'token' => $token,
                    'email' => $notifiable->getEmailForPasswordReset(),
                ]);
            }

            return route('admin.password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]);
        });
    }
}
