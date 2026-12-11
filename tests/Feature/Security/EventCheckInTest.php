<?php

namespace Tests\Feature\Security;

use App\Models\ParticipantRegisterProsperityExpo;
use Illuminate\Support\Str;
use Tests\TestCase;

class EventCheckInTest extends TestCase
{
    private function participant(): ParticipantRegisterProsperityExpo
    {
        return ParticipantRegisterProsperityExpo::create([
            'name' => 'Jane',
            'email' => 'jane@example.com',
            'company_name' => 'Acme',
            'position' => 'Owner',
            'contact' => '0400000000',
            'participant_type' => 'Visitor',
            'company_type' => 'Food',
            'product_description' => 'Snacks',
            'qr_code' => (string) Str::uuid(),
        ]);
    }

    public function test_the_old_public_api_endpoint_is_gone(): void
    {
        $this->getJson('/api/check-in/'.$this->participant()->qr_code)->assertNotFound();
    }

    public function test_only_admins_can_check_participants_in(): void
    {
        $participant = $this->participant();
        $url = route('event.check-in', $participant->qr_code);

        $this->postJson($url)->assertUnauthorized();
        $this->actingAs($this->customer())->postJson($url)->assertForbidden();
        $this->assertNotSame('present', $participant->fresh()->status);

        $this->actingAs($this->admin())->postJson($url)->assertOk()->assertJsonPath('status', 'success');
        $this->assertSame('present', $participant->fresh()->status);
    }
}
