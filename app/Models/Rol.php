<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Modelo Rol
 *
 * Representa un rol del sistema que agrupa permisos.
 * Los usuarios pueden tener múltiples roles.
 *
 * @property int $id
 * @property string $codigo
 * @property string $nombre
 * @property string $descripcion
 * @property bool $estado
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Permiso> $permisos
 * @property-read int|null $permisos_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, User> $usuarios
 * @property-read int|null $usuarios_count
 * @property-read int $cantidad_permisos
 * @property-read int $cantidad_usuarios
 *
 * @method static Builder|Rol activos()
 * @method static Builder|Rol inactivos()
 * @method static \Database\Factories\RolFactory factory(...$parameters)
 */
class Rol extends Model
{
    /** @use HasFactory<\Database\Factories\RolFactory> */
    use HasFactory;

    protected $table = 'roles';

    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
        'estado',
    ];

    protected $casts = [
        'estado' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $appends = [
        'cantidad_permisos',
        'cantidad_usuarios',
    ];

    public const CODIGO_PREFIJO = 'ROL';

    /*
    |--------------------------------------------------------------------------
    | RELACIONES ELOQUENT
    |--------------------------------------------------------------------------
    */

    /**
     * @return BelongsToMany<Permiso, $this>
     */
    public function permisos(): BelongsToMany
    {
        return $this->belongsToMany(Permiso::class, 'rol_permiso', 'rol_id', 'permiso_id')
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'rol_usuario', 'rol_id', 'user_id')
            ->withTimestamps();
    }

    /*
    |--------------------------------------------------------------------------
    | QUERY SCOPES
    |--------------------------------------------------------------------------
    */

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('estado', true);
    }

    public function scopeInactivos(Builder $query): Builder
    {
        return $query->where('estado', false);
    }

    /*
    |--------------------------------------------------------------------------
    | ACCESSORS (GETTERS)
    |--------------------------------------------------------------------------
    */

    public function getCantidadPermisosAttribute(): int
    {
        return $this->permisos()->count();
    }

    public function getCantidadUsuariosAttribute(): int
    {
        return $this->usuarios()->count();
    }

    /*
    |--------------------------------------------------------------------------
    | MÉTODOS ESTÁTICOS
    |--------------------------------------------------------------------------
    */

    public static function generarCodigo(): string
    {
        $ultimo = self::orderBy('id', 'desc')->first();
        /** @var Rol|null $ultimo */
        $numero = $ultimo ? (int) substr($ultimo->codigo, strlen(self::CODIGO_PREFIJO)) + 1 : 1;

        return self::CODIGO_PREFIJO . str_pad((string) $numero, 4, '0', STR_PAD_LEFT);
    }

    /*
    |--------------------------------------------------------------------------
    | MÉTODOS DE NEGOCIO
    |--------------------------------------------------------------------------
    */

    /**
     * Verifica si el rol tiene un permiso específico
     */
    public function tienePermiso(string $codigoPermiso): bool
    {
        return $this->permisos()->where('codigo', $codigoPermiso)->exists();
    }

    /**
     * Asigna permisos al rol (reemplaza los existentes)
     *
     * @param array<int> $permisoIds
     */
    public function asignarPermisos(array $permisoIds): void
    {
        $this->permisos()->sync($permisoIds);
    }

    /**
     * Agrega permisos al rol (sin reemplazar)
     *
     * @param array<int> $permisoIds
     */
    public function agregarPermisos(array $permisoIds): void
    {
        $this->permisos()->syncWithoutDetaching($permisoIds);
    }

    /**
     * Quita un permiso del rol
     */
    public function quitarPermiso(int $permisoId): void
    {
        $this->permisos()->detach($permisoId);
    }
}
