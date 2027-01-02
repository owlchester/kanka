<?php

namespace App\Http\Controllers\Api\v1;

use App\Enums\ConversationStyle;
use App\Models\Campaign;
use App\Models\Conversation;
use App\Models\Entity;
use App\Models\Event;
use App\Services\Conversation\TranscriptService;
use App\Services\Entity\ExportService;
use App\Services\Entity\MarkdownExportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use League\HTMLToMarkdown\Converter\TableConverter;
use League\HTMLToMarkdown\HtmlConverter;

class EntityExportApiController extends ApiController
{
    public function __construct(
        protected ExportService $exportService,
        protected MarkdownExportService $markdownExportService,
        protected TranscriptService $transcriptService,
    ) {}

    public function json(Campaign $campaign, Entity $entity)
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->authorize('view', $entity);

        return $this->exportService->entity($entity)->json();
    }

    public function markdown(Request $request, Campaign $campaign, Entity $entity): Response
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->authorize('view', $entity);

        $converter = new HtmlConverter;
        $converter->getConfig()->setOption('strip_tags', true);
        $converter->getEnvironment()->addConverter(new TableConverter);

        $entityData = $this->markdownExportService
            ->user($request->user())
            ->campaign($campaign)
            ->entity($entity)
            ->single(true)
            ->entityData();

        return response()->view('entities.markdown.base', [
            'entity' => $entity,
            'entityData' => $entityData,
            'converter' => $converter,
            'campaign' => $campaign,
        ])
            ->header('Content-Type', 'text/markdown; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="' . Str::slug($entity->name) . '.md"');
    }

    public function html(Request $request, Campaign $campaign, Entity $entity): Response
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->authorize('view', $entity);

        if ($entity->isConversation() && $entity->child instanceof Conversation) {
            return response()->view('conversations.transcript', [
                'campaign' => $campaign,
                'entity' => $entity,
                'style' => $request->enum('style', ConversationStyle::class) ?? $entity->child->style(),
                'messages' => $this->transcriptService->campaign($campaign)->messages($entity->child, $request->user()),
            ])->header('Content-Type', 'text/html; charset=UTF-8');
        }

        if ($entity->hasChild() && $entity->child instanceof Event) {
            $entity->child->loadVisibleParticipants();
        }

        return response()->view('entities.pages.print.print', [
            'campaign' => $campaign,
            'entity' => $entity,
            'model' => $entity->entityType->isStandard() ? $entity->child : null,
            'name' => $entity->entityType->pluralCode(),
            'printing' => true,
        ])->header('Content-Type', 'text/html; charset=UTF-8');
    }
}
