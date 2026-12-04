<x-layouts.public title="Your profile">
    <section class="mx-auto max-w-2xl px-4 py-16">
        <h1 class="text-4xl font-bold">Your profile</h1>
        <p class="mt-2 text-ink-muted">Signed in as {{ $user->email }}</p>

        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="card mt-8 space-y-6 p-8">
            @csrf

            <div class="flex items-center gap-5">
                <div class="relative grid h-20 w-20 shrink-0 place-items-center overflow-hidden rounded-full bg-brand-100 font-display text-3xl font-bold text-brand-600">
                    {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}
                    @if ($user->profile_image)
                        <img src="{{ asset('storage/'.$user->profile_image) }}" alt="" class="absolute inset-0 h-full w-full object-cover" onerror="this.remove()">
                    @endif
                </div>
                <div class="flex-1">
                    <x-form.input name="profile_picture" label="Profile photo" type="file" accept="image/jpeg,image/png,image/gif"
                                  class="file:mr-3 file:rounded-full file:border-0 file:bg-sand file:px-4 file:py-2 file:text-sm file:font-medium" hint="JPG, PNG or GIF, up to 2 MB." />
                </div>
            </div>

            <x-form.input name="username" label="Display name" :value="$user->name" autocomplete="name" required />
            <div class="grid gap-6 sm:grid-cols-2">
                <x-form.input name="contact" label="Phone" type="tel" :value="$user->contact" autocomplete="tel" required />
                <x-form.input name="address" label="Delivery address" :value="$user->address" autocomplete="street-address" required />
            </div>

            <fieldset class="space-y-4 border-t border-ink/5 pt-6">
                <legend class="text-sm font-semibold">Change password <span class="font-normal text-ink-muted">(leave blank to keep the current one)</span></legend>
                <div class="grid gap-6 sm:grid-cols-2">
                    <x-form.input name="password" label="New password" type="password" autocomplete="new-password" />
                    <x-form.input name="password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" />
                </div>
            </fieldset>

            <div class="flex justify-end">
                <button type="submit" class="btn-primary">Save changes</button>
            </div>
        </form>
    </section>
</x-layouts.public>
