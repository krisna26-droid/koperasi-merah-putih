@php
    use App\Support\Format;
    $anggota = $pinjaman->anggota;
    $dibayar = $pinjaman->angsuran->sum('total_bayar');
    $progress = $pinjaman->tenor > 0 ? round($pinjaman->angsuran_count / $pinjaman->tenor * 100) : 0;
@endphp

<x-layouts.app :title="'Pinjaman '.$pinjaman->id_pinjam" :breadcrumbs="['Monitoring' => null, 'Pinjaman' => route('ketua.pinjaman.index'), $pinjaman->id_pinjam => null]">
    <x-page-header :title="'Pinjaman '.$pinjaman->id_pinjam" :back="route('ketua.pinjaman.index')"
                   :description="($anggota->nama ?? $pinjaman->id_anggota).' · diajukan '.Format::date($pinjaman->created_at, 'd F Y').' oleh '.($pinjaman->creator->name ?? $pinjaman->created_by ?? '-')">
        <x-slot:actions>
            <x-status-badge :status="$pinjaman->status" class="text-sm" />
            <a href="{{ route('ketua.pinjaman.receipt', $pinjaman->id_pinjam) }}" target="_blank" rel="noopener" class="btn btn-secondary"><x-icon name="printer" class="h-4 w-4" /> Cetak bukti</a>
        </x-slot:actions>
    </x-page-header>

    @if ($pinjaman->status === 'Pengajuan')
        <div class="panel mb-6 flex flex-col gap-3 border-amber-300 bg-amber-50/60 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
            <div>
                <p class="font-medium text-slate-900">Pengajuan ini menunggu keputusan Anda.</p>
                <p class="text-sm text-slate-600">Persetujuan mencatat pencairan {{ Format::rupiah($pinjaman->jumlah_pinjam) }} dari kas dan memulai jadwal angsuran.</p>
            </div>
            @include('partials.approval-actions', ['pinjaman' => $pinjaman])
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
        <div class="space-y-6">
            <x-stat-group>
                <x-stat label="Pokok pinjaman" :value="Format::rupiah($pinjaman->jumlah_pinjam)" :hint="$pinjaman->tenor.' bulan · '.Format::percent($pinjaman->bunga_rate).' per bulan'" />
                <x-stat label="Angsuran per bulan" :value="Format::rupiah($pinjaman->monthlyInstallment())" :hint="'Pokok '.Format::rupiah($pinjaman->pokok_per_bulan).' + bunga '.Format::rupiah($pinjaman->bunga_per_bulan)" />
                <x-stat label="Sudah dibayar" :value="Format::rupiah($dibayar)" :hint="$pinjaman->angsuran_count.' dari '.$pinjaman->tenor.' angsuran'" />
                <x-stat label="Sisa pokok" :value="Format::rupiah(in_array($pinjaman->status, ['Berjalan'], true) ? $pinjaman->sisa_tagihan : 0)" tone="brand" />
            </x-stat-group>

            <x-panel title="Jadwal angsuran" :subtitle="$pinjaman->approved_at ? 'Jatuh tempo dihitung bulanan sejak tanggal pencairan '.Format::date($pinjaman->approved_at, 'd F Y').'.' : 'Tanggal jatuh tempo ditetapkan setelah pinjaman disetujui.'" :padded="false">
                @if (in_array($pinjaman->status, ['Berjalan', 'Lunas'], true))
                    <div class="px-4 pt-4 sm:px-5">
                        <div class="flex items-center justify-between text-xs text-slate-500"><span>Progres pembayaran</span><span>{{ $progress }}%</span></div>
                        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full bg-brand-600" style="width: {{ $progress }}%"></div></div>
                    </div>
                @endif
                <div class="table-wrap mt-2">
                    <table class="data-table">
                        <thead><tr><th class="text-right">Ke</th><th>Jatuh tempo</th><th class="text-right">Pokok</th><th class="text-right">Bunga</th><th class="text-right">Denda</th><th class="text-right">Sisa pokok</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach ($jadwal as $row)
                                @php
                                    $isLate = ! $row['angsuran'] && $pinjaman->status === 'Berjalan' && $row['jatuh_tempo']?->lt(today());
                                @endphp
                                <tr @class(['bg-rose-50/50' => $isLate])>
                                    <td class="col-num">{{ $row['ke'] }}</td>
                                    <td class="whitespace-nowrap">{{ $row['jatuh_tempo'] ? Format::date($row['jatuh_tempo']) : '–' }}</td>
                                    <td class="col-num">{{ Format::rupiah($row['pokok']) }}</td>
                                    <td class="col-num">{{ Format::rupiah($row['bunga']) }}</td>
                                    <td class="col-num {{ $row['denda'] > 0 ? 'text-rose-700' : 'text-slate-400' }}">{{ $row['angsuran'] ? Format::rupiah($row['denda']) : '–' }}</td>
                                    <td class="col-num">{{ Format::rupiah($row['sisa']) }}</td>
                                    <td>
                                        @if ($row['angsuran'])
                                            <span class="badge badge-success">Dibayar {{ Format::date($row['angsuran']->created_at, 'd M') }}</span>
                                        @elseif ($isLate)
                                            <span class="badge badge-danger">Terlambat</span>
                                        @elseif ($pinjaman->status === 'Berjalan')
                                            <span class="badge badge-neutral">Belum jatuh tempo</span>
                                        @else
                                            <span class="text-slate-400">–</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-panel>
        </div>

        <div class="space-y-6">
            <x-panel title="Anggota">
                <a href="{{ route('ketua.anggota.show', $pinjaman->id_anggota) }}" class="flex items-center gap-3 hover:underline">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-brand-50 text-sm font-semibold text-brand-700">{{ Format::initials($anggota->nama ?? '') }}</span>
                    <span><span class="block font-medium text-slate-900">{{ $anggota->nama ?? '-' }}</span><span class="col-id">{{ $pinjaman->id_anggota }}</span></span>
                </a>
                <dl class="mt-4 space-y-3 text-sm">
                    <div><dt class="text-xs text-slate-500">Status keanggotaan</dt><dd class="mt-0.5"><x-status-badge :status="$anggota->status ?? '-'" /></dd></div>
                    <div><dt class="text-xs text-slate-500">Telepon</dt><dd class="mt-0.5">{{ $anggota->no_telepon ?? '-' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Alamat</dt><dd class="mt-0.5">{{ $anggota->alamat ?? '-' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Total simpanan</dt><dd class="mt-0.5 num font-medium">{{ Format::rupiah($totalSimpananAnggota) }}</dd></div>
                </dl>
            </x-panel>

            <x-panel title="Keputusan" x-data="{ target: null }">
                @if ($pinjaman->approved_at)
                    <p class="text-sm text-slate-700">{{ $pinjaman->status === 'Ditolak' ? 'Ditolak' : 'Disetujui' }} oleh <span class="font-medium">{{ $pinjaman->approver->name ?? $pinjaman->approved_by }}</span></p>
                    <p class="text-xs text-slate-500">{{ Format::date($pinjaman->approved_at, 'd F Y H:i') }}</p>
                @else
                    <p class="text-sm text-slate-500">Belum diputuskan.</p>
                @endif

                @if ($pinjaman->status === 'Berjalan')
                    <div class="mt-4 border-t border-slate-100 pt-4">
                        @if ($pinjaman->angsuran_count === 0)
                            <p class="text-xs text-slate-500">Pencairan keliru (salah anggota, nominal, atau tenor)? Batalkan selama belum ada angsuran, lalu pengurus mengajukan ulang.</p>
                            <button type="button" class="btn btn-danger-outline btn-sm mt-2" @click="target = { id: @js($pinjaman->id_pinjam) }; $dispatch('open-modal', 'batal-pencairan')">
                                <x-icon name="rotate-ccw" class="h-4 w-4" /> Batalkan pencairan
                            </button>
                        @else
                            <p class="text-xs text-slate-500">Pencairan tidak dapat dibatalkan karena sudah ada {{ $pinjaman->angsuran_count }} angsuran. Pengurus perlu membatalkan angsurannya terlebih dahulu, mulai dari yang terakhir.</p>
                        @endif
                    </div>
                @endif

                <x-reason-modal name="batal-pencairan" title="Batalkan pencairan" :action="route('ketua.pinjaman.cancel', '__ID__')" method="POST" confirm="Batalkan pencairan">
                    <p>Pencairan <span class="font-medium text-slate-900">{{ $pinjaman->id_pinjam }}</span> sebesar {{ Format::rupiah($pinjaman->jumlah_pinjam) }} akan dibatalkan. Jurnal pencairan dibalik (kas kembali, piutang hapus) dan pinjaman ditandai dibatalkan.</p>
                </x-reason-modal>
            </x-panel>

            <x-panel title="Pinjaman lain anggota ini" :padded="false">
                <ul class="divide-y divide-slate-100">
                    @forelse ($riwayatPinjaman as $rp)
                        <li>
                            <a href="{{ route('ketua.pinjaman.show', $rp->id_pinjam) }}" class="flex items-center justify-between gap-3 px-4 py-2.5 text-sm hover:bg-slate-50 sm:px-5">
                                <span><span class="col-id">{{ $rp->id_pinjam }}</span><span class="block text-xs text-slate-500">{{ Format::rupiah($rp->jumlah_pinjam) }} · {{ Format::date($rp->created_at) }}</span></span>
                                <x-status-badge :status="$rp->status" />
                            </a>
                        </li>
                    @empty
                        <li class="px-4 py-3 text-sm text-slate-500 sm:px-5">Ini pinjaman pertama anggota.</li>
                    @endforelse
                </ul>
            </x-panel>
        </div>
    </div>
</x-layouts.app>
