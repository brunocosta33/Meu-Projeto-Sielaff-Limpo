<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;
use Illuminate\Notifications\Notifiable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Laratrust\Contracts\LaratrustUser;
use Laratrust\Traits\HasRolesAndPermissions;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Notification;
use App\Models\TaskSchedule;

class User extends Authenticatable implements LaratrustUser
{
    use HasRolesAndPermissions;
    use Notifiable;
    use SoftDeletes;

   

    /** Um só verificador por utilizador e por pedido, que lembra os perfis (ver App\Support\MemoUserChecker). */
    private ?\App\Support\MemoUserChecker $memoChecker = null;

    protected function laratrustUserChecker(): \Laratrust\Checkers\User\UserChecker
    {
        return $this->memoChecker ??= new \App\Support\MemoUserChecker($this);
    }


    public function role()
    {
        return $this->belongsToMany(Role::class, 'role_user');
    }



    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['name', 'email', 'password', 'last_login', 'role_id', 'lang'];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function client()
    {
        return $this->hasOne(Client::class);
    }

    public function contact()
    {
        return $this->hasOne(Contact::class);
    }



    public function hasPermissionsOrRole($permissions_array)
    {
        foreach ($permissions_array as $permission) {
            $roles = self::rolesWithPermission($permission);

            if (!($roles && $this->hasRole($roles)) && !$this->hasPermission($permission)) {
                return false;
            }
        }
        return true;
    }


    public function hasAnyPermissionsOrRole($permissions_array)
    {
        foreach ($permissions_array as $permission) {
            $roles = self::rolesWithPermission($permission);

            if (($roles && $this->hasRole($roles)) || $this->hasPermission($permission)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Nomes dos perfis que têm uma permissão. A tabela é lida uma só vez por pedido
     * (antes eram 3 consultas por permissão, repetidas em cada item do menu).
     */
    private static ?array $permissionRoles = null;

    private static function rolesWithPermission(string $permission): array
    {
        if (self::$permissionRoles === null) {
            self::$permissionRoles = DB::table('permission_role')
                ->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')
                ->join('roles', 'roles.id', '=', 'permission_role.role_id')
                ->whereNull('permissions.deleted_at')
                ->whereNull('roles.deleted_at')
                ->get(['permissions.name as permission', 'roles.name as role'])
                ->groupBy('permission')
                ->map(fn ($rows) => $rows->pluck('role')->unique()->values()->all())
                ->all();
        }

        return self::$permissionRoles[$permission] ?? [];
    }


    public function hasAnyRole($roles_array)
    {
        foreach ($roles_array as $role) {
            if ($this->hasRole($role->name))
                return true;
        }
        return false;
    }
    /**
     * Send the password reset notification.
     *
     * @param  string  $token
     * @return void
     */
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new \App\Notifications\MailResetPasswordNotification($token));
        // Notification::send($user, new \App\Notifications\MailResetPasswordNotification($token));
    }

    public function sendEmailVerificationNotification()
    {
        $this->notify(new \App\Notifications\CustomVerifyEmail);
    }

        
    public function teams()
    {
        return $this->belongsToMany(Team::class, 'team_user', 'user_id', 'team_id');
    }

    public function taskSchedules()
    {
        return $this->belongsToMany(TaskSchedule::class)
            ->withPivot('estado', 'comentarios', 'data_conclusao')
            ->withTimestamps();
    }

    public function technicianItemStocks()
    {
        return $this->hasMany(TechnicianItemStock::class, 'technician_id');
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class, 'technician_id');
    }

    public function createdStockMovements()
    {
        return $this->hasMany(StockMovement::class, 'created_by');
    }



}
