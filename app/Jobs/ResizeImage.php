<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Spatie\Image\Enums\CropPosition;
use Spatie\Image\Enums\Unit;
use Spatie\Image\Image;

class ResizeImage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private int $w;

    private int $h;

    private string $fileName;

    private string $path;

    public function __construct(string $filePath, int $w, int $h)
    {
        $this->path = dirname($filePath);
        $this->fileName = basename($filePath);
        $this->w = $w;
        $this->h = $h;
    }

    public function handle(): void
    {
        if (! extension_loaded('gd') && ! class_exists(\Imagick::class)) {
            Log::warning('ResizeImage skipped: neither GD nor Imagick PHP extension is loaded.');

            return;
        }

        $w = $this->w;
        $h = $this->h;
        $srcPath = storage_path('app/public/' . $this->path . '/' . $this->fileName);
        $destPath = storage_path('app/public/' . $this->path . "/crop_{$w}x{$h}_" . $this->fileName);

        if (! file_exists($srcPath)) {
            return;
        }

        $image = Image::load($srcPath)->crop($w, $h, CropPosition::Center);

        $watermarkPath = base_path('resources/img/watermark.png');
        if (file_exists($watermarkPath)) {
            $image->watermark(
                $watermarkPath,
                width: 50,
                height: 50,
                paddingX: 5,
                paddingY: 5,
                paddingUnit: Unit::Percent
            );
        }

        $image->save($destPath);
    }
}
