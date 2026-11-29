<?php

namespace App\Services;

use App\Enums\CampaignImportStatus;
use App\Enums\UserAction;
use App\Facades\CampaignCache;
use App\Facades\CampaignLocalization;
use App\Jobs\EntityMappingJob;
use App\Models\CampaignImport;
use App\Models\Entity;
use App\Models\EntityType;
use App\Models\UserLog;
use App\Notifications\Header;
use App\Services\Entity\EntitySaveService;
use App\Services\Entity\StandardEntityCreationService;
use App\Services\Entity\TagService;
use App\Traits\CampaignAware;
use App\Traits\UserAware;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Stevebauman\Purify\Facades\Purify;
use Throwable;
use ZipArchive;

class MarkdownImportService
{
    use CampaignAware;
    use UserAware;

    protected CampaignImport $job;

    protected string $filePath = '';

    /** @var array<int, array{path: string, name: string, entity_type_id: int}> */
    protected array $mappings = [];

    /** @var array<int, int> */
    protected array $tags = [];

    protected bool $isPrivate = false;

    /** @var array<int, string> */
    protected array $logs = [];

    protected int $entityCount = 0;

    public function __construct(
        protected EntitySaveService $entitySaveService,
        protected StandardEntityCreationService $entityCreationService,
        protected TagService $tagService,
    ) {}

    public function job(CampaignImport $job): self
    {
        $this->job = $job;
        $this
            ->campaign($job->campaign)
            ->user($job->user);

        return $this;
    }

    /**
     * @param  array<int, array{path: string, name: string, entity_type_id: int}>  $mappings
     */
    public function mappings(array $mappings): self
    {
        $this->mappings = $mappings;

        return $this;
    }

    /**
     * @param  array<int, int>  $tags
     */
    public function tags(array $tags): self
    {
        $this->tags = $tags;

        return $this;
    }

    public function isPrivate(bool $isPrivate): self
    {
        $this->isPrivate = $isPrivate;

        return $this;
    }

    public function run(): void
    {
        $this
            ->init()
            ->download()
            ->process();
    }

    protected function init(): self
    {
        $this->logs[] = 'Starting Markdown Import';
        $this->job->status_id = CampaignImportStatus::RUNNING;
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

        $local = $path . uniqid('md_import_', true) . '.zip';
        if (! Storage::disk('local')->put($local, $s3)) {
            throw new RuntimeException(__('campaigns/import.markdown.local_write_error'));
        }

        $this->filePath = Storage::disk('local')->path($local);
        $this->logs[] = 'Downloaded zip to ' . $local;

        return $this;
    }

    protected function process(): self
    {
        $contentsByPath = $this->readMappedFilesFromZip();

        /** @var Collection<int, EntityType> $entityTypes */
        $entityTypes = EntityType::inCampaign($this->campaign)
            ->whereIn('id', array_unique(array_column($this->mappings, 'entity_type_id')))
            ->get()
            ->keyBy('id');

        /** @var array<string, int> $existingLookup */
        $existingLookup = [];
        Entity::where('campaign_id', $this->campaign->id)
            ->select(['id', 'name'])
            ->orderBy('id')
            ->chunk(500, function ($entities) use (&$existingLookup): void {
                foreach ($entities as $entity) {
                    $key = mb_strtolower(trim((string) $entity->name));
                    if ($key !== '' && ! isset($existingLookup[$key])) {
                        $existingLookup[$key] = $entity->id;
                    }
                }
            });

        /** @var array<string, int> $newPathLookup */
        $newPathLookup = [];
        /** @var array<string, int> $newNameLookup */
        $newNameLookup = [];
        /** @var array<int, array{entity: Entity, markdown: string}> $created */
        $created = [];
        /** @var array<int, Entity> $entitiesWithMentions */
        $entitiesWithMentions = [];

        DB::beginTransaction();
        try {
            CampaignLocalization::forceCampaign($this->campaign);
            CampaignCache::campaign($this->campaign)->clear();

            // Pass 1: Create all entities so cross-links resolve in any order
            foreach ($this->mappings as $mapping) {
                $path = $mapping['path'];
                $entityType = $entityTypes->get((int) $mapping['entity_type_id']);
                if (! $entityType instanceof EntityType) {
                    continue;
                }

                $name = Str::limit(trim((string) $mapping['name']), 191, '');
                if ($name === '') {
                    continue;
                }

                $entity = $this->createEntity($entityType, $name);
                $this->entityCount++;

                $pathWithoutExt = $this->stripMdExtension($path);
                $rawStem = pathinfo($path, PATHINFO_FILENAME);

                $newPathLookup[mb_strtolower($pathWithoutExt)] = $entity->id;
                $newNameLookup[mb_strtolower($name)] = $entity->id;
                $newNameLookup[mb_strtolower($rawStem)] = $entity->id;

                $created[] = [
                    'entity' => $entity,
                    'markdown' => $contentsByPath[$path] ?? '',
                ];
            }

            // Pass 2: Resolve [[...]] links, convert Markdown -> purified HTML, save entries
            foreach ($created as $item) {
                /** @var Entity $entity */
                $entity = $item['entity'];
                $entry = $this->convertMarkdownToEntry(
                    $item['markdown'],
                    $newPathLookup,
                    $newNameLookup,
                    $existingLookup,
                );

                $entity->entry = $entry;
                $entity->words = str_word_count(strip_tags($entry));
                $entity->saveQuietly();

                if (str_contains($entry, '[entity:')) {
                    $entitiesWithMentions[] = $entity;
                }
            }

            DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();
            $this->fail($e);
            throw $e;
        }

        foreach ($entitiesWithMentions as $entity) {
            EntityMappingJob::dispatch($entity);
        }

        $this->job->status_id = CampaignImportStatus::FINISHED;
        $this->job->save();

        UserLog::create([
            'user_id' => $this->user->id,
            'type_id' => UserAction::markdownImport,
            'campaign_id' => $this->campaign->id,
            'data' => [
                'module' => 'import',
                'action' => 'Markdown finished',
                'count' => $this->entityCount,
            ],
        ]);

        $this->user->notify(new Header(
            'campaign.import.markdown_success',
            'upload',
            'info',
            [
                'campaign' => $this->campaign->name,
                'link' => route('dashboard', ['campaign' => $this->campaign]),
                'count' => $this->entityCount,
            ]
        ));

        $this->logs[] = 'Finished processing Markdown import';
        $this->cleanup();

        return $this;
    }

    /**
     * @return array<string, string>
     */
    protected function readMappedFilesFromZip(): array
    {
        $zip = new ZipArchive;
        if ($zip->open($this->filePath) !== true) {
            throw new RuntimeException(__('campaigns/import.markdown.invalid_zip'));
        }

        $wanted = array_flip(array_column($this->mappings, 'path'));
        $contents = [];

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if ($stat === false) {
                    continue;
                }

                $normalized = implode('/', array_values(array_filter(
                    explode('/', str_replace('\\', '/', $stat['name'])),
                    fn (string $s): bool => $s !== ''
                )));

                if (! isset($wanted[$normalized])) {
                    continue;
                }

                $raw = $zip->getFromIndex($i);
                if ($raw !== false) {
                    $contents[$normalized] = $raw;
                }
            }
        } finally {
            $zip->close();
        }

        return $contents;
    }

    protected function createEntity(EntityType $entityType, string $name): Entity
    {
        $data = [
            'name' => $name,
            'is_private' => $this->isPrivate,
            'entry' => '',
        ];

        if ($entityType->isCustom()) {
            $entity = new Entity(Arr::only($data, Entity::CREATION_FIELDS));
            $entity->type_id = $entityType->id;
            $entity->campaign_id = $this->campaign->id;
            $entity->entry = '';
            $entity->is_private = $this->isPrivate;
            $entity->created_by = $this->user->id;
            $entity->save();

            $this->entitySaveService
                ->campaign($this->campaign)
                ->user($this->user)
                ->entity($entity)
                ->save($data);

            $this->saveTags($entity);

            return $entity;
        }

        $new = $this->entityCreationService
            ->campaign($this->campaign)
            ->entityType($entityType)
            ->user($this->user)
            ->create($data);

        $entity = $new->entity;
        $entity->entry = '';
        $entity->is_private = $this->isPrivate;
        $entity->created_by = $this->user->id;
        $entity->saveQuietly();
        $this->saveTags($entity);

        return $entity;
    }

    protected function saveTags(Entity $entity): void
    {
        if (empty($this->tags)) {
            return;
        }

        $this->tagService
            ->user($this->user)
            ->entity($entity)
            ->sync($this->tags);
    }

    /**
     * @param  array<string, int>  $newPathLookup
     * @param  array<string, int>  $newNameLookup
     * @param  array<string, int>  $existingLookup
     */
    public function convertMarkdownToEntry(
        string $markdown,
        array $newPathLookup,
        array $newNameLookup,
        array $existingLookup,
    ): string {
        $text = str_replace(["\r\n", "\r"], "\n", $markdown);

        // Strip leading YAML frontmatter
        $text = (string) preg_replace('/\A---\n.*?\n---(?:\n|\z)/s', '', $text);

        // Strip Obsidian image embeds ![[image.png]]
        $text = (string) preg_replace('/!\[\[[^\]]+\]\]/', '', $text);

        // Replace resolved [[...]] wikilinks with temporary placeholders before CommonMark parsing
        $placeholders = [];
        $counter = 0;
        $text = (string) preg_replace_callback('/\[\[([^\[\]\n]+)\]\]/', function (array $matches) use (
            &$placeholders,
            &$counter,
            $newPathLookup,
            $newNameLookup,
            $existingLookup
        ): string {
            $inner = trim($matches[1]);
            $parts = explode('|', $inner, 2);
            $rawTarget = trim($parts[0]);
            $alias = isset($parts[1]) ? trim($parts[1]) : null;

            // Strip #Heading anchor if present
            $targetWithoutAnchor = trim(explode('#', $rawTarget, 2)[0]);
            if ($targetWithoutAnchor === '') {
                return $matches[0];
            }

            $normalizedTarget = $this->stripMdExtension(str_replace('\\', '/', $targetWithoutAnchor));
            $entityId = $this->resolveTargetEntityId($normalizedTarget, $newPathLookup, $newNameLookup, $existingLookup);

            if ($entityId === null) {
                return $matches[0];
            }

            $token = ($alias !== null && $alias !== '')
                ? "[entity:{$entityId}|{$alias}]"
                : "[entity:{$entityId}]";

            $placeholder = 'KANKAMENTIONPLACEHOLDER' . $counter . 'END';
            $counter++;
            $placeholders[$placeholder] = $token;

            return $placeholder;
        }, $text);

        $html = Str::markdown(trim($text), [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        $clean = Purify::clean($html);

        if (! empty($placeholders)) {
            $clean = strtr($clean, $placeholders);
        }

        return $clean;
    }

    /**
     * @param  array<string, int>  $newPathLookup
     * @param  array<string, int>  $newNameLookup
     * @param  array<string, int>  $existingLookup
     */
    protected function resolveTargetEntityId(
        string $normalizedTarget,
        array $newPathLookup,
        array $newNameLookup,
        array $existingLookup,
    ): ?int {
        $lowerPath = mb_strtolower(ltrim($normalizedTarget, './'));
        if (isset($newPathLookup[$lowerPath])) {
            return $newPathLookup[$lowerPath];
        }

        $baseName = pathinfo($normalizedTarget, PATHINFO_BASENAME);
        $lowerBase = mb_strtolower(trim($baseName));
        if (isset($newNameLookup[$lowerBase])) {
            return $newNameLookup[$lowerBase];
        }

        $cleanedBase = mb_strtolower(MarkdownValidatorService::cleanEntityName($baseName));
        if (isset($newNameLookup[$cleanedBase])) {
            return $newNameLookup[$cleanedBase];
        }

        if (isset($existingLookup[$lowerBase])) {
            return $existingLookup[$lowerBase];
        }

        if (isset($existingLookup[$cleanedBase])) {
            return $existingLookup[$cleanedBase];
        }

        return null;
    }

    protected function stripMdExtension(string $path): string
    {
        if (str_ends_with(mb_strtolower($path), '.md')) {
            return mb_substr($path, 0, -3);
        }

        return $path;
    }

    protected function cleanup(): self
    {
        $files = $this->job->config['files'] ?? [];
        $this->logs[] = 'Created ' . $this->entityCount . ' new entities';
        $this->job->logs = $this->logs;
        $this->job->save();

        foreach ($files as $file) {
            Storage::disk('export')->delete($file);
        }

        if ($this->filePath !== '' && File::exists($this->filePath)) {
            File::delete($this->filePath);
        }

        return $this;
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

        if (app()->bound('sentry')) {
            app('sentry')->captureException($e);
        }

        Log::error('Markdown Import', ['where' => 'fail', 'error' => $e->getMessage()]);
        $this->logs[] = 'Processing Failed';

        return $this->cleanup();
    }
}
