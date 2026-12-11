<?php

namespace App\Models;

use App\Enums\RoleName;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @method bool hasRole(string $roleName)
 */
class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'profile_image',
        'address',
        'contact',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin' && $this->isAdmin();
    }

    /**
     * The account that speaks for the platform in chats (system messages,
     * admin conversations): the first super admin.
     */
    public static function supportAgent(): ?self
    {
        return once(fn () => static::query()
            ->whereHas('roles', fn ($query) => $query->where('name', RoleName::Superadmin->value))
            ->orderBy('id')
            ->first());
    }

    /**
     * Everyone who can use the admin panel (superadmin and admin roles).
     *
     * @return Collection<int, self>
     */
    public static function admins(): Collection
    {
        return self::query()
            ->whereHas('roles', fn ($query) => $query->whereIn('name', [RoleName::Superadmin->value, RoleName::Admin->value]))
            ->get();
    }

    public function isAdmin(): bool
    {
        return $this->roles()->whereIn('name', [RoleName::Superadmin->value, RoleName::Admin->value])->exists();
    }

    /** @return HasOne<Business, $this> */
    public function business(): HasOne
    {
        return $this->hasOne(Business::class);
    }

    /**
     * Stores this delivery partner delivers for (businesses.partner_id).
     * Not the stores the user owns: that is business() / businesses.user_id.
     *
     * @return HasMany<Business, $this>
     */
    public function deliveryStores(): HasMany
    {
        return $this->hasMany(Business::class, 'partner_id');
    }

    /** @return BelongsToMany<Role, $this> */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function hasRole($roleName)
    {
        return $this->roles()->where('name', $roleName)->exists();
    }

    public function addRole(string $roleName): void
    {
        $role = Role::where('name', $roleName)->first();
        if ($role && ! $this->hasRole($roleName)) {
            $this->roles()->attach($role->id);
        }
    }

    public function assignRole(string $roleName): void
    {
        $this->addRole($roleName);
    }

    public function removeRole(string $roleName)
    {
        $role = Role::where('name', $roleName)->first();

        if ($role) {
            $this->roles()->detach($role->id);
        }
    }

    /**
     * The user's most recent claim (older ones may have been rejected).
     *
     * @return HasOne<BusinessClaim, $this>
     */
    public function businessClaim(): HasOne
    {
        return $this->hasOne(BusinessClaim::class)->latestOfMany();
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function testimonialLikes()
    {
        return $this->hasMany(TestimonialLike::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'user_id');
    }

    public function cart()
    {
        return $this->hasOne(Cart::class);
    }
}
