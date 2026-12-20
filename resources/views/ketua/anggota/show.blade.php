@php use App\Support\Format; @endphp

<x-layouts.app :title="$anggota->nama" :breadcrumbs="['Monitoring' => null, 'Anggota' => route('ketua.anggota.index'), $anggota->nama => null]">
    <x-page-header :title="$anggota->nama" :back="route('ketua.anggota.index')" :description="$anggota->id_anggota.' · bergabung '.Format::date($anggota->created_at, 'd F Y')">
        <x-slot:actions>
            <x-status-badge :status="$anggota->status" class="text-sm" />
            <a href="{{ route('ketua.rekening-koran', ['id_anggota' => $anggota->id_anggota]) }}" class="btn btn-secondary"><x-icon name="file-spreadsheet" class="h-4 w-4" /> Rekening koran</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[340px_minmax(0,1fr)]">
        <div class="space-y-6">
            <x-panel title="Data diri">
                <dl class="space-y-3">
                    @foreach ([
                        'NIK' => $anggota->nik ?: '–',
                        'Jenis kelamin' => $anggota->jenis_kelamin,
                        'Pekerjaan' => $anggota->pekerjaan ?: '–',
                        'Telepon' => $anggota->no_telepon,
                        'Email' => $anggota->email ?: '–',
                        'Alamat' => $anggota->alamat,
                        'Didaftarkan oleh' => $anggota->creator->name ?? $anggota->created_by ?? '–',
                    ] as $label => $value)
                        <div>
                            <dt class="text-xs text-slate-500">{{ $label }}</dt>
                            <dd class="mt-0.5 text-sm text-slate-900">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-panel>

            <x-panel title="Simpanan" :padded="false">
                <dl class="divide-y divide-slate-100 text-sm">
                    @foreach (array_keys(\App\Services\SavingsService::ACCOUNTS) as $jenis)
                        <div class="flex justify-between px-4 py-2.5 sm:px-5"><dt class="text-slate-500">{{ $jenis }}</dt><dd class="num">{{ Format::rupiah($simpananPerJenis[$jenis] ?? 0) }}</dd></div>
                    @endforeach
                    <div class="flex justify-between px-4 py-2.5 font-semibold text-slate-900 sm:px-5"><dt>Total</dt><dd class="num">{{ Format::rupiah($totalSimpanan) }}</dd></div>
                </dl>
            </x-panel>
        </div>

        <div class="space-y-6">
            <x-stat-group cols="3">
                <x-stat label="Total simpanan" :value="Format::rupiah($totalSimpanan)" :hint="$simpananList->count().' setoran'" />
                <x-stat label="Sisa pokok pinjaman" :value="Format::rupiah($pinjamanAktif?->sisa_tagihan ?? 0)" :hint="$pinjamanAktif ? $pinjamanAktif->id_pinjam.' · angsuran '.$pinjamanAktif->angsuran_count.'/'.$pinjamanAktif->tenor : 'Tidak ada pinjaman berjalan'" />
                <x-stat label="Total angsuran dibayar" :value="Format::rupiah($totalAngsuran)" :hint="$angsuranList->count().' pembayaran'" />
            </x-stat-group>

            <x-panel :padded="false" x-data="{ tab: 'riwayat' }">
                <div class="border-b border-slate-200 pt-1">
                    <nav class="-mb-px flex gap-1 overflow-x-auto px-4 sm:px-5" role="tablist">
                        @foreach (['riwayat' => 'Riwayat ('.$riwayat->count().')', 'pinjaman' => 'Pinjaman ('.$pinjamanList->count().')', 'simpanan' => 'Simpanan ('.$simpananList->count().')', 'angsuran' => 'Angsuran ('.$angsuranList->count().')'] as $key => $label)
                            <button type="button" role="tab" @click="tab = '{{ $key }}'" :aria-selected="tab === '{{ $key }}'"
                                    :class="tab === '{{ $key }}' ? 'border-brand-600 font-medium text-brand-700' : 'border-transparent text-slate-500 hover:text-slate-800'"
                                    class="whitespace-nowrap border-b-2 px-3 py-2.5 text-sm">{{ $label }}</button>
                        @endforeach
                    </nav>
                </div>

                <div x-show="tab === 'riwayat'" role="tabpanel">
                    @if ($riwayat->isEmpty())
                        <x-empty-state icon="history" title="Belum ada transaksi" />
                    @else
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead><tr><th>Tanggal</th><th>Transaksi</th><th class="text-right">Nominal</th></tr></thead>
                                <tbody>
                                    @foreach ($riwayat as $row)
                                        <tr>
                                            <td class="whitespace-nowrap">{{ Format::date($row['tanggal'], 'd M Y H:i') }}</td>
                                            <td><p class="text-slate-900">{{ $row['tipe'] }}</p><p class="col-id">{{ $row['kode'] }}</p></td>
                                            <td class="col-num {{ $row['arah'] === 'masuk' ? 'text-emerald-700' : 'text-rose-700' }}">{{ $row['arah'] === 'masuk' ? '+' : '−' }}{{ Format::rupiah($row['nominal']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <div x-show="tab === 'pinjaman'" x-cloak role="tabpanel">
                    @if ($pinjamanList->isEmpty())
                        <x-empty-state icon="banknote" title="Belum pernah meminjam" />
                    @else
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead><tr><th>No. pinjaman</th><th class="text-right">Pokok</th><th class="text-right">Progres</th><th class="text-right">Sisa</th><th>Status</th></tr></thead>
                                <tbody>
                                    @foreach ($pinjamanList as $p)
                                        <tr>
                                            <td><a href="{{ route('ketua.pinjaman.show', $p->id_pinjam) }}" class="col-id hover:underline">{{ $p->id_pinjam }}</a><p class="text-xs text-slate-500">{{ Format::date($p->created_at) }}</p></td>
                                            <td class="col-num">{{ Format::rupiah($p->jumlah_pinjam) }}</td>
                                            <td class="col-num">{{ $p->angsuran_count }}/{{ $p->tenor }}</td>
                                            <td class="col-num">{{ $p->status === 'Berjalan' ? Format::rupiah($p->sisa_tagihan) : '–' }}</td>
                                            <td><x-status-badge :status="$p->status" /></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <div x-show="tab === 'simpanan'" x-cloak role="tabpanel">
                    @if ($simpananList->isEmpty())
                        <x-empty-state icon="wallet" title="Belum ada setoran" />
                    @else
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead><tr><th>Tanggal</th><th>No. setoran</th><th>Jenis</th><th class="text-right">Nominal</th></tr></thead>
                                <tbody>
                                    @foreach ($simpananList as $s)
                                        <tr>
                                            <td class="whitespace-nowrap">{{ Format::date($s->created_at) }}</td>
                                            <td class="col-id">{{ $s->id_simpanan }}</td>
                                            <td><x-status-badge :status="$s->jenis_simpanan" /></td>
                                            <td class="col-num">{{ Format::rupiah($s->nominal) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <div x-show="tab === 'angsuran'" x-cloak role="tabpanel">
                    @if ($angsuranList->isEmpty())
                        <x-empty-state icon="receipt" title="Belum ada pembayaran angsuran" />
                    @else
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead><tr><th>Tanggal</th><th>Pinjaman</th><th class="text-right">Ke</th><th class="text-right">Pokok</th><th class="text-right">Bunga</th><th class="text-right">Denda</th><th class="text-right">Total</th></tr></thead>
                                <tbody>
                                    @foreach ($angsuranList as $a)
                                        <tr>
                                            <td class="whitespace-nowrap">{{ Format::date($a->created_at) }}</td>
                                            <td class="col-id">{{ $a->id_pinjam }}</td>
                                            <td class="col-num">{{ $a->angsuran_ke }}</td>
                                            <td class="col-num">{{ Format::rupiah($a->bayar_pokok) }}</td>
                                            <td class="col-num">{{ Format::rupiah($a->bayar_bunga) }}</td>
                                            <td class="col-num">{{ Format::rupiah($a->bayar_denda) }}</td>
                                            <td class="col-num font-medium">{{ Format::rupiah($a->total_bayar) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </x-panel>
        </div>
    </div>
</x-layouts.app>
