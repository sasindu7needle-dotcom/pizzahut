{{--
    Search + date-range filter row (GET). Extra controls go in $slot.
    @include('admin.partials.filters', ['action' => …, 'filters' => …, 'placeholder' => …, 'export' => …])
--}}
<form method="GET" action="{{ $action }}" class="admin-card flex flex-wrap items-end gap-3 !py-4" role="search">
    <div class="min-w-[14rem] flex-1">
        <label for="q" class="admin-label">Search</label>
        <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ $placeholder }}" class="admin-input">
    </div>
    @if ($dates ?? true)
        <div>
            <label for="from" class="admin-label">From</label>
            <input id="from" type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="admin-input [color-scheme:dark]">
        </div>
        <div>
            <label for="to" class="admin-label">To</label>
            <input id="to" type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="admin-input [color-scheme:dark]">
        </div>
    @endif
    {{ $extra ?? '' }}
    <div class="flex gap-2">
        <button type="submit" class="admin-btn">Filter</button>
        @if (array_filter($filters ?? []))
            <a href="{{ $action }}" class="admin-btn-ghost">Clear</a>
        @endif
        @isset($export)
            <a href="{{ $export }}" class="admin-btn-ghost">Export CSV</a>
        @endisset
    </div>
</form>
