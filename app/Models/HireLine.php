<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** SAP-export (zie config/sap.php, docs/sap-uploads.md). */
class HireLine extends Model
{
    protected $table = 'hire_lines';

    /**
     * De WOW bevat (sinds 06-12-2026) alle Industrial-depots, maar alle bestaande schermen en API's (Dashboard,
     * Nova, klantportalen, stockplanner, PO-bewaking …) rekenen bewust alleen met het standaarddepot (759).
     * Daarom filtert elke HireLine-query standaard op config('sap.wow_standaard_depot'). Landelijk zoeken kan
     * alleen bewust: HireLine::landelijk() (bv. inhuur-app, machine opzoeken voor de schade-app).
     */
    protected static function booted(): void
    {
        static::addGlobalScope('standaarddepot', function ($q) {
            $depot = (string) config('sap.wow_standaard_depot', '');
            if ($depot !== '') {
                $q->where('hire_lines.depot', $depot);
            }
        });
    }

    /** Query over alle depots (zonder het standaarddepot-filter). */
    public static function landelijk()
    {
        return static::withoutGlobalScope('standaarddepot');
    }

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['qty_out'=>'float','weekly_hire_rate'=>'float','week_rate'=>'float','discount'=>'float','waiver'=>'float','coll_doc_printed'=>'boolean','hire_date'=>'date:Y-m-d','delivery_date'=>'date:Y-m-d','est_return_date'=>'date:Y-m-d','coll_date'=>'date:Y-m-d'];
}
