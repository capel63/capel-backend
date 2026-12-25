<?php

namespace App\Livewire\Admin;

use App\Models\Banner;
use App\Services\Admin\Banners as BannerService;
use Illuminate\Database\Eloquent\Model;

class Banners extends ImageBoard
{
    protected function model(): string
    {
        return Banner::class;
    }

    protected function service(): string
    {
        return BannerService::class;
    }

    protected function toggleMessage(Model $item): string
    {
        return 'Banner status updated.';
    }

    protected function config(): array
    {
        return [
            'kind' => 'banner', 'entity' => 'Banner', 'permission' => 'banners', 'local' => ['banners'], 'pageTitle' => 'Capel - Banners', 'icon' => 'Image',
            'title' => 'Banner Management', 'subtitle' => 'Create and manage promotional banners', 'all' => 'All Banners', 'search' => 'Search by category or code',
            'imageColumn' => 'Image', 'imageWidth' => 100, 'numberWidth' => 80, 'fallback' => 'General', 'noRows' => 'No banners found',
            'noMatch' => 'No matching banners found for ":query".', 'noStatus' => 'No :status banners available.', 'firstRow' => 'Get started by creating your first banner.',
            'add' => 'Add Banner', 'addTitle' => 'Add New Banner', 'drawerSubtitle' => 'Manage banner image, link and display order', 'imageLabel' => 'Banner Image',
            'imageRequired' => 'Banner image is required.', 'categoryRequired' => 'Select an active category.', 'showCode' => true, 'statusSubtitle' => 'Banner is visible when active',
            'created' => 'Banner created successfully.', 'updated' => 'Banner updated successfully.', 'deleted' => 'Banner deleted successfully.', 'preview' => 'Banner preview',
            'update' => 'Update Banner', 'saveLabel' => 'Save Banner', 'keepCurrentCategory' => false, 'dragTitle' => 'Drag to reorder banner',
        ];
    }
}
