<?php

namespace App\Jobs\Campaigns;

use App\Enums\CampaignImportStatus;
use App\Models\CampaignImport;
use App\Services\MarkdownImportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class ImportMarkdown implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    protected int $jobID;

    protected int $userId;

    /** @var array<int, array{path: string, name: string, entity_type_id: int}> */
    protected array $mappings;

    /** @var array<int, int> */
    protected array $tagIds;

    protected bool $isPrivate;

    /**
     * @param  array<int, array{path: string, name: string, entity_type_id: int}>  $mappings
     * @param  array<int, int>  $tagIds
     */
    public function __construct(
        CampaignImport $campaignImport,
        int $userId,
        array $mappings,
        array $tagIds = [],
        bool $isPrivate = false,
    ) {
        $this->jobID = $campaignImport->id;
        $this->userId = $userId;
        $this->mappings = $mappings;
        $this->tagIds = $tagIds;
        $this->isPrivate = $isPrivate;
    }

    public function handle(): int
    {
        Log::info('Markdown campaign import', ['init', 'id' => $this->jobID]);
        /** @var ?CampaignImport $job */
        $job = CampaignImport::find($this->jobID);

        if (! $job) {
            Log::info('Markdown campaign import', ['empty', 'id' => $this->jobID]);

            return 0;
        }

        if (! $job->campaign || ! $job->user) {
            $logs = $job->logs ?? [];
            $logs[] = 'Missing campaign or user';
            $job->update(['status_id' => CampaignImportStatus::FAILED, 'logs' => $logs]);

            return 0;
        }

        $logs = $job->logs ?? [];
        $logs[] = 'Running markdown import';
        $job->update(['status_id' => CampaignImportStatus::RUNNING, 'logs' => $logs]);

        app()->make(MarkdownImportService::class)
            ->job($job)
            ->campaign($job->campaign)
            ->user($job->user)
            ->mappings($this->mappings)
            ->tags($this->tagIds)
            ->isPrivate($this->isPrivate)
            ->run();

        return 1;
    }

    public function failed(Throwable $exception): void
    {
        /** @var ?CampaignImport $job */
        $job = CampaignImport::find($this->jobID);
        if (! $job) {
            return;
        }

        app()->make(MarkdownImportService::class)
            ->job($job)
            ->fail($exception);
    }
}
