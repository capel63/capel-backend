<?php

namespace App\Livewire\Admin;

use App\Models\SiteLogo;
use App\Services\Admin\AdminError;
use App\Services\Admin\ImageFiles;
use App\Services\Admin\SiteLogos as LogoService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts::admin')]
class SiteLogos extends Component
{
    use WithFileUploads;

    public string $tab = 'all';

    public string $search = '';

    public string $sort = 'status';

    public string $direction = 'desc';

    public int $perPage = 10;

    public int $page = 1;

    public bool $drawer = false;

    public $photo = null;

    public string $name = '';

    public bool $activate = true;

    public ?string $uploadError = null;

    #[Locked]
    public ?array $confirm = null;

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedPhoto(): void
    {
        $file = $this->photo;
        if (! $file instanceof TemporaryUploadedFile || ImageFiles::problem($file)) {
            $this->photo = null;
            $this->uploadError = 'Choose a PNG, JPEG or WebP image up to 4 MB.';

            return;
        }
        if (trim($this->name) === '') {
            $this->name = mb_substr(trim(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)), 0, 100);
        }
        $this->uploadError = null;
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['all', 'active', 'inactive'], true) ? $tab : 'all';
        $this->page = 1;
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, ['id', 'name', 'status', 'createdAt'], true)) {
            return;
        }
        $this->direction = $this->sort === $field ? ($this->direction === 'asc' ? 'desc' : 'asc') : ($field === 'name' ? 'asc' : 'desc');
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

    public function openDrawer(): void
    {
        $this->fill(['drawer' => true, 'photo' => null, 'name' => '', 'activate' => true, 'uploadError' => null]);
    }

    public function closeDrawer(): void
    {
        $this->fill(['drawer' => false, 'photo' => null]);
    }

    public function removePhoto(): void
    {
        $this->fill(['photo' => null, 'uploadError' => null]);
    }

    public function uploadLogo(): void
    {
        if (! $this->photo instanceof TemporaryUploadedFile) {
            $this->uploadError = 'Please choose a logo image to upload.';

            return;
        }
        try {
            LogoService::create(auth('admin')->user(), $this->photo, $this->name, $this->activate);
        } catch (AdminError $e) {
            $this->uploadError = $e->getMessage();
            $this->toast('error', $e->getMessage());

            return;
        }
        $this->toast('success', $this->activate ? 'Logo uploaded and activated successfully.' : 'Logo uploaded successfully.');
        $this->fill(['drawer' => false, 'photo' => null, 'page' => 1]);
    }

    public function setStatus(int $id, int $status): void
    {
        try {
            [, $message] = LogoService::setStatus(auth('admin')->user(), $id, $status);
            $this->toast('success', $message);
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());
        }
        $this->confirm = null;
    }

    public function askReset(int $id): void
    {
        $logo = SiteLogo::find($id);
        if ($logo) {
            $this->confirm = ['kind' => 'reset', 'id' => $logo->id, 'name' => $logo->name];
        }
    }

    public function askDelete(int $id): void
    {
        $logo = SiteLogo::find($id);
        if ($logo) {
            $this->confirm = ['kind' => 'delete', 'id' => $logo->id, 'name' => $logo->name, 'active' => $logo->status === 1];
        }
    }

    public function cancelConfirm(): void
    {
        $this->confirm = null;
    }

    public function resetLogo(): void
    {
        if ($this->confirm && $this->confirm['kind'] === 'reset') {
            $this->setStatus($this->confirm['id'], 0);
        }
    }

    public function delete(): void
    {
        if (! $this->confirm || $this->confirm['kind'] !== 'delete') {
            return;
        }
        try {
            LogoService::delete(auth('admin')->user(), $this->confirm['id']);
            $this->toast('success', 'Logo deleted successfully.');
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());
        }
        $this->confirm = null;
    }

    private function toast(string $type, string $message): void
    {
        $this->dispatch('toast', type: $type, message: __($message));
    }

    public function render()
    {
        $logos = LogoService::all();
        $search = mb_strtolower(trim($this->search));
        $filtered = $logos->filter(fn ($logo) => ($this->tab === 'all' || ($this->tab === 'active') === ($logo->status === 1)) && ($search === '' || str_contains(mb_strtolower($logo->name), $search)))
            ->sort(function ($a, $b) {
                $dir = $this->direction === 'asc' ? 1 : -1;

                return match ($this->sort) {
                    'name' => strnatcasecmp($a->name, $b->name) * $dir,
                    'status' => $a->status !== $b->status ? ($a->status <=> $b->status) * $dir : $b->id <=> $a->id,
                    'createdAt' => ($a->createdAt?->getTimestampMs() <=> $b->createdAt?->getTimestampMs()) * $dir,
                    default => ($a->id <=> $b->id) * $dir,
                };
            })->values();
        $totalPages = max(1, (int) ceil($filtered->count() / $this->perPage));
        $page = min($this->page, $totalPages);

        return view('livewire.admin.site-logos', [
            'activeLogo' => $logos->firstWhere('status', 1),
            'counts' => ['all' => $logos->count(), 'active' => $logos->where('status', 1)->count(), 'inactive' => $logos->where('status', '!=', 1)->count()],
            'rows' => $filtered->slice(($page - 1) * $this->perPage, $this->perPage)->values(),
            'total' => $filtered->count(),
            'currentPage' => $page,
            'totalPages' => $totalPages,
        ])->title(__('Capel - Site Logos'));
    }
}
