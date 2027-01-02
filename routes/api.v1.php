<?php

use App\Http\Controllers\Api\v1\ApplicationApiController;
use App\Http\Controllers\Api\v1\BulkApiController;
use App\Http\Controllers\Api\v1\CalendarEventApiController;
use App\Http\Controllers\Api\v1\Calendars\AdvancerApiController;
use App\Http\Controllers\Api\v1\CampaignDashboardApiController;
use App\Http\Controllers\Api\v1\CampaignDefaultsApiController;
use App\Http\Controllers\Api\v1\CampaignExportApiController;
use App\Http\Controllers\Api\v1\CampaignImportApiController;
use App\Http\Controllers\Api\v1\CampaignInviteApiController;
use App\Http\Controllers\Api\v1\CampaignPluginApiController;
use App\Http\Controllers\Api\v1\CampaignRoleApiController;
use App\Http\Controllers\Api\v1\Campaigns\CategoryStatusController;
use App\Http\Controllers\Api\v1\Campaigns\UserApiController;
use App\Http\Controllers\Api\v1\DefaultThumbnailApiController;
use App\Http\Controllers\Api\v1\Entities\Attributes\PatchController;
use App\Http\Controllers\Api\v1\Entities\Attributes\PutController;
use App\Http\Controllers\Api\v1\Entities\ReminderApiController;
use App\Http\Controllers\Api\v1\EntityAbilityApiController;
use App\Http\Controllers\Api\v1\EntityApiController;
use App\Http\Controllers\Api\v1\EntityArchiveApiController;
use App\Http\Controllers\Api\v1\EntityAttributeTemplateApiController;
use App\Http\Controllers\Api\v1\EntityExportApiController;
use App\Http\Controllers\Api\v1\EntityImageApiController;
use App\Http\Controllers\Api\v1\EntityInventoryApiController;
use App\Http\Controllers\Api\v1\EntityMentionApiController;
use App\Http\Controllers\Api\v1\EntityMoveApiController;
use App\Http\Controllers\Api\v1\EntityPermissionApiController;
use App\Http\Controllers\Api\v1\EntityRecoveryApiController;
use App\Http\Controllers\Api\v1\EntityTemplateApiController;
use App\Http\Controllers\Api\v1\EntityTransformApiController;
use App\Http\Controllers\Api\v1\EntityTypeApiController;
use App\Http\Controllers\Api\v1\EventParticipantApiController;
use App\Http\Controllers\Api\v1\FamilyTreeApiController;
use App\Http\Controllers\Api\v1\FilterApiController;
use App\Http\Controllers\Api\v1\FullTextSearchApiController;
use App\Http\Controllers\Api\v1\HealthController;
use App\Http\Controllers\Api\v1\PostApiController;
use App\Http\Controllers\Api\v1\PostLayoutApiController;
use App\Http\Controllers\Api\v1\PostRecoveryApiController;
use App\Http\Controllers\Api\v1\ProfileApiController;
use App\Http\Controllers\Api\v1\RecentEntityApiController;
use App\Http\Controllers\Api\v1\RelationApiController;
use App\Http\Controllers\Api\v1\SearchApiController;
use App\Http\Controllers\Api\v1\TagApiController;
use App\Http\Controllers\Api\v1\VisibilityController;
use App\Http\Controllers\Api\v1\WebhookApiController;
use App\Http\Controllers\Api\v1\WhiteboardShapeApiController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::scopeBindings()->group(function () {
    Route::apiResources([
        'campaigns.abilities' => 'AbilityApiController',
        'campaigns.attribute_templates' => 'AttributeTemplateApiController',
        'campaigns.calendars' => 'CalendarApiController',
        'campaigns.characters' => 'CharacterApiController',
        'campaigns.conversations' => 'ConversationApiController',
        'campaigns.creatures' => 'CreatureApiController',
        'campaigns.dice_rolls' => 'DiceRollApiController',
        'campaigns.events' => 'EventApiController',
        'campaigns.families' => 'FamilyApiController',
        'campaigns.items' => 'ItemApiController',
        'campaigns.journals' => 'JournalApiController',
        'campaigns.locations' => 'LocationApiController',
        'campaigns.maps' => 'MapApiController',
        'campaigns.notes' => 'NoteApiController',
        'campaigns.organisations' => 'OrganisationApiController',
        'campaigns.quests' => 'QuestApiController',
        'campaigns.races' => 'RaceApiController',
        'campaigns.tags' => 'TagApiController',
        'campaigns.timelines' => 'TimelineApiController',
        'campaigns.whiteboards' => 'WhiteboardApiController',
    ]);
});

// Inventory workspace routes (registered before apiResources to avoid {inventory} collisions)
Route::post('campaigns/{campaign}/entities/{entity}/inventory/reorder', [EntityInventoryApiController::class, 'reorder']);
Route::post('campaigns/{campaign}/entities/{entity}/inventory/bulk', [EntityInventoryApiController::class, 'bulk']);
Route::post('campaigns/{campaign}/entities/{entity}/inventory/transfer/preview', [EntityInventoryApiController::class, 'previewTransfer']);
Route::post('campaigns/{campaign}/entities/{entity}/inventory/transfer', [EntityInventoryApiController::class, 'transfer']);
Route::patch('campaigns/{campaign}/entities/{entity}/inventory/sections/rename', [EntityInventoryApiController::class, 'renameSection']);
Route::delete('campaigns/{campaign}/entities/{entity}/inventory/sections', [EntityInventoryApiController::class, 'deleteSection']);
Route::post('campaigns/{campaign}/entities/{entity}/inventory/generate', [EntityInventoryApiController::class, 'generate']);
Route::post('campaigns/{campaign}/entities/{entity}/inventory/copy', [EntityInventoryApiController::class, 'copy']);
Route::post('campaigns/{campaign}/entities/{entity}/inventory/paste/preview', [EntityInventoryApiController::class, 'previewPaste']);
Route::post('campaigns/{campaign}/entities/{entity}/inventory/paste', [EntityInventoryApiController::class, 'paste']);
Route::post('campaigns/{campaign}/entities/{entity}/inventory/{inventory}/promote', [EntityInventoryApiController::class, 'promote']);

// Post actions (registered before apiResources to avoid {post} collisions)
Route::post('campaigns/{campaign}/entities/{entity}/posts/reorder', [PostApiController::class, 'reorder']);
Route::post('campaigns/{campaign}/entities/{entity}/posts/{post}/move', [PostApiController::class, 'move']);
Route::post('campaigns/{campaign}/entities/{entity}/posts/{post}/template', [PostApiController::class, 'toggleTemplate']);
Route::patch('campaigns/{campaign}/entities/{entity}/posts/{post}/visibility', [PostApiController::class, 'updateVisibility']);

// Ability charges & import
Route::post('campaigns/{campaign}/entities/{entity}/entity_abilities/reset', [EntityAbilityApiController::class, 'resetCharges']);
Route::post('campaigns/{campaign}/entities/{entity}/entity_abilities/import', [EntityAbilityApiController::class, 'import']);
Route::post('campaigns/{campaign}/entities/{entity}/entity_abilities/{entity_ability}/use', [EntityAbilityApiController::class, 'useCharges']);

// Dashboard widget reorder
Route::post('campaigns/{campaign}/campaign_dashboard_widgets/reorder', [CampaignDashboardApiController::class, 'reorderWidgets']);

Route::apiResources([
    'campaigns' => 'CampaignApiController',
    'campaigns.bookmarks' => 'BookmarkApiController',
    'campaigns.calendars.calendar_weather' => 'CalendarWeatherApiController',
    'campaigns.maps.map_layers' => 'MapLayerApiController',
    'campaigns.maps.map_groups' => 'MapGroupApiController',
    'campaigns.maps.map_markers' => 'MapMarkerApiController',
    'campaigns.organisations.organisation_members' => 'OrganisationMemberApiController',
    'campaigns.quests.quest_elements' => 'QuestElementApiController',
    'campaigns.timelines.timeline_eras' => 'TimelineEraApiController',
    'campaigns.timelines.timeline_elements' => 'TimelineElementApiController',
    'campaigns.conversations.conversation_participants' => 'ConversationParticipantApiController',
    'campaigns.conversations.conversation_messages' => 'ConversationMessageApiController',

    // Entity elements
    'campaigns.entities.attributes' => 'EntityAttributeApiController',
    'campaigns.entities.posts' => 'PostApiController',
    'campaigns.entities.relations' => 'EntityRelationApiController',
    'campaigns.entities.entity_tags' => 'EntityTagApiController',
    'campaigns.entities.inventory' => 'EntityInventoryApiController',
    'campaigns.entities.entity_abilities' => 'EntityAbilityApiController',
    'campaigns.entities.entity_assets' => 'EntityAssetApiController',
    'campaigns.entities.entity_permissions' => 'EntityPermissionApiController',

    'campaigns.campaign_dashboard_widgets' => 'CampaignDashboardWidgetApiController',
    'campaigns.campaign_styles' => 'CampaignStyleApiController',

    'campaigns.images' => 'CampaignImageApiController',
    'campaigns.entity_types' => 'Campaigns\EntityTypeApiController',
]);

// Whiteboards shapes & strokes
Route::apiResource('campaigns.whiteboards.shapes', WhiteboardShapeApiController::class)
    ->parameters(['shapes' => 'whiteboard_shape']);
Route::post('campaigns/{campaign}/whiteboards/{whiteboard}/shapes/{whiteboard_shape}/strokes', [WhiteboardShapeApiController::class, 'storeStroke']);
Route::delete('campaigns/{campaign}/whiteboards/{whiteboard}/shapes/{whiteboard_shape}/strokes/{whiteboard_stroke}', [WhiteboardShapeApiController::class, 'destroyStroke']);

// Campaign exports & imports
Route::apiResource('campaigns.exports', CampaignExportApiController::class)
    ->only(['index', 'show', 'store'])
    ->parameters(['exports' => 'campaign_export']);
Route::get('campaigns/{campaign}/exports/{campaign_export}/download', [CampaignExportApiController::class, 'download']);

Route::post('campaigns/{campaign}/imports/prepare', [CampaignImportApiController::class, 'prepare']);
Route::apiResource('campaigns.imports', CampaignImportApiController::class)
    ->only(['index', 'show'])
    ->parameters(['imports' => 'campaign_import']);
Route::post('campaigns/{campaign}/imports/{campaign_import}/presign', [CampaignImportApiController::class, 'presign']);
Route::post('campaigns/{campaign}/imports/{campaign_import}/confirm', [CampaignImportApiController::class, 'confirm']);

// Entity exports
Route::get('campaigns/{campaign}/entities/{entity}/export/json', [EntityExportApiController::class, 'json']);
Route::get('campaigns/{campaign}/entities/{entity}/export/markdown', [EntityExportApiController::class, 'markdown']);
Route::get('campaigns/{campaign}/entities/{entity}/export/html', [EntityExportApiController::class, 'html']);

// Webhooks
Route::apiResource('campaigns.webhooks', WebhookApiController::class);
Route::post('campaigns/{campaign}/webhooks/{webhook}/toggle', [WebhookApiController::class, 'toggle']);
Route::post('campaigns/{campaign}/webhooks/{webhook}/test', [WebhookApiController::class, 'test']);

// Marketplace plugins
Route::get('campaigns/{campaign}/plugins', [CampaignPluginApiController::class, 'index']);
Route::get('campaigns/{campaign}/plugins/{plugin}', [CampaignPluginApiController::class, 'show']);
Route::post('campaigns/{campaign}/plugins/{plugin}/enable', [CampaignPluginApiController::class, 'enable']);
Route::post('campaigns/{campaign}/plugins/{plugin}/disable', [CampaignPluginApiController::class, 'disable']);
Route::post('campaigns/{campaign}/plugins/{plugin}/import', [CampaignPluginApiController::class, 'import']);
Route::post('campaigns/{campaign}/plugins/{plugin}/update', [CampaignPluginApiController::class, 'update']);
Route::delete('campaigns/{campaign}/plugins/{plugin}', [CampaignPluginApiController::class, 'destroy']);

// Multi-dashboards
Route::apiResource('campaigns.dashboards', CampaignDashboardApiController::class)
    ->parameters(['dashboards' => 'campaign_dashboard']);

// Campaign invites
Route::apiResource('campaigns.invites', CampaignInviteApiController::class)
    ->only(['index', 'show', 'store', 'destroy'])
    ->parameters(['invites' => 'campaign_invite']);

// Campaign roles & role-level permissions
Route::apiResource('campaigns.roles', CampaignRoleApiController::class)
    ->parameters(['roles' => 'campaign_role']);
Route::post('campaigns/{campaign}/roles/{campaign_role}/duplicate', [CampaignRoleApiController::class, 'duplicate']);
Route::get('campaigns/{campaign}/roles/{campaign_role}/permissions', [CampaignRoleApiController::class, 'permissions']);
Route::put('campaigns/{campaign}/roles/{campaign_role}/permissions', [CampaignRoleApiController::class, 'savePermissions']);
Route::post('campaigns/{campaign}/roles/{campaign_role}/permissions/toggle', [CampaignRoleApiController::class, 'togglePermission']);
Route::get('campaigns/{campaign}/roles/{campaign_role}/users', [CampaignRoleApiController::class, 'users']);
Route::post('campaigns/{campaign}/roles/{campaign_role}/users', [CampaignRoleApiController::class, 'addUser']);
Route::delete('campaigns/{campaign}/roles/{campaign_role}/users/{user}', [CampaignRoleApiController::class, 'removeUser']);

// Tag transfers
Route::post('campaigns/{campaign}/tags/{tag}/transfer', [TagApiController::class, 'transfer']);
Route::post('campaigns/{campaign}/tags/{tag}/transfer-posts', [TagApiController::class, 'transferPosts']);

// Campaign defaults
Route::get('campaigns/{campaign}/defaults', [CampaignDefaultsApiController::class, 'show']);
Route::put('campaigns/{campaign}/defaults', [CampaignDefaultsApiController::class, 'update']);
Route::patch('campaigns/{campaign}/defaults', [CampaignDefaultsApiController::class, 'update']);

// Event participants & groups
Route::get('campaigns/{campaign}/events/{event}/participants', [EventParticipantApiController::class, 'index']);
Route::post('campaigns/{campaign}/events/{event}/participants', [EventParticipantApiController::class, 'store']);
Route::put('campaigns/{campaign}/events/{event}/participants', [EventParticipantApiController::class, 'sync']);
Route::delete('campaigns/{campaign}/events/{event}/participants/{participant}', [EventParticipantApiController::class, 'destroy']);
Route::post('campaigns/{campaign}/events/{event}/groups', [EventParticipantApiController::class, 'storeGroup']);
Route::delete('campaigns/{campaign}/events/{event}/groups/{group}', [EventParticipantApiController::class, 'destroyGroup']);

// Apply attribute template on entity
Route::post('campaigns/{campaign}/entities/{entity}/attribute-template', [EntityAttributeTemplateApiController::class, 'apply']);

// Bulk operations
Route::post('campaigns/{campaign}/bulk/delete', [BulkApiController::class, 'delete']);
Route::post('campaigns/{campaign}/bulk/permissions', [BulkApiController::class, 'permissions']);
Route::post('campaigns/{campaign}/bulk/transform', [BulkApiController::class, 'transform']);
Route::post('campaigns/{campaign}/bulk/templates', [BulkApiController::class, 'templates']);

Route::scopeBindings()->group(function () {
    Route::apiResource('campaigns.entities.reminders', ReminderApiController::class);
});

Route::get('campaigns/{campaign}/entities/{entity}/image', [EntityImageApiController::class, 'show']);
Route::post('campaigns/{campaign}/entities/{entity}/image', [EntityImageApiController::class, 'put']);
Route::delete('campaigns/{campaign}/entities/{entity}/image', [EntityImageApiController::class, 'destroy']);

Route::get('campaigns/{campaign}/category_statuses', [CategoryStatusController::class, 'index']);
Route::get('campaigns/{campaign}/entity_types/{entity_type}/statuses', [CategoryStatusController::class, 'category']);
Route::post('campaigns/{campaign}/entity_types/{entity_type}/statuses', [CategoryStatusController::class, 'store']);
Route::put('campaigns/{campaign}/entity_types/{entity_type}/statuses/order', [CategoryStatusController::class, 'reorder']);
Route::patch('campaigns/{campaign}/entity_types/{entity_type}/statuses/{status}', [CategoryStatusController::class, 'update']);
Route::delete('campaigns/{campaign}/entity_types/{entity_type}/statuses/{status}', [CategoryStatusController::class, 'destroy']);

Route::get('campaigns/{campaign}/relations', [RelationApiController::class, 'index']);
Route::get('campaigns/{campaign}/search/{query}', [SearchApiController::class, 'index']);

Route::get('campaigns/{campaign}/entities/templates', [EntityTemplateApiController::class, 'index']);
Route::post('campaigns/{campaign}/entities/templates/{entity}/switch', [EntityTemplateApiController::class, 'switch']);

Route::get('campaigns/{campaign}/entities/archived', [EntityArchiveApiController::class, 'index']);
Route::post('campaigns/{campaign}/entities/{entity}/archive', [EntityArchiveApiController::class, 'switch']);

Route::get('campaigns/{campaign}/entities', [EntityApiController::class, 'index']);
Route::get('campaigns/{campaign}/entities/recent', [RecentEntityApiController::class, 'index']);
Route::post('campaigns/{campaign}/entities/{entity_type}', [EntityApiController::class, 'put']);
Route::get('campaigns/{campaign}/entities/{entity}', [EntityApiController::class, 'show']);
Route::put('campaigns/{campaign}/entities/{entity}', [EntityApiController::class, 'edit']);
Route::patch('campaigns/{campaign}/entities/{entity}', [EntityApiController::class, 'patch']);
Route::delete('campaigns/{campaign}/entities/{entity}', [EntityApiController::class, 'destroy']);
Route::get('campaigns/{campaign}/entities/{entity}/mentions', [EntityMentionApiController::class, 'index']);

Route::get('campaigns/{campaign}/users', [UserApiController::class, 'index']);
Route::get('campaigns/{campaign}/users/{user}', [UserApiController::class, 'show']);
Route::post('campaigns/{campaign}/users', [UserApiController::class, 'add']);
Route::delete('campaigns/{campaign}/users', [UserApiController::class, 'remove']);

Route::post('campaigns/{campaign}/permissions/test', [EntityPermissionApiController::class, 'test']);

Route::get('campaigns/{campaign}/calendars/{calendar}/reminders', [CalendarEventApiController::class, 'index']);
Route::post('campaigns/{campaign}/calendars/{calendar}/advance', [AdvancerApiController::class, 'advance']);
Route::post('campaigns/{campaign}/calendars/{calendar}/retreat', [AdvancerApiController::class, 'retreat']);

Route::get('visibilities', [VisibilityController::class, 'index']);
Route::get('post-layouts', [PostLayoutApiController::class, 'index']);

Route::get('campaigns/{campaign}/recovery', [EntityRecoveryApiController::class, 'index']);
Route::post('campaigns/{campaign}/recover', [EntityRecoveryApiController::class, 'recover']);

Route::get('campaigns/{campaign}/recovery/posts', [PostRecoveryApiController::class, 'index']);
Route::post('campaigns/{campaign}/recover/posts', [PostRecoveryApiController::class, 'recover']);

Route::post('campaigns/{campaign}/transform', [EntityTransformApiController::class, 'transform']);

Route::post('campaigns/{campaign}/transfer', [EntityMoveApiController::class, 'transfer']);

Route::get('campaigns/{campaign}/default-thumbnails', [DefaultThumbnailApiController::class, 'index']);
Route::post('campaigns/{campaign}/default-thumbnails', [DefaultThumbnailApiController::class, 'upload']);
Route::delete('campaigns/{campaign}/default-thumbnails', [DefaultThumbnailApiController::class, 'delete']);

Route::get('campaigns/{campaign}/fulltext-search', [FullTextSearchApiController::class, 'index']);

Route::get('campaigns/{campaign}/families/{family}/tree', [FamilyTreeApiController::class, 'show']);
Route::post('campaigns/{campaign}/families/{family}/tree', [FamilyTreeApiController::class, 'store']);
Route::put('campaigns/{campaign}/families/{family}/tree', [FamilyTreeApiController::class, 'store']);
Route::delete('campaigns/{campaign}/families/{family}/tree', [FamilyTreeApiController::class, 'destroy']);

Route::get('profile', [ProfileApiController::class, 'index']);
Route::get('version', function () {
    return config('app.version');
});

Route::get('health', [HealthController::class, 'index']);
Route::get('entity-types', [EntityTypeApiController::class, 'index']);
Route::get('filters', [FilterApiController::class, 'index']);
Route::get('filters/{entityType}', [FilterApiController::class, 'show']);

Route::get('campaigns/{campaign}/applications', [ApplicationApiController::class, 'index']);
Route::get('campaigns/{campaign}/applications/{application}', [ApplicationApiController::class, 'show']);
Route::post('campaigns/{campaign}/applications/{application}/approve', [ApplicationApiController::class, 'approve']);
Route::post('campaigns/{campaign}/applications/{application}/reject', [ApplicationApiController::class, 'reject']);

// Bulk entity attributes
Route::put('campaigns/{campaign}/entities/{entity}/attributes', [PutController::class, 'put']);
Route::patch('campaigns/{campaign}/entities/{entity}/attributes', [PatchController::class, 'patch']);
