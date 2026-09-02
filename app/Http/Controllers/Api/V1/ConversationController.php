<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Conversations\AssignConversationAction;
use App\Actions\Conversations\CloseConversationAction;
use App\Actions\Conversations\MarkConversationReadAction;
use App\Actions\WhatsApp\SendWhatsAppMessageAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ConversationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Conversation::class);

        $query = Conversation::query()
            ->with(['contact', 'assignee', 'channel'])
            ->with(['latestMessage']);

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        if ($assignedTo = $request->integer('assigned_to')) {
            $query->where('assigned_to', $assignedTo);
        }

        if ($search = $request->string('search')->toString()) {
            $query->whereHas('contact', function ($builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $query->orderByDesc('last_message_at');

        return ConversationResource::collection(
            $query->paginate($request->integer('per_page', 20))
        );
    }

    public function show(Conversation $conversation): ConversationResource
    {
        $this->authorize('view', $conversation);

        return new ConversationResource(
            $conversation->load(['contact', 'assignee', 'channel', 'latestMessage'])
        );
    }

    public function messages(Request $request, Conversation $conversation): AnonymousResourceCollection
    {
        $this->authorize('view', $conversation);

        $messages = $conversation->messages()
            ->with('sender')
            ->orderBy('created_at')
            ->paginate($request->integer('per_page', 50));

        return MessageResource::collection($messages);
    }

    public function storeMessage(
        Request $request,
        Conversation $conversation,
        SendWhatsAppMessageAction $action,
    ): JsonResponse {
        $this->authorize('reply', $conversation);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:4096'],
        ]);

        try {
            $message = $action->execute($conversation, $request->user(), $validated['body']);
        } catch (ValidationException $exception) {
            throw $exception;
        }

        return (new MessageResource($message))
            ->response()
            ->setStatusCode(201);
    }

    public function assign(Request $request, Conversation $conversation, AssignConversationAction $action): ConversationResource
    {
        $this->authorize('assign', $conversation);

        $validated = $request->validate([
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')->where('tenant_id', tenant_id())],
        ]);

        $assignee = isset($validated['assigned_to'])
            ? User::query()->findOrFail($validated['assigned_to'])
            : null;

        $conversation = $action->execute($conversation, $assignee);

        return new ConversationResource($conversation);
    }

    public function close(Conversation $conversation, CloseConversationAction $action): ConversationResource
    {
        $this->authorize('close', $conversation);

        return new ConversationResource($action->execute($conversation));
    }

    public function markRead(Conversation $conversation, MarkConversationReadAction $action): ConversationResource
    {
        $this->authorize('view', $conversation);

        return new ConversationResource($action->execute($conversation));
    }
}
