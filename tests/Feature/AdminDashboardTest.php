<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\Equipment;
use App\Models\TransportationService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_shows_system_counts_and_recent_activity(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user', 'name' => 'Farm Customer']);
        $provider = User::factory()->create(['role' => 'provider', 'name' => 'Local Provider']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create(['name' => 'Corn Planter']);
        TransportationService::factory()->for($provider, 'provider')->create([
            'name' => 'Local Cargo Truck',
            'is_available' => true,
        ]);
        Booking::factory()->for($equipment)->for($customer, 'customer')->create(['status' => 'pending']);
        Complaint::factory()->for($customer)->create();
        Conversation::factory()->for($customer, 'customer')->for($provider, 'provider')->for($equipment)->create();
        ActivityLog::factory()->for($admin)->create([
            'user_name' => $admin->name,
            'role' => 'admin',
            'description' => 'Updated a customer account',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Welcome to AgriHub,')
            ->assertSee($admin->name.'!')
            ->assertSee('System Overview')
            ->assertSee('Active Farmers')
            ->assertSee('Active Providers')
            ->assertSee('Active Equipment')
            ->assertSee('<div class="num">2</div>', false)
            ->assertSee('Total Reports')
            ->assertSeeInOrder(['<div class="num">1</div>', '<div class="label">Total Reports</div>'], false)
            ->assertDontSee('Pending Rentals')
            ->assertDontSee('Total Order Value')
            ->assertDontSee('Active Conversations')
            ->assertSee('Quick Actions')
            ->assertSee('Recent Activity')
            ->assertSee('Updated a customer account')
            ->assertSee($admin->name)
            ->assertDontSee('Activity Logs')
            ->assertDontSee(route('admin.activity-logs.index'), false)
            ->assertSee('href="'.route('admin.complaints.index').'"', false);
    }

    public function test_admin_dashboard_requires_authentication_and_rejects_non_admin_users(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));

        $customer = User::factory()->create(['role' => 'user']);

        $this->actingAs($customer)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_sidebar_toggle_controls_render_for_all_user_roles(): void
    {
        foreach ([
            ['role' => 'user', 'route' => 'user.dashboard'],
            ['role' => 'provider', 'route' => 'provider.dashboard'],
            ['role' => 'admin', 'route' => 'admin.dashboard'],
        ] as $dashboard) {
            $user = User::factory()->create(['role' => $dashboard['role']]);

            $this->actingAs($user)
                ->get(route($dashboard['route']))
                ->assertOk()
                ->assertSee('id="sidebarMenuToggle"', false)
                ->assertSee('id="menuToggle"', false)
                ->assertSee('aria-controls="sidebar"', false)
                ->assertSee('data-sidebar-toggle', false);
        }
    }

    public function test_admin_dashboard_reports_total_submitted_reports_instead_of_rental_metrics(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user']);
        Complaint::factory()->for($customer)->count(2)->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Total Reports')
            ->assertSeeInOrder(['<div class="num">2</div>', '<div class="label">Total Reports</div>'], false)
            ->assertDontSee('Pending Rentals')
            ->assertDontSee('Total Order Value')
            ->assertDontSee('Active Conversations');
    }

    public function test_admin_sidebar_shortcuts_open_their_matching_modules(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('href="'.route('admin.complaints.index').'"', false)
            ->assertSee('href="'.route('admin.users.index').'"', false)
            ->assertSee('href="'.route('admin.equipment.index').'"', false)
            ->assertSee('🚜 Equipment Management')
            ->assertSee('href="'.route('admin.locations.index').'" class="btn btn-outline"', false)
            ->assertSee('href="'.route('admin.locations.index').'" class="customer-nav-link', false)
            ->assertSee('📍 Location Management')
            ->assertDontSee('href="'.route('admin.transportation.index').'"', false)
            ->assertDontSee('Transportation Services')
            ->assertDontSee('Booking Records')
            ->assertDontSee('Customer Conversations')
            ->assertDontSee('href="'.route('admin.bookings.index').'"', false)
            ->assertDontSee('href="'.route('messages.index').'"', false)
            ->assertDontSee('href="'.route('admin.bookings.index').'" class="customer-nav-link', false)
            ->assertDontSee('href="'.route('messages.index').'" class="customer-nav-link', false)
            ->assertDontSee('href="'.route('admin.users.index', ['role' => 'provider']).'" class="customer-nav-link', false)
            ->assertDontSee('href="'.route('admin.equipment.index', ['availability' => 'all']).'" class="customer-nav-link', false)
            ->assertDontSee('href="'.route('admin.bookings.index', ['status' => 'pending']).'" class="customer-nav-link', false)
            ->assertDontSee('href="'.route('admin.bookings.index', ['status' => 'completed']).'" class="customer-nav-link', false)
            ->assertDontSee('href="'.route('admin.activity-logs.index').'" class="customer-nav-link', false);

        $this->get(route('admin.locations.index'))->assertOk();
        $this->get(route('admin.complaints.index'))->assertOk();
        $this->get(route('admin.activity-logs.index'))->assertOk();
        $this->get(route('profile.edit', ['section' => 'support']))
            ->assertOk()
            ->assertDontSee('id="support"', false)
            ->assertDontSee('Report a Problem');
    }

    public function test_admin_management_pages_omit_the_removed_section_headings(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertDontSee('<h2>User Management</h2>', false);

        $this->get(route('admin.equipment.index'))
            ->assertOk()
            ->assertDontSee('<h2>Equipment Management</h2>', false);

        $this->get(route('admin.complaints.index'))
            ->assertOk()
            ->assertDontSee('<h2>Report Management</h2>', false);
    }

    public function test_admin_action_controls_render_inside_table_cells(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $provider = User::factory()->create(['role' => 'provider']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create([
            'image' => 'Corn Planter.jpg',
        ]);
        User::factory()->create(['role' => 'user']);

        $this->actingAs($admin)
            ->get(route('admin.equipment.index'))
            ->assertOk()
            ->assertSee('<div class="admin-user-actions">', false)
            ->assertSee('<div class="admin-equipment-service">', false)
            ->assertSee('Corn Planter.jpg')
            ->assertDontSee('<td class="admin-user-actions">', false);

        $this->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('<div class="admin-user-actions">', false)
            ->assertDontSee('<td class="admin-user-actions">', false);
    }

    public function test_user_details_modal_shows_customer_and_provider_database_information(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create([
            'role' => 'user',
            'name' => 'Casey Customer',
            'email' => 'casey@example.test',
            'contact_number' => '09123456789',
            'address' => 'North Valley',
            'profile_photo_path' => 'profile-photos/casey-customer.webp',
        ]);
        $provider = User::factory()->create([
            'role' => 'provider',
            'name' => 'Parker Provider',
            'email' => 'parker@example.test',
            'contact_number' => '09987654321',
            'address' => 'South Valley',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('data-open-modal="user-details-'.$customer->id.'"', false)
            ->assertSee('data-open-modal="user-details-'.$provider->id.'"', false)
            ->assertSee('Casey Customer')
            ->assertSee('casey@example.test')
            ->assertSee('09123456789')
            ->assertSee('North Valley')
            ->assertSee('src="'.asset('storage/profile-photos/casey-customer.webp').'"', false)
            ->assertSee('alt="Profile photo of Casey Customer"', false)
            ->assertSee('Parker Provider')
            ->assertSee('parker@example.test')
            ->assertSee('09987654321')
            ->assertSee('South Valley')
            ->assertSee('admin-user-detail-placeholder', false)
            ->assertSee('aria-label="Profile photo placeholder for Parker Provider"', false)
            ->assertSee('Farmer')
            ->assertSee('Provider')
            ->assertSee('data-close-modal="user-details-'.$customer->id.'"', false);
    }
}
