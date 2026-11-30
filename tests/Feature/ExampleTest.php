<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_displays_agrihub_equipment(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        foreach (['Utility Tractor', 'Corn Planter', 'Field Sprayer', 'Disc Plow'] as $name) {
            Equipment::factory()->for($provider, 'provider')->create(['name' => $name]);
        }

        $response = $this->actingAs($customer)->get('/');

        $response
            ->assertStatus(200)
            ->assertSee('Good equipment.')
            ->assertSee('<form method="POST" action="'.route('logout.browse').'">', false)
            ->assertSee('Browse equipment')
            ->assertDontSee('Explore AgriHub')
            ->assertDontSee('View details')
            ->assertSee('Utility Tractor')
            ->assertSee('Corn Planter')
            ->assertSee('Field Sprayer')
            ->assertSee('Disc Plow');
    }

    public function test_guest_homepage_hides_equipment_until_login_or_signup(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        Equipment::factory()->for($provider, 'provider')->create(['name' => 'Private Corn Planter']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Log in or sign up to browse available equipment.')
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('href="'.route('register').'"', false)
            ->assertSee('<a class="button button-light" href="'.route('login').'">Browse equipment', false)
            ->assertDontSee('Explore AgriHub')
            ->assertDontSee('Private Corn Planter');
    }

    public function test_provider_browse_equipment_logs_out_and_shows_login(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);

        $this->actingAs($provider)
            ->get('/')
            ->assertOk()
            ->assertSee('<form method="POST" action="'.route('logout.browse').'">', false)
            ->assertSee('Browse equipment');

        $this->post(route('logout.browse'))
            ->assertRedirect(route('login'))
            ->assertSessionMissing('logout_success');

        $this->assertGuest();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Sign Up Here');
    }
}
