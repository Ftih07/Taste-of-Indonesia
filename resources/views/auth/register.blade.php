<x-layouts.public title="Create an account">
    <x-auth-card title="Create your account" subtitle="Order from Indonesian businesses near you, or list your own.">
        <form method="POST" action="{{ route('register') }}" class="space-y-5">
            @csrf
            <x-form.input name="username" label="Email address" type="email" autocomplete="email" placeholder="name@example.com" required autofocus
                          hint="You sign in with this email, and we send a link to confirm it before your first order." />
            <x-form.input name="password" label="Password" type="password" autocomplete="new-password" required
                          hint="At least 8 characters, with letters and numbers." />
            <x-form.input name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" required />

            <details class="rounded-xl bg-sand px-4 py-3 text-sm" @if (old('address') || old('contact')) open @endif>
                <summary class="cursor-pointer font-medium">Delivery details <span class="font-normal text-ink-muted">(optional, you can add them later)</span></summary>
                <div class="mt-4 space-y-4">
                    <x-form.input name="contact" label="Phone" type="tel" autocomplete="tel" />
                    <x-form.input name="address" label="Address" autocomplete="street-address" />
                </div>
            </details>

            <button type="submit" class="btn-primary w-full">Create account</button>
            <p class="text-center text-xs text-ink-muted">By creating an account you agree to the <a href="{{ route('legal.terms') }}" class="font-medium text-brand-600 hover:underline">terms of use</a> and <a href="{{ route('legal.privacy') }}" class="font-medium text-brand-600 hover:underline">privacy policy</a>.</p>
        </form>

        <div class="my-6 flex items-center gap-3 text-xs text-ink-muted">
            <span class="h-px flex-1 bg-ink/10"></span>or<span class="h-px flex-1 bg-ink/10"></span>
        </div>
        <a href="{{ route('google.redirect') }}" class="btn-secondary w-full"><i class="fa-brands fa-google"></i>Sign up with Google</a>

        <x-slot:footer>
            Already have an account? <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:underline">Sign in</a>
        </x-slot:footer>
    </x-auth-card>
</x-layouts.public>
