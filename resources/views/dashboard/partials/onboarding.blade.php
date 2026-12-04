{{-- Setup checklist for new sellers; hidden once every step is done. --}}
@php
    $steps = \App\Support\SellerOnboarding::steps($business);
    $done = collect($steps)->where('done', true)->count();
@endphp

@if ($done < count($steps))
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <div>
                            <h2 class="h5 fw-bold mb-1">Get your store ready</h2>
                            <p class="text-muted mb-0">Finish these steps so customers can find you and order.</p>
                        </div>
                        <span class="badge rounded-pill text-bg-warning fs-6">{{ $done }} / {{ count($steps) }} done</span>
                    </div>

                    <div class="progress mb-4" style="height: 6px;" role="progressbar" aria-valuenow="{{ $done }}" aria-valuemin="0" aria-valuemax="{{ count($steps) }}">
                        <div class="progress-bar bg-warning" style="width: {{ $done / count($steps) * 100 }}%"></div>
                    </div>

                    <ol class="list-unstyled mb-0">
                        @foreach ($steps as $step)
                            <li class="d-flex align-items-start gap-3 py-2 {{ ! $loop->last ? 'border-bottom' : '' }}">
                                <span class="mt-1 {{ $step['done'] ? 'text-success' : 'text-secondary' }}" aria-hidden="true">
                                    <i class="fas {{ $step['done'] ? 'fa-circle-check' : 'fa-circle' }}"></i>
                                </span>
                                <div class="flex-grow-1">
                                    <div class="fw-semibold {{ $step['done'] ? 'text-muted text-decoration-line-through' : '' }}">{{ $step['label'] }}</div>
                                    <div class="small text-muted">{{ $step['hint'] }}</div>
                                </div>
                                @unless ($step['done'])
                                    <a href="{{ $step['url'] }}" class="btn btn-sm btn-outline-warning">Set up</a>
                                @endunless
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </div>
    </div>
@endif
