<?php

namespace App\Livewire\Admin;

use App\Models\Business;
use App\Models\Category;
use App\Models\GoogleDriveConnection;
use App\Models\Product;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::admin')]
class Dashboard extends Component
{
    public function render()
    {
        $count = fn ($query) => [(int) (clone $query)->count(), (int) (clone $query)->where('status', 1)->count()];
        [$businesses, $activeBusinesses] = $count(Business::query());
        [$products, $activeProducts] = $count(Product::query());
        [$users, $activeUsers] = $count(User::query());
        $categories = Category::count();
        $subcategories = Subcategory::count();

        $drive = GoogleDriveConnection::first(['id', 'accountEmail']);
        $backup = DB::table('database_backups')->orderByDesc('id')->first(['status', 'createdAt']);

        return view('livewire.admin.dashboard', [
            'user' => auth('admin')->user(),
            'metrics' => compact('businesses', 'activeBusinesses', 'products', 'activeProducts', 'users', 'activeUsers', 'categories', 'subcategories'),
            'driveConnected' => (bool) $drive,
            'driveAccount' => $drive?->accountEmail,
            'backupWhen' => $backup ? $this->relative(Carbon::parse($backup->createdAt, 'UTC')) : null,
            'recentBusinesses' => Business::orderByDesc('id')->limit(5)->get(['id', 'business_id', 'name', 'email', 'phone', 'city', 'business_type', 'status']),
            'now' => now('Asia/Kolkata'),
        ])->title(__('Capel - Admin Dashboard'));
    }

    private function relative(Carbon $time): string
    {
        $minutes = (int) floor($time->diffInMinutes(now(), true));

        return match (true) {
            $minutes < 1 => __('Just now'),
            $minutes < 60 => __(':countm ago', ['count' => $minutes]),
            $minutes < 1440 => __(':counth ago', ['count' => intdiv($minutes, 60)]),
            $minutes < 10080 => __(':countd ago', ['count' => intdiv($minutes, 1440)]),
            default => $time->timezone('Asia/Kolkata')->format('d M Y'),
        };
    }
}
