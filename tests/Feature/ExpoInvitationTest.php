<?php

namespace Tests\Feature;

use App\Filament\Resources\ProsperityExpoSentEmailResource\Pages\ListProsperityExpoSentEmails;
use App\Jobs\SendProsperityExpoInvitation;
use App\Mail\ProsperityExpoMail;
use App\Models\ProsperityExpoSentEmail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class ExpoInvitationTest extends TestCase
{
    private function invitation(string $email): ProsperityExpoSentEmail
    {
        return ProsperityExpoSentEmail::create(['recipient_name' => 'Rina', 'email' => $email, 'participant_type' => 'Visitor']);
    }

    public function test_bulk_send_queues_one_job_per_recipient_instead_of_sending_inline(): void
    {
        Queue::fake();
        Mail::fake();
        $invitations = collect(['a@example.com', 'b@example.com', 'c@example.com'])->map(fn ($email) => $this->invitation($email));

        $this->actingAs($this->admin());

        Livewire::test(ListProsperityExpoSentEmails::class)
            ->callTableBulkAction('sendSelectedEmails', $invitations)
            ->assertNotified('3 invitations queued');

        Queue::assertPushed(SendProsperityExpoInvitation::class, 3);
        Mail::assertNothingSent();
    }

    public function test_the_job_sends_the_mail_and_marks_it_sent(): void
    {
        Mail::fake();
        $invitation = $this->invitation('rina@example.com');

        (new SendProsperityExpoInvitation($invitation))->handle();

        Mail::assertSent(ProsperityExpoMail::class, fn ($mail) => $mail->hasTo('rina@example.com'));
        $this->assertNotNull($invitation->fresh()->sent_at);
    }
}
