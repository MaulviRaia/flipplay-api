<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class MediaController extends Controller
{
    public function index(Request $request) #daftar media
    {
        $query = Media::with('users'); #eager loading

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        return MediaResource::collection($query->paginate(10));
    }

    public function show(Media $media) #detail media
    {
        $media->load('users'); #eager loading

        return new MediaResource($media);
    }

    public function store(StoreMediaRequest $request) #tambah media
    {
        $validated = $request->validated();
        $image = $request->file('image');
        unset($validated['image']);

        if ($image instanceof UploadedFile) {
            $validated['image_path'] = $this->storeImage($image);
        }

        $media = Media::create($validated);

        return (new MediaResource($media))
            ->response()
            ->setStatusCode(201);
    }

    public function update(StoreMediaRequest $request, Media $media) #ubah media
    {
        $validated = $request->validated();
        $image = $request->file('image');
        unset($validated['image']);

        if ($image instanceof UploadedFile) {
            $oldImagePath = $media->image_path;
            $validated['image_path'] = $this->storeImage($image);
            $media->update($validated);

            $this->deleteImage($oldImagePath);
        } else {
            $media->update($validated);
        }

        return new MediaResource($media);
    }

    public function destroy(Media $media) #hapus media
    {
        $imagePath = $media->image_path;
        $media->delete();

        $this->deleteImage($imagePath);

        return response()->json([
            'message' => 'Media berhasil dihapus',
        ], 200);
    }

    private function storeImage(UploadedFile $image): string
    {
        // File upload: simpan thumbnail pada disk public.
        $path = $image->store('media', 'public');

        if (! is_string($path)) {
            throw new RuntimeException('Gagal menyimpan thumbnail media.');
        }

        return $path;
    }

    private function deleteImage(?string $path): void
    {
        $disk = Storage::disk('public');

        if ($path && $disk->exists($path) && ! $disk->delete($path)) {
            throw new RuntimeException('Gagal menghapus thumbnail media.');
        }
    }
}