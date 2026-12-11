<x-layouts.public title="Register for Prosperity Expo 2025"
                  description="Register for Prosperity Expo 2025, the Indonesia–Australia trade and investment exhibition, as an exhibitor, sponsor or visitor."
                  :image="asset('assets/images/logo/IAPEX_Logo.png')">
    {{-- Event hero --}}
    <section class="bg-ink text-white">
        <div class="mx-auto flex max-w-5xl flex-col items-center px-4 py-16 text-center">
            <img src="{{ asset('assets/images/logo/IAPEX_Logo.png') }}" alt="Indonesia–Australia Prosperity Expo" class="h-20 w-auto rounded-2xl bg-white p-2">
            <p class="eyebrow mt-6 text-saffron">Indonesia–Australia trade &amp; investment exhibition</p>
            <h1 class="mt-2 text-4xl font-bold sm:text-5xl">Prosperity Expo 2025</h1>
            <p class="mt-3 max-w-xl text-white/70">Meet Indonesian and Australian businesses, discover new products and build partnerships for trade and investment.</p>
            <ul class="mt-6 flex flex-wrap justify-center gap-2 text-sm">
                <li class="badge bg-white/10 px-3 py-1 text-white">🇮🇩 Indonesia–Australia partnership 🇦🇺</li>
                <li class="badge bg-white/10 px-3 py-1 text-white"><i class="fa-solid fa-handshake"></i>Economic collaboration</li>
            </ul>
        </div>
    </section>

    <section class="mx-auto max-w-3xl px-4 py-12">
        <form method="POST" action="{{ route('prosperity-expo.store') }}" enctype="multipart/form-data" class="card space-y-8 p-8"
              x-data="{ type: @js(old('participant_type')), file: null }">
            <div>
                <h2 class="text-2xl font-bold">Register</h2>
                <p class="mt-1 text-sm text-ink-muted">Your QR ticket appears right after you submit. Fields marked * are required.</p>
            </div>

            @if ($errors->any())
                <div class="rounded-2xl bg-red-50 px-5 py-4 text-sm text-red-700 ring-1 ring-red-200" role="alert">
                    <p class="font-semibold">Please check the highlighted fields.</p>
                </div>
            @endif

            <fieldset>
                <legend class="text-sm font-semibold">How will you take part? *</legend>
                <div class="mt-3 grid gap-3 sm:grid-cols-3">
                    @foreach ($types as $value => [$label, $price, $text])
                        <label class="flex cursor-pointer flex-col rounded-2xl border-2 p-4 transition"
                               :class="type === @js($value) ? 'border-brand-500 bg-brand-50' : 'border-ink/10 hover:border-ink/20'">
                            <input type="radio" name="participant_type" value="{{ $value }}" x-model="type" required class="sr-only">
                            <span class="flex items-center justify-between font-semibold">{{ $label }}
                                <i class="fa-solid fa-circle-check text-brand-500" x-show="type === @js($value)"></i>
                            </span>
                            <span class="font-display text-xl font-bold text-brand-600">{{ $price }}</span>
                            <span class="mt-1 text-xs text-ink-muted">{{ $text }}</span>
                        </label>
                    @endforeach
                </div>
                @if ($errors->has('participant_type'))<p class="mt-1.5 text-sm text-red-600">{{ $errors->first('participant_type') }}</p>@endif
            </fieldset>

            <div class="border-t border-ink/5 pt-6">
                <fieldset class="space-y-4">
                    <legend class="text-sm font-semibold">About you</legend>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-form.input name="name" label="Full name *" required maxlength="255" autocomplete="name" />
                        <x-form.input name="position" label="Position / title *" required maxlength="255" autocomplete="organization-title" />
                        <x-form.input name="email" label="Email *" type="email" required maxlength="255" autocomplete="email" placeholder="you@company.com" />
                        <x-form.input name="contact" label="Phone / WhatsApp *" type="tel" required maxlength="50" autocomplete="tel" placeholder="+62 …" />
                    </div>
                </fieldset>
            </div>

            <div class="border-t border-ink/5 pt-6">
                <fieldset class="space-y-4">
                    <legend class="text-sm font-semibold">About your company</legend>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-form.input name="company_name" label="Company / brand *" required maxlength="255" autocomplete="organization" />
                        <x-form.input name="company_type" label="Industry *" required maxlength="255" placeholder="e.g. Food & beverage, Technology" />
                    </div>
                    <div>
                        <label for="product_description" class="block text-sm font-medium">Products or services *</label>
                        <textarea id="product_description" name="product_description" rows="4" required maxlength="3000"
                                  @class(['input mt-1.5', 'border-red-400' => $errors->has('product_description')])
                                  placeholder="What will you showcase or what are you looking for at the expo?">{{ old('product_description') }}</textarea>
                        @if ($errors->has('product_description'))<p class="mt-1.5 text-sm text-red-600">{{ $errors->first('product_description') }}</p>@endif
                    </div>
                    <x-form.input name="company_social_media_username" label="Social media" maxlength="255" placeholder="@yourbrand" hint="Optional. Instagram, LinkedIn, etc." />
                    <div>
                        <label for="company_profile" class="block text-sm font-medium">Company profile <span class="font-normal text-ink-muted">(optional)</span></label>
                        <label class="mt-1.5 flex cursor-pointer items-center gap-3 rounded-2xl border-2 border-dashed border-ink/15 px-4 py-4 text-sm text-ink-muted transition hover:border-brand-300 hover:bg-brand-50/50">
                            <i class="fa-solid fa-file-arrow-up text-xl text-brand-500"></i>
                            <span x-text="file ?? 'Upload a PDF or Word document (max 5 MB)'"></span>
                            <input id="company_profile" type="file" name="company_profile" accept=".pdf,.doc,.docx" class="sr-only"
                                   x-on:change="file = $event.target.files[0]?.name ?? null">
                        </label>
                        @if ($errors->has('company_profile'))<p class="mt-1.5 text-sm text-red-600">{{ $errors->first('company_profile') }}</p>@endif
                    </div>
                </fieldset>
            </div>

            <div class="border-t border-ink/5 pt-6">
                <button type="submit" class="btn-primary w-full !py-3 text-base"><i class="fa-solid fa-ticket"></i>Register and get my ticket</button>
            </div>
            @csrf
        </form>

        @include('prosperity-expo.partials.partners', ['class' => 'mt-12 text-center'])
    </section>
</x-layouts.public>
