<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExternalApiService
{
    private string $url = 'https://ogienurdiana.com/career/ecc694ce4e7f6e45a5a7912cde9fe131';

    public function fetch(): Collection
    {
        $start = microtime(true);

        try {
            $response = Http::withHeaders([
                    'Accept' => 'application/json',
                ])
                ->withOptions([
                    'verify' => false,
                ])
                ->timeout(20)
                ->retry(2, 500)
                ->get($this->url);

            $duration = round((microtime(true) - $start) * 1000);

            Log::info('[ExternalAPI] Response received', [
                'status'       => $response->status(),
                'content_type' => $response->header('Content-Type'),
                'duration_ms'  => $duration,
            ]);

            // LOG JIKA BUKAN JSON
            if (!str_contains($response->header('Content-Type'), 'application/json')) {
                Log::warning('[ExternalAPI] Non-JSON response', [
                    'body_sample' => substr($response->body(), 0, 300),
                ]);
                return collect();
            }

            $rawData = $response->json('DATA');

            if (!is_string($rawData) || trim($rawData) === '') {
                Log::warning('[ExternalAPI] DATA field missing or empty', [
                    'body_sample' => substr($response->body(), 0, 300),
                ]);
                return collect();
            }

            $lines = preg_split('/\r\n|\r|\n/', trim($rawData));
            if ($lines === false) {
                $lines = [];
            }
            array_shift($lines); // remove header

            $parsed = collect($lines)
                ->map(function ($line) {
                    $parts = array_map('trim', explode('|', $line));

                    if (count($parts) < 3) {
                        Log::warning('[ExternalAPI] Skipping short/malformed line', [
                            'line_sample' => substr($line, 0, 200),
                            'parts' => $parts,
                        ]);
                        return null;
                    }

                    $rejoined = false;
                    if (count($parts) > 3) {
                        $nimCandidate = array_pop($parts);
                        $first = array_shift($parts);
                        $middle = implode(' | ', $parts);
                        $parts = [$first, $middle, $nimCandidate];
                        $rejoined = true;
                    }

                    $parts = array_map('trim', $parts);

                    $ymd = null;
                    $nama = null;
                    $nim = null;

                    foreach ($parts as $p) {
                        if ($ymd === null && preg_match('/^\d{6,8}$/', $p)) {
                            $ymd = $p;
                            continue;
                        }
                        if ($nim === null && preg_match('/^\d{6,}$/', $p)) {
                            $nim = $p;
                            continue;
                        }
                    }

                    if ($ymd !== null && $nim !== null) {
                        // assign name as the remaining part
                        foreach ($parts as $p) {
                            if ($p !== $ymd && $p !== $nim) {
                                $nama = $p;
                                break;
                            }
                        }
                    } else {
                        // fallback to positional mapping: YMD|Nama|NIM
                        $ymd = $parts[0] ?? '';
                        $nama = $parts[1] ?? '';
                        $nim = $parts[2] ?? '';
                    }

                    $ymd = trim((string) $ymd);
                    $nama = trim((string) $nama);
                    $nim = trim((string) $nim);

                    if ($rejoined) {
                        Log::info('[ExternalAPI] Normalized line with extra delimiters', [
                            'original_sample' => substr($line, 0, 200),
                            'result' => compact('ymd', 'nama', 'nim'),
                        ]);
                    }

                    if ($nama === '' && $nim === '') {
                        return null;
                    }

                    return [
                        'ymd'  => $ymd,
                        'nama' => $nama,
                        'nim'  => $nim,
                    ];
                })
                ->filter()
                ->values();

            Log::info('[ExternalAPI] Parsed successfully', [
                'total_rows' => $parsed->count(),
            ]);

            return $parsed;

        } catch (\Throwable $e) {
            Log::error('[ExternalAPI] Exception occurred', [
                'message' => $e->getMessage(),
            ]);
            return collect();
        }
    }
}