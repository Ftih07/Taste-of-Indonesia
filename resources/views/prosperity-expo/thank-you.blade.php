<x-layouts.public title="Your Prosperity Expo ticket" description="Your Prosperity Expo 2025 registration and QR ticket.">
    {{-- Printing this page prints only the ticket. --}}
    <style>
        @media print {
            body > *:not(main), .no-print { display: none !important; }
            body { background: #fff; }
        }
    </style>

    <section class="mx-auto max-w-3xl px-4 py-16">
        <div class="no-print text-center">
            <div class="success-check mx-auto" aria-hidden="true"><i class="fa-solid fa-check"></i></div>
            <h1 class="mt-6 text-4xl font-bold">You're registered!</h1>
            <p class="mt-3 text-ink-muted">Thank you, {{ $participant->name }}. This is your ticket for Prosperity Expo 2025.</p>
        </div>

        {{-- Ticket --}}
        <article class="card mt-10 overflow-hidden">
            <header class="flex items-center justify-between gap-4 bg-ink px-6 py-5 text-white">
                <div>
                    <p class="text-xs uppercase tracking-[0.18em] text-saffron">Event pass</p>
                    <p class="font-display text-2xl font-bold">Prosperity Expo 2025</p>
                </div>
                <img src="{{ asset('assets/images/logo/IAPEX_Logo.png') }}" alt="" class="h-12 w-auto rounded-xl bg-white p-1">
            </header>

            <div class="grid gap-8 p-6 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center">
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    @foreach ([
                        'Name' => $participant->name,
                        'Participation' => $type,
                        'Company' => $participant->company_name,
                        'Position' => $participant->position,
                        'Email' => $participant->email,
                        'Phone / WhatsApp' => $participant->contact,
                        'Registered' => $participant->created_at?->format('d M Y'),
                    ] as $label => $value)
                        <div class="min-w-0">
                            <dt class="text-ink-muted">{{ $label }}</dt>
                            <dd class="mt-0.5 break-words font-medium">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>

                <div class="text-center">
                    <img src="data:image/png;base64,{{ $qrImage }}" alt="QR code for event check-in" class="mx-auto h-48 w-48 rounded-xl border border-ink/10 p-2">
                    <p class="mt-2 text-xs text-ink-muted">Show this at the registration desk</p>
                </div>
            </div>
        </article>

        <div class="no-print mt-6 flex flex-wrap justify-center gap-3">
            <a href="{{ route('prosperity-expo.download', $participant->qr_code) }}" class="btn-primary"><i class="fa-solid fa-file-pdf"></i>Download PDF ticket</a>
            <button type="button" onclick="window.print()" class="btn-secondary"><i class="fa-solid fa-print"></i>Print</button>
        </div>

        <div class="no-print mt-10 grid gap-6 sm:grid-cols-2">
            <div class="card p-6">
                <h2 class="text-xl font-bold">What's next?</h2>
                <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm text-ink-soft">
                    <li>Save this page, take a screenshot or download the PDF. It's your ticket.</li>
                    <li>Bring the QR code to the registration desk for check-in.</li>
                    <li>Exhibitors and sponsors: the organisers will contact you about payment and booth details.</li>
                </ol>
            </div>
            <div class="card p-6">
                <h2 class="text-xl font-bold">Need help?</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    <li><i class="fa-regular fa-envelope mr-2 w-4 text-brand-500"></i><a href="mailto:sales.expo@kupu-gsc.co.id" class="hover:underline">sales.expo@kupu-gsc.co.id</a></li>
                    <li><i class="fa-brands fa-whatsapp mr-2 w-4 text-brand-500"></i><a href="https://wa.me/6281573000739" target="_blank" rel="noopener" class="hover:underline">Agi · +62 815-7300-0739</a></li>
                    <li><i class="fa-brands fa-whatsapp mr-2 w-4 text-brand-500"></i><a href="https://wa.me/62818201311" target="_blank" rel="noopener" class="hover:underline">Dewi · +62 818-201-311</a></li>
                    <li><i class="fa-solid fa-globe mr-2 w-4 text-brand-500"></i><a href="https://www.prosperity-expo.com" target="_blank" rel="noopener" class="hover:underline">prosperity-expo.com</a></li>
                </ul>
            </div>
        </div>

        @include('prosperity-expo.partials.partners', ['class' => 'no-print mt-12 text-center'])
    </section>
</x-layouts.public>
