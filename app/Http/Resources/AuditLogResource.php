<?php

namespace App\Http\Resources;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Shows which fields changed, never their values: the trail is for tracing access, and
 * the values of clinical records are personal health data.
 *
 * @mixin AuditLog
 */
class AuditLogResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'accion' => $this->accion,
            'usuario' => $this->whenLoaded('user', fn () => $this->user
                ? ['id' => $this->user->id, 'nombre' => $this->user->nombre]
                : null),
            'registro' => $this->auditable_type ? ['tipo' => $this->auditable_type, 'id' => $this->auditable_id] : null,
            'campos_cambiados' => array_values(array_unique([
                ...array_keys($this->valores_anteriores ?? []),
                ...array_keys($this->valores_nuevos ?? []),
            ])),
            'ip' => $this->ip,
            'user_agent' => $this->user_agent,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
