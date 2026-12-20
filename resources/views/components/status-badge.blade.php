@props(['status'])

@php
    [$tone, $label] = match ($status) {
        'Pengajuan' => ['badge-warning', 'Menunggu keputusan'],
        'Berjalan' => ['badge-brand', 'Berjalan'],
        'Disetujui' => ['badge-info', 'Disetujui'],
        'Lunas' => ['badge-success', 'Lunas'],
        'Ditolak' => ['badge-danger', 'Ditolak'],
        'Aktif' => ['badge-success', 'Aktif'],
        'Cuti' => ['badge-neutral', 'Cuti'],
        'Pokok' => ['badge-brand', 'Pokok'],
        'Wajib' => ['badge-info', 'Wajib'],
        'Sukarela' => ['badge-neutral', 'Sukarela'],
        'Manual' => ['badge-neutral', 'Manual'],
        'Reversal' => ['badge-danger', 'Pembalik'],
        'Simpanan' => ['badge-brand', 'Simpanan'],
        'Pinjaman' => ['badge-info', 'Pinjaman'],
        'Angsuran' => ['badge-success', 'Angsuran'],
        default => ['badge-neutral', (string) $status],
    };
@endphp

<span {{ $attributes->merge(['class' => "badge {$tone}"]) }}>{{ $label }}</span>
