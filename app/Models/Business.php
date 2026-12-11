<?php

namespace App\Models;

use App\Enums\OrdersActivation;
use App\Enums\ShippingType;
use App\Models\Concerns\HasStableSlug;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class Business
 *
 * This Eloquent Model represents the 'businesses' table in the database.
 * It provides a structured way to interact with the business records,
 * including defining relationships with other models and handling data mutations.
 */
class Business extends Model
{
    use HasFactory, HasStableSlug, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * These fields can be safely filled via mass assignment (e.g., `Business::create([...])` or `->fill([...])->save()`).
     * It's a security feature in Laravel to prevent unintended attribute modifications.
     * Add any database column that you want to be mass assignable here.
     *
     * @var array
     */
    protected $fillable = [
        'type_id',          // Foreign key for the business type.
        'qr_link_id',       // Foreign key for associated QR link.
        'food_category_id', // Foreign key for the primary food category.
        'name',             // Name of the business.
        'slug',             // URL-friendly unique identifier for the business.
        'country',          // Country where the business is located.
        'city',             // City where the business is located.
        'description',      // Detailed description of the business.
        'meta_keywords',    //
        'logo',             // Path or URL to the business logo.
        'address',          // Physical address of the business.
        'iframe_url',       // URL for an embedded iframe (e.g., Google Maps).
        'open_hours',       // Business opening and closing hours.
        'status_mode',
        'services',         // Services offered by the business.
        'menu',             // Link or details about the business menu.
        'media_social',     // Links to the business's social media profiles.
        'location',         // General location text.
        'contact',          // Contact information (e.g., email, whatsapp).
        'latitude',         // Geographical latitude coordinate.
        'longitude',        // Geographical longitude coordinate.
        'unique_code',      // A unique identifier code for the business.
        'document',         // Path or reference to related documents.
        'order',            // Information related to ordering (e.g., ubereast, doordash).
        'reserve',          // Information related to reservations.
        'user_id',
        'partner_id',       // Delivery partner for this store's delivery orders (set by admin).
        'managed_by_admin', // Run by the admins (no owner needed, admins accept its orders, not claimable).
        'is_verified',
        'is_published',     // Listed on the public site (hidden stores can't be ordered from).
        'is_open',
        'orders_status',
        'shipping_type',
        'flat_rate',
        'per_km_rate',
        'per_km_unit',
        'supports_delivery',
        'supports_pickup',
        'is_virtual',
        'price_per_kg',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * This property defines how certain attributes should be converted when they are retrieved from
     * or set on the model. For example, 'array' means the attribute will be automatically
     * JSON encoded/decoded when interacting with the database.
     *
     * @var array
     */
    protected $casts = [
        'open_hours' => 'array',    // Casts 'open_hours' JSON string to a PHP array.
        'services' => 'array',    // Casts 'services' JSON string to a PHP array.
        'media_social' => 'array',    // Casts 'media_social' JSON string to a PHP array.
        'contact' => 'array',    // Casts 'contact' JSON string to a PHP array.
        'order' => 'array',    // Casts 'order' JSON string to a PHP array.
        'reserve' => 'array',    // Casts 'reserve' JSON string to a PHP array.
        'orders_status' => OrdersActivation::class,
        'managed_by_admin' => 'boolean',
        'is_published' => 'boolean',
        'shipping_type' => ShippingType::class,
        'payout_account_name' => 'encrypted',
        'payout_bsb' => 'encrypted',
        'payout_account_number' => 'encrypted',
    ];

    /**
     * Bank details are set only through the payouts page (forceFill) and never serialised.
     *
     * @var list<string>
     */
    protected $hidden = ['payout_account_name', 'payout_bsb', 'payout_account_number'];

    protected $appends = ['is_open'];

    public function hasPayoutDetails(): bool
    {
        return filled($this->payout_account_name) && filled($this->payout_bsb) && filled($this->payout_account_number);
    }

    /**
     * Bank account for display, e.g. "062-000 ••••4321".
     */
    public function maskedPayoutAccount(): ?string
    {
        if (! $this->hasPayoutDetails()) {
            return null;
        }

        $bsb = (string) $this->payout_bsb;

        return substr($bsb, 0, 3).'-'.substr($bsb, 3).' ••••'.substr((string) $this->payout_account_number, -4);
    }

    /** @return HasMany<Payout, $this> */
    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class);
    }

    /**
     * Set up to take online orders (approved and offering pickup or
     * delivery). Opening hours are separate: see is_open.
     */
    public function getTakesOnlineOrdersAttribute(): bool
    {
        return $this->is_published !== false
            && $this->orders_status === OrdersActivation::Approved
            && ($this->supports_delivery || $this->supports_pickup);
    }

    /**
     * Businesses listed on the public site.
     *
     * @param  Builder<Business>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('businesses.is_published', true);
    }

    /**
     * @param  Builder<Business>  $query
     */
    public function scopeTakingOnlineOrders(Builder $query): void
    {
        $query->where('is_published', true)
            ->where('orders_status', OrdersActivation::Approved->value)
            ->where(fn ($q) => $q->where('supports_delivery', true)->orWhere('supports_pickup', true));
    }

    /**
     * Whether the business is open right now (in the marketplace time zone).
     *
     * manual_open / manual_closed override the schedule. In auto mode a
     * business that has not entered any opening hours counts as open (so it
     * can still take orders); otherwise today's "HH:MM - HH:MM" entry decides,
     * including hours that run past midnight. A missing day or "closed" means
     * closed, and an unreadable entry never breaks the page.
     */
    public function getIsOpenAttribute(): bool
    {
        if ($this->status_mode === 'manual_open') {
            return true;
        }

        if ($this->status_mode === 'manual_closed') {
            return false;
        }

        $hours = is_array($this->open_hours) ? array_filter($this->open_hours) : [];

        if ($hours === []) {
            return true;
        }

        $now = Carbon::now((string) config('marketplace.timezone'));
        $schedule = (string) ($hours[$now->format('l')] ?? '');

        if ($schedule === '' || preg_match('/closed|tutup/i', $schedule)) {
            return false;
        }

        if (! preg_match('/(\d{1,2})[.:](\d{2})\s*-\s*(\d{1,2})[.:](\d{2})/', $schedule, $m)) {
            return false;
        }

        $open = sprintf('%02d:%02d', $m[1], $m[2]);
        $close = sprintf('%02d:%02d', $m[3], $m[4]);
        $current = $now->format('H:i');

        return $close > $open
            ? $current >= $open && $current <= $close
            : $current >= $open || $current <= $close; // overnight, e.g. 18:00 - 02:00
    }

    /**
     * Get the galleries associated with the business.
     *
     * Defines a one-to-many relationship where a Business can have many GalleryBusiness entries.
     * The foreign key 'business_id' on the 'gallery_businesses' table is used to link them.
     *
     * @return HasMany<GalleryBusiness, $this>
     */
    public function galleries(): HasMany
    {
        return $this->hasMany(GalleryBusiness::class, 'business_id');
    }

    /**
     * Get the testimonials associated with the business.
     *
     * Defines a one-to-many relationship where a Business can have many Testimonial entries.
     * The foreign key 'business_id' on the 'testimonials' table is used to link them.
     *
     * @return HasMany<Testimonial, $this>
     */
    public function testimonials(): HasMany
    {
        return $this->hasMany(Testimonial::class, 'business_id');
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Get the products associated with the business.
     *
     * Defines a one-to-many relationship where a Business can have many Product entries.
     * By default, Laravel assumes the foreign key 'business_id' on the 'products' table.
     *
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * A tel: or WhatsApp link for the first phone contact, if the business listed one.
     */
    public function phoneLink(): ?string
    {
        foreach ($this->contact ?? [] as $contact) {
            if (! is_array($contact)) {
                continue;
            }

            $digits = preg_replace('/[^\d+]/', '', (string) ($contact['details'] ?? ''));
            if ($digits === '') {
                continue;
            }

            if (($contact['type'] ?? null) === 'telp') {
                return 'tel:'.$digits;
            }

            if (($contact['type'] ?? null) === 'wa') {
                return 'https://wa.me/'.ltrim($digits, '+');
            }
        }

        return null;
    }

    /**
     * Get the type of the business.
     *
     * Defines a many-to-one (inverse of one-to-many) relationship where a Business belongs to one Type.
     * The foreign key 'type_id' on the 'businesses' table links to the 'types' table.
     *
     * @return BelongsTo<Type, $this>
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(Type::class, 'type_id');
    }

    /**
     * Get the food categories associated with the business.
     *
     * Defines a many-to-many relationship where a Business can belong to many FoodCategories,
     * and a FoodCategory can belong to many Businesses.
     * The relationship is managed via a pivot table 'business_food_category'.
     * 'business_id' is the foreign key for this model on the pivot table.
     * 'food_category_id' is the foreign key for the related model on the pivot table.
     *
     * @return BelongsToMany<FoodCategory, $this>
     */
    public function food_categories(): BelongsToMany
    {
        return $this->belongsToMany(FoodCategory::class, 'business_food_category', 'business_id', 'food_category_id');
    }

    /**
     * Get the QR Link associated with the business.
     *
     * Defines a many-to-one (inverse of one-to-many) relationship where a Business belongs to one QrLink.
     * By default, Laravel assumes the foreign key 'qr_link_id' on the 'businesses' table.
     *
     * @return BelongsTo<QrLink, $this>
     */
    public function qrLink(): BelongsTo
    {
        return $this->belongsTo(QrLink::class);
    }

    /**
     * Get the average rating of the business based on its associated testimonials.
     *
     * This is an Eloquent "Accessor". When you try to access `$business->average_rating`,
     * this method will be automatically called to calculate and return the value.
     * It sums up all 'rating' values from related testimonials and divides by the count.
     * Returns 0 if there are no testimonials to avoid division by zero.
     */
    public function getAverageRatingAttribute(): float
    {
        // Calculates the average rating from testimonials.
        // The `?? 0` ensures that if there are no testimonials (and thus `avg()` returns null),
        // the method returns 0 instead.
        return $this->testimonials->avg('rating') ?? 0;
    }

    /**
     * Accessor to calculate the completeness status of the business profile.
     * This method evaluates several key attributes and relationships to determine
     * how complete the business's information is, returning a human-readable status string.
     *
     * @return string The completeness status (e.g., 'Complete', 'Good', 'Incomplete', 'Needs Work').
     */
    public function getCompletenessStatusAttribute(): string
    {
        // Initialize a score counter for completed fields.
        $score = 0;
        // Define the total number of criteria used to determine completeness.
        $total = 8;

        // Check if the 'name' attribute is filled.
        if ($this->name) {
            $score++;
        }

        // Check if the 'address' attribute is filled.
        if ($this->address) {
            $score++;
        }

        // Check if the 'type_id' attribute (indicating a business type is assigned) is filled.
        if ($this->type_id) {
            $score++;
        }

        // Check if the 'contact' attribute is an array and contains at least one entry.
        // The 'contact' attribute is likely stored as JSON in the database and cast to an array.
        if (is_array($this->contact) && count($this->contact) > 0) {
            $score++;
        }

        // Check if the 'logo' attribute (presumably a path to an image) is filled.
        if ($this->logo) {
            $score++;
        }

        // Check if the 'description' attribute is filled.
        if ($this->description) {
            $score++;
        }

        // Check if the 'open_hours' attribute is an array and contains at least one entry.
        // Similar to 'contact', this is likely a JSON-cast array.
        if (is_array($this->open_hours) && count($this->open_hours) > 0) {
            $score++;
        }

        // Check if the business has any related products.
        // The 'products()' method refers to an Eloquent relationship (e.g., hasMany).
        if ($this->products()->count() > 0) {
            $score++;
        }

        // Calculate the percentage of completeness based on the score and total criteria.
        $percentage = ($score / $total) * 100;

        // Determine the completeness status string based on the calculated percentage.
        // 'match (true)' is used for cleaner conditional logic similar to a switch statement.
        return match (true) {
            $percentage >= 90 => 'Complete',     // 90% or more: Complete
            $percentage >= 70 => 'Good',         // 70% to 89%: Good
            $percentage >= 50 => 'Incomplete',   // 50% to 69%: Incomplete
            default => 'Needs Work'              // Less than 50%: Needs Work
        };
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The delivery partner that delivers this store's delivery orders, if any.
     *
     * @return BelongsTo<User, $this>
     */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'partner_id');
    }

    public function productOptionGroups()
    {
        return $this->hasMany(ProductOptionGroup::class);
    }

    /** @return HasMany<Category, $this> */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function optionGroups()
    {
        return $this->hasMany(ProductOptionGroup::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Kalau bisnis ini virtual → punya banyak pickup location
    /** @return BelongsToMany<Business, $this> */
    public function pickupLocations(): BelongsToMany
    {
        return $this->belongsToMany(
            Business::class,          // relasi balik ke Business juga
            'virtual_pickup_locations',
            'virtual_business_id',    // FK dari bisnis virtual
            'pickup_business_id'      // FK dari bisnis fisik
        );
    }

    // Kalau bisnis ini fisik → bisa jadi pickup location untuk banyak bisnis virtual
    public function virtualBusinesses()
    {
        return $this->belongsToMany(
            Business::class,
            'virtual_pickup_locations',
            'pickup_business_id',
            'virtual_business_id'
        );
    }

    protected function slugSource(): string
    {
        return (string) $this->name;
    }
}
