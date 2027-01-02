<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Requests\StoreCampaignRole;
use App\Http\Resources\CampaignUserRoleResource as Resource;
use App\Http\Resources\UserResource;
use App\Models\Campaign;
use App\Models\CampaignRole;
use App\Models\EntityType;
use App\Models\User;
use App\Services\Campaign\MemberService;
use App\Services\Permissions\RolePermissionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CampaignRoleApiController extends ApiController
{
    public function __construct(
        protected RolePermissionService $permissionService,
        protected MemberService $memberService,
    ) {}

    /**
     * @return AnonymousResourceCollection
     *
     * @throws AuthorizationException
     */
    public function index(Campaign $campaign)
    {
        $this->authorize('access', $campaign);

        return Resource::collection($campaign
            ->roles()
            ->paginate());
    }

    public function show(Campaign $campaign, CampaignRole $campaignRole): Resource
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($campaignRole->campaign_id, $campaign->id);
        $this->authorize('view', [$campaignRole, $campaign]);

        return new Resource($campaignRole->load('rolePermissions'));
    }

    public function store(StoreCampaignRole $request, Campaign $campaign): Resource|JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->authorize('create', [CampaignRole::class, $campaign]);

        if (! $campaign->canHaveMoreRoles()) {
            return response()->json([
                'message' => 'Maximum number of roles reached for this campaign.',
                'limit' => config('limits.campaigns.roles'),
            ], 403);
        }

        $role = CampaignRole::create([
            'name' => $request->input('name'),
            'campaign_id' => $campaign->id,
        ]);

        if ($request->filled('duplicate_role_id')) {
            $source = CampaignRole::where('campaign_id', $campaign->id)
                ->findOrFail($request->input('duplicate_role_id'));
            $source->duplicate($role);
        }

        return (new Resource($role->refresh()->load('rolePermissions')))->response()->setStatusCode(201);
    }

    public function update(StoreCampaignRole $request, Campaign $campaign, CampaignRole $campaignRole): Resource
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($campaignRole->campaign_id, $campaign->id);
        $this->authorize('view', [$campaignRole, $campaign]);
        $this->authorize('update', $campaignRole);

        $campaignRole->update($request->only('name'));

        return new Resource($campaignRole->refresh()->load('rolePermissions'));
    }

    public function destroy(Campaign $campaign, CampaignRole $campaignRole): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($campaignRole->campaign_id, $campaign->id);
        $this->authorize('view', [$campaignRole, $campaign]);
        $this->authorize('delete', $campaignRole);

        $campaignRole->delete();

        return response()->json(null, 204);
    }

    public function duplicate(StoreCampaignRole $request, Campaign $campaign, CampaignRole $campaignRole): Resource|JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($campaignRole->campaign_id, $campaign->id);
        $this->authorize('create', [CampaignRole::class, $campaign]);

        if (! $campaign->canHaveMoreRoles()) {
            return response()->json([
                'message' => 'Maximum number of roles reached for this campaign.',
                'limit' => config('limits.campaigns.roles'),
            ], 403);
        }

        $newRole = CampaignRole::create([
            'name' => $request->input('name'),
            'campaign_id' => $campaign->id,
        ]);

        $campaignRole->duplicate($newRole);

        return (new Resource($newRole->refresh()->load('rolePermissions')))->response()->setStatusCode(201);
    }

    public function permissions(Campaign $campaign, CampaignRole $campaignRole): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($campaignRole->campaign_id, $campaign->id);
        $this->authorize('view', [$campaignRole, $campaign]);

        $campaignRole->loadMissing(['permissions', 'rolePermissions']);

        return response()->json([
            'data' => $campaignRole->rolePermissions->map(fn ($permission) => [
                'id' => $permission->id,
                'entity_type_id' => $permission->entity_type_id,
                'action' => $permission->action,
                'access' => (bool) $permission->access,
            ])->values(),
        ]);
    }

    public function savePermissions(Request $request, Campaign $campaign, CampaignRole $campaignRole): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($campaignRole->campaign_id, $campaign->id);
        $this->authorize('view', [$campaignRole, $campaign]);
        $this->authorize('update', $campaignRole);

        $validated = $request->validate([
            'permissions' => 'required|array',
        ]);

        $formatted = [];
        foreach ($validated['permissions'] as $key => $value) {
            if (is_array($value) && isset($value['action'])) {
                $entityTypeId = $value['entity_type_id'] ?? null;
                if (empty($entityTypeId)) {
                    $formatted['campaign_' . (int) $value['action']] = 'campaign';
                } else {
                    $formatted[(int) $entityTypeId . '_' . (int) $value['action']] = (int) $entityTypeId;
                }
            } else {
                $formatted[$key] = $value;
            }
        }

        $this->permissionService->role($campaignRole)->savePermissions($formatted);

        $campaignRole->load('rolePermissions');

        return response()->json([
            'data' => $campaignRole->rolePermissions->map(fn ($permission) => [
                'id' => $permission->id,
                'entity_type_id' => $permission->entity_type_id,
                'action' => $permission->action,
                'access' => (bool) $permission->access,
            ])->values(),
        ]);
    }

    public function togglePermission(Request $request, Campaign $campaign, CampaignRole $campaignRole): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($campaignRole->campaign_id, $campaign->id);
        $this->authorize('view', [$campaignRole, $campaign]);
        $this->authorize('update', $campaignRole);

        $validated = $request->validate([
            'entity_type_id' => 'required|integer|exists:entity_types,id',
            'action' => 'required|integer',
        ]);

        $entityType = EntityType::inCampaign($campaign)->findOrFail($validated['entity_type_id']);
        $enabled = $this->permissionService->role($campaignRole)->entityType($entityType)->toggle((int) $validated['action']);

        return response()->json([
            'success' => true,
            'enabled' => $enabled,
        ]);
    }

    public function users(Campaign $campaign, CampaignRole $campaignRole): AnonymousResourceCollection
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($campaignRole->campaign_id, $campaign->id);
        $this->authorize('view', [$campaignRole, $campaign]);

        $userIds = $campaignRole->users()->pluck('user_id');

        return UserResource::collection(
            User::whereIn('id', $userIds)->paginate()
        );
    }

    public function addUser(Request $request, Campaign $campaign, CampaignRole $campaignRole): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($campaignRole->campaign_id, $campaign->id);
        $this->authorize('view', [$campaignRole, $campaign]);
        $this->authorize('update', $campaignRole);

        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);

        /** @var User $user */
        $user = User::findOrFail($validated['user_id']);

        $result = $this->memberService
            ->campaign($campaign)
            ->user($user)
            ->role($campaignRole)
            ->add();

        if ($result) {
            return response()->json([
                'data' => 'role successfully added to user',
            ], 201);
        }

        return response()->json(['error' => 'Invalid input'], 422);
    }

    public function removeUser(Campaign $campaign, CampaignRole $campaignRole, User $user): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($campaignRole->campaign_id, $campaign->id);
        $this->authorize('view', [$campaignRole, $campaign]);
        $this->authorize('update', $campaignRole);

        $result = $this->memberService
            ->campaign($campaign)
            ->user($user)
            ->role($campaignRole)
            ->remove();

        if ($result) {
            return response()->json([
                'data' => 'role successfully removed from the user',
            ]);
        }

        return response()->json(['error' => 'Invalid input'], 422);
    }
}
