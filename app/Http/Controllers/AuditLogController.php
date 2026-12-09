<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexAuditLogRequest;
use App\Http\Resources\AuditLogResource;
use App\Models\AuditLog;
use Carbon\CarbonImmutable;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Read-only query of the audit trail for the administrator (B-06).
 */
class AuditLogController extends Controller
{
    /**
     * List the entries, most recent first, filtered by user, action, record type and period.
     */
    public function index(IndexAuditLogRequest $request): AnonymousResourceCollection
    {
        $logs = AuditLog::query()
            ->with('user')
            ->when($request->integer('user_id'), fn ($query, $userId) => $query->where('user_id', $userId))
            ->when($request->filled('accion'), fn ($query) => $query->where('accion', $request->string('accion')))
            ->when($request->filled('auditable_type'), fn ($query) => $query->where('auditable_type', $request->string('auditable_type')))
            ->when($request->filled('from'), fn ($query) => $query->where('created_at', '>=', CarbonImmutable::parse($request->string('from'))->startOfDay()))
            ->when($request->filled('to'), fn ($query) => $query->where('created_at', '<', CarbonImmutable::parse($request->string('to'))->addDay()->startOfDay()))
            ->latest('id')
            ->paginate($request->integer('per_page', 20));

        return AuditLogResource::collection($logs);
    }
}
