<x-layouts.public title="Choose a new password">
    <x-auth-card title="Choose a new password" subtitle="At least 8 characters, with letters and numbers. You'll sign in with it from now on.">
        <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <x-form.input name="email" label="Email" type="email" :value="$email" autocomplete="email" required />
            <x-form.input name="password" label="New password" type="password" autocomplete="new-password" required autofocus />
            <x-form.input name="password_confirmation" label="Repeat the new password" type="password" autocomplete="new-password" required />
            <button type="submit" class="btn-primary w-full">Save new password</button>
        </form>

        <x-slot:footer>
            Link expired? <a href="{{ route('password.request') }}" class="font-semibold text-brand-600 hover:underline">Send a new one</a>
        </x-slot:footer>
    </x-auth-card>
</x-layouts.public>
