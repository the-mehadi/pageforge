<?php

namespace Pageforge\PageBuilder\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Pageforge\PageBuilder\Http\Resources\MediaResource;
use Pageforge\PageBuilder\Models\Media;

class MediaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $search = trim((string) $request->query('q', ''));

        $media = Media::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('filename', 'like', '%'.$search.'%')
                        ->orWhere('alt', 'like', '%'.$search.'%');
                });
            })
            ->latest('id')
            ->paginate(24);

        return MediaResource::collection($media);
    }

    public function store(Request $request): MediaResource
    {
        $allowed = (array) config('pagebuilder.media.allowed_types', []);
        $maxSize = (int) config('pagebuilder.media.max_size', 5120);

        $rules = ['required', 'file', 'max:'.$maxSize];

        if ($allowed !== []) {
            $rules[] = 'mimetypes:'.implode(',', $allowed);
        }

        $validated = $request->validate([
            'file' => $rules,
            'alt' => ['nullable', 'string', 'max:255'],
        ]);

        $file = $request->file('file');
        $mime = (string) ($file->getMimeType() ?: 'application/octet-stream');

        if ($mime === 'image/svg+xml' && ! (bool) config('pagebuilder.media.allow_svg', false)) {
            throw ValidationException::withMessages([
                'file' => 'SVG uploads are not allowed.',
            ]);
        }

        $disk = (string) config('pagebuilder.media.disk', 'public');
        $directory = (string) config('pagebuilder.media.directory', 'pagebuilder');
        $path = $file->store($directory, $disk);

        $width = null;
        $height = null;

        if (str_starts_with($mime, 'image/')) {
            $size = @getimagesize($file->getRealPath());

            if (is_array($size)) {
                $width = (int) $size[0];
                $height = (int) $size[1];
            }
        }

        $media = Media::create([
            'disk' => $disk,
            'path' => $path,
            'filename' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime_type' => $mime,
            'size' => (int) $file->getSize(),
            'width' => $width,
            'height' => $height,
            'alt' => $validated['alt'] ?? null,
            'uploaded_by' => $request->user()?->id,
        ]);

        return new MediaResource($media);
    }

    public function update(Request $request, Media $media): MediaResource
    {
        $validated = $request->validate([
            'alt' => ['nullable', 'string', 'max:255'],
        ]);

        $media->update($validated);

        return new MediaResource($media->refresh());
    }

    public function destroy(Media $media): Response
    {
        Storage::disk($media->disk)->delete($media->path);
        $media->delete();

        return response()->noContent();
    }
}
