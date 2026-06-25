<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Group\CreateGroupRequest;
use App\Http\Requests\Group\DecideMemberRequest;
use App\Http\Requests\Group\UpdateGroupRequest;
use App\Http\Resources\CycleResource;
use App\Http\Resources\GroupResource;
use App\Models\Group;
use App\Models\User;
use App\Services\GroupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GroupController extends ApiController
{
    public function __construct(private readonly GroupService $groupService) {}

    public function index(Request $request): JsonResponse
    {
        $groups = Group::withCount('members')->latest()->paginate(15);

        return $this->success(
            GroupResource::collection($groups),
            meta: ['total' => $groups->total(), 'per_page' => $groups->perPage()]
        );
    }

    public function store(CreateGroupRequest $request): JsonResponse
    {
        $this->authorize('create', Group::class);

        $group = $this->groupService->create($request->validated(), $request->user());

        return $this->created(new GroupResource($group), 'گروه با موفقیت ایجاد شد');
    }

    public function show(Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        return $this->success(new GroupResource($group->loadCount('members')));
    }

    public function update(UpdateGroupRequest $request, Group $group): JsonResponse
    {
        $this->authorize('update', $group);

        $group = $this->groupService->update($group, $request->validated(), $request->user());

        return $this->success(new GroupResource($group), 'گروه با موفقیت بروزرسانی شد');
    }

    public function joinRequest(Group $group, Request $request): JsonResponse
    {
        $member = $this->groupService->requestJoin($group, $request->user());

        return $this->created([
            'group_member_id' => $member->id,
            'status'          => $member->status->value,
        ], 'درخواست عضویت ثبت شد');
    }

    public function decideMember(DecideMemberRequest $request, Group $group, User $user): JsonResponse
    {
        $this->authorize('manageMembers', $group);

        $member = $this->groupService->decideMembership(
            $group,
            $user,
            $request->validated()['action'] === 'approve',
            $request->user()
        );

        return $this->success([
            'group_member_id' => $member->id,
            'status'          => $member->status->value,
        ], 'وضعیت عضویت بروزرسانی شد');
    }

    public function cycles(Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $cycles = $group->cycles()->with('winner')->orderBy('cycle_number')->get();

        return $this->success(CycleResource::collection($cycles));
    }
}
