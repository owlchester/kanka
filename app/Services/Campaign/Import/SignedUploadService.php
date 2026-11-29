<?php

namespace App\Services\Campaign\Import;

use App\Enums\CampaignImportStatus;
use App\Jobs\Campaigns\Import;
use App\Models\CampaignImport;
use App\Traits\CampaignAware;
use App\Traits\UserAware;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SignedUploadService
{
    use CampaignAware;
    use UserAware;

    /**
     * Generate a presigned S3 upload URL for the given import token.
     *
     * @return array{url: string, headers: array<string, string>}
     */
    public function presign(CampaignImport $token, string $ext, ?string $type = null): array
    {
        if (! in_array($ext, ['zip', 'csv'], true)) {
            abort(422);
        }

        $type ??= $ext === 'csv' ? 'csv' : 'backup';
        if (! in_array($type, ['markdown', 'csv', 'backup'], true)) {
            abort(422);
        }

        $key = 'campaigns/' . $this->campaign->id . '/imports/' . Str::uuid() . '.' . $ext;

        $token->config = array_merge($token->config ?? [], [
            'upload_key' => $key,
            'type' => $type,
        ]);
        $token->save();

        return Storage::disk('export')->temporaryUploadUrl($key, now()->addHour());
    }

    /**
     * Confirm that the file was uploaded to S3 and dispatch the import job.
     */
    public function confirm(CampaignImport $token): void
    {
        $key = $token->config['upload_key'] ?? null;
        if (! $key) {
            abort(422, 'No upload key found.');
        }

        if (! Storage::disk('export')->exists($key)) {
            abort(422, 'File not found on storage.');
        }

        $maxBytes = match ($token->importType()) {
            'markdown' => (int) config('imports.markdown_max_bytes', 50 * 1024 * 1024),
            'csv' => (int) config('imports.csv_max_bytes', 50 * 1024 * 1024),
            default => (int) config('imports.backup_max_bytes', 512 * 1024 * 1024),
        };

        if (Storage::disk('export')->size($key) > $maxBytes) {
            Storage::disk('export')->delete($key);
            $limitMb = (int) round($maxBytes / (1024 * 1024));
            abort(422, "File exceeds {$limitMb} MiB limit.");
        }

        $token->config = array_merge($token->config, ['files' => [$key]]);
        $token->status_id = CampaignImportStatus::QUEUED;
        $token->save();

        Import::dispatch($token)->onQueue('heavy');
    }
}
