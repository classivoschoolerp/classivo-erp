@php
    $inbox = $this->inbox();
    $sent = $this->sent();
    $t = fn (string $key, array $r = []) => __('classivo-communication::communication.'.$key, $r);
@endphp
<x-filament-panels::page>
    <form wire:submit="send" class="space-y-4">
        {{ $this->form }}
        <x-filament::button type="submit" icon="heroicon-o-paper-airplane">{{ $t('send.send') }}</x-filament::button>
    </form>

    <div class="grid gap-6 md:grid-cols-2">
        <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">
                {{ $t('inbox.inbox') }} <span class="text-sm text-gray-400">({{ $t('inbox.unread', ['count' => $this->unreadCount()]) }})</span>
            </h2>
            <ul class="mt-4 divide-y divide-gray-100 dark:divide-white/5">
                @forelse ($inbox as $message)
                    <li class="py-3 {{ $message->read_at ? '' : 'font-semibold' }}">
                        <div class="flex items-center justify-between">
                            <span class="text-gray-950 dark:text-white">{{ $message->sender?->name ?? $t('inbox.unknown') }}</span>
                            <span class="text-xs text-gray-400">{{ $message->created_at?->diffForHumans() }}</span>
                        </div>
                        @if ($message->subject)
                            <div class="text-sm text-gray-600 dark:text-gray-300">{{ $message->subject }}</div>
                        @endif
                        <div class="text-sm text-gray-500">{{ \Illuminate\Support\Str::limit($message->body, 120) }}</div>
                        @unless ($message->read_at)
                            <button type="button" wire:click="markRead({{ $message->id }})" class="mt-1 text-xs text-primary-600 hover:underline">{{ $t('inbox.mark_read') }}</button>
                        @endunless
                    </li>
                @empty
                    <li class="py-4 text-center text-gray-500">{{ $t('inbox.empty') }}</li>
                @endforelse
            </ul>
        </div>

        <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ $t('inbox.sent') }}</h2>
            <ul class="mt-4 divide-y divide-gray-100 dark:divide-white/5">
                @forelse ($sent as $message)
                    <li class="py-3">
                        <div class="flex items-center justify-between">
                            <span class="text-gray-950 dark:text-white">{{ $t('inbox.to') }}: {{ $message->recipient?->name ?? $t('inbox.unknown') }}</span>
                            <span class="text-xs text-gray-400">{{ $message->created_at?->diffForHumans() }}</span>
                        </div>
                        @if ($message->subject)
                            <div class="text-sm text-gray-600 dark:text-gray-300">{{ $message->subject }}</div>
                        @endif
                        <div class="text-sm text-gray-500">{{ \Illuminate\Support\Str::limit($message->body, 120) }}</div>
                    </li>
                @empty
                    <li class="py-4 text-center text-gray-500">{{ $t('inbox.nothing_sent') }}</li>
                @endforelse
            </ul>
        </div>
    </div>
</x-filament-panels::page>
