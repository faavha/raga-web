<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Shell navigasi (top nav) — menjaga agar seluruh modul tetap terjangkau
 * setelah layout sidebar diganti top navigation.
 */
class NavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_navigation_exposes_core_modules_and_hides_legacy_modules(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();

        // Sidebar lama harus benar-benar hilang, bukan disembunyikan CSS.
        $response->assertSee('aria-label="Navigasi desktop"', false);
        $response->assertSee('aria-current="page"', false);
        $response->assertSee('lg:pl-60', false);
        $response->assertDontSee('sidebarOpen', false);

        // Shell baru + strip sekunder.
        $response->assertSee('mobileOpen', false);
        $response->assertSee('Navigasi utama');

        // Modul inti tetap terjangkau.
        foreach ([
            'dashboard', 'training', 'health', 'analytics', 'ai',
            'goals.index', 'running', 'trail', 'recovery', 'settings', 'activities',
        ] as $route) {
            $response->assertSee(route($route), false);
        }

        foreach (['feed', 'explore', 'segments.index', 'record.index', 'athlete.dna'] as $route) {
            $response->assertDontSee('href="'.route($route).'"', false);
        }

        foreach (['Hari Ini', 'Performa', 'Program', 'Coach'] as $label) {
            $response->assertSee($label);
        }
    }

    public function test_avatar_menu_exposes_profile_and_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('profile.edit'), false)
            ->assertSee(route('logout'), false);
    }

    public function test_every_navigation_route_is_still_registered(): void
    {
        foreach ([
            'dashboard', 'feed', 'record.index', 'explore', 'segments.index',
            'training', 'goals.index', 'running', 'trail', 'health', 'recovery',
            'analytics', 'ai', 'settings', 'profile.edit', 'logout',
        ] as $route) {
            $this->assertTrue(
                Route::has($route),
                "Rute navigasi [{$route}] hilang.",
            );
        }
    }
}
