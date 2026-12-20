@props(['options', 'name' => 'id_anggota', 'selected' => null, 'placeholder' => 'Ketik nama atau ID anggota', 'required' => true, 'id' => null])

@php
    $id ??= $name;
    $items = collect($options)->map(fn ($a) => ['id' => $a->id_anggota, 'nama' => $a->nama])->values();
    $current = $items->firstWhere('id', $selected);
@endphp

{{-- Combobox pencarian anggota: tetap mengirim nilai lewat input tersembunyi. --}}
<div x-data="{
        items: @js($items),
        query: @js($current ? $current['id'].' · '.$current['nama'] : ''),
        value: @js($current['id'] ?? ''),
        open: false,
        active: 0,
        get filtered() {
            const q = this.query.toLowerCase().trim();
            if (! q || (this.value && this.query.startsWith(this.value))) return this.items.slice(0, 50);
            return this.items.filter(i => i.id.toLowerCase().includes(q) || i.nama.toLowerCase().includes(q)).slice(0, 50);
        },
        choose(item) { this.value = item.id; this.query = item.id + ' · ' + item.nama; this.open = false; $dispatch('member-selected', item.id); },
        move(step) { this.open = true; this.active = Math.max(0, Math.min(this.filtered.length - 1, this.active + step)); },
     }"
     class="relative" @click.outside="open = false">
    <input type="hidden" name="{{ $name }}" :value="value">
    <div class="relative">
        <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
        <input id="{{ $id }}" type="text" x-model="query" autocomplete="off" placeholder="{{ $placeholder }}"
               @focus="open = true" @input="value = ''; open = true; active = 0"
               @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)"
               @keydown.enter.prevent="filtered[active] && choose(filtered[active])" @keydown.escape="open = false"
               role="combobox" :aria-expanded="open" aria-autocomplete="list" aria-controls="{{ $id }}-list"
               @if ($required) :required="! value" @endif
               {{ $attributes->merge(['class' => 'form-control pl-9'.($errors->has($name) ? ' is-invalid' : '')]) }}>
    </div>
    <ul id="{{ $id }}-list" x-show="open" x-cloak role="listbox"
        class="absolute z-30 mt-1 max-h-64 w-full overflow-auto rounded-md border border-slate-200 bg-white py-1 text-sm shadow-overlay">
        <template x-for="(item, index) in filtered" :key="item.id">
            <li role="option" :aria-selected="item.id === value" @mousedown.prevent="choose(item)" @mouseenter="active = index"
                :class="index === active ? 'bg-brand-50 text-brand-900' : 'text-slate-700'"
                class="flex cursor-pointer items-center justify-between gap-3 px-3 py-2">
                <span x-text="item.nama" class="truncate"></span>
                <span x-text="item.id" class="shrink-0 font-mono text-xs text-slate-500"></span>
            </li>
        </template>
        <li x-show="filtered.length === 0" class="px-3 py-2 text-slate-500">Anggota tidak ditemukan.</li>
    </ul>
</div>
