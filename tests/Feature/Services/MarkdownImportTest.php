<?php

use App\Enums\CampaignImportStatus;
use App\Enums\EntityTypeCode;
use App\Jobs\Campaigns\ImportMarkdown;
use App\Jobs\EntityMappingJob;
use App\Livewire\Campaigns\MarkdownImport;
use App\Models\Campaign;
use App\Models\CampaignImport;
use App\Models\Entity;
use App\Models\EntityType;
use App\Models\Location;
use App\Models\Tag;
use App\Models\User;
use App\Services\MarkdownImportService;
use App\Services\MarkdownValidatorService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function createTestZip(array $entries): string
{
    $tempPath = tempnam(sys_get_temp_dir(), 'md_test_') . '.zip';
    $zip = new ZipArchive;
    $zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

    foreach ($entries as $path => $content) {
        $zip->addFromString($path, $content);
    }

    $zip->close();

    return $tempPath;
}

it('validates a markdown zip, ignores dotfiles/macos files, strips notion uuids, and suggests categories', function () {
    Storage::fake('export');
    Storage::fake('local');

    $user = User::factory()->create();
    Auth::login($user);
    $this->withCampaign();
    $campaign = Campaign::first();

    $customType = EntityType::forceCreate([
        'campaign_id' => $campaign->id,
        'code' => 'pantheon',
        'singular' => 'Deity',
        'plural' => 'Deities',
        'icon' => 'fa-sun',
        'is_special' => true,
        'is_enabled' => true,
    ]);

    $zipPath = createTestZip([
        'Characters/Arya Stark.md' => '# Arya',
        'Characters/North/Jon Snow.md' => '# Jon',
        'Deities/Pelor 1a2b3c4d5e6f7a8b9c0d1e2f3a4b5c6d.md' => '# Pelor',
        '__MACOSX/Characters/._Arya Stark.md' => 'junk',
        '.obsidian/workspace.json' => '{}',
        'README.txt' => 'ignore me',
    ]);

    $key = "campaigns/{$campaign->id}/imports/vault.zip";
    Storage::disk('export')->put($key, file_get_contents($zipPath));
    @unlink($zipPath);

    $import = new CampaignImport;
    $import->campaign_id = $campaign->id;
    $import->user_id = $user->id;
    $import->status_id = CampaignImportStatus::QUEUED;
    $import->config = ['type' => 'markdown', 'files' => [$key]];
    $import->save();

    // Simulate queue worker without an active HTTP campaign
    app()->forgetInstance('campaignlocalization');

    app(MarkdownValidatorService::class)->job($import)->run();

    $fresh = $import->fresh();
    expect($fresh->status_id)->toBe(CampaignImportStatus::READY);

    $files = $fresh->config['markdown_files'];
    expect($files)->toHaveCount(3);

    $byPath = collect($files)->keyBy('path');
    expect($byPath['Characters/Arya Stark.md']['name'])->toBe('Arya Stark')
        ->and($byPath['Characters/Arya Stark.md']['suggested_type_id'])->toBe(EntityTypeCode::Character->id())
        ->and($byPath['Characters/North/Jon Snow.md']['name'])->toBe('Jon Snow')
        ->and($byPath['Characters/North/Jon Snow.md']['suggested_type_id'])->toBe(EntityTypeCode::Character->id())
        ->and($byPath['Deities/Pelor 1a2b3c4d5e6f7a8b9c0d1e2f3a4b5c6d.md']['name'])->toBe('Pelor')
        ->and($byPath['Deities/Pelor 1a2b3c4d5e6f7a8b9c0d1e2f3a4b5c6d.md']['suggested_type_id'])->toBe($customType->id);
});

it('fails validation when a zip has more than 500 markdown files', function () {
    Storage::fake('export');
    Storage::fake('local');

    $user = User::factory()->create();
    Auth::login($user);
    $this->withCampaign();
    $campaign = Campaign::first();

    $entries = [];
    for ($i = 1; $i <= 501; $i++) {
        $entries["Note {$i}.md"] = "Content {$i}";
    }

    $zipPath = createTestZip($entries);
    $key = "campaigns/{$campaign->id}/imports/too-many.zip";
    Storage::disk('export')->put($key, file_get_contents($zipPath));
    @unlink($zipPath);

    $import = new CampaignImport;
    $import->campaign_id = $campaign->id;
    $import->user_id = $user->id;
    $import->status_id = CampaignImportStatus::QUEUED;
    $import->config = ['type' => 'markdown', 'files' => [$key]];
    $import->save();

    app(MarkdownValidatorService::class)->job($import)->run();

    $fresh = $import->fresh();
    expect($fresh->status_id)->toBe(CampaignImportStatus::FAILED)
        ->and($fresh->errors)->not->toBeEmpty();
});

it('imports markdown files into standard and custom categories and resolves wikilinks', function () {
    Storage::fake('export');
    Storage::fake('local');
    Notification::fake();
    Bus::fake([EntityMappingJob::class]);
    DB::purge('logs');
    config(['database.connections.logs' => [
        'driver' => 'sqlite',
        'database' => ':memory:',
        'prefix' => '',
        'foreign_key_constraints' => false,
    ]]);
    Schema::connection('logs')->create('user_logs', function ($table): void {
        $table->id();
        $table->integer('user_id')->unsigned();
        $table->unsignedTinyInteger('type_id')->default(1);
        $table->unsignedBigInteger('campaign_id')->nullable();
        $table->json('data')->nullable();
        $table->unsignedInteger('impersonated_by')->nullable();
        $table->string('ip', 255)->nullable();
        $table->char('country', 6)->nullable();
        $table->timestamps();
    });

    $user = User::factory()->create();
    Auth::login($user);
    $this->withCampaign();
    $campaign = Campaign::first();

    $existingLocation = Location::factory()->create([
        'campaign_id' => $campaign->id,
        'name' => 'Winterfell',
    ])->entity;

    $customType = EntityType::forceCreate([
        'campaign_id' => $campaign->id,
        'code' => 'pantheon',
        'singular' => 'Deity',
        'plural' => 'Deities',
        'icon' => 'fa-sun',
        'is_special' => true,
        'is_enabled' => true,
    ]);

    $tag = Tag::factory()->create([
        'campaign_id' => $campaign->id,
        'name' => 'Imported',
    ]);

    $zipPath = createTestZip([
        'Characters/Arya Stark.md' => "---\ntags: [stark]\n---\n# Arya\n\nLives at [[Winterfell]], worships [[Deities/Pelor|The Sun God]], knows [[Jon Snow#History]], and seeks [[Missing Relic]].\n\n![[portrait.png]]",
        'Characters/Jon Snow.md' => 'Brother to [[Arya Stark]].',
        'Deities/Pelor 1a2b3c4d5e6f7a8b9c0d1e2f3a4b5c6d.md' => '**Sun** deity.',
    ]);

    $key = "campaigns/{$campaign->id}/imports/import.zip";
    Storage::disk('export')->put($key, file_get_contents($zipPath));
    @unlink($zipPath);

    $import = new CampaignImport;
    $import->campaign_id = $campaign->id;
    $import->user_id = $user->id;
    $import->status_id = CampaignImportStatus::PROCESSING;
    $import->config = ['type' => 'markdown', 'files' => [$key]];
    $import->save();

    $mappings = [
        [
            'path' => 'Characters/Arya Stark.md',
            'name' => 'Arya Stark',
            'entity_type_id' => EntityTypeCode::Character->id(),
        ],
        [
            'path' => 'Characters/Jon Snow.md',
            'name' => 'Jon Snow',
            'entity_type_id' => EntityTypeCode::Character->id(),
        ],
        [
            'path' => 'Deities/Pelor 1a2b3c4d5e6f7a8b9c0d1e2f3a4b5c6d.md',
            'name' => 'Pelor',
            'entity_type_id' => $customType->id,
        ],
    ];

    app(MarkdownImportService::class)
        ->job($import)
        ->campaign($campaign)
        ->user($user)
        ->mappings($mappings)
        ->tags([$tag->id])
        ->isPrivate(true)
        ->run();

    expect($import->fresh()->status_id)->toBe(CampaignImportStatus::FINISHED);

    $arya = Entity::where('campaign_id', $campaign->id)->where('name', 'Arya Stark')->first();
    $jon = Entity::where('campaign_id', $campaign->id)->where('name', 'Jon Snow')->first();
    $pelor = Entity::where('campaign_id', $campaign->id)->where('name', 'Pelor')->first();

    expect($arya)->not->toBeNull()
        ->and($jon)->not->toBeNull()
        ->and($pelor)->not->toBeNull()
        ->and($pelor->type_id)->toBe($customType->id)
        ->and($arya->is_private)->toBeTrue()
        ->and($pelor->is_private)->toBeTrue();

    expect($arya->entry)
        ->not->toContain('tags: [stark]')
        ->not->toContain('portrait.png')
        ->toContain("[entity:{$existingLocation->id}]")
        ->toContain("[entity:{$pelor->id}|The Sun God]")
        ->toContain("[entity:{$jon->id}]")
        ->toContain('[[Missing Relic]]');

    expect($jon->entry)->toContain("[entity:{$arya->id}]");
    expect($pelor->entry)->toContain('<strong>Sun</strong>');
    expect($arya->tags->pluck('id'))->toContain($tag->id);
    expect($pelor->tags->pluck('id'))->toContain($tag->id);

    Bus::assertDispatched(EntityMappingJob::class);
});

it('livewire markdown import component supports folder bulk assign, skip, and dispatches job', function () {
    Bus::fake([ImportMarkdown::class]);

    $user = User::factory()->create();
    Auth::login($user);
    $this->withCampaign();
    $campaign = Campaign::first();

    $import = new CampaignImport;
    $import->campaign_id = $campaign->id;
    $import->user_id = $user->id;
    $import->status_id = CampaignImportStatus::READY;
    $import->config = [
        'type' => 'markdown',
        'files' => ['campaigns/1/imports/test.zip'],
        'markdown_files' => [
            [
                'path' => 'Places/Waterdeep.md',
                'folder' => 'Places',
                'name' => 'Waterdeep',
                'suggested_type_id' => null,
            ],
            [
                'path' => 'Scratch/Temp.md',
                'folder' => 'Scratch',
                'name' => 'Temp',
                'suggested_type_id' => null,
            ],
        ],
    ];
    $import->save();

    Livewire::actingAs($user)
        ->test(MarkdownImport::class, ['campaign' => $campaign, 'campaignImport' => $import])
        ->set('folderDefaults.Places', EntityTypeCode::Location->id())
        ->call('applyFolderCategory', 'Places')
        ->set('files.1.entity_type_id', '')
        ->call('submit')
        ->assertRedirect(route('campaign.import', ['campaign' => $campaign]));

    expect($import->fresh()->status_id)->toBe(CampaignImportStatus::PROCESSING);
    Bus::assertDispatched(ImportMarkdown::class);
});
