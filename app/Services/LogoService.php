<?php

namespace App\Services;

use App\Models\Company;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Stores logos on the private disk. The upload is re-encoded as PNG, which
 * discards the user's filename and anything hidden in the original file.
 */
class LogoService
{
    private const MAX_WIDTH = 600;

    private const MAX_HEIGHT = 300;

    public function store(Company $company, UploadedFile $file): string
    {
        $image = @imagecreatefromstring($file->getContent());
        if (! $image) {
            throw ValidationException::withMessages(['logo' => 'This image could not be read. Try saving it again as a PNG.']);
        }

        [$w, $h] = [imagesx($image), imagesy($image)];
        $ratio = min(1, self::MAX_WIDTH / $w, self::MAX_HEIGHT / $h);
        [$newW, $newH] = [max(1, (int) round($w * $ratio)), max(1, (int) round($h * $ratio))];

        $canvas = imagecreatetruecolor($newW, $newH);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $newW, $newH, $w, $h);

        ob_start();
        imagepng($canvas);
        $path = "logos/{$company->id}/".Str::random(40).'.png';
        Storage::disk('local')->put($path, ob_get_clean());

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('local')->delete($path);
        }
    }
}
