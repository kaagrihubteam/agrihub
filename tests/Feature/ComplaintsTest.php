<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\User;
use App\Notifications\AdminResponseReceived;
use App\Notifications\ComplaintStatusUpdated;
use App\Notifications\ComplaintSubmitted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ComplaintsTest extends TestCase
{
    use RefreshDatabase;

    public static function reporterRoles(): array
    {
        return [
            'customer' => ['user'],
            'provider' => ['provider'],
        ];
    }

    public static function invalidAdminResponses(): array
    {
        return [
            'empty response' => [''],
            'response over limit' => [str_repeat('x', 5001)],
        ];
    }

    public static function complaintSortOrders(): array
    {
        return [
            'newest first by default' => [null, ['Newer report', 'Older report']],
            'oldest first' => ['oldest', ['Older report', 'Newer report']],
        ];
    }

    #[DataProvider('reporterRoles')]
    public function test_customers_and_providers_can_submit_reports_for_their_own_accounts(string $role): void
    {
        $reporter = User::factory()->create(['role' => $role]);
        $otherUser = User::factory()->create(['role' => 'admin', 'notifications_enabled' => true]);

        $this->actingAs($reporter)
            ->post(route('complaints.store'), [
                'subject' => 'A listing needs review',
                'message' => 'The equipment details do not match the listing.',
                'user_id' => $otherUser->id,
                'reporter_role' => 'admin',
                'status' => Complaint::STATUS_RESOLVED,
            ])
            ->assertRedirect(route('profile.edit', ['section' => 'support']))
            ->assertSessionHas('status', 'Your report was submitted to AgriHub Support.');

        $this->assertDatabaseHas('complaints', [
            'user_id' => $reporter->id,
            'reporter_role' => $role,
            'subject' => 'A listing needs review',
            'status' => Complaint::STATUS_OPEN,
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $otherUser->id,
            'type' => ComplaintSubmitted::class,
        ]);

        $this->get(route('profile.edit', ['section' => 'support']))
            ->assertOk()
            ->assertSee('A listing needs review')
            ->assertSee('Open');
    }

    public function test_admin_can_filter_complaints_and_persist_a_status_change(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $provider = User::factory()->create(['role' => 'provider', 'name' => 'Provider One']);
        $complaint = Complaint::factory()->for($provider)->create([
            'reporter_role' => 'provider',
            'subject' => 'Equipment availability',
            'message' => 'The availability should be checked.',
        ]);
        $unrelatedReporter = User::factory()->create(['role' => 'user', 'name' => 'Farmer Two']);
        Complaint::factory()->for($unrelatedReporter)->create([
            'subject' => 'Crop damage',
            'message' => 'The crop damage is unrelated.',
            'status' => Complaint::STATUS_IN_REVIEW,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.complaints.status', $complaint), ['status' => Complaint::STATUS_IN_REVIEW])
            ->assertRedirect()
            ->assertSessionHas('status', 'Complaint status updated.');

        $this->assertDatabaseHas('complaints', [
            'id' => $complaint->id,
            'status' => Complaint::STATUS_IN_REVIEW,
        ]);
        $statusNotification = $provider->notifications()->firstOrFail();
        $this->assertSame(ComplaintStatusUpdated::class, $statusNotification->type);
        $this->assertSame('in review', $statusNotification->data['status_label']);

        $this->actingAs($provider)
            ->post(route('notifications.open', $statusNotification->id))
            ->assertRedirect(route('profile.edit', ['section' => 'support']));
        $this->assertNotNull($statusNotification->fresh()->read_at);

        $this->actingAs($admin)
            ->get(route('admin.complaints.index', ['search' => 'Provider One', 'status' => 'in_review']))
            ->assertOk()
            ->assertSee('Provider One')
            ->assertSee('Equipment availability')
            ->assertSee('In review')
            ->assertDontSee('Crop damage')
            ->assertSee('data-admin-complaint-filter-form', false)
            ->assertSee('data-admin-complaint-filter-search', false)
            ->assertSee('data-admin-complaint-filter-status', false)
            ->assertSee('data-admin-complaint-sort-toggle', false)
            ->assertDontSee('>Apply</button>', false);
    }

    #[DataProvider('complaintSortOrders')]
    public function test_admin_can_sort_complaints(?string $sort, array $expectedSubjects): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $olderReporter = User::factory()->create(['role' => 'user', 'name' => 'Older Reporter']);
        $newerReporter = User::factory()->create(['role' => 'user', 'name' => 'Newer Reporter']);
        Complaint::factory()->for($olderReporter)->create([
            'subject' => 'Older report',
            'created_at' => now()->subDay(),
        ]);
        Complaint::factory()->for($newerReporter)->create([
            'subject' => 'Newer report',
            'created_at' => now(),
        ]);

        $query = $sort === null ? [] : ['sort' => $sort];
        $this->actingAs($admin)
            ->get(route('admin.complaints.index', $query))
            ->assertOk()
            ->assertSeeInOrder($expectedSubjects);
    }

    #[DataProvider('reporterRoles')]
    public function test_admin_response_is_saved_and_shown_to_farmers_and_providers(string $role): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'profile_photo_path' => 'profile-photos/admin-avatar.png',
        ]);
        $reporter = User::factory()->create(['role' => $role]);
        $complaint = Complaint::factory()->for($reporter)->create([
            'reporter_role' => $role,
            'subject' => 'A booking needs help',
            'message' => 'Please check the booking status.',
        ]);
        $response = 'We reviewed your report and updated the booking details.';

        $this->actingAs($admin)
            ->get(route('admin.complaints.index'))
            ->assertOk()
            ->assertSee('data-open-modal="complaint-conversation-'.$complaint->id.'"', false)
            ->assertSee('No response yet. Click to reply.')
            ->assertSee('name="admin_response"', false)
            ->assertSee('>Reply</button>', false)
            ->assertDontSee('View conversation');

        $this->actingAs($admin)
            ->from(route('admin.complaints.index'))
            ->patch(route('admin.complaints.response', $complaint), ['admin_response' => $response])
            ->assertRedirect(route('admin.complaints.index'))
            ->assertSessionHas('status', 'Response sent to reporter.');

        $this->assertDatabaseHas('complaints', [
            'id' => $complaint->id,
            'admin_response' => $response,
            'status' => Complaint::STATUS_OPEN,
        ]);
        $this->assertNotNull($complaint->fresh()->responded_at);
        $responseNotification = $reporter->notifications()->firstOrFail();
        $this->assertSame(AdminResponseReceived::class, $responseNotification->type);
        $this->assertSame($complaint->id, $responseNotification->data['complaint_id']);

        $this->actingAs($reporter)
            ->get(route('profile.edit', ['section' => 'support']))
            ->assertOk()
            ->assertSee('A booking needs help')
            ->assertSee('Admin replied to your report')
            ->assertSee($response);

        $this->get(route('messages.index'))
            ->assertOk()
            ->assertSee(route('messages.support.show', $complaint), false)
            ->assertSee(route('messages.support.destroy', $complaint), false)
            ->assertSee(asset('storage/'.$admin->profile_photo_path), false)
            ->assertSee('aria-label="Delete conversation with AgriHub Admin Support"', false)
            ->assertSee('AgriHub Admin')
            ->assertSee('(Support)')
            ->assertSee('Admin replied to your report')
            ->assertSee($response);

        $this->post(route('notifications.open', $responseNotification->id))
            ->assertRedirect(route('messages.support.show', $complaint));
        $this->assertNotNull($responseNotification->fresh()->read_at);

        $this->get(route('messages.support.show', $complaint))
            ->assertOk()
            ->assertSee(asset('storage/'.$admin->profile_photo_path), false)
            ->assertSee('AgriHub Admin')
            ->assertSee('Your report')
            ->assertSee('Please check the booking status.')
            ->assertSee($response);

        $this->actingAs($admin)
            ->get(route('admin.complaints.index'))
            ->assertOk()
            ->assertSeeInOrder([
                'class="admin-complaint-message"',
                'class="admin-complaint-response-preview"',
                'admin-complaint-status-form',
            ], false)
            ->assertSee('data-open-modal="complaint-conversation-'.$complaint->id.'"', false)
            ->assertSee('id="complaint-conversation-'.$complaint->id.'"', false)
            ->assertSee('data-close-on-button-only', false)
            ->assertDontSee('class="modal-backdrop" data-close-modal="complaint-conversation-'.$complaint->id.'"', false)
            ->assertSee('aria-label="Close conversation"', false)
            ->assertSee('admin-complaint-response-compose', false)
            ->assertSee('class="customer-chat-message support-report-message"', false)
            ->assertSee('class="customer-chat-message support-admin-message"', false)
            ->assertSee('A booking needs help')
            ->assertSee('Please check the booking status.')
            ->assertSee('>Reply</button>', false)
            ->assertDontSee('Update response')
            ->assertDontSee('View conversation')
            ->assertDontSee('href="'.route('messages.support.show', $complaint).'"', false);

        $this->get(route('messages.support.show', $complaint))
            ->assertOk()
            ->assertSee($reporter->name)
            ->assertSee($response);

        $adminPage = $this->actingAs($admin)->get(route('admin.complaints.index'));
        $this->assertMatchesRegularExpression(
            '/<textarea[^>]*name="admin_response"[^>]*>\s*<\/textarea>/',
            (string) $adminPage->getContent(),
        );
    }

    public function test_reporter_can_hide_support_chat_without_deleting_report_history_or_revealing_it_again(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $reporter = User::factory()->create(['role' => 'user']);
        $complaint = Complaint::factory()->for($reporter)->create([
            'admin_response' => 'The first support reply.',
            'responded_at' => now(),
        ]);
        $complaint->responses()->create([
            'admin_id' => $admin->id,
            'body' => 'The first support reply.',
        ]);

        $this->actingAs($reporter)
            ->delete(route('messages.support.destroy', $complaint))
            ->assertRedirect(route('messages.index'))
            ->assertSessionHas('status', 'Conversation removed from your message list.');

        $this->assertNotNull($complaint->fresh()->support_messages_hidden_at);
        $this->assertDatabaseHas('complaint_responses', [
            'complaint_id' => $complaint->id,
            'body' => 'The first support reply.',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.complaints.index'))
            ->patch(route('admin.complaints.response', $complaint), [
                'admin_response' => 'A later support reply.',
            ])
            ->assertRedirect(route('admin.complaints.index'));

        $this->actingAs($reporter)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertDontSee(route('messages.support.show', $complaint), false)
            ->assertSee('Admin replied to your report')
            ->assertSee('A later support reply.');
    }

    public function test_reporter_cannot_hide_another_users_support_conversation(): void
    {
        $reporter = User::factory()->create(['role' => 'user']);
        $otherUser = User::factory()->create(['role' => 'user']);
        $complaint = Complaint::factory()->for($otherUser)->create([
            'admin_response' => 'A private support reply.',
            'responded_at' => now(),
        ]);

        $this->actingAs($reporter)
            ->delete(route('messages.support.destroy', $complaint))
            ->assertNotFound();

        $this->assertNull($complaint->fresh()->support_messages_hidden_at);
    }

    #[DataProvider('reporterRoles')]
    public function test_report_sender_can_reply_and_admin_sees_the_new_message(string $role): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $reporter = User::factory()->create(['role' => $role, 'name' => 'Report Sender']);
        $complaint = Complaint::factory()->for($reporter)->create([
            'reporter_role' => $role,
            'subject' => 'A booking needs help',
            'message' => 'Please check this issue.',
            'admin_response' => 'We are reviewing your report.',
            'responded_at' => now(),
        ]);
        $reporterReply = 'I have another detail to add.';

        $this->actingAs($reporter)
            ->get(route('messages.support.show', $complaint))
            ->assertOk()
            ->assertSee('name="body"', false)
            ->assertSee('We are reviewing your report.');

        $this->actingAs($reporter)
            ->from(route('messages.support.show', $complaint))
            ->post(route('messages.support.reply', $complaint), ['body' => $reporterReply])
            ->assertRedirect(route('messages.support.show', $complaint))
            ->assertSessionHas('status', 'Message sent.');

        $this->assertDatabaseCount('complaint_responses', 2);
        $this->assertDatabaseHas('complaint_responses', [
            'complaint_id' => $complaint->id,
            'sender_role' => 'admin',
            'body' => 'We are reviewing your report.',
        ]);
        $this->assertDatabaseHas('complaint_responses', [
            'complaint_id' => $complaint->id,
            'admin_id' => null,
            'sender_role' => 'reporter',
            'body' => $reporterReply,
        ]);
        $this->assertDatabaseHas('complaints', [
            'id' => $complaint->id,
            'admin_response' => 'We are reviewing your report.',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.complaints.index'))
            ->assertOk()
            ->assertSee('Report Sender')
            ->assertSee($reporterReply);

        $this->actingAs($reporter)
            ->get(route('messages.support.show', $complaint))
            ->assertOk()
            ->assertSeeInOrder(['We are reviewing your report.', $reporterReply])
            ->assertSee('You');

        $this->get(route('messages.index'))
            ->assertOk()
            ->assertSee($reporterReply);
    }

    public function test_report_sender_cannot_reply_to_another_users_report(): void
    {
        $reporter = User::factory()->create(['role' => 'user']);
        $otherReporter = User::factory()->create(['role' => 'user']);
        $complaint = Complaint::factory()->for($otherReporter)->create([
            'admin_response' => 'This is a private support response.',
            'responded_at' => now(),
        ]);

        $this->actingAs($reporter)
            ->post(route('messages.support.reply', $complaint), ['body' => 'Unauthorized reply'])
            ->assertNotFound();

        $this->assertDatabaseMissing('complaint_responses', [
            'complaint_id' => $complaint->id,
            'body' => 'Unauthorized reply',
        ]);
    }

    public function test_report_sender_reply_requires_a_message(): void
    {
        $reporter = User::factory()->create(['role' => 'user']);
        $complaint = Complaint::factory()->for($reporter)->create([
            'admin_response' => 'The Admin has replied.',
            'responded_at' => now(),
        ]);

        $this->actingAs($reporter)
            ->from(route('messages.support.show', $complaint))
            ->post(route('messages.support.reply', $complaint), ['body' => ''])
            ->assertRedirect(route('messages.support.show', $complaint))
            ->assertSessionHasErrors('body');

        $this->assertDatabaseMissing('complaint_responses', [
            'complaint_id' => $complaint->id,
            'sender_role' => 'reporter',
        ]);
    }

    public function test_ajax_admin_reply_returns_the_message_without_redirecting(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $reporter = User::factory()->create(['role' => 'user']);
        $complaint = Complaint::factory()->for($reporter)->create();
        $response = 'We are checking your report now.';

        $this->actingAs($admin)
            ->withHeaders([
                'Accept' => 'application/json',
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->patch(route('admin.complaints.response', $complaint), ['admin_response' => $response])
            ->assertOk()
            ->assertJsonPath('message', 'Response sent to reporter.')
            ->assertJsonPath('response.body', $response)
            ->assertJsonStructure(['response' => ['created_at', 'created_at_label']]);

        $this->assertDatabaseHas('complaint_responses', [
            'complaint_id' => $complaint->id,
            'admin_id' => $admin->id,
            'body' => $response,
        ]);
    }

    public function test_admin_replies_are_appended_without_replacing_the_report_conversation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $reporter = User::factory()->create(['role' => 'user']);
        $complaint = Complaint::factory()->for($reporter)->create([
            'subject' => 'A booking needs help',
            'message' => 'Please check the booking status.',
            'admin_response' => 'Previous admin response.',
            'responded_at' => now()->subMinute(),
        ]);
        $firstNewReply = 'We are checking the booking now.';
        $secondNewReply = 'The booking has been reviewed.';

        $this->actingAs($reporter)
            ->get(route('messages.support.show', $complaint))
            ->assertOk()
            ->assertSee('Previous admin response.');

        foreach ([$firstNewReply, $secondNewReply] as $reply) {
            $this->actingAs($admin)
                ->from(route('admin.complaints.index'))
                ->patch(route('admin.complaints.response', $complaint), ['admin_response' => $reply])
                ->assertRedirect(route('admin.complaints.index'));
        }

        $this->assertDatabaseCount('complaint_responses', 3);
        $this->assertDatabaseHas('complaint_responses', [
            'complaint_id' => $complaint->id,
            'admin_id' => null,
            'body' => 'Previous admin response.',
        ]);
        $this->assertDatabaseHas('complaints', [
            'id' => $complaint->id,
            'admin_response' => $secondNewReply,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.complaints.index'))
            ->assertOk()
            ->assertSeeInOrder([
                'Previous admin response.',
                $firstNewReply,
                $secondNewReply,
            ]);

        $this->actingAs($reporter)
            ->get(route('messages.support.show', $complaint))
            ->assertOk()
            ->assertSeeInOrder([
                'Previous admin response.',
                $firstNewReply,
                $secondNewReply,
            ]);

        $this->get(route('messages.index'))
            ->assertOk()
            ->assertSee($secondNewReply);
    }

    #[DataProvider('reporterRoles')]
    public function test_other_reporters_cannot_open_another_users_support_conversation(string $role): void
    {
        $reporter = User::factory()->create(['role' => $role]);
        $otherReporter = User::factory()->create(['role' => $role]);
        $complaint = Complaint::factory()->for($reporter)->create([
            'reporter_role' => $role,
            'admin_response' => 'This is a private support response.',
        ]);

        $this->actingAs($otherReporter)
            ->get(route('messages.support.show', $complaint))
            ->assertNotFound();

        $this->actingAs($otherReporter)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertDontSee(route('messages.support.show', $complaint), false)
            ->assertDontSee('This is a private support response.');
    }

    #[DataProvider('invalidAdminResponses')]
    public function test_admin_response_must_be_nonempty_and_within_the_limit(string $response): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $reporter = User::factory()->create(['role' => 'user']);
        $complaint = Complaint::factory()->for($reporter)->create();

        $this->actingAs($admin)
            ->from(route('admin.complaints.index'))
            ->patch(route('admin.complaints.response', $complaint), ['admin_response' => $response])
            ->assertRedirect(route('admin.complaints.index'))
            ->assertSessionHasErrors('admin_response');

        $this->assertDatabaseHas('complaints', [
            'id' => $complaint->id,
            'admin_response' => null,
            'responded_at' => null,
        ]);
    }

    public function test_complaint_submission_notifies_admins_and_admin_can_mark_only_their_notifications_read(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $otherAdmin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user', 'name' => 'Farmer One']);

        $this->actingAs($customer)
            ->post(route('complaints.store'), [
                'subject' => 'A booking needs help',
                'message' => 'Please check the booking status.',
            ])
            ->assertRedirect(route('profile.edit', ['section' => 'support']));

        $notification = DB::table('notifications')
            ->where('notifiable_id', $admin->id)
            ->where('type', ComplaintSubmitted::class)
            ->first();
        $otherAdminNotification = DB::table('notifications')
            ->where('notifiable_id', $otherAdmin->id)
            ->where('type', ComplaintSubmitted::class)
            ->first();

        $this->assertNotNull($notification);
        $this->assertNotNull($otherAdminNotification);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('A booking needs help')
            ->assertSee('Farmer One')
            ->assertSee('Please check the booking status.');

        $this->post(route('admin.notifications.read'))
            ->assertRedirect()
            ->assertSessionHas('status', 'Notifications marked as read.');

        $this->assertNotNull(DB::table('notifications')->where('id', $notification->id)->value('read_at'));
        $this->assertNull(DB::table('notifications')->where('id', $otherAdminNotification->id)->value('read_at'));
    }

    public function test_admin_notification_preferences_control_complaint_alerts(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'notifications_enabled' => false,
        ]);
        $customer = User::factory()->create(['role' => 'user']);

        $this->actingAs($customer)
            ->post(route('complaints.store'), [
                'subject' => 'No alert requested',
                'message' => 'The admin has disabled notifications.',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_complaint_text_is_escaped_in_the_admin_list(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $reporter = User::factory()->create(['role' => 'user']);
        Complaint::factory()->for($reporter)->create([
            'subject' => '<script>alert(1)</script>',
            'message' => '<script>alert(2)</script>',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.complaints.index'))
            ->assertOk()
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<script>alert(2)</script>', false);
    }

    public function test_non_admins_cannot_read_or_update_complaints(): void
    {
        $reporter = User::factory()->create(['role' => 'user']);
        $complaint = Complaint::factory()->for($reporter)->create();
        $provider = User::factory()->create(['role' => 'provider']);

        $this->actingAs($provider)
            ->get(route('admin.complaints.index'))
            ->assertForbidden();

        $this->patch(route('admin.complaints.status', $complaint), ['status' => Complaint::STATUS_RESOLVED])
            ->assertForbidden();

        $this->patch(route('admin.complaints.response', $complaint), ['admin_response' => 'Unauthorized response'])
            ->assertForbidden();

        $this->assertDatabaseHas('complaints', [
            'id' => $complaint->id,
            'status' => Complaint::STATUS_OPEN,
        ]);
    }

    public function test_invalid_complaint_input_is_rejected_without_creating_a_record(): void
    {
        $customer = User::factory()->create(['role' => 'user']);

        $this->actingAs($customer)
            ->post(route('complaints.store'), ['subject' => '', 'message' => ''])
            ->assertSessionHasErrors(['subject', 'message']);

        $this->assertDatabaseCount('complaints', 0);
    }
}
