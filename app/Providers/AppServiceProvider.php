<?php

namespace App\Providers;

use App\Models\Cycle;
use App\Models\Group;
use App\Models\Payment;
use App\Policies\CyclePolicy;
use App\Policies\GroupPolicy;
use App\Policies\PaymentPolicy;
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
        // WalletPolicy is invoked directly via Gate::authorize('view', $owner)
        // since it guards a User resource (no dedicated model gate needed).
    }
}
