<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UpdateMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    private function mediaDisk(): string
    {
        return (string) config('filesystems.media_disk', 'public');
    }

    /**
     * GET /api/media (Public) & GET /api/creator/media (Creator Studio)
     * Menampilkan daftar seluruh media (mendukung filter pencarian ?title=...)
     */
    public function index(Request $request): JsonResponse
    {
        $query = Media::query();

        if ($request->has('title') && !empty($request->query('title'))) {
            $keyword = strtolower($request->query('title'));
            $query->whereRaw('LOWER(title) LIKE ?', ['%' . $keyword . '%']);
        }

        if ($request->boolean('include_users')) {
            $query->with('users');
        }

        $mediaList = $query->orderBy('id', 'desc')->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar media berhasil diambil.',
            'data' => MediaResource::collection($mediaList),
        ], 200);
    }

    /**
     * POST /api/creator/media
     * Menambahkan konten media baru beserta upload thumbnail (opsional)
     */
    public function store(StoreMediaRequest $request): JsonResponse
    {
        $data = $request->validated();
        unset($data['thumbnail']);

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail_path'] = $request->file('thumbnail')->store('thumbnails', $this->mediaDisk());
        }

        $media = Media::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Media berhasil ditambahkan ke library.',
            'data' => new MediaResource($media),
        ], 201);
    }

    /**
     * GET /api/media/{id} (Public) & GET /api/creator/media/{id} (Creator Studio)
     * Menampilkan detail media beserta user yang mengoleksinya (Eager Loading)
     */
    public function show(int $id): JsonResponse
    {
        $media = Media::with('users')->find($id);

        if (!$media) {
            return response()->json([
                'success' => false,
                'message' => "Media dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail media berhasil ditemukan.',
            'data' => new MediaResource($media),
        ], 200);
    }

    /**
     * PUT/PATCH /api/creator/media/{id}
     * (Atau POST dengan _method=PATCH untuk upload file via multipart/form-data)
     */
    public function update(UpdateMediaRequest $request, int $id): JsonResponse
    {
        $media = Media::find($id);

        if (!$media) {
            return response()->json([
                'success' => false,
                'message' => "Media dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $data = $request->validated();
        unset($data['thumbnail']);

        if ($request->hasFile('thumbnail')) {
            $disk = $this->mediaDisk();
            // Hapus file thumbnail lama jika ada agar storage tidak menumpuk
            if ($media->thumbnail_path && Storage::disk($disk)->exists($media->thumbnail_path)) {
                Storage::disk($disk)->delete($media->thumbnail_path);
            }

            $data['thumbnail_path'] = $request->file('thumbnail')->store('thumbnails', $disk);
        }

        $media->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Data media berhasil diperbarui.',
            'data' => new MediaResource($media),
        ], 200);
    }

    /**
     * DELETE /api/creator/media/{id}
     * Menghapus media dari katalog beserta file thumbnail-nya di storage
     */
    public function destroy(int $id): JsonResponse
    {
        $media = Media::find($id);

        if (!$media) {
            return response()->json([
                'success' => false,
                'message' => "Media dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $disk = $this->mediaDisk();
        if ($media->thumbnail_path && Storage::disk($disk)->exists($media->thumbnail_path)) {
            Storage::disk($disk)->delete($media->thumbnail_path);
        }

        $media->delete();

        return response()->json([
            'success' => true,
            'message' => "Media '{$media->title}' berhasil dihapus dari library.",
        ], 200);
    }
}