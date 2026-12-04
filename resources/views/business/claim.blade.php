@php
    $listings = $businesses->map(fn ($business) => [
        'id' => $business->id,
        'name' => $business->name,
        'address' => trim(collect([$business->address, $business->city])->filter()->unique()->implode(', ')),
        'type' => $business->type?->title,
        'logo' => $business->logo ? asset('storage/'.$business->logo) : null,
    ])->values();
@endphp

<x-layouts.public title="Claim your business" description="Already listed on Taste of Indonesia? Claim your business to manage its page and take online orders.">
    <section class="mx-auto max-w-5xl px-4 py-16">
        <x-business.start-selling active="claim" :pending-business="$pendingBusiness" :pending-claim="$pendingClaim" />

        @unless ($pendingBusiness || $pendingClaim)
            <div class="mt-10 grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_18rem] lg:items-start">
                <form method="POST" action="{{ route('business.claim.store') }}" class="card p-8"
                      x-data="{
                          listings: @js($listings),
                          query: '',
                          selected: @js((int) old('business_id') ?: null),
                          get results() {
                              const q = this.query.trim().toLowerCase();
                              return q ? this.listings.filter((b) => (b.name + ' ' + b.address).toLowerCase().includes(q)) : this.listings;
                          },
                          get choice() { return this.listings.find((b) => b.id === this.selected) ?? null },
                      }">
                    <input type="hidden" name="business_id" :value="selected ?? ''">

                    <h2 class="text-2xl font-bold">Find your business</h2>
                    <p class="mt-1 text-sm text-ink-muted">These listings don't have an owner yet. Pick yours and our team will verify that you run it.</p>
                    @if ($errors->has('business_id'))<p class="mt-3 text-sm text-red-600">{{ $errors->first('business_id') }}</p>@endif

                    <label class="relative mt-6 block">
                        <span class="sr-only">Search by name or address</span>
                        <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-ink-muted"></i>
                        <input type="search" x-model="query" placeholder="Search by name or address" class="input pl-11">
                    </label>

                    <ul class="mt-4 max-h-96 divide-y divide-ink/5 overflow-y-auto rounded-2xl border border-ink/10" role="listbox" aria-label="Unclaimed businesses">
                        <template x-for="business in results" :key="business.id">
                            <li>
                                <button type="button" @click="selected = business.id" role="option" :aria-selected="selected === business.id"
                                        class="flex w-full items-center gap-3 px-4 py-3 text-left transition hover:bg-sand"
                                        :class="selected === business.id && 'bg-brand-50 hover:bg-brand-50'">
                                    <span class="grid h-10 w-10 shrink-0 place-items-center overflow-hidden rounded-xl bg-sand font-display font-bold text-brand-600">
                                        <template x-if="business.logo"><img :src="business.logo" alt="" class="h-full w-full object-cover" x-on:error="business.logo = null"></template>
                                        <span x-show="!business.logo" x-text="business.name.charAt(0).toUpperCase()"></span>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate font-semibold" x-text="business.name"></span>
                                        <span class="block truncate text-xs text-ink-muted" x-text="[business.type, business.address].filter(Boolean).join(' · ')"></span>
                                    </span>
                                    <i class="fa-solid fa-circle-check text-brand-500" x-show="selected === business.id"></i>
                                </button>
                            </li>
                        </template>
                        <li x-show="results.length === 0" class="px-4 py-8 text-center text-sm text-ink-muted">
                            No unclaimed business matches “<span x-text="query"></span>”.
                            <a href="{{ route('business.register') }}" class="font-semibold text-brand-600 hover:underline">Register it instead</a>.
                        </li>
                    </ul>

                    <div class="mt-6 flex flex-col-reverse items-center gap-3 border-t border-ink/5 pt-6 sm:flex-row sm:justify-between">
                        <p class="text-sm text-ink-muted" x-show="choice">Claiming <span class="font-semibold text-ink" x-text="choice?.name"></span></p>
                        <p class="text-sm text-ink-muted" x-show="!choice">Select a business to continue.</p>
                        <button type="submit" class="btn-primary w-full sm:w-auto" :disabled="!choice">Send claim request</button>
                    </div>
                    @csrf
                </form>

                @include('business.partials.selling-benefits')
            </div>
        @endunless
    </section>
</x-layouts.public>
