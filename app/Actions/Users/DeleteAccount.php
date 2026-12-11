<?php

namespace App\Actions\Users;

use App\Enums\DeliveryStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\BusinessResource;
use App\Helpers\NotificationHelper;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A user deletes their own account.
 *
 * Orders (and the reviews written about them) are financial / public records
 * that must stay, so an account that has any is anonymised: personal details
 * are wiped, the login stops working and roles are removed. Accounts without
 * them are deleted outright (carts, notifications, chats… cascade).
 * A seller's store is released: no owner, hidden until an admin decides.
 */
class DeleteAccount
{
    /** Order steps that still need someone to act. */
    private const ACTIVE = [DeliveryStatus::Waiting, DeliveryStatus::Confirmed, DeliveryStatus::Assigned, DeliveryStatus::OnDelivery];

    /**
     * Why the account can't be deleted right now (empty when it can).
     *
     * @return list<string>
     */
    public function blockers(User $user): array
    {
        $blockers = [];

        if ($user->isAdmin()) {
            $blockers[] = 'Admin accounts are removed by another admin, not from here.';
        }

        if ($user->hasRole('partner')) {
            $blockers[] = 'Delivery partner accounts are closed by our team: please contact us.';
        }

        if ($this->activeOrders()->where('user_id', $user->id)->exists()) {
            $blockers[] = 'You have an order in progress. Wait until it is delivered or cancelled.';
        }

        if ($user->business && $this->activeOrders()->where('business_id', $user->business->id)->exists()) {
            $blockers[] = 'Your store has orders in progress. Finish or reject them first.';
        }

        return $blockers;
    }

    public function handle(User $user): void
    {
        $photo = $user->profile_image;

        DB::transaction(function () use ($user) {
            if ($business = $user->business) {
                // BusinessObserver takes the seller role away and un-verifies an
                // owner-run store; admin-managed stores keep selling.
                $business->update(['user_id' => null, 'is_published' => $business->managed_by_admin]);

                foreach (User::admins() as $admin) {
                    NotificationHelper::send(
                        $admin->id,
                        'Store without an owner',
                        "{$business->name} no longer has an owner: its owner deleted their account. It is hidden until you hand it over or run it as admin-managed.",
                        BusinessResource::getUrl('edit', ['record' => $business], panel: 'admin'),
                    );
                }
            }

            DB::table('sessions')->where('user_id', $user->id)->delete();

            if ($user->orders()->exists() || Testimonial::where('user_id', $user->id)->exists()) {
                $this->anonymise($user);
            } else {
                $user->delete();
            }
        });

        if ($photo) {
            Storage::disk('public')->delete($photo);
        }
    }

    private function anonymise(User $user): void
    {
        $user->roles()->detach();
        Cart::where('user_id', $user->id)->delete();
        $user->notifications()->delete();
        $user->testimonialLikes()->delete();
        DB::table('business_claims')->where('user_id', $user->id)->delete();

        $user->forceFill([
            'name' => 'Deleted user',
            'email' => "deleted-{$user->id}@users.invalid",
            'email_verified_at' => null,
            'password' => Hash::make(Str::random(64)),
            'remember_token' => null,
            'profile_image' => null,
            'address' => null,
            'contact' => null,
        ])->save();
    }

    /**
     * @return Builder<Order>
     */
    private function activeOrders()
    {
        return Order::query()
            ->whereIn('delivery_status', array_map(fn (DeliveryStatus $s) => $s->value, self::ACTIVE))
            ->whereHas('payment', fn ($q) => $q->whereIn('status', [PaymentStatus::Pending->value, PaymentStatus::Paid->value]));
    }
}
