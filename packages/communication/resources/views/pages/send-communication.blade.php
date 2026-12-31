<x-filament-panels::page>
    <form wire:submit="send" class="space-y-4">
        {{ $this->form }}

        <div class="flex flex-wrap gap-3">
            <x-filament::button type="button" color="gray" wire:click="preview" icon="heroicon-o-eye">
                {{ __('classivo-communication::communication.send.preview') }}
            </x-filament::button>
            <x-filament::button type="submit" icon="heroicon-o-paper-airplane">
                {{ __('classivo-communication::communication.send.send') }}
            </x-filament::button>
        </div>
    </form>

    @if ($previewRows !== [])
        <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('classivo-communication::communication.send.preview') }}</h2>
            <ul class="mt-4 divide-y divide-gray-100 dark:divide-white/5">
                @foreach ($previewRows as $row)
                    <li class="py-3">
                        <div class="text-sm font-medium text-gray-950 dark:text-white">{{ $row['name'] }} <span class="text-gray-400">{{ $row['address'] }}</span></div>
                        <div class="whitespace-pre-line text-sm text-gray-600 dark:text-gray-300">{{ $row['body'] }}</div>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</x-filament-panels::page>
