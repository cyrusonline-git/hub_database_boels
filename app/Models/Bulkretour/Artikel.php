<?php

namespace App\Models\Bulkretour;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Artikel extends Model
{
    protected $table = 'bulkretour_artikelen';

    public const UPDATED_AT = null;

    public const CATEGORIEEN = ['Projecten' => 'Bulk retouren projecten', 'Meszekeringen' => 'Meszekeringen'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['actief' => 'boolean'];
    }

    public function scopeActief(Builder $q): Builder
    {
        return $q->where('actief', true);
    }

    /** Vaste volgorde zoals de oude app: per lijst, op naam. */
    public function scopeGesorteerd(Builder $q): Builder
    {
        return $q->orderByDesc('categorie')->orderBy('naam');
    }
}
