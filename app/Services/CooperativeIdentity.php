<?php

namespace App\Services;

use App\Models\CooperativeSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Identitas dan pengaturan koperasi (satu baris, id = 1). Didaftarkan sebagai
 * scoped singleton sehingga hanya dibaca sekali per request.
 */
class CooperativeIdentity
{
    private ?CooperativeSetting $resolved = null;

    public function current(): CooperativeSetting
    {
        return $this->resolved ??= $this->load();
    }

    public function forget(): void
    {
        $this->resolved = null;
        Cache::forget('cooperative.identity');
    }

    private function load(): CooperativeSetting
    {
        try {
            if (! Schema::hasTable('cooperative_settings')) {
                return new CooperativeSetting;
            }

            return Cache::rememberForever('cooperative.identity', function () {
                return CooperativeSetting::query()->find(1) ?? tap(new CooperativeSetting, fn ($s) => $s->id = 1);
            });
        } catch (Throwable) {
            // Database belum siap (misal saat instalasi): pakai nilai bawaan.
            return new CooperativeSetting;
        }
    }
}
