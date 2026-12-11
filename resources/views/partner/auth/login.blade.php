<x-layouts.public title="Courier sign in">
    <x-auth-card title="Courier sign in" subtitle="For Taste of Indonesia delivery partners: see your deliveries and update them on the road.">
        <form method="POST" action="{{ route('partner.login.submit') }}" class="space-y-5">
            @csrf
            {{-- The field is named "username" for backwards compatibility; it holds the email. --}}
            <x-form.input name="username" label="Email" type="text" autocomplete="username" required autofocus />
            <x-form.input name="password" label="Password" type="password" autocomplete="current-password" required />
            <p class="-mt-3 text-right text-sm"><a href="{{ route('password.request') }}" class="font-medium text-brand-600 hover:underline">Forgot password?</a></p>

            <label class="flex items-center gap-2 text-sm text-ink-soft">
                <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="rounded text-brand-500 focus:ring-brand-500">
                Keep me signed in
            </label>

            <button type="submit" class="btn-primary w-full"><i class="fa-solid fa-motorcycle"></i>Sign in</button>
        </form>

        <x-slot:footer>
            Courier accounts are created by the Taste of Indonesia team.
            <span class="mt-2 block">Ordering food? <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:underline">Customer sign in</a></span>
        </x-slot:footer>
    </x-auth-card>
</x-layouts.public>
