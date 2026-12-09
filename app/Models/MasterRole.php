<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MasterRole extends Model
{
    use HasFactory, SoftDeletes;

    public const SCOPE_INTERNAL = 'internal';
    public const SCOPE_DEPARTMENT_ONLY = 'department_only';

    protected $fillable = [
        'code',
        'name',
        'description',
        'access_scope',
        'is_system',
        'is_active',
        'order_index',
    ];

    protected $casts = [
        'is_system' => 'boolean',
        'is_active' => 'boolean',
        'order_index' => 'integer',
    ];

    public function isDepartmentScoped(): bool
    {
        return $this->access_scope === self::SCOPE_DEPARTMENT_ONLY;
    }

    /**
     * Users assigned to this role (via code).
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role', 'code');
    }
}
