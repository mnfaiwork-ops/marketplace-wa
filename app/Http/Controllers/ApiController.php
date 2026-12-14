<?php

namespace App\Http\Controllers;

use App\Services\ApiData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        return $this->guarded($request, 'analytics:read', fn () => ApiData::summary(ApiData::days($request->query('hari'))));
    }

    public function analytics(Request $request): JsonResponse
    {
        return $this->guarded($request, 'analytics:read', fn () => ApiData::analytics(ApiData::days($request->query('hari'))));
    }

    public function bundles(Request $request): JsonResponse
    {
        return $this->guarded($request, 'catalog:read', fn () => ['brand' => config('brand.key'), 'data' => ApiData::bundles()]);
    }

    public function promos(Request $request): JsonResponse
    {
        return $this->guarded($request, 'catalog:read', fn () => ['brand' => config('brand.key'), 'data' => ApiData::promos()]);
    }

    private function guarded(Request $request, string $scope, callable $data): JsonResponse
    {
        if (! $request->attributes->get('token')->allows($scope)) {
            return response()->json(['message' => "Token ini tidak punya akses $scope."], 403);
        }

        return response()->json($data());
    }
}
