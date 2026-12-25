<?php

namespace App\Livewire\Admin;

use App\Services\Admin\AdminError;
use App\Services\Admin\Banners;
use App\Services\Admin\Categories;
use App\Services\Admin\CodeImageArchive;
use App\Services\Admin\Sliders;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class CodeImages extends Component
{
    use WithFileUploads;

    private const RESOURCES = [
        'category' => ['categories.bulk_image_upload', [Categories::class, 'bulkImages']],
        'banner' => ['banners.bulk_image_upload', [Banners::class, 'bulkImages']],
        'slider' => ['top_offers.bulk_image_upload', [Sliders::class, 'bulkImages']],
    ];

    public bool $open = false;

    #[Locked]
    public string $resource = 'category';

    #[Locked]
    public ?TemporaryUploadedFile $archive = null;

    public $archiveUpload = null;

    #[Locked]
    public ?string $fileError = null;

    #[On('open-code-images')]
    public function show(string $resource): void
    {
        if (isset(self::RESOURCES[$resource])) {
            $this->fill(['resource' => $resource, 'open' => true, 'archive' => null, 'fileError' => null]);
        }
    }

    public function close(): void
    {
        $this->fill(['open' => false, 'archive' => null, 'fileError' => null]);
        $this->resetErrorBag();
    }

    public function updatedArchiveUpload(): void
    {
        $file = $this->archiveUpload;
        $this->archiveUpload = null;
        $this->resetErrorBag();
        if (! $file instanceof TemporaryUploadedFile) {
            return;
        }
        $problem = match (true) {
            ! str_ends_with(strtolower($file->getClientOriginalName()), '.zip') => 'Please select a valid ZIP archive file (.zip).',
            $file->getSize() > CodeImageArchive::MAX_ZIP_BYTES => 'The ZIP file cannot exceed 250 MB.',
            default => null,
        };
        $this->archive = $problem ? null : $file;
        $this->fileError = $problem;
        if ($problem) {
            $this->toast('error', $problem);
        }
    }

    public function removeArchive(): void
    {
        $this->fill(['archive' => null, 'fileError' => null]);
    }

    public function process(): void
    {
        [$permission, $handler] = self::RESOURCES[$this->resource];
        $actor = auth('admin')->user();
        if (! $this->archive || ! $actor->can($permission)) {
            return;
        }
        try {
            $result = $handler($actor, $this->archive->getRealPath());
        } catch (AdminError $e) {
            $this->fileError = $e->getMessage();
            $this->toast('error', $e->getMessage());

            return;
        }
        rescue(fn () => $this->archive->delete(), report: false);
        $this->toast('success', $result['message']);
        $this->close();
        $this->dispatch('code-images-done', resource: $this->resource);
    }

    private function toast(string $type, string $message): void
    {
        $this->dispatch('toast', type: $type, message: __($message));
    }

    public function render()
    {
        return view('livewire.admin.code-images');
    }
}
