<x-layouts.public title="Delete your account">
    <section class="mx-auto max-w-2xl px-4 py-16">
        <a href="{{ route('profile.edit') }}" class="text-sm font-semibold text-ink-soft hover:text-ink"><i class="fa-solid fa-arrow-left mr-1"></i>Back to your profile</a>
        <h1 class="mt-4 text-4xl font-bold">Delete your account</h1>
        <p class="mt-2 text-ink-muted">Signed in as {{ $user->email }}</p>

        <div class="card mt-8 space-y-6 p-8">
            <div>
                <h2 class="text-lg font-bold">What happens</h2>
                <ul class="mt-3 space-y-2 text-sm text-ink-soft">
                    <li class="flex gap-3"><i class="fa-solid fa-user-slash mt-0.5 w-4 text-red-500"></i>You are signed out and can't sign in again with this account. Your name, email, phone, address and photo are erased.</li>
                    <li class="flex gap-3"><i class="fa-solid fa-trash mt-0.5 w-4 text-red-500"></i>Your carts, notifications and likes are deleted.</li>
                    <li class="flex gap-3"><i class="fa-solid fa-receipt mt-0.5 w-4 text-ink-muted"></i>Past orders are kept without your details, because the law requires us to keep sales records. Reviews you wrote stay, shown as "Deleted user".</li>
                    @if ($business)
                        <li class="flex gap-3"><i class="fa-solid fa-store mt-0.5 w-4 text-ink-muted"></i><span><strong>{{ $business->name }}</strong> is released: it gets no owner and is hidden from the site until our team hands it over or closes it. Any payout still owed to it is settled by our team.</span></li>
                    @endif
                </ul>
                <p class="mt-4 text-sm font-semibold text-red-700">This can't be undone.</p>
            </div>

            @if ($blockers)
                <div class="rounded-2xl bg-saffron/20 px-5 py-4 text-sm text-ink" role="alert">
                    <p class="font-semibold">You can't delete your account yet:</p>
                    <ul class="mt-1 list-disc pl-5">
                        @foreach ($blockers as $blocker)
                            <li>{{ $blocker }}</li>
                        @endforeach
                    </ul>
                </div>
            @else
                <form method="POST" action="{{ route('account.destroy') }}" class="space-y-4 border-t border-ink/5 pt-6" x-data="{ typed: '' }">
                    @csrf
                    @method('DELETE')
                    <label class="block text-sm font-semibold" for="email">Type <span class="font-mono">{{ $user->email }}</span> to confirm</label>
                    <input id="email" name="email" type="email" x-model="typed" class="input" autocomplete="off" required>
                    @error('email')
                        <p class="text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    <button type="submit" class="btn w-full bg-red-600 text-white hover:bg-red-700 disabled:opacity-50"
                            :disabled="typed.trim().toLowerCase() !== @js(mb_strtolower($user->email))">
                        <i class="fa-solid fa-user-slash"></i>Delete my account
                    </button>
                </form>
            @endif
        </div>
    </section>
</x-layouts.public>
