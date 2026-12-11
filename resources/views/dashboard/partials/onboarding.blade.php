{{-- Setup checklist for new sellers; hidden once every step is done. --}}
@php
    $steps = \App\Support\SellerOnboarding::steps($business);
    $done = collect($steps)->where('done', true)->count();
@endphp

@if ($done < count($steps))
    <section class="card mb-8 p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold">Get your store ready</h2>
                <p class="mt-1 text-sm text-ink-muted">Finish these steps so customers can find you and order.</p>
            </div>
            <span class="badge bg-saffron/20 px-3 py-1 text-sm text-amber-800">{{ $done }} / {{ count($steps) }} done</span>
        </div>

        <div class="mt-4 h-1.5 overflow-hidden rounded-full bg-sand" role="progressbar" aria-valuenow="{{ $done }}" aria-valuemin="0" aria-valuemax="{{ count($steps) }}">
            <div class="h-full rounded-full bg-brand-500" style="width: {{ $done / count($steps) * 100 }}%"></div>
        </div>

        <ol class="mt-4 divide-y divide-ink/5">
            @foreach ($steps as $step)
                <li class="flex items-start gap-3 py-3">
                    <i @class(['fa-solid mt-1', 'fa-circle-check text-emerald-500' => $step['done'], 'fa-circle text-ink/15' => ! $step['done']]) aria-hidden="true"></i>
                    <div class="min-w-0 flex-1">
                        <p @class(['font-medium', 'text-ink-muted line-through' => $step['done']])>{{ $step['label'] }}</p>
                        <p class="text-sm text-ink-muted">{{ $step['hint'] }}</p>
                    </div>
                    @unless ($step['done'])
                        <a href="{{ $step['url'] }}" class="btn-secondary shrink-0 !px-4 !py-1.5 text-xs">Set up</a>
                    @endunless
                </li>
            @endforeach
        </ol>
    </section>
@endif
