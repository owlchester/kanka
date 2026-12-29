<?php

namespace App\Http\Controllers\Entity;

use App\Enums\ConversationStyle;
use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Conversation;
use App\Models\Entity;
use App\Models\Event;
use App\Services\Conversation\TranscriptService;
use App\Services\Entity\ExportService;
use App\Services\Entity\MarkdownExportService;
use App\Traits\CampaignAware;
use App\Traits\GuestAuthTrait;
use Illuminate\Support\Str;
use League\HTMLToMarkdown\Converter\TableConverter;
use League\HTMLToMarkdown\HtmlConverter;

/**
 * Class ExportController
 */
class ExportController extends Controller
{
    use CampaignAware;
    use GuestAuthTrait;

    protected ExportService $service;

    protected MarkdownExportService $markdownExportService;

    public function __construct(ExportService $service, MarkdownExportService $markdownExportService)
    {
        $this->service = $service;
        $this->markdownExportService = $markdownExportService;
    }

    public function json(Campaign $campaign, Entity $entity)
    {
        $this->campaign($campaign)->authEntityView($entity);

        return $this->service->entity($entity)->json();
    }

    public function markdown(Campaign $campaign, Entity $entity)
    {
        $this->campaign($campaign)->authEntityView($entity);

        $converter = new HtmlConverter;
        $converter->getConfig()->setOption('strip_tags', true);
        $converter->getEnvironment()->addConverter(new TableConverter);

        if (auth()->check()) {
            $this->markdownExportService->user(auth()->user());
        }
        $entityData = $this->markdownExportService
            ->campaign($campaign)
            ->entity($entity)
            ->single(true)
            ->entityData();

        return response()->view('entities.markdown.base', ['entity' => $entity, 'entityData' => $entityData, 'converter' => $converter, 'campaign' => $campaign])
            ->header('Content-Type', 'application/md')
            ->header('Content-disposition', 'attachment; filename="' . Str::slug($entity->name) . '.md"');
    }

    public function html(Campaign $campaign, Entity $entity, TranscriptService $transcript)
    {
        abort_unless($entity->campaign_id === $campaign->id, 404);
        $this->campaign($campaign)->authEntityView($entity);

        if ($entity->isConversation() && $entity->child instanceof Conversation) {
            return response()->view('conversations.transcript', [
                'campaign' => $campaign,
                'entity' => $entity,
                'style' => request()->enum('style', ConversationStyle::class) ?? $entity->child->style(),
                'messages' => $transcript->campaign($campaign)->messages($entity->child, auth()->user()),
            ])->header('Cache-Control', 'private, no-store');
        }

        if ($entity->hasChild() && $entity->child instanceof Event) {
            $entity->child->loadVisibleParticipants();
        }

        return view('entities.pages.print.print')
            ->with('campaign', $campaign)
            ->with('entity', $entity)
            ->with('model', $entity->entityType->isStandard() ? $entity->child : null)
            ->with('name', $entity->entityType->pluralCode())
            ->with('printing', true);
    }
}
