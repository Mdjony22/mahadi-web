<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CustomErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_404_not_found_renders_custom_error_page()
    {
        $view = view('errors.404')->render();
        $this->assertStringContainsString('404', $view);
        $this->assertStringContainsString('পৃষ্ঠাটি খুঁজে পাওয়া যায়নি', $view);
        $this->assertStringContainsString('Page or Game Not Found', $view);
        $this->assertStringContainsString('fa-solid fa-house', $view);
        $this->assertStringContainsString('fa-solid fa-headset', $view);
    }

    public function test_403_forbidden_view_renders_correctly()
    {
        $view = view('errors.403')->render();
        $this->assertStringContainsString('403', $view);
        $this->assertStringContainsString('অ্যাক্সেস অনুমোদিত নয়', $view);
        $this->assertStringContainsString('Forbidden / Access Denied', $view);
        $this->assertStringContainsString('fa-solid fa-shield-halved', $view);
    }

    public function test_500_server_error_view_renders_correctly()
    {
        $view = view('errors.500')->render();
        $this->assertStringContainsString('500', $view);
        $this->assertStringContainsString('সার্ভারে সাময়িক সমস্যা দেখা দিয়েছে', $view);
        $this->assertStringContainsString('Internal Server Error', $view);
        $this->assertStringContainsString('fa-solid fa-triangle-exclamation', $view);
    }

    public function test_419_session_expired_view_renders_correctly()
    {
        $view = view('errors.419')->render();
        $this->assertStringContainsString('419', $view);
        $this->assertStringContainsString('নিরাপত্তা সেশনের মেয়াদ শেষ হয়েছে', $view);
        $this->assertStringContainsString('Page Expired', $view);
        $this->assertStringContainsString('fa-solid fa-hourglass-end', $view);
    }

    public function test_503_maintenance_view_renders_correctly()
    {
        $view = view('errors.503')->render();
        $this->assertStringContainsString('503', $view);
        $this->assertStringContainsString('সিস্টেম মেইনটেন্যান্স চলছে', $view);
        $this->assertStringContainsString('Platform Maintenance in Progress', $view);
    }

    public function test_429_too_many_requests_view_renders_correctly()
    {
        $view = view('errors.429')->render();
        $this->assertStringContainsString('429', $view);
        $this->assertStringContainsString('খুব দ্রুত অতিরিক্ত অনুরোধ এসেছে', $view);
        $this->assertStringContainsString('Rate Limit Exceeded', $view);
    }

    public function test_error_layout_includes_dynamic_brand_and_font_awesome()
    {
        Setting::set('site_name', 'Lak44 Royal');
        Setting::set('live_support_url', 'https://t.me/lak44_royal_support');

        $view = view('errors.404')->render();
        $this->assertStringContainsString('Lak44 Royal', $view);
        $this->assertStringContainsString('https://t.me/lak44_royal_support', $view);
        $this->assertStringContainsString('cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css', $view);
    }
}
