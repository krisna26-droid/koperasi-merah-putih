<x-layouts.app :title="'Ubah '.$pinjaman->id_pinjam" :breadcrumbs="['Operasional' => null, 'Pinjaman' => route('pengurus.pinjaman.index'), 'Ubah pengajuan' => null]">
    <x-page-header :title="'Ubah pengajuan '.$pinjaman->id_pinjam" :back="route('pengurus.pinjaman.index')"
                   description="Pengajuan masih menunggu keputusan Ketua sehingga dapat diubah langsung tanpa jurnal koreksi." />

    <form method="POST" action="{{ route('pengurus.pinjaman.update', $pinjaman->id_pinjam) }}" class="max-w-2xl"
          x-data="{
              jumlah: @js((float) old('jumlah_pinjam', $pinjaman->jumlah_pinjam)),
              tenor: @js((int) old('tenor', $pinjaman->tenor)),
              rate: @js((float) old('bunga_rate', $pinjaman->bunga_rate)),
              get pokok() { return this.jumlah > 0 && this.tenor > 0 ? this.jumlah / this.tenor : 0 },
              get bunga() { return this.jumlah > 0 ? this.jumlah * (this.rate || 0) / 100 : 0 },
          }">
        @csrf
        @method('PUT')
        <x-panel title="Data pengajuan">
            <div class="space-y-4">
                <x-field label="Anggota" name="id_anggota" required>
                    <x-member-select :options="$anggotaList" :selected="old('id_anggota', $pinjaman->id_anggota)" />
                </x-field>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <x-field label="Jumlah pinjaman" name="jumlah_pinjam" required>
                        <div class="relative">
                            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-500">Rp</span>
                            <input id="jumlah_pinjam" name="jumlah_pinjam" type="number" min="100000" step="50000" x-model.number="jumlah" required class="form-control pl-9 num">
                        </div>
                    </x-field>
                    <x-field label="Tenor (bulan)" name="tenor" required>
                        <input id="tenor" name="tenor" type="number" min="1" max="60" x-model.number="tenor" required class="form-control num">
                    </x-field>
                    <x-field label="Bunga (% per bulan)" name="bunga_rate" required>
                        <input id="bunga_rate" name="bunga_rate" type="number" min="0" max="100" step="0.01" x-model.number="rate" required class="form-control num">
                    </x-field>
                </div>
                <dl class="grid grid-cols-3 gap-3 rounded-md border border-slate-200 bg-slate-50 px-3 py-3 text-sm">
                    <div><dt class="text-xs text-slate-500">Pokok/bulan</dt><dd class="num" x-text="rupiah(pokok)"></dd></div>
                    <div><dt class="text-xs text-slate-500">Bunga/bulan</dt><dd class="num" x-text="rupiah(bunga)"></dd></div>
                    <div><dt class="text-xs text-slate-500">Angsuran/bulan</dt><dd class="num font-semibold text-slate-900" x-text="rupiah(pokok + bunga)"></dd></div>
                </dl>
            </div>
            <x-slot:footer>
                <div class="flex justify-end gap-2">
                    <a href="{{ route('pengurus.pinjaman.index') }}" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary"><x-icon name="check" class="h-4 w-4" /> Simpan perubahan</button>
                </div>
            </x-slot:footer>
        </x-panel>
    </form>
</x-layouts.app>
