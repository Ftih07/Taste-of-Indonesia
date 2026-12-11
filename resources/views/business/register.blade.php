<x-layouts.public title="Register your business" description="List your Indonesian restaurant or grocery shop on Taste of Indonesia and start taking online orders.">
    <section class="mx-auto max-w-5xl px-4 py-16">
        <x-business.start-selling active="register" :pending-business="$pendingBusiness" :pending-claim="$pendingClaim" />

        @unless ($pendingBusiness || $pendingClaim)
            <div class="mt-10 grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_18rem] lg:items-start">
                <form method="POST" action="{{ route('business.register.store') }}" enctype="multipart/form-data" class="card space-y-6 p-8"
                      x-data="{ logo: null }">
                    <div>
                        <h2 class="text-2xl font-bold">Tell us about your business</h2>
                        <p class="mt-1 text-sm text-ink-muted">You can add your menu, photos, opening hours and delivery settings from your dashboard after approval.</p>
                    </div>

                    <x-form.input name="name" label="Business name" required maxlength="255" placeholder="e.g. Warung Sari Rasa" />

                    <div>
                        <label for="type_id" class="block text-sm font-medium">Type of business</label>
                        <select id="type_id" name="type_id" required @class(['input mt-1.5', 'border-red-400' => $errors->has('type_id')])>
                            <option value="">Choose one</option>
                            @foreach ($types as $type)
                                <option value="{{ $type->id }}" @selected((string) old('type_id') === (string) $type->id)>{{ $type->title }}</option>
                            @endforeach
                        </select>
                        @if ($errors->has('type_id'))<p class="mt-1.5 text-sm text-red-600">{{ $errors->first('type_id') }}</p>@endif
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-medium">Description <span class="font-normal text-ink-muted">(optional)</span></label>
                        <textarea id="description" name="description" rows="4" maxlength="2000" class="input mt-1.5"
                                  placeholder="What do you serve or sell? What makes it special?">{{ old('description') }}</textarea>
                        @if ($errors->has('description'))<p class="mt-1.5 text-sm text-red-600">{{ $errors->first('description') }}</p>@endif
                    </div>

                    <div class="border-t border-ink/5 pt-6">
                        <fieldset class="space-y-4">
                            <legend class="text-sm font-semibold">Location</legend>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <x-form.input name="country" label="Country" value="Australia" maxlength="100" />
                                <x-form.input name="city" label="City" maxlength="100" placeholder="e.g. Melbourne" />
                            </div>
                            <x-form.input name="address" label="Street address" maxlength="255" placeholder="e.g. 12 Swanston St, Melbourne VIC 3000" autocomplete="street-address" />
                            <x-form.input name="location" label="Google Maps link" type="url" maxlength="500" placeholder="https://maps.google.com/…"
                                          hint="Optional. Helps customers find you." />
                        </fieldset>
                    </div>

                    <div class="border-t border-ink/5 pt-6">
                        <label for="logo" class="block text-sm font-medium">Logo <span class="font-normal text-ink-muted">(optional)</span></label>
                        <div class="mt-1.5 flex items-center gap-4">
                            <span class="grid h-16 w-16 shrink-0 place-items-center overflow-hidden rounded-2xl bg-sand text-ink-muted">
                                <template x-if="logo"><img :src="logo" alt="Logo preview" class="h-full w-full object-cover"></template>
                                <i x-show="!logo" class="fa-regular fa-image text-xl"></i>
                            </span>
                            <input id="logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp"
                                   x-on:change="logo = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                                   class="input file:mr-3 file:rounded-full file:border-0 file:bg-sand file:px-4 file:py-2 file:text-sm file:font-medium">
                        </div>
                        <p class="mt-1.5 text-xs text-ink-muted">JPG, PNG or WebP, up to 5 MB.</p>
                        @if ($errors->has('logo'))<p class="mt-1.5 text-sm text-red-600">{{ $errors->first('logo') }}</p>@endif
                    </div>

                    <div class="flex flex-col-reverse items-center gap-3 border-t border-ink/5 pt-6 sm:flex-row sm:justify-between">
                        <p class="text-xs text-ink-muted"><i class="fa-solid fa-shield-halved mr-1"></i>We verify every business within 1–2 business days.</p>
                        <button type="submit" class="btn-primary w-full sm:w-auto">Submit for review</button>
                    </div>
                    @csrf
                </form>

                @include('business.partials.selling-benefits')
            </div>
        @endunless
    </section>
</x-layouts.public>
