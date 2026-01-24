<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\DetalleVenta
 */
class DetalleVentaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'producto_id' => $this->producto_id,
            'producto_nombre' => $this->producto->nombre ?? null, // @phpstan-ignore-line
            'cantidad' => $this->cantidad,
            'precio_unitario' => (float) $this->precio_unitario,
            'porcentaje_descuento' => (float) $this->porcentaje_descuento,
            'descuento' => (float) $this->descuento,
            'subtotal' => (float) $this->subtotal,
            'total' => (float) $this->total,
        ];
    }
}
