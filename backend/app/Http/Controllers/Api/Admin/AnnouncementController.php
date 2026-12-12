<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Requests\Api\Admin\StoreAnnouncementRequest;
use App\Http\Requests\Api\Admin\UpdateAnnouncementRequest;
use App\Http\Resources\AnnouncementResource;
use App\Models\Announcement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Tablica ogłoszeń OSP — odczyt dostępny dla każdego zalogowanego strażaka (od najnowszego),
 * dodawanie/edycja/usuwanie wyłącznie dla zarządu.
 */
class AnnouncementController
{
    /**
     * Lista ogłoszeń w jednostce (przypięte na górze, następnie od najnowszego po najstarsze).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $actor = $request->user()->user;
        $perPage = min(max($request->integer('per_page', 20), 1), 100);

        $query = Announcement::query()
            ->with(['author.roles'])
            ->where('firehouse_id', $actor->firehouse_id);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%");
            });
        }

        return AnnouncementResource::collection($query->orderedForBoard()->paginate($perPage));
    }

    /**
     * Podgląd pojedynczego ogłoszenia.
     */
    public function show(Request $request, Announcement $announcement): AnnouncementResource|JsonResponse
    {
        if ($announcement->firehouse_id !== $request->user()->user->firehouse_id) {
            return response()->json(['message' => __('auth.permission')], 403);
        }

        return new AnnouncementResource($announcement->load('author.roles'));
    }

    /**
     * Dodanie nowego ogłoszenia przez zarząd.
     */
    public function store(StoreAnnouncementRequest $request): JsonResponse
    {
        $author = $request->user()->user;
        $data = $request->validated();

        $announcement = Announcement::create([
            'firehouse_id' => $author->firehouse_id,
            'author_user_id' => $author->id,
            'title' => $data['title'],
            'content' => $data['content'],
            'is_pinned' => (bool) ($data['is_pinned'] ?? false),
        ]);

        return response()->json([
            'message' => __('admin.announcement_created'),
            'data' => new AnnouncementResource($announcement->load('author.roles')),
        ], 201);
    }

    /**
     * Edycja ogłoszenia (treść, tytuł, przypięcie).
     */
    public function update(UpdateAnnouncementRequest $request, Announcement $announcement): JsonResponse
    {
        if ($announcement->firehouse_id !== $request->user()->user->firehouse_id) {
            return response()->json(['message' => __('auth.permission')], 403);
        }

        $announcement->update($request->validated());

        return response()->json([
            'message' => __('admin.announcement_updated'),
            'data' => new AnnouncementResource($announcement->refresh()->load('author.roles')),
        ], 200);
    }

    /**
     * Usunięcie ogłoszenia z tablicy.
     */
    public function destroy(Request $request, Announcement $announcement): JsonResponse
    {
        if ($announcement->firehouse_id !== $request->user()->user->firehouse_id) {
            return response()->json(['message' => __('auth.permission')], 403);
        }

        $announcement->delete();

        return response()->json([
            'message' => __('admin.announcement_deleted'),
        ], 200);
    }
}
