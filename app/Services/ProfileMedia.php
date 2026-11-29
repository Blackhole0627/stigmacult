<?php

namespace App\Services;

use App\Models\Profile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\Laravel\Facades\Image;

/**
 * Resizes uploads to light WebP files (fast on mobile) and strips metadata (GPS etc.).
 */
class ProfileMedia
{
    public static function storeAvatar(Profile $profile, UploadedFile $file): string
    {
        return self::store($profile, $file, 'avatars', fn ($img) => $img->cover(800, 800), 'avatar_path');
    }

    public static function storeCover(Profile $profile, UploadedFile $file): string
    {
        return self::store($profile, $file, 'covers', fn ($img) => $img->cover(1600, 600), 'cover_path');
    }

    private static function store(Profile $profile, UploadedFile $file, string $dir, callable $transform, string $column): string
    {
        $image = $transform(Image::decodePath($file->getRealPath()));
        $path = $dir.'/'.$profile->uuid.'-'.Str::lower(Str::random(8)).'.webp';
        Storage::disk('public')->put($path, (string) $image->encode(new WebpEncoder(quality: 82, strip: true)));

        if ($profile->{$column}) {
            Storage::disk('public')->delete($profile->{$column});
        }
        $profile->forceFill([$column => $path])->save();

        return $path;
    }
}
