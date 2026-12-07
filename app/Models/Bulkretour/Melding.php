<?php

namespace App\Models\Bulkretour;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Melding extends Model
{
    protected $table = 'bulkretour_meldingen';

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['mail_verstuurd' => 'boolean', 'created_at' => 'datetime'];
    }

    public function regels()
    {
        return $this->hasMany(MeldingRegel::class, 'melding_id')->orderBy('is_overig')->orderBy('artikel_naam');
    }

    /** Meldingen van deze medewerker (op e-mail, anders op naam — zoals de oude app). */
    public function scopeVan(Builder $q, ?string $email, string $naam): Builder
    {
        return $q->where(fn ($w) => $w->when($email, fn ($x) => $x->where('melder_email', $email))->orWhere('melder_naam', $naam));
    }
}
