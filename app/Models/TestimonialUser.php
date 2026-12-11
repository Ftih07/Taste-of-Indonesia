<?php

namespace App\Models; // Defines the namespace of this model, following Laravel's MVC structure

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Imports the base Eloquent Model class

/**
 * Author of a testimonial imported from Google reviews (legacy; not a login account).
 */
class TestimonialUser extends Model
{
    // Specifies the attributes that are mass assignable
    protected $fillable = ['username', 'password', 'profile_picture'];

    // Hides sensitive attributes from being exposed, such as in API responses
    protected $hidden = ['password'];

    /**
     * Define a relationship where a TestimonialUser has many testimonials.
     * This means that each user can create multiple testimonials.
     *
     * @return HasMany
     */
    public function testimonials()
    {
        return $this->hasMany(Testimonial::class, 'testimonial_user_id'); // Defines a one-to-many relationship
    }
}
