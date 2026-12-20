@php use App\Support\Format; @endphp

<x-layouts.app title="Persetujuan pinjaman" :breadcrumbs="['Persetujuan' => null]">
    <x-page-header title="Persetujuan pinjaman" description="Pengajuan yang dikirim pengurus, diurutkan dari yang paling lama menunggu. Persetujuan langsung mencatat pencairan dana ke jurnal." />

    @if ($pengajuan->isEmpty())
        <x-panel>
            <x-empty-state icon="inbox" title="Tidak ada pengajuan" description="Semua pengajuan pinjaman sudah diputuskan.">
                <a href="{{ route('ketua.pinjaman.index') }}" class="btn btn-secondary">Lihat semua pinjaman</a>
            </x-empty-state>
        </x-panel>
    @else
        <div class="space-y-4">
            @foreach ($pengajuan as $item)
                @php
                    $simpanan = (float) ($simpananAnggota[$item->id_anggota] ?? 0);
                    $riwayat = ($riwayatAnggota[$item->id_anggota] ?? collect())->pluck('jumlah', 'status');
                    $rasio = $simpanan > 0 ? $item->jumlah_pinjam / $simpanan : null;
                @endphp
                <article class="panel">
                    <div class="flex flex-col gap-4 px-4 py-4 sm:px-5 lg:flex-row lg:items-start">
                        <div class="min-w-0 lg:w-72">
                            <div class="flex items-center gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-50 text-sm font-semibold text-brand-700">{{ Format::initials($item->anggota->nama ?? '') }}</span>
                                <div class="min-w-0">
                                    <a href="{{ route('ketua.anggota.show', $item->id_anggota) }}" class="block truncate font-medium text-slate-900 hover:underline">{{ $item->anggota->nama ?? $item->id_anggota }}</a>
                                    <p class="col-id">{{ $item->id_anggota }} · {{ $item->anggota->pekerjaan ?: 'Pekerjaan belum diisi' }}</p>
                                </div>
                            </div>
                            <p class="mt-3 text-xs text-slate-500">
                                {{ $item->id_pinjam }} · diajukan {{ $item->creator->name ?? $item->created_by ?? '-' }}, {{ $item->created_at?->translatedFormat('d M Y H:i') }}
                                ({{ $item->created_at?->diffForHumans() }})
                            </p>
                        </div>

                        <dl class="grid flex-1 grid-cols-2 gap-x-6 gap-y-3 text-sm sm:grid-cols-4">
                            <div><dt class="text-xs text-slate-500">Pokok diajukan</dt><dd class="num text-base font-semibold text-slate-900">{{ Format::rupiah($item->jumlah_pinjam) }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Tenor · bunga</dt><dd class="num">{{ $item->tenor }} bulan · {{ Format::percent($item->bunga_rate) }}/bln</dd></div>
                            <div><dt class="text-xs text-slate-500">Angsuran per bulan</dt><dd class="num">{{ Format::rupiah($item->monthlyInstallment()) }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Total bunga</dt><dd class="num">{{ Format::rupiah($item->bunga_per_bulan * $item->tenor) }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Simpanan anggota</dt><dd class="num">{{ Format::rupiah($simpanan) }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Pinjaman : simpanan</dt><dd class="num">{{ $rasio ? number_format($rasio, 1, ',', '.').'×' : 'Belum menyimpan' }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Riwayat lunas</dt><dd class="num">{{ $riwayat['Lunas'] ?? 0 }} pinjaman</dd></div>
                            <div><dt class="text-xs text-slate-500">Pernah ditolak</dt><dd class="num">{{ $riwayat['Ditolak'] ?? 0 }} kali</dd></div>
                        </dl>
                    </div>
                    <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-slate-50/60 px-4 py-3 sm:px-5">
                        <a href="{{ route('ketua.pinjaman.show', $item->id_pinjam) }}" class="link text-sm">Lihat jadwal angsuran</a>
                        @include('partials.approval-actions', ['pinjaman' => $item])
                    </footer>
                </article>
            @endforeach
        </div>
        <div class="mt-4">{{ $pengajuan->links() }}</div>
    @endif
</x-layouts.app>
