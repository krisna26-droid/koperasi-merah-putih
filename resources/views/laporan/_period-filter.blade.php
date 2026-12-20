{{-- Filter periode bersama untuk laporan. $select (opsional): ['name', 'label', 'options'] --}}
<div class="panel mb-6 no-print">
<x-filter-form :active="request()->hasAny(['start_date', 'end_date', 'search', 'status', 'jenis_simpanan'])">
<div class="flex w-full flex-col gap-3 px-4 pb-3 sm:flex-row sm:flex-wrap sm:items-end sm:px-5 lg:pt-3">
    <div>
        <label for="start_date" class="form-label">Dari</label>
        <input id="start_date" type="date" name="start_date" value="{{ $startDate }}" class="form-control">
    </div>
    <div>
        <label for="end_date" class="form-label">Sampai</label>
        <input id="end_date" type="date" name="end_date" value="{{ $endDate }}" class="form-control">
    </div>
    @isset($select)
        @include('laporan._select', $select)
    @endisset
    <div class="min-w-[12rem] flex-1 sm:max-w-xs">
        <label for="search" class="form-label">Cari</label>
        <input id="search" type="search" name="search" value="{{ request('search') }}" placeholder="ID atau nama anggota" class="form-control">
    </div>
    <div class="flex gap-2">
        <button type="submit" class="btn btn-secondary">Tampilkan</button>
        <a href="{{ url()->current() }}" class="btn btn-ghost">Reset</a>
    </div>
</div>
</x-filter-form>
</div>
