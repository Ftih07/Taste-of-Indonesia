<x-layouts.public title="Sign in">
    <x-auth-card title="Welcome back" subtitle="Sign in to order, track deliveries and manage your business.">
        <form method="POST" action="{{ route('login') }}" class="space-y-5">
            @csrf
            {{-- The field is named "username" for backwards compatibility; it holds the email. --}}
            <x-form.input name="username" label="Email address" type="text" inputmode="email" autocomplete="username" placeholder="name@example.com" required autofocus />
            <x-form.input name="password" label="Password" type="password" autocomplete="current-password" required />
            <p class="-mt-3 text-right text-sm"><a href="{{ route('password.request') }}" class="font-medium text-brand-600 hover:underline">Forgot password?</a></p>

            <label class="flex items-center gap-2 text-sm text-ink-soft">
                <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="rounded text-brand-500 focus:ring-brand-500">
                Keep me signed in
            </label>

            <button type="submit" class="btn-primary w-full">Sign in</button>
        </form>

        <div class="my-6 flex items-center gap-3 text-xs text-ink-muted">
            <span class="h-px flex-1 bg-ink/10"></span>or<span class="h-px flex-1 bg-ink/10"></span>
        </div>

        <a href="{{ route('google.redirect') }}" class="btn-secondary w-full"><i class="fa-brands fa-google"></i>Continue with Google</a>

        <x-slot:footer>
            New here? <a href="{{ route('register') }}" class="font-semibold text-brand-600 hover:underline">Create an account</a>
            <span class="mt-2 block">Delivery partner? <a href="{{ route('partner.login') }}" class="font-semibold text-brand-600 hover:underline">Courier sign in</a></span>
            @if (config('app.demo'))
                <div class="mt-6 rounded-2xl bg-white p-4 text-left text-xs text-ink-soft shadow-card">
                    <p class="font-semibold text-ink">Demo accounts (password <span class="font-mono">{{ \Database\Seeders\DemoSeeder::PASSWORD }}</span>)</p>
                    <ul class="mt-2 space-y-1">
                        <li><span class="font-mono">customer@demo.test</span>: orders, tracking, reviews</li>
                        <li><span class="font-mono">seller@demo.test</span>: seller dashboard</li>
                        <li><span class="font-mono">courier@demo.test</span>: courier portal</li>
                        <li><span class="font-mono">admin@demo.test</span>: admin panel at <a href="{{ url('/admin') }}" class="text-brand-600 underline">/admin</a></li>
                    </ul>
                </div>
            @endif
        </x-slot:footer>
    </x-auth-card>
</x-layouts.public>
