<?php

namespace App\Services;

use App\Models\Work;
use App\Models\WorkImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\Laravel\Facades\Image;

/**
 * Portfolio and project photos: a large WebP (max 1600px) for the lightbox
 * and a square 600px thumbnail for the grids. Metadata (GPS etc.) is stripped.
 */
class WorkMedia
{
    public static function add(Work $work, UploadedFile|string $file): WorkImage
    {
        $source = $file instanceof UploadedFile ? $file->getRealPath() : $file;
        $base = 'works/'.$work->profile->uuid.'/'.$work->uuid.'-'.Str::lower(Str::random(8));

        $large = Image::decodePath($source)->scaleDown(1600, 1600);
        Storage::disk('public')->put($base.'.webp', (string) $large->encode(new WebpEncoder(quality: 82, strip: true)));

        $thumb = Image::decodePath($source)->cover(600, 600);
        Storage::disk('public')->put($base.'-thumb.webp', (string) $thumb->encode(new WebpEncoder(quality: 78, strip: true)));

        return $work->images()->create([
            'path' => $base.'.webp',
            'thumb_path' => $base.'-thumb.webp',
            'width' => $large->width(),
            'height' => $large->height(),
            'sort_order' => (int) $work->images()->max('sort_order') + 1,
        ]);
    }
}
