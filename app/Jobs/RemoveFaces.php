<?php

namespace App\Jobs;

use App\Models\Image;
use Google\Cloud\Vision\V1\AnnotateImageRequest;
use Google\Cloud\Vision\V1\BatchAnnotateImagesRequest;
use Google\Cloud\Vision\V1\Client\ImageAnnotatorClient;
use Google\Cloud\Vision\V1\Feature;
use Google\Cloud\Vision\V1\Feature\Type;
use Google\Cloud\Vision\V1\Image as VisionImage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Spatie\Image\Enums\AlignPosition;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Image as SpatieImage;

class RemoveFaces implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private int $article_image_id;

    public function __construct(int $article_image_id)
    {
        $this->article_image_id = $article_image_id;
    }

    public function handle(): void
    {
        $i = Image::find($this->article_image_id);
        if (! $i) {
            return;
        }

        $credentialPath = base_path('google_credential.json');
        if (! file_exists($credentialPath)) {
            Log::info('RemoveFaces skipped: google_credential.json not found.');

            return;
        }

        if (! extension_loaded('gd') && ! class_exists(\Imagick::class)) {
            Log::warning('RemoveFaces skipped: neither GD nor Imagick PHP extension is loaded.');

            return;
        }

        $srcPath = storage_path('app/public/' . $i->path);
        if (! file_exists($srcPath)) {
            return;
        }

        $smilePath = base_path('resources/img/smile.png');
        if (! file_exists($smilePath)) {
            return;
        }

        $image = file_get_contents($srcPath);
        putenv('GOOGLE_APPLICATION_CREDENTIALS=' . $credentialPath);

        $imageAnnotator = new ImageAnnotatorClient([
            'credentials' => $credentialPath,
        ]);

        try {
            $visionImage = (new VisionImage())->setContent($image);
            $feature = (new Feature())->setType(Type::FACE_DETECTION);
            $annotateRequest = (new AnnotateImageRequest())
                ->setImage($visionImage)
                ->setFeatures([$feature]);
            $batchRequest = (new BatchAnnotateImagesRequest())
                ->setRequests([$annotateRequest]);

            $batchResponse = $imageAnnotator->batchAnnotateImages($batchRequest);
            $response = $batchResponse->getResponses()[0] ?? null;
            $faces = $response?->getFaceAnnotations() ?? [];

            foreach ($faces as $face) {
                $vertices = $face->getBoundingPoly()->getVertices();
                $bounds = [];
                foreach ($vertices as $vertex) {
                    $bounds[] = [$vertex->getX(), $vertex->getY()];
                }

                if (count($bounds) < 3) {
                    continue;
                }

                $w = $bounds[2][0] - $bounds[0][0];
                $h = $bounds[2][1] - $bounds[0][1];

                if ($w <= 0 || $h <= 0) {
                    continue;
                }

                $spatieImage = SpatieImage::load($srcPath);
                $spatieImage->watermark(
                    $smilePath,
                    AlignPosition::TopLeft,
                    paddingX: $bounds[0][0],
                    paddingY: $bounds[0][1],
                    width: $w,
                    height: $h,
                    fit: Fit::Stretch
                );

                $spatieImage->save($srcPath);
            }
        } finally {
            $imageAnnotator->close();
        }
    }
}
