<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Startpagina-instelling per dashboardrol: indeling (dashboard|gewoon) + tegels (sleutels uit App\Support\DashboardTegels). */
class DashboardRolInstelling extends Model
{
    protected $table = 'dashboard_rol_instellingen';
    protected $guarded = [];
    protected $casts = ['tegels' => 'array'];
}
