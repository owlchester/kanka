<?php

namespace App\View\Components\Widgets;

use App\Models\Campaign;
use App\Models\CampaignDashboardWidget;
use App\Models\Image;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class GalleryCarousel extends Component
{
    /** @var array<int, array<string, mixed>> */
    public array $images = [];

    public bool $showName = false;

    public function __construct(
        public CampaignDashboardWidget $widget,
        public Campaign $campaign,
    ) {
        $this->showName = $this->widget->conf('show_name') == '1';
        $this->loadImages();
    }

    protected function loadImages(): void
    {
        $folderId = $this->widget->conf('folder_id');
        if (empty($folderId)) {
            return;
        }

        $images = Image::where('campaign_id', $this->campaign->id)
            ->where('folder_id', $folderId)
            ->where('is_folder', false)
            ->orderBy('name', 'asc')
            ->limit(30)
            ->get();

        $this->images = $images
            ->filter(fn (Image $image) => $image->hasThumbnail())
            ->map(fn (Image $image) => [
                'url' => $image->getUrl(800, 600),
                'full' => $image->getUrl(),
                'name' => $image->name,
                'description' => $image->description,
            ])
            ->values()
            ->toArray();
    }

    public function render(): View
    {
        return view('components.widgets.gallery-carousel');
    }
}
