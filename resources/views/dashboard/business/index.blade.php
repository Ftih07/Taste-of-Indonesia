<x-layouts.dashboard title="Store profile">
    @php
        $sections = [
            'basics' => 'Basics',
            'location' => 'Location',
            'contact' => 'Contact',
            'hours' => 'Opening hours',
            'links' => 'Links',
            'photos' => 'Photos & menu',
            'team' => 'From our team',
        ];
        $selectedCategories = array_map('intval', old('food_categories', $business->food_categories->pluck('id')->all()));
        $services = old('services', $business->services ?? []);
        $withUid = fn (array $rows) => collect($rows)->values()->map(fn ($row, $i) => [...(array) $row, 'uid' => $i])->all();
        $platforms = [
            'order' => ['Menulog', 'DoorDash', 'UberEAST', 'Abacus', 'Fantuan', 'HungryPanda', 'Website'],
            'reserve' => ['OpenTable', 'Quandoo', 'Website'],
            'media_social' => ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'twitter' => 'X (Twitter)', 'website' => 'Website'],
        ];
    @endphp

    <x-dashboard.header title="Store profile" subtitle="Everything customers see on your store page.">
        <x-slot:actions>
            <a href="{{ route('business.show', $business->slug) }}" target="_blank" rel="noopener" class="btn-secondary"><i class="fa-solid fa-arrow-up-right-from-square"></i>View store page</a>
        </x-slot:actions>
    </x-dashboard.header>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[12rem_minmax(0,1fr)]">
        <nav class="hidden xl:block" aria-label="Sections">
            <ul class="sticky top-8 space-y-1 text-sm">
                @foreach ($sections as $id => $label)
                    <li><a href="#{{ $id }}" class="block rounded-lg px-3 py-2 text-ink-soft hover:bg-white hover:text-ink">{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>

        <div class="min-w-0 space-y-6">
            @if ($errors->any())
                <div class="rounded-2xl bg-red-50 px-5 py-4 text-sm text-red-700 ring-1 ring-red-200" role="alert">
                    <p class="font-semibold">Your changes weren't saved. Please fix:</p>
                    <ul class="mt-1 list-disc pl-5">
                        @foreach (array_unique($errors->all()) as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Visibility: listed on the public site or hidden (data kept, no orders). --}}
            <section @class(['card flex flex-wrap items-center justify-between gap-4 p-6', 'ring-2 ring-saffron' => ! $business->is_published])>
                <div class="min-w-0">
                    <h2 class="flex items-center gap-2 text-xl font-bold">
                        <i @class(['fa-solid', 'fa-eye text-brand-500' => $business->is_published, 'fa-eye-slash text-ink-muted' => ! $business->is_published])></i>
                        {{ $business->is_published ? 'Your store is listed' : 'Your store is hidden' }}
                    </h2>
                    <p class="mt-1 text-sm text-ink-muted">
                        {{ $business->is_published
                            ? 'Customers can find it in the directory, on the map and through search, and order online.'
                            : 'Only you and our team can open your store page. It is not in the directory or on the map, and it can\'t take orders.' }}
                    </p>
                </div>
                <form method="POST" action="{{ route('dashboard.business.visibility') }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="is_published" value="{{ $business->is_published ? 0 : 1 }}">
                    <button type="submit" @class(['btn-secondary' => $business->is_published, 'btn-primary' => ! $business->is_published])>
                        <i @class(['fa-solid', 'fa-eye-slash' => $business->is_published, 'fa-eye' => ! $business->is_published])></i>
                        {{ $business->is_published ? 'Hide my store' : 'List my store' }}
                    </button>
                </form>
            </section>

            <form id="profile" method="POST" action="{{ route('dashboard.business.update') }}" enctype="multipart/form-data" class="space-y-6"
                  x-data="businessProfile({
                      contacts: @js($withUid(old('contact', $business->contact ?: []))),
                      hours: @js($hours),
                      order: @js($withUid(old('order', $business->order ?? []))),
                      reserve: @js($withUid(old('reserve', $business->reserve ?? []))),
                      social: @js($withUid(old('media_social', $business->media_social ?? []))),
                      gallery: @js($business->galleries->map(fn ($g, $i) => ['id' => $g->id, 'title' => $g->title, 'url' => asset('storage/'.$g->image), 'uid' => $i])->values()),
                      lat: @js((string) old('latitude', $business->latitude)),
                      lng: @js((string) old('longitude', $business->longitude)),
                      logo: @js($business->logo ? asset('storage/'.$business->logo) : null),
                  })">
                @csrf
                @method('PUT')

                {{-- Basics --}}
                <section id="basics" class="card scroll-mt-8 space-y-5 p-6">
                    <h2 class="text-xl font-bold">Basics</h2>

                    <div class="flex items-center gap-5">
                        <label class="group relative grid h-24 w-24 shrink-0 cursor-pointer place-items-center overflow-hidden rounded-2xl border-2 border-dashed border-ink/15 bg-sand text-ink-muted hover:border-brand-300">
                            <img x-show="logo" :src="logo" alt="" class="absolute inset-0 h-full w-full object-cover" x-on:error="logo = null">
                            <i x-show="!logo" class="fa-regular fa-image text-2xl"></i>
                            <span class="absolute inset-x-0 bottom-0 bg-ink/60 py-0.5 text-center text-[11px] text-white opacity-0 transition group-hover:opacity-100">Change</span>
                            <input type="file" name="logo" accept="image/*" class="sr-only" x-on:change="const f = $event.target.files[0]; if (f) logo = URL.createObjectURL(f)">
                        </label>
                        <div class="text-sm">
                            <p class="font-medium">Logo</p>
                            <p class="text-ink-muted">Square image, up to 5 MB. Shown on your store page and in search results.</p>
                            @error('logo')<p class="mt-1 text-red-600">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <x-form.input name="name" label="Store name" :value="$business->name" required maxlength="255" />
                        <div>
                            <label for="type_id" class="block text-sm font-medium">Type of business</label>
                            <select id="type_id" name="type_id" required class="input mt-1.5">
                                @foreach ($types as $type)
                                    <option value="{{ $type->id }}" @selected((string) old('type_id', $business->type_id) === (string) $type->id)>{{ $type->title }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-medium">About your store</label>
                        <textarea id="description" name="description" rows="5" class="input mt-1.5" placeholder="Your story, your specialities, what makes your food special…">{{ old('description', $business->description) }}</textarea>
                    </div>

                    <fieldset>
                        <legend class="text-sm font-medium">Cuisine</legend>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($foodCategories as $category)
                                <label class="cursor-pointer">
                                    <input type="checkbox" name="food_categories[]" value="{{ $category->id }}" @checked(in_array($category->id, $selectedCategories, true)) class="peer sr-only">
                                    <span class="inline-flex rounded-full border border-ink/10 px-3 py-1.5 text-sm transition hover:border-ink/20 peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">{{ $category->title }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend class="text-sm font-medium">Services</legend>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach (['Dine In' => 'fa-utensils', 'Pickup' => 'fa-store', 'Delivery' => 'fa-truck'] as $service => $icon)
                                <label class="cursor-pointer">
                                    <input type="checkbox" name="services[]" value="{{ $service }}" @checked(in_array($service, $services, true)) class="peer sr-only">
                                    <span class="inline-flex items-center gap-2 rounded-full border border-ink/10 px-3 py-1.5 text-sm transition hover:border-ink/20 peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500"><i class="fa-solid {{ $icon }} text-xs"></i>{{ $service }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p class="mt-1.5 text-xs text-ink-muted">What your store offers in person. Online pickup and delivery are set under <a href="{{ route('dashboard.orders.shipping') }}" class="font-medium text-brand-600 hover:underline">Delivery & pickup</a>.</p>
                    </fieldset>

                    <x-form.input name="meta_keywords" label="Search keywords" :value="$business->meta_keywords" maxlength="500" placeholder="e.g. rendang, halal, Melbourne CBD" hint="Optional. Comma-separated words that help people find you." />
                </section>

                {{-- Open / closed --}}
                <section class="card p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-xl font-bold">Open for orders</h2>
                            <p class="mt-1 text-sm text-ink-muted">Right now your store shows as
                                <span @class(['font-semibold', 'text-emerald-600' => $business->is_open, 'text-red-600' => ! $business->is_open])>{{ $business->is_open ? 'open' : 'closed' }}</span>.
                            </p>
                        </div>
                    </div>
                    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                        @foreach (['auto' => ['Follow my hours', 'Open and close with the schedule below.'], 'manual_open' => ['Always open', 'Ignore the schedule and stay open.'], 'manual_closed' => ['Closed for now', 'Pause orders, e.g. for a holiday.']] as $value => [$label, $hint])
                            <label class="flex cursor-pointer flex-col rounded-2xl border-2 border-ink/10 p-4 transition hover:border-ink/20 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                                <input type="radio" name="status_mode" value="{{ $value }}" @checked(old('status_mode', $business->status_mode ?: 'auto') === $value) class="sr-only">
                                <span class="font-semibold">{{ $label }}</span>
                                <span class="mt-1 text-xs text-ink-muted">{{ $hint }}</span>
                            </label>
                        @endforeach
                    </div>
                </section>

                {{-- Location --}}
                <section id="location" class="card scroll-mt-8 space-y-5 p-6">
                    <h2 class="text-xl font-bold">Location</h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <x-form.input name="country" label="Country" :value="$business->country ?: 'Australia'" maxlength="255" />
                        <x-form.input name="city" label="City" :value="$business->city" maxlength="255" placeholder="e.g. Melbourne" />
                    </div>
                    <div>
                        <label for="address" class="block text-sm font-medium">Street address</label>
                        <textarea id="address" name="address" rows="2" required @class(['input mt-1.5', 'border-red-400' => $errors->has('address')])
                                  autocomplete="street-address">{{ old('address', $business->address) }}</textarea>
                        @error('address')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <x-form.input name="location" label="Google Maps link" type="url" :value="$business->location" required maxlength="2048" placeholder="https://maps.google.com/…"
                                  x-on:change="fillFromMapsLink($event.target.value)" hint="Open your store in Google Maps, press Share and paste the link." />

                    <div class="rounded-2xl bg-sand p-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-medium">Map pin</p>
                                <p class="text-xs text-ink-muted">Used to work out delivery distance. Set it while you're at the store, or paste a Maps link that contains coordinates.</p>
                            </div>
                            <button type="button" class="btn-secondary !px-4 !py-1.5 text-xs" x-on:click="useMyLocation()" :disabled="locating">
                                <i class="fa-solid fa-location-crosshairs" :class="locating && 'fa-spin'"></i>Use my current location
                            </button>
                        </div>
                        <div class="mt-3 grid grid-cols-2 gap-3">
                            <label class="block text-xs font-medium text-ink-soft">Latitude
                                <input name="latitude" x-model="lat" inputmode="decimal" class="input mt-1" placeholder="-37.8136">
                            </label>
                            <label class="block text-xs font-medium text-ink-soft">Longitude
                                <input name="longitude" x-model="lng" inputmode="decimal" class="input mt-1" placeholder="144.9631">
                            </label>
                        </div>
                        <p class="mt-2 text-xs text-red-600" x-show="locateError" x-text="locateError" x-cloak></p>
                        <a x-show="lat && lng" x-cloak :href="`https://www.google.com/maps/search/?api=1&query=${lat},${lng}`" target="_blank" rel="noopener"
                           class="mt-2 inline-block text-xs font-medium text-brand-600 hover:underline">Check the pin on Google Maps</a>
                    </div>

                    <details class="text-sm" @if ($business->iframe_url || $errors->has('iframe_url')) open @endif>
                        <summary class="cursor-pointer text-ink-muted hover:text-ink">Advanced: map embed</summary>
                        <div class="mt-3">
                            <x-form.input name="iframe_url" label="Google Maps embed URL" :value="$business->iframe_url" maxlength="2048" hint="From Google Maps → Share → Embed a map. Paste only the src link." />
                        </div>
                    </details>
                </section>

                {{-- Contact --}}
                <section id="contact" class="card scroll-mt-8 p-6">
                    <h2 class="text-xl font-bold">Contact</h2>
                    <p class="mt-1 text-sm text-ink-muted">Phone or WhatsApp numbers appear as a call button for your customers.</p>
                    <div class="mt-4 space-y-2">
                        <template x-for="(contact, i) in contacts" :key="contact.uid">
                            <div class="flex gap-2">
                                <select :name="`contact[${i}][type]`" x-model="contact.type" class="input w-36 shrink-0" aria-label="Contact type">
                                    <option value="wa">WhatsApp</option>
                                    <option value="telp">Phone</option>
                                    <option value="email">Email</option>
                                    <option value="telegram">Telegram</option>
                                </select>
                                <input :name="`contact[${i}][details]`" x-model="contact.details" required maxlength="255" class="input flex-1" aria-label="Contact details"
                                       :placeholder="{ wa: '+61 4xx xxx xxx', telp: '+61 3 xxxx xxxx', email: 'hello@yourstore.com', telegram: '@yourstore' }[contact.type]">
                                <button type="button" class="btn-ghost shrink-0 !px-3 text-red-600" x-on:click="contacts.splice(i, 1)" aria-label="Remove contact"><i class="fa-solid fa-trash-can"></i></button>
                            </div>
                        </template>
                    </div>
                    <button type="button" class="btn-ghost mt-2 !px-3 text-brand-600" x-on:click="add(contacts, { type: 'wa', details: '' })"><i class="fa-solid fa-plus"></i>Add contact</button>
                </section>

                {{-- Opening hours --}}
                <section id="hours" class="card scroll-mt-8 p-6">
                    <h2 class="text-xl font-bold">Opening hours</h2>
                    <p class="mt-1 text-sm text-ink-muted">In Melbourne time. Hours past midnight work too, e.g. 18:00 to 02:00.</p>
                    <ul class="mt-4 divide-y divide-ink/5">
                        <template x-for="(day, i) in hours" :key="day.day">
                            <li class="flex flex-wrap items-center gap-3 py-3">
                                <input type="hidden" name="open_hours_keys[]" :value="day.day">
                                <input type="hidden" name="open_hours_values[]" :value="day.open ? (day.from && day.to ? `${day.from} - ${day.to}` : '') : 'Closed'">
                                <span class="w-28 font-medium" x-text="day.day"></span>
                                <label class="flex items-center gap-2 text-sm">
                                    <button type="button" role="switch" :aria-checked="day.open.toString()" x-on:click="day.open = !day.open"
                                            class="relative h-6 w-11 shrink-0 rounded-full transition" :class="day.open ? 'bg-emerald-500' : 'bg-ink/15'" :aria-label="`Open on ${day.day}`">
                                        <span class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition" :class="day.open && 'translate-x-5'"></span>
                                    </button>
                                    <span class="w-14 text-ink-muted" x-text="day.open ? 'Open' : 'Closed'"></span>
                                </label>
                                <div class="flex items-center gap-2" x-show="day.open">
                                    <input type="time" x-model="day.from" :required="day.open" class="input w-32" :aria-label="`${day.day} opens`">
                                    <span class="text-ink-muted">to</span>
                                    <input type="time" x-model="day.to" :required="day.open" class="input w-32" :aria-label="`${day.day} closes`">
                                </div>
                                <p class="w-full text-xs text-amber-700 sm:ml-[9.5rem] sm:w-auto" x-show="day.saved && !day.from" x-cloak>Saved as "<span x-text="day.saved"></span>". Please pick the times again.</p>
                            </li>
                        </template>
                    </ul>
                    <button type="button" class="btn-ghost mt-2 !px-3 text-brand-600" x-on:click="copyMonday()"><i class="fa-regular fa-copy"></i>Copy Monday to every open day</button>
                </section>

                {{-- Links --}}
                <section id="links" class="card scroll-mt-8 space-y-6 p-6">
                    <h2 class="text-xl font-bold">Links</h2>
                    @foreach ([['order', 'order', 'Order on other apps', 'Delivery apps you are on.'], ['reserve', 'reserve', 'Reservations', 'Where customers can book a table.'], ['social', 'media_social', 'Social media & website', null]] as [$list, $field, $label, $hint])
                        <fieldset>
                            <legend class="text-sm font-semibold">{{ $label }}</legend>
                            @if ($hint)<p class="text-xs text-ink-muted">{{ $hint }}</p>@endif
                            <div class="mt-2 space-y-2">
                                <template x-for="(link, i) in {{ $list }}" :key="link.uid">
                                    <div class="flex flex-wrap gap-2 sm:flex-nowrap">
                                        <select :name="`{{ $field }}[${i}][platform]`" x-model="link.platform" class="input w-full sm:w-40 sm:shrink-0" aria-label="Platform">
                                            @foreach ($platforms[$field] as $value => $name)
                                                <option value="{{ is_int($value) ? $name : $value }}">{{ $name }}</option>
                                            @endforeach
                                        </select>
                                        <input type="url" :name="`{{ $field }}[${i}][link]`" x-model="link.link" @if ($field === 'media_social') required @endif class="input min-w-0 flex-1" placeholder="https://…" aria-label="Link">
                                        <button type="button" class="btn-ghost shrink-0 !px-3 text-red-600" x-on:click="{{ $list }}.splice(i, 1)" aria-label="Remove link"><i class="fa-solid fa-trash-can"></i></button>
                                    </div>
                                </template>
                            </div>
                            <button type="button" class="btn-ghost mt-1 !px-3 text-brand-600" x-on:click="add({{ $list }}, { platform: @js(is_int(array_key_first($platforms[$field])) ? $platforms[$field][0] : array_key_first($platforms[$field])), link: '' })">
                                <i class="fa-solid fa-plus"></i>Add link
                            </button>
                        </fieldset>
                    @endforeach
                </section>

                {{-- Photos & menu --}}
                <section id="photos" class="card scroll-mt-8 space-y-6 p-6">
                    <div>
                        <h2 class="text-xl font-bold">Photos</h2>
                        <p class="mt-1 text-sm text-ink-muted">Your food, your space, your team. Up to 30 photos, 5 MB each.</p>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <template x-for="(photo, i) in gallery" :key="photo.uid">
                            <div class="overflow-hidden rounded-2xl border border-ink/10">
                                <input type="hidden" :name="`gallery_data[${i}][id]`" :value="photo.id ?? ''">
                                <label class="relative grid aspect-[4/3] cursor-pointer place-items-center bg-sand text-ink-muted">
                                    <img x-show="photo.url" :src="photo.url" alt="" class="absolute inset-0 h-full w-full object-cover" x-on:error="photo.url = null">
                                    <span x-show="!photo.url" class="text-center text-xs"><i class="fa-regular fa-image block text-2xl"></i><span x-text="photo.id ? 'Image missing, choose again' : 'Choose a photo'"></span></span>
                                    <input type="file" :name="`gallery_data[${i}][image]`" accept="image/jpeg,image/png,image/webp" class="sr-only" :required="!photo.id"
                                           x-on:change="const f = $event.target.files[0]; if (f) photo.url = URL.createObjectURL(f)">
                                </label>
                                <div class="flex gap-2 p-2">
                                    <input :name="`gallery_data[${i}][title]`" x-model="photo.title" maxlength="255" class="input !py-1.5 text-xs" placeholder="Caption" aria-label="Caption">
                                    <button type="button" class="btn-ghost shrink-0 !px-2.5 text-red-600" x-on:click="gallery.splice(i, 1)" aria-label="Remove photo"><i class="fa-solid fa-trash-can"></i></button>
                                </div>
                            </div>
                        </template>
                        <button type="button" x-show="gallery.length < 30" x-on:click="add(gallery, { id: null, title: '', url: null })"
                                class="grid aspect-[4/3] place-items-center rounded-2xl border-2 border-dashed border-ink/15 text-sm text-ink-muted transition hover:border-brand-300 hover:text-brand-600">
                            <span><i class="fa-solid fa-plus block text-xl"></i>Add photo</span>
                        </button>
                    </div>

                    <div class="border-t border-ink/5 pt-6">
                        <label for="menu" class="block text-sm font-medium">Printed menu <span class="font-normal text-ink-muted">(optional)</span></label>
                        <p class="text-xs text-ink-muted">A PDF or photo of your dine-in menu, up to 10 MB.</p>
                        <input id="menu" type="file" name="menu" accept=".pdf,image/*" class="mt-2 block w-full text-sm file:mr-3 file:rounded-full file:border-0 file:bg-sand file:px-4 file:py-2 file:text-sm file:font-semibold hover:file:bg-ink/10">
                        @if ($business->menu)
                            <a href="{{ asset('storage/'.$business->menu) }}" target="_blank" rel="noopener" class="mt-2 inline-block text-sm font-medium text-brand-600 hover:underline"><i class="fa-solid fa-file mr-1"></i>View current menu</a>
                        @endif
                        @error('menu')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                </section>
            </form>

            {{-- Set by the Taste of Indonesia team --}}
            <section id="team" class="card scroll-mt-8 p-6">
                <h2 class="text-xl font-bold">From the Taste of Indonesia team</h2>
                <p class="mt-1 text-sm text-ink-muted">Our team manages these. Message us if something needs changing.</p>
                <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-3">
                    <div>
                        <dt class="text-ink-muted">Store code</dt>
                        <dd class="mt-1 font-mono font-semibold">{{ $business->unique_code ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-ink-muted">QR code</dt>
                        <dd class="mt-1">
                            @if ($business->qrLink?->qr_path)
                                <a href="{{ asset('storage/'.$business->qrLink->qr_path) }}" target="_blank" rel="noopener" class="inline-block">
                                    <img src="{{ asset('storage/'.$business->qrLink->qr_path) }}" alt="Your store QR code" class="h-24 w-24 rounded-lg border border-ink/10" onerror="this.replaceWith('Not available')">
                                </a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-ink-muted">Window sticker</dt>
                        <dd class="mt-1">
                            @if ($business->document)
                                <a href="{{ asset('storage/'.$business->document) }}" target="_blank" rel="noopener" class="font-medium text-brand-600 hover:underline"><i class="fa-solid fa-file-pdf mr-1"></i>Download PDF</a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>

            {{-- Danger zone --}}
            <section class="card border border-red-200 p-6" x-data="{ open: false, confirm: '' }">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-bold text-red-700">Delete store</h2>
                        <p class="mt-1 text-sm text-ink-muted">Removes your store page, menu and reviews. This can't be undone.</p>
                    </div>
                    <button type="button" class="btn-ghost text-red-600 hover:bg-red-50" x-on:click="open = !open">Delete store…</button>
                </div>
                <form x-cloak x-show="open" method="POST" action="{{ route('dashboard.destroy') }}" class="mt-4 flex flex-wrap items-end gap-3 border-t border-red-100 pt-4">
                    @csrf
                    @method('DELETE')
                    <label class="block flex-1 text-sm">Type <span class="font-mono font-semibold">DELETE</span> to confirm
                        <input x-model="confirm" class="input mt-1.5" autocomplete="off">
                    </label>
                    <button type="submit" class="btn bg-red-600 text-white hover:bg-red-700" :disabled="confirm.trim().toUpperCase() !== 'DELETE'">Delete {{ $business->name }}</button>
                </form>
            </section>
        </div>
    </div>

    {{-- Save bar --}}
    <div class="sticky bottom-4 z-20 mt-6 flex items-center justify-end gap-3 rounded-2xl bg-ink px-5 py-3 text-white shadow-card xl:ml-[13.5rem]">
        <p class="mr-auto hidden text-sm text-white/70 sm:block">Changes show on your store page as soon as you save.</p>
        <button type="submit" form="profile" class="btn-primary">Save changes</button>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('businessProfile', (initial) => ({
                    ...initial,
                    next: 1000,
                    locating: false,
                    locateError: '',
                    add(list, row) { list.push({ ...row, uid: this.next++ }) },
                    copyMonday() {
                        const monday = this.hours[0];
                        this.hours.forEach((day) => { if (day.open) { day.from = monday.from; day.to = monday.to } });
                    },
                    fillFromMapsLink(url) {
                        const match = url.match(/@(-?\d+\.\d+),(-?\d+\.\d+)/) || url.match(/[?&](?:q|query|ll)=(-?\d+\.\d+),\s*(-?\d+\.\d+)/);
                        if (match && ! this.lat && ! this.lng) { this.lat = match[1]; this.lng = match[2] }
                    },
                    useMyLocation() {
                        if (! navigator.geolocation) { this.locateError = 'Your browser cannot share its location.'; return }
                        this.locating = true;
                        this.locateError = '';
                        navigator.geolocation.getCurrentPosition(
                            (position) => {
                                this.lat = position.coords.latitude.toFixed(6);
                                this.lng = position.coords.longitude.toFixed(6);
                                this.locating = false;
                            },
                            () => { this.locateError = 'Location access was blocked. Allow it in your browser, or paste a Maps link.'; this.locating = false },
                            { enableHighAccuracy: true, timeout: 10000 },
                        );
                    },
                }));
            });
        </script>
    @endpush
</x-layouts.dashboard>
