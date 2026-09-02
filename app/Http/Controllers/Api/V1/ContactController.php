<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Contacts\CreateContactAction;
use App\Actions\Contacts\DeleteContactAction;
use App\Actions\Contacts\UpdateContactAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreContactRequest;
use App\Http\Requests\Api\UpdateContactRequest;
use App\Http\Resources\ContactResource;
use App\Models\Contact;
use App\Services\PhoneNormalizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ContactController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Contact::class);

        $query = Contact::query()->with(['owner', 'tags']);

        if ($search = $request->string('search')->toString()) {
            $normalized = app(PhoneNormalizationService::class)->normalize($search);

            $query->where(function ($builder) use ($search, $normalized): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");

                if ($normalized !== '') {
                    $builder->orWhere('normalized_phone', 'like', "%{$normalized}%");
                }
            });
        }

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        if ($ownerId = $request->integer('owner_id')) {
            $query->where('owner_id', $ownerId);
        }

        if ($tagId = $request->integer('tag_id')) {
            $query->whereHas('tags', fn ($builder) => $builder->where('tags.id', $tagId));
        }

        $sortField = $request->string('sort', 'created_at')->toString();
        $sortDirection = $request->string('direction', 'desc')->toString();

        $query->orderBy($sortField, $sortDirection === 'asc' ? 'asc' : 'desc');

        return ContactResource::collection(
            $query->paginate($request->integer('per_page', 15))
        );
    }

    public function store(StoreContactRequest $request, CreateContactAction $action): JsonResponse
    {
        $contact = $action->execute($request->validated(), $request->user());

        return (new ContactResource($contact))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Contact $contact): ContactResource
    {
        $this->authorize('view', $contact);

        return new ContactResource($contact->load(['owner', 'tags']));
    }

    public function update(UpdateContactRequest $request, Contact $contact, UpdateContactAction $action): ContactResource
    {
        $this->authorize('update', $contact);

        $contact = $action->execute($contact, $request->validated(), $request->user());

        return new ContactResource($contact);
    }

    public function destroy(Contact $contact, DeleteContactAction $action): JsonResponse
    {
        $this->authorize('delete', $contact);

        $action->execute($contact);

        return response()->json(null, 204);
    }
}
