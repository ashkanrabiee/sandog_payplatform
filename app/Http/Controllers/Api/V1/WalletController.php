<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\WalletTransactionResource;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletController extends ApiController
{
    public function __construct(private readonly WalletService $walletService) {}

    public function balance(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->authorize('view', $user);

        return $this->success([
            'balance'  => $this->walletService->getBalance($user),
            'currency' => 'IRR',
        ]);
    }

    public function ledger(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->authorize('view', $user);

        $ledger = $this->walletService->getLedger($user);

        return $this->success(
            WalletTransactionResource::collection($ledger),
            meta: ['total' => $ledger->total(), 'per_page' => $ledger->perPage()]
        );
    }
}
