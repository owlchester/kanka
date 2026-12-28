<?php

namespace App\Http\Controllers\Settings;

use App\Enums\UiTheme;
use App\Facades\UserCache;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSettingsLayout;
use App\Models\User;
use App\Services\TutorialService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;

class AppearanceController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'identity']);
    }

    public function index()
    {
        $highlight = request()->get('highlight');
        $from = request()->get('from');

        $editorOptions = [
            'tiptap' => __('settings/appearance.editors.tiptap', ['name' => 'TipTap']),
            '' => __('settings/appearance.editors.classic', ['name' => 'Summernote']),
        ];
        if (! app()->isProduction() || auth()->user()->created_at->isBefore('2022-12-23 00:00:00')) {
            $editorOptions['legacy'] = __('settings/appearance.editors.legacy', ['name' => 'TinyMCE 4']);
        }

        $themeUrls = [];
        foreach (UiTheme::cases() as $theme) {
            try {
                $themeUrls[$theme->value] = Vite::asset($theme->cssPath());
            } catch (\Throwable) {
                $themeUrls[$theme->value] = null;
            }
        }

        return view('settings.appearance')
            ->with('highlight', $highlight)
            ->with('from', $from)
            ->with('editorOptions', $editorOptions)
            ->with('themeUrls', $themeUrls);
    }

    public function update(StoreSettingsLayout $request)
    {
        /** @var User $user */
        $user = $request->user();
        $settingFields = $request->only([
            'editor', 'advanced_mentions', 'new_entity_workflow',
            'campaign_switcher_order_by', 'date_format', 'entry_form_layout',
        ]);
        $user
            ->saveSettings($settingFields)
            ->update($request->only(['theme']));

        // refresh user campaigns in cache if order by has changed
        if ($request->has('campaign_switcher_order_by')) {
            UserCache::clear();
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => __('settings/appearance.success'),
                'theme' => $user->theme ?: 'light',
            ]);
        }

        if ($request->filled('from')) {
            $from = base64_decode($request->get('from'));

            return redirect()
                ->to($from)
                ->with('success', __('settings/appearance.success'));
        }

        return redirect()
            ->route('settings.appearance')
            ->with('success', __('settings/appearance.success'));
    }

    public function enableModernEntryForm(Request $request, TutorialService $tutorialService): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->saveSettings(['entry_form_layout' => 'modern'])->save();
        $tutorialService->user($user)->track('v4_entry_form_layout');

        return response()->json(['success' => true]);
    }
}
