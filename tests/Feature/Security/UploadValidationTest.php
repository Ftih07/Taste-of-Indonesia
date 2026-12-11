<?php

namespace Tests\Feature\Security;

use App\Models\Business;
use App\Models\GalleryBusiness;
use App\Models\Type;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadValidationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    /**
     * @return array<string, mixed>
     */
    private function businessForm(Business $business, array $overrides = []): array
    {
        return array_merge([
            'type_id' => $business->type_id,
            'name' => $business->name,
            'status_mode' => 'auto',
            'address' => '1 Collins St',
            'location' => 'https://maps.google.com/?q=1',
        ], $overrides);
    }

    public function test_failed_validation_no_longer_deletes_the_gallery(): void
    {
        [$seller, $business] = $this->seller();
        $photo = GalleryBusiness::create(['business_id' => $business->id, 'title' => 'Front', 'image' => 'gallery-images/front.jpg']);
        Storage::disk('public')->put('gallery-images/front.jpg', 'jpg');

        // The gallery is submitted empty and the address is missing.
        $this->actingAs($seller)->put(route('dashboard.business.update'), $this->businessForm($business, ['address' => '']))
            ->assertSessionHasErrors('address');

        $this->assertModelExists($photo);
        Storage::disk('public')->assertExists('gallery-images/front.jpg');
    }

    public function test_gallery_uploads_must_be_images(): void
    {
        [$seller, $business] = $this->seller();

        $this->actingAs($seller)->put(route('dashboard.business.update'), $this->businessForm($business, [
            'gallery_data' => [['title' => 'x', 'image' => UploadedFile::fake()->create('shell.php', 1, 'text/x-php')]],
        ]))->assertSessionHasErrors('gallery_data.0.image');

        $this->assertSame(0, GalleryBusiness::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_opening_hours_are_normalised(): void
    {
        [$seller, $business] = $this->seller();

        $this->actingAs($seller)->put(route('dashboard.business.update'), $this->businessForm($business, [
            'open_hours_keys' => ['Monday', 'Tuesday'],
            'open_hours_values' => ['9.00-17.30', 'Closed'],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(['Monday' => '09:00 - 17:30', 'Tuesday' => 'Closed'], $business->fresh()->open_hours);
    }

    public function test_registering_a_business_keeps_the_logo_and_rejects_non_images(): void
    {
        $customer = $this->customer();
        $type = Type::factory()->create();

        $this->actingAs($customer)->post(route('business.register.store'), [
            'name' => 'Warung Baru', 'type_id' => $type->id, 'logo' => UploadedFile::fake()->create('x.php', 1, 'text/x-php'),
        ])->assertSessionHasErrors('logo');

        $this->post(route('business.register.store'), [
            'name' => 'Warung Baru', 'type_id' => $type->id, 'logo' => UploadedFile::fake()->image('logo.png'),
        ])->assertRedirect(route('business.register'));

        $logo = Business::where('name', 'Warung Baru')->sole()->logo;
        $this->assertNotNull($logo);
        Storage::disk('public')->assertExists($logo);
    }
}
