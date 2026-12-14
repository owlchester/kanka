<?php

namespace App\Livewire\Roadmap;

use App\Jobs\Discord\UpdateFeatureUpvotes;
use App\Models\Feature;
use App\Models\FeatureVote;
use App\Services\Roadmap\FeatureChampionService;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Ideas extends Component
{
    use WithPagination;

    #[Url]
    public string $search;

    public ?int $authNoticeFeatureId = null;

    public ?string $authNoticeType = null;

    public function open(Feature $feature)
    {
        $this->dispatch('open-idea', idea: $feature->id);
    }

    #[On('feature-champions-updated')]
    public function refreshChampions(): void {}

    public function upvote(int $featureId): void
    {
        if (auth()->guest()) {
            $this->authNoticeFeatureId = $featureId;
            $this->authNoticeType = 'guest';

            return;
        }

        $feature = Feature::find($featureId);
        if (! $feature) {
            return;
        }

        if (! auth()->user()->can('vote', $feature)) {
            $this->authNoticeFeatureId = $featureId;
            $this->authNoticeType = 'unsubbed';

            return;
        }

        $this->authNoticeFeatureId = null;
        $this->authNoticeType = null;

        /** @var FeatureVote $vote */
        $vote = FeatureVote::where('user_id', auth()->user()->id)
            ->where('feature_id', $feature->id)
            ->firstOrNew();

        if ($vote->exists) {
            $vote->delete();
            $feature->upvote_count--;
            $feature->updateQuietly();
        } else {
            $vote->feature_id = $feature->id;
            $vote->user_id = auth()->user()->id;
            $vote->save();
            $feature->upvote_count++;
            $feature->updateQuietly();
        }

        UpdateFeatureUpvotes::dispatch($feature->id);
    }

    public function toggleChampion(int $featureId, FeatureChampionService $service): void
    {
        if (auth()->guest()) {
            return;
        }

        $feature = Feature::find($featureId);
        if (! $feature) {
            return;
        }

        $user = auth()->user();
        $isChampioned = $feature->userChampion()->exists();

        if ($isChampioned) {
            if (! $user->can('unchampion', $feature)) {
                return;
            }

            $service->user($user)->unchampion($feature);
        } else {
            if (! $user->can('champion', $feature)) {
                return;
            }

            $service->user($user)->champion($feature);
        }

        $this->dispatch('feature-champions-updated');
    }

    public function unchampionActive(FeatureChampionService $service): void
    {
        if (auth()->guest()) {
            return;
        }

        $active = auth()->user()->activeFeatureChampion()->with('feature')->first();
        if (! $active?->feature) {
            return;
        }

        if (! auth()->user()->can('unchampion', $active->feature)) {
            return;
        }

        $service->user(auth()->user())->unchampion($active->feature);
        $this->dispatch('feature-champions-updated');
    }

    public function render()
    {
        $ideas = Feature::approved();
        $activeChampion = null;

        if (auth()->check()) {
            $ideas->with(['uservote', 'userChampion']);
            if (auth()->user()->isElemental()) {
                $activeChampion = auth()->user()->activeFeatureChampion()->with('feature')->first();
            }
        }

        if (isset($this->search) && $this->search != '') {
            $ideasQuery = $ideas->search($this->search)->paginate(15, ['*'], 'page', 1);
        } else {
            $ideasQuery = $ideas->paginate(15);
        }

        return view('livewire.roadmap.ideas', [
            'ideas' => $ideasQuery,
            'activeChampion' => $activeChampion,
        ]);
    }
}
