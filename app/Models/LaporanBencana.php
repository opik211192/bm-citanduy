<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class LaporanBencana extends Model
{
    protected $table = 'laporan_bencana';

    public const MENUNGGU = 'menunggu';
    public const TERVERIFIKASI = 'terverifikasi';
    public const DITOLAK = 'ditolak';

    protected $fillable = [
        'kode', 'jenis_bencana', 'waktu_kejadian', 'lokasi', 'keterangan',
        'lat', 'lng', 'akurasi', 'sumber_lokasi', 'foto', 'waktu_foto',
        'user_id', 'status', 'diverifikasi_oleh', 'diverifikasi_pada', 'catatan_verifikasi',
    ];

    protected $casts = [
        'waktu_kejadian'    => 'datetime',
        'waktu_foto'        => 'datetime',
        'diverifikasi_pada' => 'datetime',
        'lat'               => 'float',
        'lng'               => 'float',
        'akurasi'           => 'float',
    ];

    /* ---------------- relasi ---------------- */

    public function pelapor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function verifikator()
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    /* ---------------- scope ---------------- */

    public function scopeTerverifikasi(Builder $q): Builder
    {
        return $q->where('status', self::TERVERIFIKASI);
    }

    /** Filter tanggal kejadian (format Y-m-d, boleh kosong). */
    public function scopeAntaraTanggal(Builder $q, ?string $dari, ?string $sampai): Builder
    {
        return $q
            ->when($dari, fn ($q) => $q->whereDate('waktu_kejadian', '>=', $dari))
            ->when($sampai, fn ($q) => $q->whereDate('waktu_kejadian', '<=', $sampai));
    }

    /* ---------------- bantuan tampilan ---------------- */

    public function getWarnaAttribute(): string
    {
        return config('bencana.jenis')[$this->jenis_bencana] ?? '#64748b';
    }

    public function getStatusLabelAttribute(): string
    {
        return config("bencana.status.{$this->status}.label", ucfirst($this->status));
    }

    public function getStatusWarnaAttribute(): string
    {
        return config("bencana.status.{$this->status}.warna", '#64748b');
    }

    public function getFotoUrlAttribute(): string
    {
        return route('bencana.foto', $this);
    }

    /** Siapa yang boleh melihat laporan ini (detail & foto). */
    public function bolehDilihatOleh(?User $user): bool
    {
        if (!$user) return false;

        return $this->status === self::TERVERIFIKASI
            || $user->can('view laporan bencana')
            || $this->user_id === $user->id;
    }

    /** Kode unik: LB-YYYYMMDD-#### */
    public static function buatKode(): string
    {
        $prefix = 'LB-' . now()->format('Ymd') . '-';
        $terakhir = static::where('kode', 'like', $prefix . '%')->max('kode');
        $nomor = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;

        return $prefix . str_pad($nomor, 4, '0', STR_PAD_LEFT);
    }
}
