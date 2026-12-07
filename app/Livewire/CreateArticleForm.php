<?php

namespace App\Livewire;

use App\Jobs\GoogleVisionLabelImage;
use App\Jobs\GoogleVisionSafeSearch;
use App\Jobs\RemoveFaces;
use App\Jobs\ResizeImage;
use App\Models\Article;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

class CreateArticleForm extends Component
{
    use WithFileUploads;

    #[Validate('required|min:5')]
    public ?string $title = null;

    #[Validate('required|min:10')]
    public ?string $description = null;

    #[Validate('required|numeric')]
    public ?string $price = null;

    #[Validate('required')]
    public string|int|null $category = null;

    public ?Article $article = null;

    public array $images = [];

    public array $temporary_images = [];

    public function updatedTemporaryImages(): void
    {
        if ($this->validate([
            'temporary_images.*' => 'image|max:1024',
            'temporary_images' => 'max:6',
        ])) {
            foreach ($this->temporary_images as $image) {
                $this->images[] = $image;
            }
        }
    }

    public function removeImage(int $key): void
    {
        if (in_array($key, array_keys($this->images), true)) {
            unset($this->images[$key]);
        }
    }

    public function store(): void
    {
        $this->validate();

        $this->article = Article::create([
            'title' => $this->title,
            'description' => $this->description,
            'price' => $this->price,
            'category_id' => $this->category,
            'user_id' => Auth::id(),
        ]);

        if (count($this->images) > 0) {
            foreach ($this->images as $image) {
                $newFileName = "articles/{$this->article->id}";
                $newImage = $this->article->images()->create([
                    'path' => $image->store($newFileName, 'public'),
                ]);

                RemoveFaces::withChain([
                    new ResizeImage($newImage->path, 300, 300),
                    new GoogleVisionSafeSearch($newImage->id),
                    new GoogleVisionLabelImage($newImage->id),
                ])->dispatch($newImage->id);
            }

            $tmpDir = storage_path('app/livewire-tmp');
            if (File::exists($tmpDir)) {
                File::deleteDirectory($tmpDir);
            }
        }

        session()->flash('success', 'Articolo creato correttamente');
        $this->cleanForm();
    }

    protected function cleanForm(): void
    {
        $this->title = '';
        $this->description = '';
        $this->category = '';
        $this->price = '';
        $this->images = [];
        $this->temporary_images = [];
    }

    public function render()
    {
        return view('livewire.create-article-form');
    }
}
