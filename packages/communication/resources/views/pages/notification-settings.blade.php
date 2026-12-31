@php $t = fn (string $key, array $r = []) => __('classivo-communication::communication.'.$key, $r); @endphp
<x-filament-panels::page>
    <form wire:submit="save" class="space-y-4">
        <div class="fi-section overflow-x-auto rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <p class="mb-4 text-sm text-gray-500">{{ $t('settings.help') }}</p>
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10 dark:text-gray-400">
                    <tr>
                        <th class="py-2">{{ $t('settings.event') }}</th>
                        @foreach ($this->channels() as $label)
                            <th class="py-2 text-center">{{ $label }}</th>
                        @endforeach
                        <th class="py-2">{{ $t('settings.recipients') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($this->events() as $event => $label)
                        <tr>
                            <td class="py-2 font-medium text-gray-950 dark:text-white">{{ $label }}</td>
                            @foreach ($this->channels() as $channel => $channelLabel)
                                <td class="py-2 text-center">
                                    <input type="checkbox" wire:model="matrix.{{ $event }}.{{ $channel }}" aria-label="{{ $label }} {{ $channelLabel }}" class="rounded border-gray-300">
                                </td>
                            @endforeach
                            <td class="py-2">
                                <div class="flex flex-wrap gap-3">
                                    @foreach ($this->recipientOptions() as $value => $recipientLabel)
                                        <label class="flex items-center gap-1 text-xs">
                                            <input type="checkbox" value="{{ $value }}" wire:model="recipients.{{ $event }}" class="rounded border-gray-300"> {{ $recipientLabel }}
                                        </label>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-filament::button type="submit" icon="heroicon-o-check">{{ $t('settings.save') }}</x-filament::button>
    </form>
</x-filament-panels::page>
