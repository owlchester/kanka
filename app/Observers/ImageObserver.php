<?php

namespace App\Observers;

use App\Facades\CampaignCache;
use App\Facades\CampaignLocalization;
use App\Models\Campaign;
use App\Models\Image;
use Illuminate\Support\Facades\Storage;

class ImageObserver
{
    public function deleting(Image $image): void
    {
        if (! $image->isFolder()) {
            return;
        }

        $frontier = [$image->id];
        $seen = [$image->id => true];
        $layers = [];
        $filePaths = [];
        $tilesPaths = [];

        for ($depth = 0; $depth < 50 && $frontier !== []; $depth++) {
            $children = Image::withoutGlobalScopes()
                ->whereIn('folder_id', $frontier)
                ->get(['id', 'path', 'is_folder', 'tiling_status']);

            if ($children->isEmpty()) {
                break;
            }

            $nextFrontier = [];
            $layerIds = [];
            foreach ($children as $child) {
                if (isset($seen[$child->id])) {
                    continue;
                }
                $seen[$child->id] = true;
                $layerIds[] = $child->id;

                if ($child->isFolder()) {
                    $nextFrontier[] = $child->id;
                } else {
                    if (! empty($child->path)) {
                        $filePaths[] = $child->path;
                    }
                    if ($child->tiling_status !== null) {
                        $tilesPaths[] = $child->tilesPath();
                    }
                }
            }

            if ($layerIds !== []) {
                $layers[] = $layerIds;
            }
            $frontier = $nextFrontier;
        }

        if ($filePaths !== []) {
            Storage::disk()->delete($filePaths);
        }
        foreach ($tilesPaths as $tilesPath) {
            Storage::disk()->deleteDirectory($tilesPath);
        }

        // Delete bottom-up (children before parent folders) without firing N observer cascades.
        foreach (array_reverse($layers) as $ids) {
            Image::withoutGlobalScopes()->whereIn('id', $ids)->delete();
        }
    }

    public function deleted(Image $image): void
    {
        if (! $image->isFolder()) {
            if (! empty($image->path)) {
                Storage::disk()->delete($image->path);
            }
            if ($image->tiling_status !== null) {
                Storage::disk()->deleteDirectory($image->tilesPath());
            }
        }

        if ($campaign = $this->resolveCampaign($image)) {
            CampaignCache::campaign($campaign)->clear();
        }
    }

    public function saved(Image $image): void
    {
        if ($campaign = $this->resolveCampaign($image)) {
            CampaignCache::campaign($campaign)->clear();
        }
    }

    protected function resolveCampaign(Image $image): ?Campaign
    {
        if (CampaignLocalization::hasCampaign()) {
            $localized = CampaignLocalization::getCampaign();
            if ($localized->id === $image->campaign_id) {
                return $localized;
            }
        }

        return $image->campaign;
    }
}
