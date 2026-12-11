<?php

namespace Tests\Feature\Flows;

use App\Filament\Resources\BusinessResource\Pages\EditBusiness;
use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Models\Business;
use App\Models\User;
use Livewire\Livewire;
use Tests\TestCase;

class DeliveryPartnerAdminTest extends TestCase
{
    public function test_admins_add_delivery_partners_who_can_sign_in_to_the_partner_portal(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(ListUsers::class)
            ->callAction('createPartner', ['name' => 'Borneo Ekspor', 'email' => 'borneo@example.com', 'password' => 'Ekspor2026'])
            ->assertHasNoActionErrors();

        $partner = User::where('email', 'borneo@example.com')->sole();
        $this->assertTrue($partner->hasRole('partner'));
        $this->assertTrue($partner->hasVerifiedEmail());

        auth()->logout();
        $this->post(route('partner.login'), ['username' => 'borneo@example.com', 'password' => 'Ekspor2026'])
            ->assertRedirect(route('partner.orders.index'));
    }

    public function test_admins_link_a_store_to_its_delivery_partner(): void
    {
        $business = Business::factory()->create();
        $partner = $this->userWithRole('partner');
        $this->actingAs($this->admin());

        Livewire::test(EditBusiness::class, ['record' => $business->getRouteKey()])
            ->fillForm(['partner_id' => $partner->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($partner->id, $business->fresh()->partner_id);
    }

    public function test_one_partner_delivers_for_many_stores(): void
    {
        $partner = $this->userWithRole('partner');
        $stores = Business::factory()->count(2)->create(['partner_id' => $partner->id]);
        Business::factory()->create();

        $this->assertEqualsCanonicalizing($stores->pluck('id')->all(), $partner->deliveryStores()->pluck('id')->all());
        $this->assertTrue($stores->first()->partner->is($partner));
    }
}
