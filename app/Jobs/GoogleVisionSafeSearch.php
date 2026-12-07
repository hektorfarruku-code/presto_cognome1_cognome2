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

class GoogleVisionSafeSearch implements ShouldQueue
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
            Log::info('GoogleVisionSafeSearch skipped: google_credential.json not found.');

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
            $feature = (new Feature())->setType(Type::SAFE_SEARCH_DETECTION);
            $annotateRequest = (new AnnotateImageRequest())
                ->setImage($visionImage)
                ->setFeatures([$feature]);
            $batchRequest = (new BatchAnnotateImagesRequest())
                ->setRequests([$annotateRequest]);

            $batchResponse = $imageAnnotator->batchAnnotateImages($batchRequest);
            $response = $batchResponse->getResponses()[0] ?? null;
            $safe = $response?->getSafeSearchAnnotation();

            if (! $safe) {
                return;
            }

            $likelihoodName = [
                'text-secondary bi bi-circle-fill',
                'text-success bi bi-check-circle-fill',
                'text-success bi bi-check-circle-fill',
                'text-warning bi bi-exclamation-circle-fill',
                'text-warning bi bi-exclamation-circle-fill',
                'text-danger bi bi-dash-circle-fill',
            ];

            $i->adult = $likelihoodName[$safe->getAdult()] ?? $likelihoodName[0];
            $i->spoof = $likelihoodName[$safe->getSpoof()] ?? $likelihoodName[0];
            $i->racy = $likelihoodName[$safe->getRacy()] ?? $likelihoodName[0];
            $i->medical = $likelihoodName[$safe->getMedical()] ?? $likelihoodName[0];
            $i->violence = $likelihoodName[$safe->getViolence()] ?? $likelihoodName[0];

            $i->save();
        } finally {
            $imageAnnotator->close();
        }
    }
}
