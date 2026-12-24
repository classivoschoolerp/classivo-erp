@php
    $member = $this->member();
    $issues = $this->currentIssues();
    $money = fn ($v) => \Classivo\Library\Support\Library::currencySymbol().' '.number_format((float) $v, 2);
@endphp
<x-filament-panels::page>
    {{ $this->form }}

    @if ($member)
        <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">
                        {{ $member->member_name }}
                        <span class="ml-2 text-sm font-normal text-gray-500">{{ $member->card_no }} · {{ $member->member_type_label }}</span>
                    </h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ __('classivo-library::library.views.on_loan') }}: <strong>{{ $issues->count() }}</strong> / {{ $member->max_books }} ·
                        {{ __('classivo-library::library.fields.status') }}: {{ \Classivo\Library\Models\LibraryMember::statusLabels()[$member->status] ?? $member->status }}
                        @if ($member->expiry_date) · {{ __('classivo-library::library.views.expires') }} {{ $member->expiry_date->format('d M Y') }} @endif
                    </p>
                </div>
            </div>

            <table class="mt-4 w-full text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10 dark:text-gray-400">
                    <tr>
                        <th class="py-2">{{ __('classivo-library::library.views.book') }}</th>
                        <th class="py-2">{{ __('classivo-library::library.views.accession') }}</th>
                        <th class="py-2">{{ __('classivo-library::library.views.issued') }}</th>
                        <th class="py-2">{{ __('classivo-library::library.fields.due_date') }}</th>
                        <th class="py-2 text-right">{{ __('classivo-library::library.views.overdue') }}</th>
                        <th class="py-2 text-right">{{ __('classivo-library::library.views.fine') }}</th>
                        <th class="py-2 text-right">{{ __('classivo-library::library.views.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @forelse ($issues as $issue)
                        <tr>
                            <td class="py-2 font-medium text-gray-950 dark:text-white">{{ $issue->book?->title ?? '—' }}</td>
                            <td class="py-2 text-gray-500">{{ $issue->book?->book_no }}</td>
                            <td class="py-2 text-gray-500">{{ $issue->issue_date?->format('d M Y') }}</td>
                            <td class="py-2 {{ $issue->live_days_overdue > 0 ? 'font-semibold text-danger-600 dark:text-danger-400' : 'text-gray-500' }}">
                                {{ $issue->due_date?->format('d M Y') }}
                            </td>
                            <td class="py-2 text-right">{{ $issue->live_days_overdue > 0 ? $issue->live_days_overdue.' day(s)' : '—' }}</td>
                            <td class="py-2 text-right {{ $issue->live_fine > 0 ? 'text-danger-600 dark:text-danger-400' : '' }}">{{ $money($issue->live_fine) }}</td>
                            <td class="py-2 text-right">
                                <div class="flex justify-end gap-2">
                                    @can('library.return')<x-filament::button size="xs" color="success" wire:click="returnBook({{ $issue->id }})">{{ __('classivo-library::library.views.return') }}</x-filament::button>@endcan
                                    @can('library.renew')<x-filament::button size="xs" color="gray" wire:click="renewBook({{ $issue->id }})">{{ __('classivo-library::library.views.renew') }}</x-filament::button>@endcan
                                    @can('library.mark_lost')<x-filament::button size="xs" color="danger" wire:click="markLost({{ $issue->id }})">{{ __('classivo-library::library.views.lost') }}</x-filament::button>@endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-4 text-center text-gray-500">{{ __('classivo-library::library.views.none_on_loan') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @can('library.issue')
        <div>
            <x-filament::button wire:click="issueBook" icon="heroicon-o-arrow-right-circle">
                {{ __('classivo-library::library.views.issue_selected') }}
            </x-filament::button>
        </div>
        @endcan
    @endif
</x-filament-panels::page>
