<?php

namespace App\Models;

use App\Models\Concerns\HasAuditLog;
use App\Models\Concerns\HasRoles;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes, HasRoles, HasApiTokens, HasAuditLog;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_PENDING = 'pending_activation';
    public const STATUS_DISABLED = 'disabled';

    protected $fillable = [
        'name', 'email', 'password', 'employee_id',
        'is_super_admin', 'active', 'last_login_at',
        'allowed_areas', 'allowed_depots', 'allowed_countries',
        'status', 'activation_token', 'activation_token_expires_at', 'activation_mail_sent_at',
    ];

    protected $hidden = ['password', 'remember_token', 'activation_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'activation_token_expires_at' => 'datetime',
            'activation_mail_sent_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'active' => 'boolean',
            'allowed_areas' => 'array',
            'allowed_depots' => 'array',
            'allowed_countries' => 'array',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Heeft de user (1) een permission op een app
     * EN (2) overlap met de restricties van die app op area/depot/country
     * OF de {slug}.global permission die alles bypasses.
     */
    public function applications()
    {
        $query = Application::query()->where('active', true);

        if (! $this->is_super_admin) {
            // App zichtbaar als (a) een van je rollen direct aan de app is
            // gekoppeld (launcher-vinkjes bij Beheer > Rollen), of
            // (b) je via je rollen een permissie van die app hebt.
            $roleIds = $this->roles()->select('roles.id');

            $query->where(function ($q) use ($roleIds) {
                $q->whereIn('id', function ($sub) use ($roleIds) {
                    $sub->select('application_id')
                        ->from('application_role')
                        ->whereIn('role_id', $roleIds);
                })->orWhereIn('id', function ($sub) use ($roleIds) {
                    $sub->select('application_id')
                        ->from('permissions')
                        ->whereIn('id', function ($q2) use ($roleIds) {
                            $q2->select('permission_id')
                                ->from('role_permissions')
                                ->whereIn('role_id', $roleIds);
                        })
                        ->whereNotNull('application_id');
                });
            });
        }

        $apps = $query->orderBy('sort_order')->get();

        // Post-query area/depot/country filter — eenvoudiger dan complex SQL omdat
        // JSON-overlap in MySQL/Maria niet altijd portable is.
        return $apps->filter(function (Application $app) {
            if ($this->is_super_admin) {
                return true;
            }
            // Override via {slug}.global permissie
            if ($this->hasPermission($app->slug . '.global')) {
                return true;
            }
            return $this->matchesAppRestrictions($app);
        })->values();
    }

    public function matchesAppRestrictions(Application $app): bool
    {
        // Lege toegangslijst op het account → terugvallen op de medewerkerkaart (zoals /api/me)
        $areas = $this->allowed_areas ?: ($this->employee?->area ? [$this->employee->area] : null);
        $depots = $this->allowed_depots ?: ($this->employee?->depot ? [$this->employee->depot] : null);
        $countries = $this->allowed_countries ?: ($this->employee?->country ? [$this->employee->country] : null);

        return $this->overlaps($app->restricted_to_areas, $areas)
            && $this->overlaps($app->restricted_to_depots, $depots)
            && $this->overlaps($app->restricted_to_countries, $countries);
    }

    /**
     * Lege app-restrictie = iedereen mag.
     * Niet-lege restrictie = user moet overlap hebben in zijn allowed-lijst.
     */
    private function overlaps(?array $appRestriction, ?array $userAllowed): bool
    {
        if (empty($appRestriction)) {
            return true;
        }
        if (empty($userAllowed)) {
            return false;
        }
        return count(array_intersect($appRestriction, $userAllowed)) > 0;
    }

    /** Tweestapsverificatie aan (bevestigd)? */
    public function heeftTweeStaps(): bool
    {
        return $this->two_factor_confirmed_at !== null && ! empty($this->two_factor_secret);
    }

    /** Beheerder van CORE (voor de oproep om tweestaps aan te zetten). */
    public function isCoreBeheerder(): bool
    {
        return (bool) $this->is_super_admin || $this->hasRole(['super-admin', 'administrator']);
    }
}
