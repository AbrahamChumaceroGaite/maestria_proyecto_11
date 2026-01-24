<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Compra
 */
class CompraResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'proveedor' => new ProveedorResource($this->whenLoaded('proveedor')),
            'tipo_compra' => $this->tipo_compra,
            'tipo_comprobante' => $this->tipo_comprobante,
            'numero_comprobante' => $this->numero_comprobante,
            'fecha_compra' => $this->fecha_compra instanceof \DateTimeInterface ? $this->fecha_compra->format('Y-m-d') : $this->fecha_compra,
            'fecha_vencimiento' => $this->fecha_vencimiento instanceof \DateTimeInterface ? $this->fecha_vencimiento->format('Y-m-d') : $this->fecha_vencimiento,
            'porcentaje_impuesto' => (float) $this->porcentaje_impuesto,
            'porcentaje_descuento' => (float) $this->porcentaje_descuento,
            'total' => (float) $this->total,
            'estado' => $this->estado,
            'observaciones' => $this->observaciones,
            'detalles' => DetalleCompraResource::collection($this->whenLoaded('detalles')),
            'can_edit' => $this->puede_editarse,
            'created_at' => $this->created_at instanceof \DateTimeInterface ? $this->created_at->format('c') : $this->created_at,
        ];
    }
}
