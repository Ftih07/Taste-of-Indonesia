<x-layouts.public title="Confirm your email">
    <x-auth-card title="Confirm your email" subtitle="One last step before you can check out or list a business.">
        <div class="space-y-5 text-sm text-ink-soft">
            <p class="flex gap-3 rounded-xl bg-sand px-4 py-3">
                <i class="fa-solid fa-envelope-open-text mt-0.5 text-brand-500" aria-hidden="true"></i>
                <span>We sent a link to <strong class="text-ink">{{ auth()->user()->email }}</strong>. Open it to confirm the address. It can take a minute, and might land in your spam folder.</span>
            </p>
            <p>Until then you can keep browsing and filling your cart.</p>

            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="btn-primary w-full"><i class="fa-solid fa-paper-plane"></i>Send the link again</button>
            </form>
            <a href="{{ route('tokorestoran') }}" class="btn-secondary w-full">Keep browsing</a>
        </div>

        <x-slot:footer>
            Wrong address? Sign out and create the account again with the right one.
        </x-slot:footer>
    </x-auth-card>
</x-layouts.public>
