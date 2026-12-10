<?php

namespace App\Livewire\Campaigns;

use App\Enums\CampaignImportStatus;
use App\Enums\EntityTypeCode;
use App\Facades\Module;
use App\Jobs\Campaigns\ImportMarkdown;
use App\Models\Campaign;
use App\Models\CampaignImport;
use App\Services\EntityTypeService;
use Livewire\Attributes\Locked;
use Livewire\Component;

class MarkdownImport extends Component
{
    #[Locked]
    public Campaign $campaign;

    #[Locked]
    public CampaignImport $import;

    public array $entityTypes = [];

    /** @var array<int, array{path: string, folder: string, name: string, entity_type_id: int|string}> */
    public array $files = [];

    /** @var array<int, string> */
    public array $folders = [];

    public int|string $defaultEntityType = '';

    /** @var array<string, int|string> */
    public array $folderDefaults = [];

    public bool $isPrivate = false;

    public array $tags = [];

    public string $tagLabel = '';

    public function mount(Campaign $campaign, CampaignImport $campaignImport): void
    {
        $this->campaign = $campaign;
        $this->import = $campaignImport;
        $this->tagLabel = Module::for(EntityTypeCode::Tag)->plural();
        $this->isPrivate = (bool) $campaign->entity_visibility;

        $excluded = [
            EntityTypeCode::Bookmark->id(),
            EntityTypeCode::Whiteboard->id(),
            EntityTypeCode::DiceRoll->id(),
            EntityTypeCode::AttributeTemplate->id(),
            EntityTypeCode::Conversation->id(),
            EntityTypeCode::Calendar->id(),
        ];

        $this->entityTypes = app(EntityTypeService::class)
            ->campaign($campaign)
            ->exclude($excluded)
            ->toSelect();

        $firstTypeId = array_key_first($this->entityTypes) ?? '';
        $this->defaultEntityType = $firstTypeId;

        $manifest = $campaignImport->config['markdown_files'] ?? [];
        $folderSet = [];

        foreach ($manifest as $item) {
            $suggested = $item['suggested_type_id'] ?? null;
            $entityTypeId = ($suggested !== null && array_key_exists($suggested, $this->entityTypes))
                ? $suggested
                : $firstTypeId;

            $folder = (string) ($item['folder'] ?? '');
            if ($folder !== '' && ! isset($folderSet[$folder])) {
                $folderSet[$folder] = true;
                $this->folderDefaults[$folder] = '';
            }

            $this->files[] = [
                'path' => (string) $item['path'],
                'folder' => $folder,
                'name' => (string) $item['name'],
                'entity_type_id' => $entityTypeId,
            ];
        }

        $this->folders = array_keys($folderSet);
        sort($this->folders);
    }

    public function applyDefaultCategory(bool $overwriteAll = false): void
    {
        foreach ($this->files as $index => $file) {
            if ($overwriteAll || empty($file['entity_type_id'])) {
                $this->files[$index]['entity_type_id'] = $this->defaultEntityType;
            }
        }
    }

    public function applyFolderCategory(string $folder): void
    {
        $typeId = $this->folderDefaults[$folder] ?? '';
        foreach ($this->files as $index => $file) {
            if ($file['folder'] === $folder) {
                $this->files[$index]['entity_type_id'] = $typeId;
            }
        }
    }

    public function submit()
    {
        $mappings = [];

        foreach ($this->files as $index => $file) {
            $typeId = $file['entity_type_id'] ?? '';
            if ($typeId === '' || $typeId === 0 || $typeId === '0') {
                continue;
            }

            $typeId = (int) $typeId;
            if (! array_key_exists($typeId, $this->entityTypes)) {
                $this->addError("files.{$index}.entity_type_id", __('campaigns/import.markdown.invalid_category'));

                return null;
            }

            $name = trim((string) ($file['name'] ?? ''));
            if ($name === '') {
                $this->addError("files.{$index}.name", __('validation.required', ['attribute' => __('crud.fields.name')]));

                return null;
            }

            $mappings[] = [
                'path' => $file['path'],
                'name' => $name,
                'entity_type_id' => $typeId,
            ];
        }

        if (empty($mappings)) {
            $this->addError('files', __('campaigns/import.markdown.at_least_one'));

            return null;
        }

        $tagIds = [];
        foreach ($this->tags as $tag) {
            if (isset($tag['id'])) {
                $tagIds[] = (int) $tag['id'];
            }
        }

        $logs = $this->import->logs ?? [];
        $logs[] = 'Markdown mapping form submitted';

        $this->import->update([
            'status_id' => CampaignImportStatus::PROCESSING,
            'logs' => $logs,
        ]);

        ImportMarkdown::dispatch(
            $this->import,
            auth()->id(),
            $mappings,
            $tagIds,
            $this->isPrivate,
        )->onQueue('heavy');

        return $this->redirectRoute(
            'campaign.import',
            ['campaign' => $this->campaign]
        );
    }

    public function render()
    {
        $mappedCount = collect($this->files)
            ->filter(fn (array $file): bool => ! empty($file['entity_type_id']))
            ->count();

        return view('livewire.campaigns.markdown-import', [
            'mappedCount' => $mappedCount,
        ]);
    }
}
