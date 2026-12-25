<?php

namespace App\Livewire\Admin;

use App\Models\Slider as SliderModel;
use App\Services\Admin\Sliders as SliderService;
use Illuminate\Database\Eloquent\Model;

class Slider extends ImageBoard
{
    protected function model(): string
    {
        return SliderModel::class;
    }

    protected function service(): string
    {
        return SliderService::class;
    }

    protected function toggleMessage(Model $item): string
    {
        return $item->status === 1 ? 'Slider activated successfully.' : 'Slider deactivated successfully.';
    }

    protected function confirmName(Model $item): string
    {
        return (string) $item->code;
    }

    protected function config(): array
    {
        return [
            'kind' => 'slider', 'entity' => 'Slider', 'permission' => 'top_offers', 'local' => ['slider', 'top_offers'], 'pageTitle' => 'Capel - Slider', 'icon' => 'Tag',
            'title' => 'Slider', 'subtitle' => 'Manage slider images and their display order', 'all' => 'All Sliders', 'search' => 'Search by sort order or code',
            'imageColumn' => 'Slider Image', 'imageWidth' => 90, 'numberWidth' => 60, 'fallback' => 'Unassigned', 'noRows' => 'No sliders found',
            'noMatch' => 'No matching sliders found for ":query".', 'noStatus' => 'No :status sliders available.', 'firstRow' => 'Get started by adding your first slider.',
            'add' => 'Add Slider', 'addTitle' => 'Add New Slider', 'drawerSubtitle' => 'Manage the slider image, sort order, and status', 'imageLabel' => 'Slider Image',
            'imageRequired' => 'Slider image is required.', 'categoryRequired' => 'Select a category.', 'showCode' => false, 'statusSubtitle' => 'Show this slider when active',
            'created' => 'Slider created successfully.', 'updated' => 'Slider updated successfully.', 'deleted' => 'Slider deleted successfully.', 'preview' => 'Slider preview',
            'update' => 'Update Slider', 'saveLabel' => 'Save Slider', 'keepCurrentCategory' => true, 'dragTitle' => 'Drag to reorder slider',
        ];
    }
}
