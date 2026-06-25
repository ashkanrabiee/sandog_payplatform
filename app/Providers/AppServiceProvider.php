<?php

namespace App\Providers;

use App\Models\Cycle;
use App\Models\Group;
use App\Models\Payment;
use App\Models\User;
use App\Policies\CyclePolicy;
use App\Policies\GroupPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\WalletPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Group::class, GroupPolicy::class);
        Gate::policy(Cycle::class, CyclePolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);
        Gate::policy(User::class, WalletPolicy::class);
    }
}
