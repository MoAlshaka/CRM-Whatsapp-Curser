<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Orders\CancelOrderAction;
use App\Actions\Orders\ChangeOrderStatusAction;
use App\Actions\Orders\CreateOrderAction;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Order::class);

        $query = Order::query()->with(['contact', 'assignee', 'items']);

        if ($search = $request->string('search')->toString()) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('number', 'like', "%{$search}%")
                    ->orWhereHas('contact', fn ($q) => $q->where('name', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        if ($contactId = $request->integer('contact_id')) {
            $query->where('contact_id', $contactId);
        }

        return OrderResource::collection(
            $query->latest('created_at')->paginate($request->integer('per_page', 15))
        );
    }

    public function store(StoreOrderRequest $request, CreateOrderAction $action): JsonResponse
    {
        $order = $action->execute($request->validated(), $request->user());

        return (new OrderResource($order))->response()->setStatusCode(201);
    }

    public function show(Order $order): OrderResource
    {
        $this->authorize('view', $order);

        return new OrderResource($order->load(['contact', 'items', 'assignee', 'creator']));
    }

    public function update(Request $request, Order $order): OrderResource
    {
        $this->authorize('update', $order);

        $validated = $request->validate([
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')->where('tenant_id', tenant_id())],
            'notes' => ['nullable', 'string'],
        ]);

        $order->fill($validated)->save();

        return new OrderResource($order->fresh(['contact', 'items', 'assignee', 'creator']));
    }

    public function changeStatus(Request $request, Order $order, ChangeOrderStatusAction $action): OrderResource
    {
        $this->authorize('update', $order);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $order = $action->execute(
            $order,
            OrderStatus::from($validated['status']),
            $request->user(),
            $validated['reason'] ?? null,
        );

        return new OrderResource($order);
    }

    public function cancel(Order $order, Request $request, CancelOrderAction $action): OrderResource
    {
        $this->authorize('cancel', $order);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $order = $action->execute($order, $request->user(), $validated['reason'] ?? null);

        return new OrderResource($order);
    }
}
