<?php

namespace Tests\Feature;

use App\Mail\OutreachUpdateMail;
use App\Models\OutreachSubscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminOutreachBroadcastTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_queues_a_separate_email_for_each_subscriber(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        OutreachSubscriber::create([
            'first_name' => 'Ama',
            'last_name' => 'Mensah',
            'email' => 'ama@example.com',
        ]);
        OutreachSubscriber::create([
            'first_name' => 'Kojo',
            'last_name' => 'Owusu',
            'email' => 'kojo@example.com',
        ]);
        $unsubscribed = OutreachSubscriber::create([
            'first_name' => 'Esi',
            'last_name' => 'Boateng',
            'email' => 'esi@example.com',
        ]);
        $unsubscribed->forceFill(['unsubscribed_at' => now()])->save();

        Mail::fake();

        $response = $this->actingAs($admin)->post(route('admin.outreach.broadcast'), [
            'subject' => 'Upcoming STEM outreach',
            'body' => 'Join us for our next workshop.',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $response->assertSessionHas('status', 'Your update has been queued for 2 opted-in subscribers.');
        Mail::assertQueuedCount(2);
        Mail::assertQueued(OutreachUpdateMail::class, fn (OutreachUpdateMail $mail): bool => $mail->hasTo('ama@example.com')
            && $mail->emailSubject === 'Upcoming STEM outreach'
            && $mail->body === 'Join us for our next workshop.');
        Mail::assertQueued(OutreachUpdateMail::class, fn (OutreachUpdateMail $mail): bool => $mail->hasTo('kojo@example.com')
            && $mail->emailSubject === 'Upcoming STEM outreach'
            && $mail->body === 'Join us for our next workshop.'
            && $mail->unsubscribeUrl !== null);
        Mail::assertNotQueued(OutreachUpdateMail::class, fn (OutreachUpdateMail $mail): bool => $mail->hasTo('esi@example.com'));
    }

    public function test_guests_cannot_send_outreach_broadcasts(): void
    {
        Mail::fake();

        $response = $this->post(route('admin.outreach.broadcast'), [
            'subject' => 'Upcoming STEM outreach',
            'body' => 'Join us for our next workshop.',
        ]);

        $response->assertRedirect(route('admin.login'));
        Mail::assertNothingOutgoing();
    }

    public function test_non_admin_users_cannot_send_outreach_broadcasts(): void
    {
        Mail::fake();

        $response = $this->actingAs(User::factory()->create())->post(route('admin.outreach.broadcast'), [
            'subject' => 'Upcoming STEM outreach',
            'body' => 'Join us for our next workshop.',
        ]);

        $response->assertRedirect(route('admin.login'));
        Mail::assertNothingOutgoing();
    }

    public function test_admin_subscriber_list_excludes_unsubscribed_contacts(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        OutreachSubscriber::create([
            'first_name' => 'Ama',
            'last_name' => 'Mensah',
            'email' => 'ama@example.com',
        ]);
        $unsubscribed = OutreachSubscriber::create([
            'first_name' => 'Esi',
            'last_name' => 'Boateng',
            'email' => 'esi@example.com',
        ]);
        $unsubscribed->forceFill(['unsubscribed_at' => now()])->save();

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('ama@example.com')
            ->assertDontSee('esi@example.com');
    }

    public function test_broadcast_email_content_escapes_html(): void
    {
        $mail = new OutreachUpdateMail(
            'Update <script>alert(1)</script>',
            'Hello <script>alert(1)</script>',
            'https://example.test/outreach/unsubscribe/1?signature=test',
        );

        $rendered = $mail->render();

        $this->assertStringContainsString('&lt;script&gt;', $rendered);
        $this->assertStringNotContainsString('<script>', $rendered);
        $this->assertStringContainsString('Unsubscribe from future updates', $rendered);
        $this->assertStringContainsString('https://example.test/outreach/unsubscribe/1?signature=test', html_entity_decode($rendered));
    }
}
