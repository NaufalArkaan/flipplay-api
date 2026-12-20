<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class MediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'type' => $this->type,
            'genre' => $this->genre,
            'status' => $this->status,
            'episodes' => $this->episodes,
            'score' => (float) $this->score,
            'thumbnail_path' => $this->thumbnail_path,
            'thumbnail_url' => $this->resolveThumbnailUrl(),
            // Relasi ditampilkan secara dinamis jika di-load menggunakan eager loading
            'collected_by_users' => UserResource::collection($this->whenLoaded('users')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    private function resolveThumbnailUrl(): ?string
    {
        if (!$this->thumbnail_path) {
            return null;
        }

        $disk = (string) config('filesystems.media_disk', 'public');

        if ($disk === 'public') {
            return asset('storage/' . $this->thumbnail_path);
        }

        if ($disk === 's3') {
            if (config('filesystems.s3_public_read')) {
                return Storage::disk('s3')->url($this->thumbnail_path);
            }

            return Storage::disk('s3')->temporaryUrl(
                $this->thumbnail_path,
                now()->addHours(24)
            );
        }

        return Storage::disk($disk)->url($this->thumbnail_path);
    }
}