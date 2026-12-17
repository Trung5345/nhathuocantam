<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\Category;
use App\Models\User;
use App\Models\WorkShift;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;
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
        Gate::define('perform-work', function (User $user): Response {
            if ($user->role === Role::Admin->value) {
                return Response::allow();
            }

            $now = now()->utc()->toDateTimeString();
            $onDuty = in_array($user->role, [Role::Staff->value, Role::Pharmacist->value], true)
                && WorkShift::where('user_id', $user->id)->where('starts_at', '<=', $now)->where('ends_at', '>', $now)->exists();

            return $onDuty ? Response::allow() : Response::deny('Bạn chỉ có thể thao tác trong ca làm việc.');
        });

        View::composer('partials.store-header', function ($view) {
            $view->with('menuCategories', Category::visibleInStorefront()->whereNull('parent_id')
                ->with(['children' => fn ($children) => $children->whereHas('products', fn ($products) => $products->visibleInCatalog())->orderBy('name')])
                ->orderBy('name')->get());
        });
    }
}
