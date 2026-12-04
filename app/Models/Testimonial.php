<?php

namespace App\Models; // Defines the namespace of this model, following Laravel's MVC structure

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model; // Imports the base Eloquent Model class
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

// <- ini harus ada

class Testimonial extends Model
{
    use HasFactory;

    // Specifies the attributes that are mass assignable
    protected $fillable = [
        'order_id',
        'business_id',
        'testimonial_user_id',
        'user_id',
        'name',
        'description',
        'rating',
        'image_url',
        'image_url_product',
        'publishedAtDate',
        'reply',
        'replied_at',
        'replied_by',
    ];

    /**
     * Define a relationship where a testimonial belongs to a business.
     * This means that each testimonial is associated with a single business.
     *
     * @return BelongsTo
     */
    public function business()
    {
        return $this->belongsTo(Business::class); // Defines a one-to-many inverse relationship
    }

    /**
     * Define a relationship where a testimonial belongs to a testimonial user.
     * This means that each testimonial is associated with a single user who gave the review.
     *
     * @return BelongsTo
     */
    public function testimonial_user()
    {
        return $this->belongsTo(TestimonialUser::class, 'testimonial_user_id'); // Defines a one-to-many inverse relationship with a custom foreign key
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function replier()
    {
        return $this->belongsTo(User::class, 'replied_by');
    }

    public function likes()
    {
        return $this->hasMany(TestimonialLike::class);
    }

    public function getLikesCountAttribute()
    {
        return $this->likes()->count();
    }

    // app/Models/Testimonial.php
    public function getPhotoUrlAttribute()
    {
        if ($this->image_url) {
            return $this->image_url;
        }

        if ($this->testimonial_user && $this->testimonial_user->profile_picture) {
            return Storage::url($this->testimonial_user->profile_picture);
        }

        return asset('assets/images/testimonials/profile.png');
    }

    public function images()
    {
        return $this->hasMany(TestimonialImage::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Where the review came from, for its label on the store page:
     * "verified" (from a delivered order), "google" (imported Google review)
     * or "community" (older free-form testimonial).
     */
    public function getSourceAttribute(): string
    {
        return match (true) {
            $this->order_id !== null => 'verified',
            $this->testimonial_user_id !== null || filled($this->publishedAtDate) && $this->user_id === null => 'google',
            default => 'community',
        };
    }
}
