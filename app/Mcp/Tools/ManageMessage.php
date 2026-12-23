<?php

namespace App\Mcp\Tools;

use App\Mcp\Journal;
use App\Models\Message;
use App\Support\Snapshot;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Range un message de contact : mark_read, mark_unread, archive, unarchive ou delete (annulable). Ne répond jamais au visiteur : aucun e-mail n\'est envoyé.')]
class ManageMessage extends PortfolioTool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'id' => ['required', 'integer', 'exists:messages,id'],
            'action' => ['required', 'in:mark_read,mark_unread,archive,unarchive,delete'],
        ]);

        $message = Message::query()->findOrFail($data['id']);
        $before = Snapshot::take($message);
        $label = "message n° {$message->id} de {$message->name}";

        if ($data['action'] === 'delete') {
            $message->delete();
            $activity = Journal::recordModel($request, $this->name(), "Suppression du {$label}", $message, $before, deleted: true, label: $label);

            return Response::text("Message supprimé. Annulable avec undo-activity id={$activity->id}.");
        }

        match ($data['action']) {
            'mark_read' => $message->read_at ??= now(),
            'mark_unread' => $message->read_at = null,
            'archive' => $message->archived_at ??= now(),
            'unarchive' => $message->archived_at = null,
        };

        $message->save();
        Journal::recordModel($request, $this->name(), "{$data['action']} : {$label}", $message, $before, label: $label);

        return Response::text('Fait.');
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->required(),
            'action' => $schema->string()->enum(['mark_read', 'mark_unread', 'archive', 'unarchive', 'delete'])->required(),
        ];
    }
}
