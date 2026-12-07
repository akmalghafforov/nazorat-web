<?php

namespace App\Services;

use App\Models\Institution;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Stores copies of prescriptions on the private disk. Photos are re-encoded, which drops
 * metadata such as the GPS position of the phone that took them and anything appended to the file.
 */
class PrescriptionStorage
{
    /** Larger photos are refused: decoding them could exhaust memory. */
    private const MAX_PIXELS = 40_000_000;

    /** @return array{path: string, name: string} */
    public function store(UploadedFile $file, Institution $institution): array
    {
        $directory = 'prescriptions/'.$institution->id;
        $name = mb_substr($file->getClientOriginalName(), 0, 255);
        $mime = $file->getMimeType();

        if (in_array($mime, ['image/jpeg', 'image/png'], true)) {
            $path = $directory.'/'.Str::random(40).($mime === 'image/png' ? '.png' : '.jpg');
            Storage::disk('local')->put($path, $this->reencode($file, $mime));

            return ['path' => $path, 'name' => $name];
        }

        return ['path' => $file->store($directory, 'local'), 'name' => $name];
    }

    private function reencode(UploadedFile $file, string $mime): string
    {
        $size = @getimagesize($file->getRealPath());
        if (! $size || $size[0] * $size[1] > self::MAX_PIXELS) {
            throw ValidationException::withMessages(['attachment' => __('The image could not be read or is too large.')]);
        }

        $image = $mime === 'image/png' ? @imagecreatefrompng($file->getRealPath()) : @imagecreatefromjpeg($file->getRealPath());
        if (! $image) {
            throw ValidationException::withMessages(['attachment' => __('The image could not be read or is too large.')]);
        }

        ob_start();
        $mime === 'image/png' ? imagepng($image, null, 6) : imagejpeg($image, null, 85);
        imagedestroy($image);

        return (string) ob_get_clean();
    }
}
