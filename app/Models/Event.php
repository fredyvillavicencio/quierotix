<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    public const ESTADO_ACTIVO = 'activo';

    public const ESTADO_INACTIVO = 'inactivo';

    public const ESTADOS = [self::ESTADO_ACTIVO, self::ESTADO_INACTIVO];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'codigo_evento',
        'recurrente_product_id',
        'recurrente_product_url',
        'nombre',
        'fecha',
        'hora',
        'lugar',
        'direccion',
        'estado',
        'precio',
        'imagen',
        'imagen_ticket',
        'imagen_cover',
    ];

    /**
     * The model's default values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'estado' => self::ESTADO_ACTIVO,
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'precio' => 'decimal:2',
    ];

    /**
     * Get the public URL for the event cover image.
     */
    protected function imagenUrl(): Attribute
    {
        return Attribute::get(
            fn (): ?string => $this->imagen ? url('public/'.$this->imagen) : null
        );
    }

    /**
     * Get the public URL for the event ticket image.
     */
    protected function imagenTicketUrl(): Attribute
    {
        return Attribute::get(
            fn (): ?string => $this->imagen_ticket ? url('public/'.$this->imagen_ticket) : null
        );
    }

    /**
     * Get the public URL for the event purchase page cover image.
     */
    protected function imagenCoverUrl(): Attribute
    {
        return Attribute::get(
            fn (): ?string => $this->imagen_cover ? url('public/'.$this->imagen_cover) : null
        );
    }

    /**
     * Get the available status options.
     *
     * @return array<string, string>
     */
    public static function estadoOptions(): array
    {
        return [
            self::ESTADO_ACTIVO => 'Activo',
            self::ESTADO_INACTIVO => 'Inactivo',
        ];
    }

    /**
     * Determine whether the event is active.
     */
    public function isActivo(): bool
    {
        return $this->estado === self::ESTADO_ACTIVO;
    }

    /**
     * Scope a query to only include active events.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('estado', self::ESTADO_ACTIVO);
    }

    /**
     * Get the locations (sections) configured for the event.
     */
    public function locations(): HasMany
    {
        return $this->hasMany(EventLocation::class);
    }

    /**
     * Determine whether the event has configured locations.
     */
    public function hasLocations(): bool
    {
        return $this->locations()->exists();
    }

    /**
     * Get the participants for the event.
     */
    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    /**
     * Get the tickets for the event.
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
