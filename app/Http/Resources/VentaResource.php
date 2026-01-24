<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Venta
 */
class VentaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'cliente' => new ClienteResource($this->whenLoaded('cliente')),
            'tipo_venta' => $this->tipo_venta,
            'tipo_comprobante' => $this->tipo_comprobante,
            'numero_comprobante' => $this->numero_comprobante,
            'fecha_venta' => $this->fecha_venta instanceof \DateTimeInterface ? $this->fecha_venta->format('Y-m-d') : $this->fecha_venta,
            'fecha_vencimiento' => $this->fecha_vencimiento instanceof \DateTimeInterface ? $this->fecha_vencimiento->format('Y-m-d') : $this->fecha_vencimiento,
            'subtotal' => (float) $this->subtotal,
            'porcentaje_impuesto' => (float) $this->porcentaje_impuesto,
            'impuesto' => (float) $this->impuesto,
            'porcentaje_descuento' => (float) $this->porcentaje_descuento,
            'descuento' => (float) $this->descuento,
            'total' => (float) $this->total,
            'estado' => $this->estado,
            'observaciones' => $this->observaciones,
            'detalles' => DetalleVentaResource::collection($this->whenLoaded('detalles')),
            'can_edit' => $this->puede_editarse, // Accessor from model
            'created_at' => $this->created_at instanceof \DateTimeInterface ? $this->created_at->format('c') : $this->created_at,
        ];
    }
}
