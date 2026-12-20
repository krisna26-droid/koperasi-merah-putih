@props([
    'name',
    'title',
    'action',
    'method' => 'DELETE',
    'confirm' => 'Batalkan transaksi',
    'placeholder' => 'Contoh: salah input nominal, transaksi tercatat ganda',
])

{{--
    Modal konfirmasi dengan alasan wajib. $action berisi URL dengan penanda __ID__
    yang diganti dari variabel Alpine `target.id` milik elemen induk.
--}}
<x-modal :name="$name" :title="$title" maxWidth="md">
    <form method="POST" :action="target ? @js($action).replace('__ID__', encodeURIComponent(target.id)) : '#'" class="space-y-4 px-5 py-4">
        @csrf
        @if (strtoupper($method) !== 'POST')
            @method($method)
        @endif
        <div class="space-y-3 text-sm text-slate-600">{{ $slot }}</div>
        <div>
            <label for="{{ $name }}-alasan" class="form-label">Alasan <span class="text-rose-600">*</span></label>
            <textarea id="{{ $name }}-alasan" name="alasan" rows="3" minlength="5" maxlength="200" required class="form-control" placeholder="{{ $placeholder }}"></textarea>
            <p class="form-hint">Tercatat di jurnal pembalik dan log aktivitas, dapat dilihat Ketua.</p>
        </div>
        <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
            <button type="button" class="btn btn-secondary" @click="$dispatch('close-modal', '{{ $name }}')">Kembali</button>
            <button type="submit" class="btn btn-danger">{{ $confirm }}</button>
        </div>
    </form>
</x-modal>
