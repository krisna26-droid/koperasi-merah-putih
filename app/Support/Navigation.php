<?php

namespace App\Support;

use App\Models\Pinjaman;
use App\Models\User;

/**
 * Struktur menu sidebar per peran. Satu sumber untuk sidebar desktop dan
 * navigasi mobile agar tidak ada tautan yang berbeda di antara keduanya.
 */
final class Navigation
{
    /**
     * @return list<array{label: string, items: list<array{label: string, route: string, icon: string, active: string, badge?: int}>}>
     */
    public static function for(User $user): array
    {
        $menu = $user->isKetua() ? self::ketua() : self::pengurus();

        // Sembunyikan menu fitur yang dinonaktifkan (lihat config/koperasi.php).
        return array_values(array_filter(array_map(function (array $group) {
            $group['items'] = array_values(array_filter($group['items'], fn (array $item) => self::enabled($item['feature'] ?? null)));

            return $group;
        }, $menu), fn (array $group) => $group['items'] !== []));
    }

    /**
     * Fitur opsional yang dapat dimatikan: neraca_saldo, laba_rugi.
     */
    public static function enabled(?string $feature): bool
    {
        return $feature === null || (bool) config("koperasi.fitur.{$feature}", false);
    }

    /** @return list<array<string, mixed>> */
    private static function pengurus(): array
    {
        return [
            ['label' => 'Ringkasan', 'items' => [
                ['label' => 'Dashboard', 'route' => 'pengurus.dashboard', 'icon' => 'dashboard', 'active' => 'pengurus.dashboard'],
            ]],
            ['label' => 'Operasional', 'items' => [
                ['label' => 'Anggota', 'route' => 'pengurus.anggota.index', 'icon' => 'users', 'active' => 'pengurus.anggota.*'],
                ['label' => 'Simpanan', 'route' => 'pengurus.simpanan.index', 'icon' => 'wallet', 'active' => 'pengurus.simpanan.*'],
                ['label' => 'Pinjaman', 'route' => 'pengurus.pinjaman.index', 'icon' => 'banknote', 'active' => 'pengurus.pinjaman.*'],
                ['label' => 'Angsuran', 'route' => 'pengurus.angsuran.index', 'icon' => 'receipt', 'active' => 'pengurus.angsuran.*'],
            ]],
            ['label' => 'Akuntansi', 'items' => [
                ['label' => 'Jurnal Umum', 'route' => 'pengurus.jurnal.index', 'icon' => 'book-open', 'active' => 'pengurus.jurnal.*'],
                ['label' => 'Buku Besar', 'route' => 'pengurus.buku-besar.index', 'icon' => 'book', 'active' => 'pengurus.buku-besar.*'],
                ['label' => 'Neraca Saldo', 'route' => 'pengurus.neraca-saldo.index', 'icon' => 'scale', 'active' => 'pengurus.neraca-saldo.*', 'feature' => 'neraca_saldo'],
                ['label' => 'Laba Rugi (SHU)', 'route' => 'pengurus.laba-rugi.index', 'icon' => 'chart', 'active' => 'pengurus.laba-rugi.*', 'feature' => 'laba_rugi'],
                ['label' => 'Master Akun', 'route' => 'pengurus.coa.index', 'icon' => 'layers', 'active' => 'pengurus.coa.*'],
            ]],
            ['label' => 'Laporan', 'items' => [
                ['label' => 'Pusat Laporan', 'route' => 'pengurus.laporan.index', 'icon' => 'file-text', 'active' => 'pengurus.laporan.*'],
                ['label' => 'Rekening Koran', 'route' => 'pengurus.rekening-koran.index', 'icon' => 'file-spreadsheet', 'active' => 'pengurus.rekening-koran.*'],
                ['label' => 'Log Aktivitas', 'route' => 'pengurus.activity-logs.index', 'icon' => 'history', 'active' => 'pengurus.activity-logs.*'],
            ]],
            ['label' => 'Sistem', 'items' => [
                ['label' => 'Pengaturan Sistem', 'route' => 'pengurus.settings.system.edit', 'icon' => 'sliders', 'active' => 'pengurus.settings.*'],
            ]],
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function ketua(): array
    {
        $pending = Pinjaman::query()->where('status', 'Pengajuan')->count();

        return [
            ['label' => 'Ringkasan', 'items' => [
                ['label' => 'Dashboard', 'route' => 'ketua.dashboard', 'icon' => 'dashboard', 'active' => 'ketua.dashboard'],
                ['label' => 'Persetujuan', 'route' => 'ketua.approval.index', 'icon' => 'inbox', 'active' => 'ketua.approval.*', 'badge' => $pending],
            ]],
            ['label' => 'Monitoring', 'items' => [
                ['label' => 'Anggota', 'route' => 'ketua.anggota.index', 'icon' => 'users', 'active' => 'ketua.anggota.*'],
                ['label' => 'Simpanan', 'route' => 'ketua.simpanan.index', 'icon' => 'wallet', 'active' => 'ketua.simpanan.*'],
                ['label' => 'Pinjaman', 'route' => 'ketua.pinjaman.index', 'icon' => 'banknote', 'active' => 'ketua.pinjaman.*'],
                ['label' => 'Angsuran', 'route' => 'ketua.angsuran.index', 'icon' => 'receipt', 'active' => 'ketua.angsuran.*'],
            ]],
            ['label' => 'Akuntansi', 'items' => [
                ['label' => 'Jurnal Umum', 'route' => 'ketua.laporan.jurnal', 'icon' => 'book-open', 'active' => 'ketua.laporan.jurnal*'],
                ['label' => 'Buku Besar', 'route' => 'ketua.laporan.buku-besar', 'icon' => 'book', 'active' => 'ketua.laporan.buku-besar'],
                ['label' => 'Neraca Saldo', 'route' => 'ketua.neraca-saldo', 'icon' => 'scale', 'active' => 'ketua.neraca-saldo', 'feature' => 'neraca_saldo'],
                ['label' => 'Laba Rugi (SHU)', 'route' => 'ketua.laba-rugi', 'icon' => 'chart', 'active' => 'ketua.laba-rugi', 'feature' => 'laba_rugi'],
            ]],
            ['label' => 'Laporan', 'items' => [
                ['label' => 'Pusat Laporan', 'route' => 'ketua.laporan.index', 'icon' => 'file-text', 'active' => ['ketua.laporan.index', 'ketua.laporan.anggota', 'ketua.laporan.simpanan', 'ketua.laporan.pinjaman', 'ketua.laporan.angsuran']],
                ['label' => 'Rekening Koran', 'route' => 'ketua.rekening-koran', 'icon' => 'file-spreadsheet', 'active' => 'ketua.rekening-koran'],
                ['label' => 'Log Aktivitas', 'route' => 'ketua.activity-logs.index', 'icon' => 'history', 'active' => 'ketua.activity-logs.*'],
            ]],
            ['label' => 'Administrasi', 'items' => [
                ['label' => 'Pengguna', 'route' => 'ketua.users.index', 'icon' => 'user-cog', 'active' => 'ketua.users.*'],
                ['label' => 'Identitas Koperasi', 'route' => 'ketua.settings.identity.edit', 'icon' => 'building', 'active' => 'ketua.settings.*'],
            ]],
        ];
    }

    /**
     * Nama route untuk halaman yang dipakai bersama Pengurus dan Ketua.
     */
    private const SHARED_ROUTES = [
        'pengurus' => [
            'jurnal' => 'pengurus.jurnal.index',
            'jurnal.detail' => 'pengurus.jurnal.detail',
            'buku-besar' => 'pengurus.buku-besar.index',
            'neraca-saldo' => 'pengurus.neraca-saldo.index',
            'laba-rugi' => 'pengurus.laba-rugi.index',
            'rekening-koran' => 'pengurus.rekening-koran.index',
            'laporan' => 'pengurus.laporan.index',
            'laporan.anggota' => 'pengurus.laporan.anggota',
            'laporan.simpanan' => 'pengurus.laporan.simpanan',
            'laporan.pinjaman' => 'pengurus.laporan.pinjaman',
            'laporan.angsuran' => 'pengurus.laporan.angsuran',
            'log' => 'pengurus.activity-logs.index',
        ],
        'ketua' => [
            'jurnal' => 'ketua.laporan.jurnal',
            'jurnal.detail' => 'ketua.laporan.jurnal.detail',
            'buku-besar' => 'ketua.laporan.buku-besar',
            'neraca-saldo' => 'ketua.neraca-saldo',
            'laba-rugi' => 'ketua.laba-rugi',
            'rekening-koran' => 'ketua.rekening-koran',
            'laporan' => 'ketua.laporan.index',
            'laporan.anggota' => 'ketua.laporan.anggota',
            'laporan.simpanan' => 'ketua.laporan.simpanan',
            'laporan.pinjaman' => 'ketua.laporan.pinjaman',
            'laporan.angsuran' => 'ketua.laporan.angsuran',
            'log' => 'ketua.activity-logs.index',
        ],
    ];

    /**
     * @param  array<string, mixed>|string  $parameters
     */
    public static function route(string $key, array|string $parameters = []): string
    {
        $prefix = auth()->user()?->routePrefix() ?? 'pengurus';

        return route(self::SHARED_ROUTES[$prefix][$key], $parameters);
    }
}
