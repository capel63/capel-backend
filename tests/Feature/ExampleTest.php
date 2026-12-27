<?php

namespace Tests\Feature;

use App\Support\WebImage;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_health_addresses_are_not_available(): void
    {
        $this->get('/up')->assertNotFound();
        $this->get('/api')->assertNotFound();
    }

    public function test_google_drive_returns_to_the_admin_panel(): void
    {
        $uris = collect(Route::getRoutes()->getRoutes())->map->uri();

        $this->assertContains('admin/google-drive/callback', $uris);
        $this->assertNotContains('api/google-drive/callback', $uris);
        $this->get('/admin/google-drive/callback')->assertRedirect('/admin/login');
    }

    public function test_web_images_do_not_use_the_api_address(): void
    {
        $this->assertSame('/google-drive/category-images/abcdefghijk', WebImage::url('/api/google-drive/category-images/abcdefghijk'));
        $this->assertSame('/uploads/campaigns/a.png', WebImage::url('/api/uploads/campaigns/a.png'));
        $this->assertSame('/uploads/logos/a.png', WebImage::url('/uploads/logos/a.png'));
        $this->assertSame('https://example.com/api/uploads/a.png', WebImage::url('https://example.com/api/uploads/a.png'));
        $this->assertNull(WebImage::url(null));
    }
}
