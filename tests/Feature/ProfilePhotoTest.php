<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_upload_and_replace_their_profile_photo(): void
    {
        Storage::fake('public');
        $oldPhotoPath = 'profile-photos/old-photo.jpg';
        Storage::disk('public')->put($oldPhotoPath, 'old photo');
        $user = User::factory()->create([
            'role' => 'user',
            'profile_photo_path' => $oldPhotoPath,
        ]);
        $photoContents = file_get_contents(public_path('images/agrihub/Corn Planter.jpg'));
        $photoContents = str_pad($photoContents, 3 * 1024 * 1024, ' ');

        $this->actingAs($user)
            ->post(route('profile.photo.update'), [
                'profile_photo' => UploadedFile::fake()->createWithContent(
                    'new-photo.jpg',
                    $photoContents,
                ),
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', 'Profile photo updated.');

        $newPhotoPath = $user->fresh()->profile_photo_path;
        $this->assertNotSame($oldPhotoPath, $newPhotoPath);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'profile_photo_path' => $newPhotoPath,
        ]);
        Storage::disk('public')->assertExists($newPhotoPath);
        Storage::disk('public')->assertMissing($oldPhotoPath);

        $this->actingAs($user->fresh())
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Change profile photo')
            ->assertSee('data-profile-photo-camera-button', false)
            ->assertSee('capture="user"', false)
            ->assertSee('Farmer')
            ->assertSee('storage/'.$newPhotoPath);
    }

    public function test_provider_can_upload_and_display_their_profile_photo(): void
    {
        Storage::fake('public');
        $provider = User::factory()->create(['role' => 'provider']);

        $this->actingAs($provider)
            ->post(route('profile.photo.update'), [
                'profile_photo' => UploadedFile::fake()->createWithContent(
                    'provider-photo.jpg',
                    file_get_contents(public_path('images/agrihub/Corn Planter.jpg')),
                ),
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', 'Profile photo updated.');

        $photoPath = $provider->fresh()->profile_photo_path;
        $this->assertNotNull($photoPath);
        Storage::disk('public')->assertExists($photoPath);

        $this->actingAs($provider->fresh())
            ->get(route('provider.dashboard'))
            ->assertOk()
            ->assertSee('Provider')
            ->assertSee('storage/'.$photoPath);
    }

    public function test_user_can_upload_a_profile_photo_using_the_camera_input(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->post(route('profile.photo.update'), [
                'profile_photo_camera' => UploadedFile::fake()->createWithContent(
                    'camera-photo.jpg',
                    file_get_contents(public_path('images/agrihub/Corn Planter.jpg')),
                ),
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', 'Profile photo updated.');

        $photoPath = $user->fresh()->profile_photo_path;
        $this->assertNotNull($photoPath);
        Storage::disk('public')->assertExists($photoPath);
    }

    public function test_profile_photo_upload_requires_a_file_from_either_source(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->post(route('profile.photo.update'))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors();
    }

    public function test_camera_upload_rejects_non_image_files(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->post(route('profile.photo.update'), [
                'profile_photo_camera' => UploadedFile::fake()->create('document.txt', 10, 'text/plain'),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('profile_photo_camera');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'profile_photo_path' => null,
        ]);
    }

    public function test_profile_photos_appear_in_messages_and_the_admin_user_table(): void
    {
        Storage::fake('public');
        $customerPhotoPath = 'profile-photos/customer.jpg';
        $providerPhotoPath = 'profile-photos/provider.jpg';
        Storage::disk('public')->put($customerPhotoPath, 'customer photo');
        Storage::disk('public')->put($providerPhotoPath, 'provider photo');
        $customer = User::factory()->create([
            'role' => 'user',
            'profile_photo_path' => $customerPhotoPath,
        ]);
        $provider = User::factory()->create([
            'role' => 'provider',
            'profile_photo_path' => $providerPhotoPath,
        ]);
        $conversation = Conversation::factory()
            ->for($customer, 'customer')
            ->for($provider, 'provider')
            ->create();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($provider)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertSee('src="'.asset('storage/'.$customerPhotoPath).'"', false);

        $this->actingAs($customer)
            ->get(route('messages.show', $conversation))
            ->assertOk()
            ->assertSee('src="'.asset('storage/'.$providerPhotoPath).'"', false);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('src="'.asset('storage/'.$customerPhotoPath).'"', false)
            ->assertSee('src="'.asset('storage/'.$providerPhotoPath).'"', false);
    }

    public function test_user_cannot_upload_a_non_image_as_a_profile_photo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->post(route('profile.photo.update'), [
                'profile_photo' => UploadedFile::fake()->create('document.txt', 10, 'text/plain'),
            ])
            ->assertSessionHasErrors('profile_photo');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'profile_photo_path' => null,
        ]);
    }

    public function test_user_cannot_upload_a_profile_photo_larger_than_five_megabytes(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->post(route('profile.photo.update'), [
                'profile_photo' => UploadedFile::fake()->create('large-photo.jpg', 5121, 'image/jpeg'),
            ])
            ->assertSessionHasErrors('profile_photo');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'profile_photo_path' => null,
        ]);
    }

    public function test_guest_cannot_upload_a_profile_photo(): void
    {
        $this->post(route('profile.photo.update'))
            ->assertRedirect(route('login'));
    }
}
