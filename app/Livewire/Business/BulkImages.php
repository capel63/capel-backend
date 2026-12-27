<?php

namespace App\Livewire\Business;

use App\Livewire\Business\Concerns\BusinessContext;
use App\Services\Business\BulkProductImages;
use App\Services\Business\ProductError;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class BulkImages extends Component
{
    use BusinessContext, WithFileUploads;

    private const SORTS = ['index', 'filename', 'productName', 'placement', 'status', 'reason'];

    public bool $uploadOpen = false;

    public bool $reviewOpen = false;

    #[Locked]
    public ?TemporaryUploadedFile $archive = null;

    public $archiveUpload = null;

    #[Locked]
    public ?string $fileError = null;

    #[Locked]
    public ?array $result = null;

    #[Locked]
    public bool $complete = false;

    public string $search = '';

    public string $tab = 'all';

    public string $sort = 'filename';

    public string $direction = 'asc';

    public int $perPage = 10;

    public int $page = 1;

    #[On('open-bulk-images')]
    public function open(): void
    {
        $this->uploadOpen = true;
        $this->fileError = null;
    }

    public function closeUpload(): void
    {
        $this->uploadOpen = false;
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
            ! str_ends_with(strtolower($file->getClientOriginalName()), '.zip') => 'Please select a valid ZIP archive (.zip).',
            $file->getSize() > BulkProductImages::MAX_ZIP_BYTES => 'The ZIP file cannot exceed 500 MB.',
            default => null,
        };
        if ($problem) {
            $this->archive = null;
            $this->fileError = $problem;
            $this->toast('error', $problem);

            return;
        }
        $this->archive = $file;
        $this->fileError = null;
    }

    public function removeArchive(): void
    {
        $this->archive = null;
        $this->fileError = null;
    }

    public function preview(): void
    {
        if (! $this->archive) {
            return;
        }
        try {
            $result = $this->run(true);
        } catch (ProductError $e) {
            $this->toast('error', $e->getMessage());

            return;
        }
        if ($result['ready'] === 0) {
            $this->toast('error', $result['skipped'] > 0
                ? 'No images in the ZIP could be matched or uploaded. Please review the skipped items.'
                : 'No image files found inside the ZIP archive.');
        }
        $this->result = $result;
        $this->complete = $result['queued'] > 0 && $result['ready'] === 0;
        $this->uploadOpen = false;
        $this->reviewOpen = true;
        $this->reset('search', 'tab', 'sort', 'direction', 'perPage', 'page');
    }

    public function backToUpload(): void
    {
        $this->reviewOpen = false;
        $this->uploadOpen = true;
    }

    public function closeReview(): void
    {
        $this->reviewOpen = false;
        $this->uploadOpen = false;
        $this->result = null;
        $this->archive = null;
        $this->complete = false;
    }

    public function uploadImages(): void
    {
        if (! $this->result || $this->result['ready'] === 0 || $this->complete) {
            return;
        }
        try {
            $result = $this->run(false);
        } catch (ProductError $e) {
            $this->toast('error', $e->getMessage());
            if (str_contains(strtolower($e->getMessage()), 'expired')) {
                $this->closeReview();
            }

            return;
        }
        $this->result = $result;
        $this->complete = true;
        $this->page = 1;
        if ($result['queued'] > 0) {
            $this->dispatch('bulk-images-uploaded');
            $this->dispatch('toast', type: 'success', message: __('Successfully processed ZIP. :count images queued for Google Drive sync.', ['count' => $result['queued']]));
            $this->closeReview();
        }
    }

    private function run(bool $preview): array
    {
        $path = $this->archive && $this->archive->exists() ? $this->archive->getRealPath() : false;
        if (! $path) {
            throw new ProductError('This preview has expired. Select the ZIP again.');
        }
        return BulkProductImages::process($this->businessId(), $path, $preview, $this->userName());
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['all', 'ready', 'skipped', 'queued'], true) ? $tab : 'all';
        $this->page = 1;
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, self::SORTS, true)) {
            return;
        }
        $this->direction = $this->sort === $field && $this->direction === 'asc' ? 'desc' : 'asc';
        $this->sort = $field;
        $this->page = 1;
    }

    public function setPerPage(int $size): void
    {
        $this->perPage = in_array($size, [10, 25, 50, 100], true) ? $size : 10;
        $this->page = 1;
    }

    public function gotoPage(int $page): void
    {
        $this->page = max(1, $page);
    }

    private function toast(string $type, string $message): void
    {
        $this->dispatch('toast', type: $type, message: __($message));
    }

    private function rows(): array
    {
        $files = collect($this->result['files'] ?? [])->map(fn ($file, $index) => $file + ['index' => $index]);
        if ($this->tab !== 'all') {
            $files = $files->where('status', $this->tab);
        }
        $query = mb_strtolower(trim($this->search));
        if ($query !== '') {
            $files = $files->filter(fn ($file) => collect([$file['filename'], $file['productName'], $file['placement'], $file['reason']])
                ->contains(fn ($text) => $text !== null && str_contains(mb_strtolower($text), $query)));
        }
        $factor = $this->direction === 'desc' ? -1 : 1;
        $field = $this->sort;

        return $files->sort(fn ($a, $b) => $factor * match ($field) {
            'index' => $a['index'] <=> $b['index'],
            'filename' => strnatcasecmp($a['filename'], $b['filename']),
            default => strcasecmp((string) $a[$field], (string) $b[$field]),
        })->values()->all();
    }

    public function render()
    {
        $rows = $this->reviewOpen ? $this->rows() : [];
        $totalPages = max(1, (int) ceil(count($rows) / $this->perPage));
        $this->page = min($this->page, $totalPages);

        return view('livewire.business.bulk-images', [
            'rows' => array_slice($rows, ($this->page - 1) * $this->perPage, $this->perPage),
            'total' => count($rows),
            'totalPages' => $totalPages,
        ]);
    }
}
