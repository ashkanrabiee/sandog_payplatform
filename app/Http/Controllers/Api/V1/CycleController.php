<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Cycle\SelectWinnerRequest;
use App\Http\Resources\CycleResource;
use App\Http\Resources\UserResource;
use App\Models\Cycle;
use App\Models\Group;
use App\Models\User;
use App\Services\CycleService;
use App\Services\LotteryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CycleController extends ApiController
{
    public function __construct(
        private readonly CycleService $cycleService,
        private readonly LotteryService $lotteryService,
    ) {}

    public function start(Group $group, Request $request): JsonResponse
    {
        $this->authorize('create', [Cycle::class, $group]);

        $cycle = $this->cycleService->startFirstCycle($group);

        return $this->created(new CycleResource($cycle), 'دوره اول با موفقیت آغاز شد');
    }

    public function lottery(Cycle $cycle, Request $request): JsonResponse
    {
        $this->authorize('selectWinner', $cycle);

        $winner = $this->lotteryService->runLottery($cycle, $request->user());

        return $this->success([
            'cycle'  => new CycleResource($cycle->fresh()->load('winner')),
            'winner' => new UserResource($winner),
        ], 'قرعه‌کشی انجام شد و برنده مشخص شد');
    }

    public function manualWinner(SelectWinnerRequest $request, Cycle $cycle): JsonResponse
    {
        $this->authorize('selectWinner', $cycle);

        $winner = User::findOrFail($request->validated()['user_id']);
        $winner = $this->lotteryService->manualSelectWinner($cycle, $winner, $request->user());

        return $this->success([
            'cycle'  => new CycleResource($cycle->fresh()->load('winner')),
            'winner' => new UserResource($winner),
        ], 'برنده به صورت دستی انتخاب شد');
    }

    public function eligibleWinners(Cycle $cycle): JsonResponse
    {
        $this->authorize('view', $cycle);

        $eligible = $this->cycleService->getEligibleWinners($cycle);

        return $this->success(UserResource::collection($eligible));
    }
}
