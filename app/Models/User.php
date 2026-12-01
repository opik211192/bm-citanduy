<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'unit_id',
        'no_hp',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /** Unit kerja user (lihat tabel units). */
    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * Rapikan nomor HP ke format internasional tanpa "+": 0812.. / +62 812-.. -> 62812..
     * (format ini yang dipakai API WhatsApp). Mengembalikan null bila kosong.
     */
    public static function normalisasiNoHp(?string $nomor): ?string
    {
        $angka = preg_replace('/\D+/', '', (string) $nomor);
        if ($angka === '') return null;
        if (str_starts_with($angka, '0')) $angka = '62' . substr($angka, 1);
        elseif (str_starts_with($angka, '8')) $angka = '62' . $angka;

        return $angka;
    }

    /** Untuk ditampilkan: +62 812-3456-7890 */
    public function getNoHpTampilAttribute(): string
    {
        if (!$this->no_hp) return '-';
        $lokal = substr($this->no_hp, 2); // 81234567890 -> 812-3456-7890

        return '+62 ' . substr($lokal, 0, 3) . '-' . trim(chunk_split(substr($lokal, 3), 4, '-'), '-');
    }

    public function isSuperadmin(): bool
    {
        return $this->hasRole(self::SUPERADMIN);
    }

    public const SUPERADMIN = 'Superadmin';
}
