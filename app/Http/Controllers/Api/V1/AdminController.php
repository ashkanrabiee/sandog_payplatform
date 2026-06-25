<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\GroupStatus;
use App\Enums\PaymentStatus;
use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Http\Resources\AuditLogResource;
use App\Http\Resources\GroupAnalyticsResource;
use App\Http\Resources\GroupResource;
use App\Http\Resources\UserResource;
use App\Models\AuditLog;
use App\Models\Group;
use App\Models\Payment;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class AdminController extends ApiController
{
    private function ensureSuperAdmin(Request $request): void
    {
        if (! $request->user()->isSuperAdmin()) {
            throw new AccessDeniedHttpException('دسترسی فقط برای مدیر کل مجاز است.');
        }
    }

    public function users(Request $request): JsonResponse
    {
        $this->ensureSuperAdmin($request);

        $users = User::latest()->paginate(20);

        return $this->success(
            UserResource::collection($users),
            meta: ['total' => $users->total()]
        );
    }

    public function groups(Request $request): JsonResponse
    {
        $this->ensureSuperAdmin($request);

        $groups = Group::withCount('members')->latest()->paginate(20);

        return $this->success(
            GroupResource::collection($groups),
            meta: ['total' => $groups->total()]
        );
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $this->ensureSuperAdmin($request);

        $logs = AuditLog::latest()->paginate(30);

        return $this->success(
            AuditLogResource::collection($logs),
            meta: ['total' => $logs->total()]
        );
    }

    public function analyticsOverview(Request $request): JsonResponse
    {
        $this->ensureSuperAdmin($request);

        $analytics = [
            'total_groups'        => Group::count(),
            'active_groups'       => Group::where('status', GroupStatus::Active->value)->count(),
            'completed_groups'    => Group::where('status', GroupStatus::Completed->value)->count(),
            'total_users'         => User::count(),
            'total_payments'      => Payment::count(),
            'paid_payments'       => Payment::where('status', PaymentStatus::Paid->value)->count(),
            'overdue_payments'    => Payment::where('status', PaymentStatus::Overdue->value)->count(),
            'total_contributions' => (float) WalletTransaction::where('type', TransactionType::ContributionPayment->value)
                ->where('direction', TransactionDirection::Debit->value)->sum('amount'),
            'total_loans'         => (float) WalletTransaction::where('type', TransactionType::LoanReceived->value)
                ->sum('amount'),
        ];

        return $this->success(new GroupAnalyticsResource($analytics));
    }
}
