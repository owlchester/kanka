<?php

namespace App\Renderers\Layouts\Campaign;

use App\Enums\CampaignImportStatus;
use App\Renderers\Layouts\Layout;

class CampaignImport extends Layout
{
    /**
     * Available columns
     *
     * @return array[]
     */
    public function columns(): array
    {
        $columns = [
            'user_id' => [
                'key' => 'user.name',
                'label' => __('campaigns.members.fields.name'),
                'render' => function (\App\Models\CampaignImport $model) {
                    if (! $model->user_id) {
                        return '';
                    }
                    $html = '<a class="block break-all truncate text-link" href="' . route('users.profile', [$model->user]) . '" target="_blank">' . $model->user->name . '</a>';

                    return $html;
                },
            ],
            'type' => [
                'label' => __('campaigns/import.fields.type'),
                'render' => function (\App\Models\CampaignImport $model): string {
                    return match ($model->importType()) {
                        'markdown' => '<i class="fa-regular fa-file-lines mr-1" aria-hidden="true"></i> ' . __('campaigns/import.types.markdown.title'),
                        'csv' => '<i class="fa-regular fa-file-csv mr-1" aria-hidden="true"></i> ' . __('campaigns/import.types.csv.title'),
                        default => '<i class="fa-regular fa-file-zipper mr-1" aria-hidden="true"></i> ' . __('campaigns/import.types.backup.title'),
                    };
                },
            ],
            'updated_at' => [
                'key' => 'updated_at',
                'label' => __('campaigns/import.fields.updated'),
                'render' => function (\App\Models\CampaignImport $model) {
                    $html = '<span data-title="' . $model->updated_at . 'UTC" data-toggle="tooltip">' . $model->updated_at->diffForHumans() . '</span>';

                    return $html;
                },
            ],
            'status' => [
                'key' => 'status_id',
                'label' => __('campaigns/plugins.fields.status'),
                'render' => function (\App\Models\CampaignImport $model) {
                    if ($model->status_id === CampaignImportStatus::FAILED) {
                        if ($model->isCsv() || $model->isMarkdown()) {
                            return '<span class="text-error-content"><i class="fa-regular fa-xmark-circle" aria-hidden="true"></i> ' . __('campaigns/import.status.invalid') . '</span>';
                        }

                        return '<span class="text-error-content"><i class="fa-regular fa-xmark-circle" aria-hidden="true"></i> ' . __('campaigns/import.status.failed') . '</span>';
                    } elseif ($model->status_id == CampaignImportStatus::QUEUED) {
                        return '<span class="text-neutral-content"><i class="fa-regular fa-hourglass" aria-hidden="true"></i> ' . __('campaigns/import.status.queued') . '</span>';
                    } elseif ($model->status_id == CampaignImportStatus::FINISHED) {
                        return '<span class="text-success-content"><i class="fa-regular fa-check-circle" aria-hidden="true"></i> ' . __('campaigns/import.status.finished') . '</span>';
                    } elseif ($model->status_id == CampaignImportStatus::READY) {
                        $route = $model->isMarkdown()
                            ? route('campaign.import.markdown', [$model->campaign, $model])
                            : route('campaign.import.csv', [$model->campaign, $model]);

                        return '<a href="' . $route . '" class="btn2 btn-outline btn-sm"> <i class="fa-regular fa-check-circle" aria-hidden="true"></i> ' . __('campaigns/import.status.ready') . '</a>';
                    } elseif ($model->status_id == CampaignImportStatus::VALIDATING) {
                        return '<span class="text-info"><i class="fa-regular fa-microscope" aria-hidden="true"></i> ' . __('campaigns/import.status.validating') . '</span>';
                    } elseif ($model->status_id == CampaignImportStatus::PROCESSING) {
                        return '<span class="text-neutral-content"><i class="fa-regular fa-hourglass" aria-hidden="true"></i> ' . __('campaigns/import.status.processing') . '</span>';
                    }

                    return '<span class="text-neutral-content"><i class="fa-regular fa-spinner fa-spin" aria-hidden="true"></i> ' . __('campaigns/import.status.running') . '</span>';
                },
            ],
        ];

        return $columns;
    }

    /**
     * Available actions on each row
     */
    public function actions(): array
    {
        return [
        ];
    }

    public function bulks(): array
    {
        return [
        ];
    }
}
