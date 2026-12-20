<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Pinjaman extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'tb_pinjaman';

    protected $primaryKey = 'id_pinjam';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id_pinjam',
        'id_anggota',
        'jumlah_pinjam',
        'tenor',
        'bunga_rate',
        'pokok_per_bulan',
        'bunga_per_bulan',
        'sisa_tagihan',
        'status',
        'is_jurnaled',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'jumlah_pinjam' => 'decimal:2',
        'tenor' => 'integer',
        'bunga_rate' => 'decimal:2',
        'pokok_per_bulan' => 'decimal:2',
        'bunga_per_bulan' => 'decimal:2',
        'sisa_tagihan' => 'decimal:2',
        'is_jurnaled' => 'boolean',
        'approved_at' => 'datetime',
    ];

    public function deleter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by', 'username');
    }

    // Relationships
    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class, 'id_anggota', 'id_anggota');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'username');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by', 'username');
    }

    public function angsuran(): HasMany
    {
        return $this->hasMany(Angsuran::class, 'id_pinjam', 'id_pinjam');
    }

    /** Daftar status beserta urutan tampil yang wajar untuk monitoring. */
    public const STATUSES = ['Pengajuan', 'Berjalan', 'Disetujui', 'Lunas', 'Ditolak'];

    /**
     * Tanggal jatuh tempo angsuran ke-n, dihitung dari tanggal pencairan.
     */
    public function dueDateFor(int $installmentNumber): Carbon
    {
        $anchor = Carbon::parse($this->approved_at ?? $this->created_at ?? now());

        return $anchor->copy()->addMonthsNoOverflow($installmentNumber)->startOfDay();
    }

    /**
     * Jatuh tempo angsuran berikutnya. Gunakan withCount('angsuran') agar tidak N+1.
     */
    public function nextDueDate(): Carbon
    {
        $paid = $this->angsuran_count ?? $this->angsuran()->count();

        return $this->dueDateFor($paid + 1);
    }

    public function isOverdue(): bool
    {
        return $this->status === 'Berjalan' && $this->nextDueDate()->lt(today());
    }

    public function monthlyInstallment(): float
    {
        return round((float) $this->pokok_per_bulan + (float) $this->bunga_per_bulan, 2);
    }
}
