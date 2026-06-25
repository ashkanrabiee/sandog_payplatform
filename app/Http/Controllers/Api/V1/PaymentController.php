<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Payment\PayRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Cycle;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends ApiController
{
    public function __construct(private readonly PaymentService $paymentService) {}

    public function index(Cycle $cycle, Request $request): JsonResponse
    {
        $this->authorize('view', $cycle);

        $payments = $cycle->payments()->with('user')->get();

        return $this->success(PaymentResource::collection($payments));
    }

    public function pay(PayRequest $request, Payment $payment): JsonResponse
    {
        $this->authorize('pay', $payment);

        $result = $this->paymentService->recordPayment(
            $payment,
            $request->validated(),
            $request->user()
        );

        return $this->success(new PaymentResource($result), 'پرداخت با موفقیت ثبت شد');
    }

    public function confirm(Payment $payment, Request $request): JsonResponse
    {
        $this->authorize('confirm', $payment);

        $result = $this->paymentService->confirmPayment($payment, $request->user());

        return $this->success(new PaymentResource($result), 'پرداخت تأیید شد');
    }
}
