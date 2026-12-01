<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Unit extends Model
{
    protected $fillable = ['nama', 'parent_id', 'urutan'];

    /** Unit atasan. */
    public function parent()
    {
        return $this->belongsTo(Unit::class, 'parent_id');
    }

    /** Unit di bawahnya. */
    public function subUnits()
    {
        return $this->hasMany(Unit::class, 'parent_id')->orderBy('urutan');
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    /**
     * Semua unit sebagai daftar datar berurutan sesuai struktur,
     * masing-masing diberi atribut "level" (0 = paling atas) untuk indentasi di dropdown.
     */
    public static function tree(): Collection
    {
        $all = static::orderBy('urutan')->orderBy('id')->get()->groupBy('parent_id');
        $result = collect();

        $walk = function ($parentId, int $level) use (&$walk, $all, $result) {
            foreach ($all->get($parentId, collect()) as $unit) {
                $unit->level = $level;
                $result->push($unit);
                $walk($unit->id, $level + 1);
            }
        };
        $walk(null, 0);

        return $result;
    }
}
