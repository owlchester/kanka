<?php

namespace App\Http\Controllers\Campaign;

use App\Enums\UiFont;
use App\Enums\UiTheme;
use App\Facades\Datagrid;
use App\Http\Controllers\Controller;
use App\Http\Middleware\Campaigns\Boosted;
use App\Http\Requests\ReorderStyles;
use App\Http\Requests\StoreCampaignStyle;
use App\Http\Requests\StoreCampaignTheme;
use App\Models\Campaign;
use App\Models\CampaignStyle;
use App\Renderers\Layouts\Campaign\Theme;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class StyleController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(Boosted::class, ['only' => ['create', 'store', 'edit', 'update', 'reorder', 'theme', 'themeSave']]);
    }

    /**
     * @return Application|Factory|View|JsonResponse
     *
     * @throws AuthorizationException
     */
    public function index(Campaign $campaign)
    {
        $this->authorize('recover', $campaign);
        $styleLimit = $campaign->styleLimit();
        $styles = $campaign->styles()
            ->sort(request()->only(['o', 'k']))
            ->paginate(config('limits.pagination'));
        Datagrid::layout(Theme::class)->permissions(false);

        // Ajax Datagrid
        if (request()->ajax()) {
            return Datagrid::ajaxResponse($styles, $campaign);
        }

        $theme = $campaign->uiTheme();
        $reorderStyles = $campaign->styles()->select(['id', 'name', 'is_enabled'])->defaultOrder()->get();
        $limitReached = $styles->total() >= $styleLimit;
        $canUpgradeLimit = $this->canUpgradeStyleLimit($campaign, $styleLimit);
        $isPremiumUnlocker = $this->isPremiumUnlocker($campaign);
        $upgradeStyleLimit = $this->maxStyleLimit();

        return view('campaigns.styles.index', compact(
            'campaign',
            'styles',
            'theme',
            'reorderStyles',
            'styleLimit',
            'limitReached',
            'canUpgradeLimit',
            'isPremiumUnlocker',
            'upgradeStyleLimit',
        ));
    }

    public function show(Campaign $campaign, CampaignStyle $campaignStyle)
    {
        return redirect()
            ->route('campaign_styles.index', $campaign);
    }

    public function create(Campaign $campaign)
    {
        $this->authorize('update', $campaign);

        if (! $campaign->canHaveMoreStyles()) {
            return $this->maxReachedRedirect($campaign);
        }

        return view('campaigns.styles.create', compact('campaign'));
    }

    public function store(StoreCampaignStyle $request, Campaign $campaign)
    {
        $this->authorize('update', $campaign);
        if (request()->ajax()) {
            return response()->json(['success' => true]);
        }

        if (! $campaign->canHaveMoreStyles()) {
            return $this->maxReachedRedirect($campaign);
        }

        $style = new CampaignStyle($request->only('name', 'content', 'is_enabled'));
        $style->campaign_id = $campaign->id;
        $style->save();

        if ($request->has('submit-update')) {
            return redirect()
                ->route('campaign_styles.edit', [$campaign, $style])
                ->with('success', __('campaigns/styles.create.success', ['name' => $style->name]));
        }

        return redirect()
            ->route('campaign_styles.index', $campaign)
            ->with('success', __('campaigns/styles.create.success'));
    }

    public function edit(Campaign $campaign, CampaignStyle $campaignStyle)
    {
        $this->authorize('update', $campaign);

        if ($campaignStyle->isTheme()) {
            return redirect()->route('campaign_styles.builder', $campaign);
        }

        $style = $campaignStyle;

        return view('campaigns.styles.edit', compact('campaign', 'style'));
    }

    public function update(StoreCampaignStyle $request, Campaign $campaign, CampaignStyle $campaignStyle)
    {
        $this->authorize('update', $campaign);

        $campaignStyle->update($request->only('name', 'content', 'is_enabled'));

        if ($request->has('submit-update')) {
            return redirect()
                ->route('campaign_styles.edit', [$campaign, $campaignStyle])
                ->with('success', __('campaigns/styles.update.success', ['name' => $campaignStyle->name]));
        }

        return redirect()
            ->route('campaign_styles.index', $campaign)
            ->with('success', __('campaigns/styles.update.success', ['name' => $campaignStyle->name]));
    }

    public function destroy(Campaign $campaign, CampaignStyle $campaignStyle)
    {
        $this->authorize('update', $campaign);

        $campaignStyle->delete();

        return redirect()
            ->route('campaign_styles.index', $campaign)
            ->with('success', __('campaigns/styles.delete.success', ['name' => $campaignStyle->name]));
    }

    public function theme(Campaign $campaign)
    {
        $this->authorize('update', $campaign);

        $themes = UiTheme::campaignOptions();
        $fonts = UiFont::options();

        return view('campaigns.styles.theme', compact('campaign', 'themes', 'fonts'));
    }

    public function themeSave(StoreCampaignTheme $request, Campaign $campaign)
    {
        $this->authorize('update', $campaign);

        $uiSettings = $campaign->ui_settings ?? [];

        $theme = $request->input('theme');
        if (is_string($theme) && $theme !== '') {
            $uiSettings['theme'] = $theme;
        } else {
            unset($uiSettings['theme']);
        }

        $font = $request->input('font');
        if (is_string($font) && $font !== '') {
            $uiSettings['font'] = $font;
        } else {
            unset($uiSettings['font']);
        }

        $campaign->update([
            'ui_settings' => $uiSettings,
        ]);

        return redirect()
            ->route('campaign_styles.index', $campaign)
            ->with('success', __('campaigns/styles.theme.success'));
    }

    /**
     * @return RedirectResponse
     *
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function bulk(Campaign $campaign)
    {
        $action = request()->get('action');
        $models = request()->get('model');
        if (! in_array($action, ['enable', 'disable', 'delete']) || empty($models)) {
            return redirect()
                ->route('campaign_styles.index', $campaign);
        }

        $count = 0;
        foreach ($models as $id) {
            /** @var CampaignStyle|null $style */
            $style = CampaignStyle::find($id);
            if ($style === null) {
                continue;
            }
            if ($action === 'enable' && ! $style->is_enabled) {
                $style->is_enabled = true;
                $style->update();
                $count++;
            } elseif ($action === 'disable' && $style->is_enabled) {
                $style->is_enabled = false;
                $style->update();
                $count++;
            } elseif ($action === 'delete') {
                $style->delete();
                $count++;
            }
        }

        return redirect()
            ->route('campaign_styles.index', $campaign)
            ->with('success', trans_choice('campaigns/styles.bulks.' . $action, $count, ['count' => $count]));
    }

    public function reorder(ReorderStyles $request, Campaign $campaign)
    {
        $order = 1;
        $ids = $request->get('style');
        foreach ($ids as $id) {
            $style = CampaignStyle::find($id);
            if (empty($style)) {
                continue;
            }
            $style->order = $order;
            $style->timestamps = false;
            $style->update();
            $order++;
        }

        $order--;

        return redirect()
            ->route('campaign_styles.index', $campaign)
            ->with('success', trans_choice('campaigns/styles.reorder.success', $order, ['count' => $order]));
    }

    /**
     * @return RedirectResponse
     *
     * @throws AuthorizationException
     */
    public function toggle(Campaign $campaign, CampaignStyle $campaignStyle)
    {
        $this->authorize('update', $campaign);

        if ($campaignStyle->is_enabled) {
            $message = __('campaigns/styles.toggle.disable');
        } else {
            $message = __('campaigns/styles.toggle.enable');
        }

        $campaignStyle->update(['is_enabled' => ! $campaignStyle->is_enabled]);

        return redirect()->route('campaign_styles.index', $campaign)
            ->with(
                'success',
                $message
            );
    }

    protected function maxStyleLimit(): int
    {
        return max(
            (int) config('limits.campaigns.styles.wyvern'),
            (int) config('limits.campaigns.styles.elemental'),
        );
    }

    protected function canUpgradeStyleLimit(Campaign $campaign, int $styleLimit): bool
    {
        return $styleLimit < $this->maxStyleLimit();
    }

    protected function isPremiumUnlocker(Campaign $campaign): bool
    {
        return $campaign->boosts->first()?->user_id === auth()->id();
    }

    protected function maxReachedRedirect(Campaign $campaign): RedirectResponse
    {
        $styleLimit = $campaign->styleLimit();

        if ($this->canUpgradeStyleLimit($campaign, $styleLimit)) {
            $upgradeLimit = $this->maxStyleLimit();

            if ($this->isPremiumUnlocker($campaign)) {
                return redirect()->route('campaign_styles.index', $campaign)
                    ->with(
                        'error_raw',
                        e(__('campaigns/styles.errors.subscription_upgrade', [
                            'max' => $styleLimit,
                            'upgrade' => $upgradeLimit,
                        ])) . ' <a href="' . e(route('settings.subscription')) . '" class="text-link">' . e(__('callouts.actions.subscription')) . '</a>'
                    );
            }

            return redirect()->route('campaign_styles.index', $campaign)
                ->with('error', __('campaigns/styles.errors.subscription_limit', [
                    'max' => $styleLimit,
                    'upgrade' => $upgradeLimit,
                ]));
        }

        return redirect()->route('campaign_styles.index', $campaign)
            ->with('error', __('campaigns/styles.errors.max_reached', ['max' => $styleLimit]));
    }
}
