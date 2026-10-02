<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Admin extends Authenticatable
{
    use Notifiable;

    protected $table = 'admins';

    protected $fillable = ['name', 'email', 'password', 'role'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'password' => 'hashed',
    ];

    /**
     * Kiểm tra có phải Quản trị viên cấp cao (Admin) hay không.
     */
    public function isAdmin(): bool
    {
        return ($this->role ?? 'admin') === 'admin';
    }

    /**
     * Kiểm tra có phải Hỗ trợ viên (Support / CSKH) hay không.
     */
    public function isSupport(): bool
    {
        return ($this->role ?? 'admin') === 'support';
    }
}
