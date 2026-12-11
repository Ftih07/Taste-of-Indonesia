<footer class="mt-24 bg-ink text-white/70">
    <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-4 lg:px-8">
        <div class="md:col-span-2">
            <a href="{{ route('home') }}" class="font-display text-2xl font-bold text-white"><span class="text-brand-400">Taste</span> of Indonesia</a>
            <p class="mt-4 max-w-md text-sm leading-relaxed">
                A directory and marketplace for Indonesian restaurants and grocery shops in Australia,
                supported by the Indonesian Culinary Association of Victoria and the Indonesian Trade Attaché in Canberra.
            </p>
        </div>

        <div>
            <h2 class="font-sans text-sm font-semibold uppercase tracking-wider text-white">Explore</h2>
            <ul class="mt-4 space-y-2 text-sm">
                <li><a href="{{ route('tokorestoran', ['type' => 'restaurant']) }}" class="hover:text-white">Restaurants</a></li>
                <li><a href="{{ route('tokorestoran', ['type' => 'shop']) }}" class="hover:text-white">Shops</a></li>
                <li><a href="{{ route('home') }}#calendar" class="hover:text-white">Events</a></li>
                <li><a href="{{ route('news.index') }}" class="hover:text-white">News</a></li>
            </ul>
        </div>

        <div>
            <h2 class="font-sans text-sm font-semibold uppercase tracking-wider text-white">For businesses</h2>
            <ul class="mt-4 space-y-2 text-sm">
                <li><a href="{{ route('business.register') }}" class="hover:text-white">List your business</a></li>
                <li><a href="{{ route('business.claim') }}" class="hover:text-white">Claim a listing</a></li>
                <li><a href="{{ route('home') }}#qna" class="hover:text-white">FAQ</a></li>
                <li><a href="{{ route('home') }}#contact" class="hover:text-white">Contact</a></li>
            </ul>
        </div>
    </div>
    <div class="border-t border-white/10">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-6 text-xs sm:px-6 lg:px-8">
            <p>© {{ now()->year }} Taste of Indonesia</p>
            <nav class="flex flex-wrap gap-x-5 gap-y-2" aria-label="Legal">
                <a href="{{ route('legal.terms') }}" class="hover:text-white">Terms</a>
                <a href="{{ route('legal.privacy') }}" class="hover:text-white">Privacy</a>
                <a href="{{ route('legal.refunds') }}" class="hover:text-white">Refunds</a>
                @if (config('app.demo'))
                    <a href="{{ route('demo.image-credits') }}" class="hover:text-white">Image credits</a>
                @endif
            </nav>
        </div>
    </div>
</footer>
