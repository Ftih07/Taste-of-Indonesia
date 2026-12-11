<x-layouts.public title="Forgot password">
    <x-auth-card title="Forgot your password?" subtitle="Enter the email you use on Taste of Indonesia and we'll send you a link to choose a new one.">
        <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
            @csrf
            <x-form.input name="email" label="Email" type="email" autocomplete="email" required autofocus />
            <button type="submit" class="btn-primary w-full"><i class="fa-solid fa-paper-plane"></i>Send reset link</button>
        </form>

        <x-slot:footer>
            Remembered it? <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:underline">Back to sign in</a>
            <span class="mt-2 block">Signed up with Google? You can always use <a href="{{ route('google.redirect') }}" class="font-semibold text-brand-600 hover:underline">Continue with Google</a>.</span>
        </x-slot:footer>
    </x-auth-card>
</x-layouts.public>
