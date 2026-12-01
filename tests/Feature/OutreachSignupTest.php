<?php

namespace Tests\Feature;

use App\Mail\OutreachUpdateMail;
use App\Models\OutreachSubscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class OutreachSignupTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_subscriber_is_stored_and_queued_a_welcome_email_with_unsubscribe_link(): void
    {
        Mail::fake();

        $response = $this->post(route('outreach.subscribe'), [
            'first_name' => 'Ama',
            'last_name' => 'Mensah',
            'email' => 'Ama.Mensah@example.com',
            'consent' => '1',
        ]);

        $response->assertRedirect(route('outreach.signup'));
        $response->assertSessionHas('status', 'Thanks for signing up. A welcome email has been queued for delivery.');
        $this->assertDatabaseHas('outreach_subscribers', [
            'first_name' => 'Ama',
            'last_name' => 'Mensah',
            'email' => 'ama.mensah@example.com',
        ]);

        Mail::assertQueued(OutreachUpdateMail::class, function (OutreachUpdateMail $mail): bool {
            return $mail->hasTo('ama.mensah@example.com')
                && $mail->emailSubject === 'Welcome to AkuaBa outreach updates'
                && str_contains($mail->body, 'Hello Ama')
                && $mail->unsubscribeUrl !== null
                && str_contains($mail->unsubscribeUrl, '/outreach/unsubscribe/');
        });
    }

    public function test_existing_subscriber_is_not_sent_another_welcome_email(): void
    {
        Mail::fake();

        $this->post(route('outreach.subscribe'), [
            'first_name' => 'Ama',
            'last_name' => 'Mensah',
            'email' => 'ama@example.com',
            'consent' => '1',
        ])->assertRedirect(route('outreach.signup'));

        $this->post(route('outreach.subscribe'), [
            'first_name' => 'Ama',
            'last_name' => 'Mensah',
            'email' => 'ama@example.com',
            'consent' => '1',
        ])->assertSessionHas('status', 'You are already signed up for AkuaBa outreach updates.');

        $this->assertDatabaseCount('outreach_subscribers', 1);
        Mail::assertQueuedCount(1);
    }

    public function test_unsubscribe_requires_a_signed_link_and_confirmation_post(): void
    {
        $subscriber = OutreachSubscriber::create([
            'first_name' => 'Ama',
            'last_name' => 'Mensah',
            'email' => 'ama@example.com',
        ]);
        $unsubscribeUrl = URL::signedRoute('outreach.unsubscribe', ['subscriber' => $subscriber->id]);

        $this->get(route('outreach.unsubscribe', $subscriber))
            ->assertForbidden();

        $this->get($unsubscribeUrl)
            ->assertOk()
            ->assertSee('Unsubscribe from updates?')
            ->assertSee('name="_token"', false);
        $this->assertDatabaseHas('outreach_subscribers', [
            'id' => $subscriber->id,
            'unsubscribed_at' => null,
        ]);

        $this->post($unsubscribeUrl)
            ->assertOk()
            ->assertSee('You’re unsubscribed.');
        $this->assertDatabaseMissing('outreach_subscribers', [
            'id' => $subscriber->id,
            'unsubscribed_at' => null,
        ]);
    }

    public function test_an_unsubscribed_contact_can_sign_up_again(): void
    {
        $subscriber = OutreachSubscriber::create([
            'first_name' => 'Ama',
            'last_name' => 'Mensah',
            'email' => 'ama@example.com',
        ]);
        $subscriber->forceFill(['unsubscribed_at' => now()])->save();

        Mail::fake();

        $this->post(route('outreach.subscribe'), [
            'first_name' => 'Ama',
            'last_name' => 'Mensah',
            'email' => 'ama@example.com',
            'consent' => '1',
        ])->assertSessionHas('status', 'Thanks for signing up. A welcome email has been queued for delivery.');

        $this->assertDatabaseCount('outreach_subscribers', 1);
        $this->assertDatabaseHas('outreach_subscribers', [
            'id' => $subscriber->id,
            'unsubscribed_at' => null,
        ]);
        Mail::assertQueuedCount(1);
    }

    public function test_signup_requires_email_consent(): void
    {
        Mail::fake();

        $response = $this->from(route('outreach.signup'))->post(route('outreach.subscribe'), [
            'first_name' => 'Ama',
            'last_name' => 'Mensah',
            'email' => 'ama@example.com',
        ]);

        $response->assertRedirect(route('outreach.signup'));
        $response->assertSessionHasErrors('consent');
        $this->assertDatabaseCount('outreach_subscribers', 0);
        Mail::assertNothingOutgoing();
    }
}
