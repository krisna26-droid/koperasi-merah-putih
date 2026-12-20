{{-- Tombol setujui/tolak untuk pinjaman berstatus Pengajuan. $pinjaman, $size (opsional) --}}
@php $sm = ($size ?? null) === 'sm' ? 'btn-sm' : ''; @endphp
<div class="flex flex-wrap items-center gap-2">
    <form method="POST" action="{{ route('ketua.pinjaman.approve', $pinjaman->id_pinjam) }}"
          onsubmit="return confirm('Setujui pinjaman {{ $pinjaman->id_pinjam }} sebesar {{ \App\Support\Format::rupiah($pinjaman->jumlah_pinjam) }}? Dana dicatat cair dan jurnal pencairan dibuat.')">
        @csrf
        <button type="submit" class="btn btn-primary {{ $sm }}"><x-icon name="check" class="h-4 w-4" /> Setujui</button>
    </form>
    <form method="POST" action="{{ route('ketua.pinjaman.reject', $pinjaman->id_pinjam) }}"
          onsubmit="return confirm('Tolak pengajuan {{ $pinjaman->id_pinjam }}? Keputusan tidak dapat dibatalkan.')">
        @csrf
        <button type="submit" class="btn btn-danger-outline {{ $sm }}"><x-icon name="x" class="h-4 w-4" /> Tolak</button>
    </form>
</div>
