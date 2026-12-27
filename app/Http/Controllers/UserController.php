<?php

namespace App\Http\Controllers;

use App\Http\Resources\MediaResource;
use App\Http\Resources\UserResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with('media')->paginate(10); #eager loading

        return UserResource::collection($users);
    }

    public function show(User $user)
    {
        $user->load('media'); #eager loading

        return new UserResource($user);
    }

    public function collection(Request $request, User $user)
    {
        $this->authorizeCollectionOwner($request, $user);

        return MediaResource::collection($user->media()->paginate(10));
    }

    public function addToCollection(Request $request, User $user)
    {
        $this->authorizeCollectionOwner($request, $user);

        $validated = $request->validate([
            'media_id' => ['required', 'integer', 'exists:media,id'],
        ], [
            'media_id.required' => 'media_id wajib diisi.',
            'media_id.exists' => 'Media tidak ditemukan.',
        ]);

        if ($user->media()->where('media_id', $validated['media_id'])->exists()) {
            return response()->json([
                'message' => 'Media sudah ada di koleksi pengguna',
            ], 409);
        }
        #Custom action
        $user->media()->attach($validated['media_id']);
        $user->load('media'); 

        return response()->json([
            'message' => 'Media berhasil ditambahkan ke koleksi',
            'data' => new UserResource($user),
        ], 201);
    }

    public function removeFromCollection(Request $request, User $user, Media $media)
    {
        $this->authorizeCollectionOwner($request, $user);

        if (!$user->media()->where('media_id', $media->id)->exists()) {
            return response()->json([
                'message' => 'Media tidak ditemukan di koleksi pengguna',
            ], 404);
        }
        #Custom action
        $user->media()->detach($media->id);

        return response()->json([
            'message' => 'Media berhasil dihapus dari koleksi',
        ], 200);
    }

    private function authorizeCollectionOwner(Request $request, User $user): void
    {
        abort_unless($request->user()->is($user), 403);
    }
}