<x-filament-panels::page>
    @php($children = $this->children())
    @if ($children->isEmpty())
        <p class="text-sm text-gray-500">{{ __('transport::transport.gps.no_children') }}</p>
    @else
        <div wire:poll.{{ (int) config('transport.gps.refresh_seconds', 15) }}s="refresh">
            @if ($children->count() > 1)
                <select wire:model.live="studentId" class="mb-4 rounded-lg border-gray-300 text-sm dark:bg-gray-900">
                    @foreach ($children as $child)
                        <option value="{{ $child->id }}">{{ $child->full_name }}</option>
                    @endforeach
                </select>
            @endif

            @php($info = $this->busInfo())
            @if ($info === null)
                <p class="text-sm text-gray-500">{{ __('transport::transport.gps.no_transport') }}</p>
            @else
                <div class="mb-3 text-sm text-gray-600 dark:text-gray-300">
                    {{ __('transport::transport.views.route') }}: <strong>{{ $info['route'] }}</strong>
                    @if ($info['vehicle']) &middot; {{ __('transport::transport.views.vehicle') }}: <strong>{{ $info['vehicle'] }}</strong> @endif
                    @if ($info['pickup']) &middot; {{ __('transport::transport.views.pickup_point') }}: <strong>{{ $info['pickup'] }}</strong> @endif
                </div>

                @if ($info['position'] === null)
                    <p class="mb-3 text-sm text-gray-500">{{ __('transport::transport.gps.no_signal') }}</p>
                @else
                    <p class="mb-3 text-sm">
                        {{ __('transport::transport.gps.statuses.'.$info['position']['status']) }}
                        &middot; {{ __('transport::transport.gps.last_seen') }}: {{ \Illuminate\Support\Carbon::parse($info['position']['recorded_at'])->diffForHumans() }}
                    </p>
                @endif

                @include('transport::partials.map', ['stops' => $info['stops'], 'positions' => $this->mapPositions()])
            @endif
        </div>
    @endif
</x-filament-panels::page>
