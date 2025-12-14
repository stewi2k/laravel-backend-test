<?php

namespace App\Http\Controllers;

use App\Services\ExternalApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SearchController extends Controller
{
    private ExternalApiService $service;

    public function __construct(ExternalApiService $service)
    {
        $this->service = $service;
    }

    public function searchByYmd(Request $request)
    {
        $ymd = trim((string) $request->query('ymd'));

        $data = $this->service->fetch();

        Log::info('[DEBUG][YMD] After fetch', [
            'total' => $data->count(),
            'sample' => $data->take(3)->all(),
        ]);

        $filtered = $data
            ->filter(fn ($row) =>
                isset($row['ymd']) &&
                trim((string) $row['ymd']) === $ymd
            )
            ->values();

        Log::info('[DEBUG][YMD] After filter', [
            'filtered_total' => $filtered->count(),
        ]);

        return response()->json($filtered);
    }

    public function searchByNim(Request $request)
    {
        $nim = trim((string) $request->query('nim'));

        $data = $this->service->fetch();

        Log::info('[DEBUG][NIM] After fetch', [
            'total' => $data->count(),
            'sample' => $data->take(3)->all(),
        ]);

        $filtered = $data
            ->filter(fn ($row) =>
                isset($row['nim']) &&
                str_contains((string) $row['nim'], $nim)
            )
            ->values();

        Log::info('[DEBUG][NIM] After filter', [
            'filtered_total' => $filtered->count(),
        ]);

        return response()->json($filtered);
    }

    public function searchByName(Request $request)
    {
        $name = strtolower(trim((string) $request->query('name')));

        $data = $this->service->fetch();

        Log::info('[DEBUG][NAME] After fetch', [
            'total' => $data->count(),
            'sample' => $data->take(3)->all(),
        ]);

        $filtered = $data
            ->filter(fn ($row) =>
                isset($row['nama']) &&
                str_contains(
                    strtolower((string) $row['nama']),
                    $name
                )
            )
            ->values();

        Log::info('[DEBUG][NAME] After filter', [
            'filtered_total' => $filtered->count(),
        ]);

        return response()->json($filtered);
    }
}