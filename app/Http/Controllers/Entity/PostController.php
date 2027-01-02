<?php

namespace App\Http\Controllers\Entity;

use App\Enums\Visibility;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePost;
use App\Models\Campaign;
use App\Models\Entity;
use App\Models\Post;
use App\Models\PostLayout;
use App\Services\Entity\PreserveLastUpdatedService;
use App\Services\Entity\RemindableService;
use App\Services\Entity\TagFormSyncService;
use App\Services\MultiEditingService;
use App\Services\Posts\Permissions\SavePermissionsService;
use App\Traits\CampaignAware;
use App\Traits\GuestAuthTrait;
use Collator;

class PostController extends Controller
{
    use CampaignAware;
    use GuestAuthTrait;

    public function __construct(
        protected SavePermissionsService $savePermissionsService,
        protected MultiEditingService $editingService,
        protected PreserveLastUpdatedService $preserveLastUpdatedService,
        protected TagFormSyncService $tagFormSyncService,
        protected RemindableService $remindableService,
    ) {}

    public function index(Campaign $campaign, Entity $entity)
    {
        $this->authorize('browse', [$entity]);

        return redirect()->to($entity->url());
    }

    public function create(Campaign $campaign, Entity $entity, Post $post)
    {
        $this->authorize('post', [$entity, 'add']);
        $parentRoute = $entity->entityType->pluralCode();
        $templates = Post::postTemplates($campaign)->orderBy('posts.name')->get();

        $data = [];
        $template = request()->input('template');
        if (! empty($template) && $this->authorize('useTemplates', $campaign)) {
            $template = Post::template()->with('entity')->has('entity')->where('posts.id', $template)->first();
            $data['model'] = $template;
            $data['model']->name = '';
            $data['model']->position = null;
        } elseif (request()->boolean('secret')) {
            $data['defaultName'] = __('posts.create.secret');
            $data['defaultVisibility'] = Visibility::Self->value;
        } elseif (request()->boolean('legend')) {
            $data['defaultName'] = __('posts.create.legend');
        } elseif (request()->boolean('backstory')) {
            $data['defaultName'] = __('posts.create.backstory');
        }

        /** @var PostLayout[] $layouts */
        $layouts = PostLayout::entity($entity->entityType)->get();
        $layoutDefault = ['' => __('fields.description.label')];
        $layoutOptions = $disabledLayoutOptions = [];

        foreach ($layouts as $layout) {
            $layoutOptions[$layout->id] = $layout->name();
            if (! $campaign->superboosted()) {
                $disabledLayoutOptions[$layout->id] = true;
            }
        }

        $collator = new Collator(app()->getLocale());
        $collator->asort($layoutOptions);
        $layoutOptions = $layoutDefault + $layoutOptions;

        return view('entities.pages.posts.create', compact(
            'campaign',
            'post',
            'layoutOptions',
            'disabledLayoutOptions',
            'entity',
            'parentRoute',
            'templates',
            'template',
        ))->with($data);
    }

    public function show(Campaign $campaign, Entity $entity, Post $post)
    {
        $this->campaign($campaign)->authEntityView($entity);
        if (! request()->json()) {
            return redirect()->to($entity->url());
        }

        return view('entities.pages.posts.show')
            ->with('campaign', $campaign)
            ->with('entity', $entity)
            ->with('post', $post);
    }

    public function store(StorePost $request, Campaign $campaign, Entity $entity)
    {
        $this->authorize('post', [$entity, 'add']);

        // For ajax requests, send back that the validation succeeded, so we can really send the form to be saved.
        if (request()->ajax()) {
            return response()->json(['success' => true]);
        }

        $data = $campaign->superboosted() ? $request->all() : $request->except(['layout_id']);
        $data['entity_id'] = $entity->id;
        unset($data['stealth']);
        $lastUpdated = $request->boolean('stealth')
            ? $this->preserveLastUpdatedService->snapshot($entity)
            : null;

        try {
            $post = Post::create($data);
            $this->tagFormSyncService->sync($post, $request);
            $this->remindableService->save($post, $request);

            if (auth()->user()->can('permissions', $entity)) {
                $this->savePermissionsService->post($post)->request($request)->save();
            }

            if ($request->has('submit-new')) {
                $route = route('entities.posts.create', [$campaign, $entity]);

                return response()->redirectTo($route);
            } elseif ($request->has('submit-update')) {
                $route = route('entities.posts.edit', [$campaign, $entity, $post]);

                return response()->redirectTo($route);
            }

            return redirect()
                ->to($entity->url())
                ->with('success', __('entities/notes.create.success', [
                    'name' => $post->name, 'entity' => $entity->name,
                ]));
        } finally {
            if ($lastUpdated !== null) {
                $this->preserveLastUpdatedService->restore($entity, $lastUpdated);
            }
        }
    }

    public function edit(Campaign $campaign, Entity $entity, Post $post)
    {
        $this->authorize('post', [$entity, 'edit', $post]);
        $editingUsers = null;

        /** @var Post $model */
        $model = $post;

        if ($campaign->hasEditingWarning()) {
            $editingUsers = $this->editingService->model($model)->user(auth()->user())->users();
            // If no one is editing the model, we are now editing it
            if (empty($editingUsers)) {
                $this->editingService->edit();
            }
        }

        $parentRoute = $entity->entityType->pluralCode();
        $from = request()->get('from');

        return view('entities.pages.posts.edit', compact(
            'campaign',
            'entity',
            'model',
            'parentRoute',
            'from',
            'editingUsers'
        ));
    }

    public function update(StorePost $request, Campaign $campaign, Entity $entity, Post $post)
    {
        $this->authorize('post', [$entity, 'edit', $post]);

        // For ajax requests, send back that the validation succeeded, so we can really send the form to be saved.
        if (request()->ajax()) {
            return response()->json(['success' => true]);
        }

        $data = $request->all();
        unset($data['entity_id']);
        if ($request->isNotFilled('position')) {
            unset($data['position']);
        }
        $stealth = $request->boolean('stealth');
        unset($data['stealth']);
        $lastUpdated = $stealth ? $this->preserveLastUpdatedService->snapshot($entity) : null;

        try {
            $post->update($data);
            $this->tagFormSyncService->sync($post, $request);
            $this->remindableService->save($post, $request);
            if (auth()->user()->can('permissions', $entity)) {
                $this->savePermissionsService
                    ->post($post)
                    ->request($request)
                    ->save();
            }

            $this->editingService->model($post)
                ->user($request->user())
                ->finish();

            if ($request->has('submit-new')) {
                $route = route('entities.posts.create', [$campaign, $entity]);

                return response()->redirectTo($route);
            } elseif ($request->has('submit-update')) {
                $route = route('entities.posts.edit', [$campaign, $entity, $post]);

                return response()->redirectTo($route);
            }

            return redirect()->route('entities.show', [$campaign, $entity])
                ->withFragment('post-' . $post->id)
                ->with('success', __('entities/notes.edit.success', [
                    'name' => $post->name, 'entity' => $entity->name,
                ]));
        } finally {
            if ($lastUpdated !== null) {
                $this->preserveLastUpdatedService->restore($entity, $lastUpdated);
            }
        }
    }

    public function destroy(Campaign $campaign, Entity $entity, Post $post)
    {
        $this->authorize('post', [$entity, 'delete']);

        $post->delete();

        return redirect()
            ->route('entities.show', [$campaign, $entity])
            ->with('success', __('entities/notes.destroy.success', [
                'name' => $post->name, 'entity' => $entity->name,
            ]));
    }
}
