<?php

namespace App\Models\Bulkretour;

use Illuminate\Database\Eloquent\Model;

class MeldingRegel extends Model
{
    protected $table = 'bulkretour_melding_regels';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_overig' => 'boolean', 'aantal' => 'integer'];
    }
}
