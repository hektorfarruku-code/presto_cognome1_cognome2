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

class GoogleVisionLabelImage implements ShouldQueue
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
            Log::info('GoogleVisionLabelImage skipped: google_credential.json not found.');

            return;
        }

        $imagePath = storage_path('app/public/' . $i->path);
        if (! file_exists($imagePath)) {
            return;
        }

        $image = file_get_contents($imagePath);
        putenv('GOOGLE_APPLICATION_CREDENTIALS=' . $credentialPath);

        $imageAnnotator = new ImageAnnotatorClient([
            'credentials' => $credentialPath,
        ]);

        try {
            $visionImage = (new VisionImage())->setContent($image);
            $feature = (new Feature())->setType(Type::LABEL_DETECTION);
            $annotateRequest = (new AnnotateImageRequest())
                ->setImage($visionImage)
                ->setFeatures([$feature]);
            $batchRequest = (new BatchAnnotateImagesRequest())
                ->setRequests([$annotateRequest]);

            $batchResponse = $imageAnnotator->batchAnnotateImages($batchRequest);
            $response = $batchResponse->getResponses()[0] ?? null;
            $labels = $response?->getLabelAnnotations();

            if ($labels) {
                $result = [];
                foreach ($labels as $label) {
                    $result[] = $label->getDescription();
                }

                $i->labels = $result;
                $i->save();
            }
        } finally {
            $imageAnnotator->close();
        }
    }
}
