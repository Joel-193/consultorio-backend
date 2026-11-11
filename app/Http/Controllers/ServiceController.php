<?php

namespace App\Http\Controllers;

use App\Http\Resources\ServiceResource;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Catalog of billable services with their price. Read only for now: it is small and
 * comes from the seeder, so it is listed without pagination to anyone signed in.
 */
class ServiceController extends Controller
{
    /**
     * List every service ordered by name; ?activo=1 returns only the ones that can be charged.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['activo' => ['nullable', 'boolean']]);

        return ServiceResource::collection(
            Service::when($request->boolean('activo'), fn ($query) => $query->where('activo', true))->orderBy('nombre')->get()
        );
    }
}
