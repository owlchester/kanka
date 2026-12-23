<?php

namespace App\Services;

use App\Enums\CampaignImportStatus;
use App\Enums\EntityTypeCode;
use App\Facades\CampaignLocalization;
use App\Models\CampaignImport;
use App\Models\EntityType;
use App\Notifications\Header;
use App\Traits\CampaignAware;
use App\Traits\UserAware;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

class MarkdownValidatorService
{
    use CampaignAware;
    use UserAware;

    protected CampaignImport $job;

    protected string $filePath = '';

    public function job(CampaignImport $job): self
    {
        $this->job = $job;
        $this
            ->campaign($job->campaign)
            ->user($job->user);

        return $this;
    }

    public function run(): void
    {
        try {
            $this
                ->init()
                ->download()
                ->validate();
        } catch (Throwable $e) {
            $this->fail($e);
        }
    }

    protected function init(): self
    {
        CampaignLocalization::forceCampaign($this->campaign);

        $this->job->status_id = CampaignImportStatus::VALIDATING;
        $this->job->save();

        return $this;
    }

    protected function download(): self
    {
        $files = $this->job->config['files'] ?? [];
        if (empty($files)) {
            throw new RuntimeException(__('campaigns/import.markdown.download_error'));
        }

        $path = 'campaigns/' . $this->campaign->id . '/imports/';
        $file = $files[0];

        $s3 = Storage::disk('export')->get($file);
        if ($s3 === null) {
            throw new RuntimeException(__('campaigns/import.markdown.download_error'));
        }

        $local = $path . uniqid('md_', true) . '.zip';
        if (! Storage::disk('local')->put($local, $s3)) {
            throw new RuntimeException(__('campaigns/import.markdown.local_write_error'));
        }

        $this->filePath = Storage::disk('local')->path($local);

        return $this;
    }

    protected function validate(): self
    {
        $zip = new ZipArchive;
        if ($zip->open($this->filePath) !== true) {
            throw new RuntimeException(__('campaigns/import.markdown.invalid_zip'));
        }

        $maxFiles = (int) config('imports.markdown_max_files', 500);
        $maxUncompressed = (int) config('imports.markdown_max_uncompressed_bytes', 100 * 1024 * 1024);
        $folderTypeMap = $this->buildFolderTypeMap();

        $manifest = [];
        $totalBytes = 0;

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if ($stat === false) {
                    continue;
                }

                $rawName = str_replace('\\', '/', $stat['name']);

                if ($this->isUnsafePath($rawName)) {
                    throw new RuntimeException(__('campaigns/import.markdown.invalid_zip'));
                }

                if (str_ends_with($rawName, '/')) {
                    continue;
                }

                $segments = array_values(array_filter(explode('/', $rawName), fn (string $s): bool => $s !== ''));
                if ($this->shouldSkipEntry($segments, $rawName)) {
                    continue;
                }

                $totalBytes += (int) ($stat['size'] ?? 0);
                if ($totalBytes > $maxUncompressed) {
                    throw new RuntimeException(__('campaigns/import.markdown.too_large'));
                }

                if (count($manifest) >= $maxFiles) {
                    throw new RuntimeException(__('campaigns/import.markdown.too_many_files', ['max' => $maxFiles]));
                }

                $normalizedPath = implode('/', $segments);
                $folder = dirname($normalizedPath);
                $folder = $folder === '.' ? '' : $folder;

                $stem = pathinfo($normalizedPath, PATHINFO_FILENAME);
                $entityName = self::cleanEntityName($stem);

                $manifest[] = [
                    'path' => $normalizedPath,
                    'folder' => $folder,
                    'name' => $entityName,
                    'suggested_type_id' => $this->suggestEntityType($segments, $folderTypeMap),
                ];
            }
        } finally {
            $zip->close();
        }

        if (empty($manifest)) {
            throw new RuntimeException(__('campaigns/import.markdown.no_files'));
        }

        $config = $this->job->config ?? [];
        $config['markdown_files'] = $manifest;
        $this->job->config = $config;
        $this->job->status_id = CampaignImportStatus::READY;
        $this->job->save();

        $this->cleanupLocal();

        return $this;
    }

    public static function cleanEntityName(string $stem): string
    {
        // Strip Notion's trailing 32-character hex UUID suffix (e.g. "My Page 1a2b3c...")
        $cleaned = trim((string) preg_replace('/\s+[0-9a-f]{32}$/i', '', $stem));

        return $cleaned !== '' ? $cleaned : trim($stem);
    }

    protected function isUnsafePath(string $path): bool
    {
        if (str_starts_with($path, '/') || str_contains($path, "\0")) {
            return true;
        }

        foreach (explode('/', $path) as $segment) {
            if ($segment === '..') {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, string>  $segments
     */
    protected function shouldSkipEntry(array $segments, string $rawName): bool
    {
        if (empty($segments)) {
            return true;
        }

        if ($segments[0] === '__MACOSX') {
            return true;
        }

        foreach ($segments as $segment) {
            if (str_starts_with($segment, '.')) {
                return true;
            }
        }

        return ! str_ends_with(mb_strtolower($rawName), '.md');
    }

    /**
     * @return array<string, int>
     */
    protected function buildFolderTypeMap(): array
    {
        $excluded = [
            EntityTypeCode::Bookmark->id(),
            EntityTypeCode::Whiteboard->id(),
            EntityTypeCode::DiceRoll->id(),
            EntityTypeCode::AttributeTemplate->id(),
            EntityTypeCode::Conversation->id(),
            EntityTypeCode::Calendar->id(),
        ];

        $types = app(EntityTypeService::class)
            ->campaign($this->campaign)
            ->exclude($excluded)
            ->available();

        $map = [];
        /** @var EntityType $type */
        foreach ($types as $type) {
            $candidates = array_filter([
                $type->name(),
                $type->plural(),
                $type->singular,
                $type->plural,
                $type->code,
                $type->pluralCode(),
            ]);

            foreach ($candidates as $candidate) {
                $key = mb_strtolower(trim((string) $candidate));
                if ($key !== '' && ! isset($map[$key])) {
                    $map[$key] = $type->id;
                }
            }
        }

        return $map;
    }

    /**
     * @param  array<int, string>  $segments
     * @param  array<string, int>  $folderTypeMap
     */
    protected function suggestEntityType(array $segments, array $folderTypeMap): ?int
    {
        if (count($segments) < 2) {
            return null;
        }

        // Check immediate parent folder down to top-level folder
        $folders = array_slice($segments, 0, -1);
        for ($i = count($folders) - 1; $i >= 0; $i--) {
            $folderKey = mb_strtolower(trim($folders[$i]));
            $cleanedFolderKey = mb_strtolower(self::cleanEntityName($folders[$i]));

            if (isset($folderTypeMap[$folderKey])) {
                return $folderTypeMap[$folderKey];
            }
            if (isset($folderTypeMap[$cleanedFolderKey])) {
                return $folderTypeMap[$cleanedFolderKey];
            }
            $singularKey = Str::singular($folderKey);
            if (isset($folderTypeMap[$singularKey])) {
                return $folderTypeMap[$singularKey];
            }
        }

        return null;
    }

    protected function cleanupLocal(): void
    {
        if ($this->filePath !== '' && File::exists($this->filePath)) {
            File::delete($this->filePath);
        }
    }

    public function fail(Throwable $e): self
    {
        $this->user->notify(new Header(
            'campaign.import.failed',
            'circle-exclamation',
            'red',
            [
                'campaign' => $this->campaign->name,
                'link' => route('dashboard', ['campaign' => $this->campaign]),
            ]
        ));

        $this->job->errors = [$e->getMessage()];
        $this->job->status_id = CampaignImportStatus::FAILED;
        $this->job->save();

        foreach ($this->job->config['files'] ?? [] as $file) {
            Storage::disk('export')->delete($file);
        }
        $this->cleanupLocal();

        Log::warning('Markdown Import validation failed', ['id' => $this->job->id, 'error' => $e->getMessage()]);

        return $this;
    }
}
