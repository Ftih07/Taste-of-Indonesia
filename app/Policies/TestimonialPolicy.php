<?php

namespace App\Policies;

use App\Models\Testimonial;
use App\Models\User;
use App\Policies\Concerns\OwnedByUsersBusiness;

class TestimonialPolicy
{
    use OwnedByUsersBusiness;

    public function update(User $user, Testimonial $testimonial): bool
    {
        return $user->id === $testimonial->user_id;
    }

    public function delete(User $user, Testimonial $testimonial): bool
    {
        return $user->id === $testimonial->user_id;
    }

    /**
     * Only the owner of the reviewed business can reply.
     */
    public function reply(User $user, Testimonial $testimonial): bool
    {
        return $this->ownsBusinessOf($user, $testimonial);
    }
}
