@php
    $money = fn ($v) => \Classivo\Library\Support\Library::currencySymbol().' '.number_format((float) $v, 2);
    $memberName = function ($issue) {
        return $issue->member?->member_name ?? '—';
    };
@endphp
<x-filament-panels::page>
    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Currently issued --}}
        <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('classivo-library::library.views.currently_issued') }}</h2>
            <table class="mt-4 w-full text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10 dark:text-gray-400">
                    <tr><th class="py-2">{{ __('classivo-library::library.views.book') }}</th><th class="py-2">{{ __('classivo-library::library.views.member') }}</th><th class="py-2">{{ __('classivo-library::library.fields.due_date') }}</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @forelse ($this->issuedIssues() as $issue)
                        <tr>
                            <td class="py-2 font-medium text-gray-950 dark:text-white">{{ $issue->book?->title ?? '—' }}</td>
                            <td class="py-2 text-gray-500">{{ $memberName($issue) }}</td>
                            <td class="py-2 text-gray-500">{{ $issue->due_date?->format('d M Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-4 text-center text-gray-500">{{ __('classivo-library::library.views.none_on_loan_short') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Overdue --}}
        <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('classivo-library::library.views.overdue_due') }}</h2>
            <table class="mt-4 w-full text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10 dark:text-gray-400">
                    <tr><th class="py-2">{{ __('classivo-library::library.views.book') }}</th><th class="py-2">{{ __('classivo-library::library.views.member') }}</th><th class="py-2 text-right">{{ __('classivo-library::library.views.days_overdue') }}</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @forelse ($this->overdueIssues() as $issue)
                        <tr>
                            <td class="py-2 font-medium text-gray-950 dark:text-white">{{ $issue->book?->title ?? '—' }}</td>
                            <td class="py-2 text-gray-500">{{ $memberName($issue) }}</td>
                            <td class="py-2 text-right font-semibold text-danger-600 dark:text-danger-400">{{ $issue->live_days_overdue }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-4 text-center text-gray-500">{{ __('classivo-library::library.views.nothing_overdue') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Member-wise --}}
    <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('classivo-library::library.views.member_history') }}</h2>
            <span class="text-sm text-gray-500 dark:text-gray-400">{{ __('classivo-library::library.views.total_fine') }}: <strong>{{ $money($this->totalFineCollected()) }}</strong></span>
        </div>
        <table class="mt-4 w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10 dark:text-gray-400">
                <tr>
                    <th class="py-2">{{ __('classivo-library::library.views.card') }}</th><th class="py-2">{{ __('classivo-library::library.views.member') }}</th><th class="py-2">{{ __('classivo-library::library.views.type') }}</th>
                    <th class="py-2 text-right">{{ __('classivo-library::library.views.issued') }}</th><th class="py-2 text-right">{{ __('classivo-library::library.views.on_loan') }}</th>
                    <th class="py-2 text-right">{{ __('classivo-library::library.views.returned') }}</th><th class="py-2 text-right">{{ __('classivo-library::library.views.fine') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                @forelse ($this->memberWise() as $row)
                    <tr>
                        <td class="py-2 font-medium text-gray-950 dark:text-white">{{ $row->card_no }}</td>
                        <td class="py-2">{{ $row->member }}</td>
                        <td class="py-2 text-gray-500">{{ $row->type }}</td>
                        <td class="py-2 text-right">{{ $row->total_issued }}</td>
                        <td class="py-2 text-right">{{ $row->currently_out }}</td>
                        <td class="py-2 text-right">{{ $row->returned }}</td>
                        <td class="py-2 text-right">{{ $money($row->total_fine) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-4 text-center text-gray-500">{{ __('classivo-library::library.views.no_members') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Most issued --}}
        <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('classivo-library::library.views.most_issued') }}</h2>
            <table class="mt-4 w-full text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10 dark:text-gray-400">
                    <tr><th class="py-2">{{ __('classivo-library::library.views.book') }}</th><th class="py-2">{{ __('classivo-library::library.views.accession') }}</th><th class="py-2 text-right">{{ __('classivo-library::library.views.times_issued') }}</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @forelse ($this->mostIssued() as $row)
                        <tr>
                            <td class="py-2 font-medium text-gray-950 dark:text-white">{{ $row->title }}</td>
                            <td class="py-2 text-gray-500">{{ $row->book_no }}</td>
                            <td class="py-2 text-right font-semibold">{{ $row->issues_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-4 text-center text-gray-500">{{ __('classivo-library::library.views.no_issues') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Category-wise stock --}}
        <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('classivo-library::library.views.category_stock') }}</h2>
            <table class="mt-4 w-full text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10 dark:text-gray-400">
                    <tr>
                        <th class="py-2">{{ __('classivo-library::library.fields.category') }}</th><th class="py-2 text-right">{{ __('classivo-library::library.views.titles') }}</th>
                        <th class="py-2 text-right">{{ __('classivo-library::library.views.copies') }}</th><th class="py-2 text-right">{{ __('classivo-library::library.fields.available_qty') }}</th><th class="py-2 text-right">{{ __('classivo-library::library.views.on_loan') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @forelse ($this->categoryStock() as $row)
                        <tr>
                            <td class="py-2 font-medium text-gray-950 dark:text-white">{{ $row->category }}</td>
                            <td class="py-2 text-right">{{ $row->titles }}</td>
                            <td class="py-2 text-right">{{ $row->total_qty }}</td>
                            <td class="py-2 text-right text-success-600 dark:text-success-400">{{ $row->available }}</td>
                            <td class="py-2 text-right">{{ $row->on_loan }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-4 text-center text-gray-500">{{ __('classivo-library::library.views.no_categories') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
