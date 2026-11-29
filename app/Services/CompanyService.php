<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Company;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CompanyService
{
    /**
     * Get paginated and filtered companies list.
     *
     * @param array<string, mixed> $filters
     */
    public function getPaginatedList(array $filters): LengthAwarePaginator
    {
        $query = Company::query();
        // Uncomment the line below if you want to eager load the 'department' relationship
        //$query = Company::query()->with('relasi');

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function ($q) use ($search): void {
                $q->where('company_code', 'like', "%{$search}%")
                    // Tambahkan relasi/kolom pencarian lain jika diperlukan, contoh:
                    ->orWhere('company_name', 'like', "%{$search}%");
            });
        }

        return $query->latest()->orderBy('id', 'desc')->paginate(10);
    }

    /**
     * Store a newly created company in storage.
     *
     * @param array<string, mixed> $data
     */
    public function store(array $data): Company
    {
        return DB::transaction(function () use ($data): Company {
            return Company::create($data);
        });
    }

    /**
     * Update the specified company in storage.
     *
     * @param array<string, mixed> $data
     */
    public function update(Company $company, array $data): Company
    {
        return DB::transaction(function () use ($company, $data): Company {
            $company->update($data);

            return $company->fresh();
        });
    }

    /**
     * Remove the specified company from storage.
     *
     * @throws Exception
     */
    public function delete(Company $company): bool
    {
        // Contoh validasi relasi sebelum dihapus (sesuaikan dengan relasi model Anda jika ada)
        // if ($company->someRelation()->exists()) {
        //     throw new Exception('Data cannot be deleted because it is still related to other data.');
        // }

        return DB::transaction(function () use ($company): bool {
            return (bool) $company->delete();
        });
    }

    /**
     * Get formatted paginated list for AJAX/Axios responses.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getFormattedPaginatedList(array $filters): array
    {
        $companies = $this->getPaginatedList($filters);

        return [
            'status' => 'success',
            'data' => $companies->items(),
            'pagination' => [
                'current_page' => $companies->currentPage(),
                'last_page' => $companies->lastPage(),
                'per_page' => $companies->perPage(),
                'total' => $companies->total(),
                'next_page_url' => $companies->nextPageUrl(),
                'prev_page_url' => $companies->previousPageUrl(),
            ],
        ];
    }
    /**
     * Get stock summary metrics and recent screener signals for detail page.
     *
     * @return array<string, mixed>
     */
    public function getDetailSummary(Company $company): array
    {
        $dailyRows = \App\Models\TransactionDaily::query()
            ->where('company_id', $company->id)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(2)
            ->get();

        $latestHourly = \App\Models\TransactionHourly::query()
            ->where('company_id', $company->id)
            ->orderByDesc('datetime')
            ->orderByDesc('id')
            ->first();

        $latestDaily = $dailyRows->first();

        $currentPrice = $latestHourly?->close ?? $latestDaily?->close;
        $currentPriceFloat = $currentPrice !== null ? (float) $currentPrice : null;

        // Tentukan prev_close konsisten dengan logika ScreenerService
        $prevCloseFloat = null;
        $latestHourlyDate = $latestHourly?->datetime
            ? \Carbon\Carbon::parse((string) $latestHourly->datetime)->toDateString()
            : null;

        if ($latestHourlyDate !== null) {
            $prevDaily = $dailyRows->first(function ($row) use ($latestHourlyDate): bool {
                return \Carbon\Carbon::parse((string) $row->date)->toDateString() < $latestHourlyDate;
            });
            $prevCloseFloat = $prevDaily?->close !== null ? (float) $prevDaily->close : null;
        }

        if ($prevCloseFloat === null && $dailyRows->count() >= 2 && $dailyRows->get(1)?->close !== null) {
            $prevCloseFloat = (float) $dailyRows->get(1)->close;
        } elseif ($prevCloseFloat === null && $latestDaily?->close !== null) {
            $prevCloseFloat = (float) $latestDaily->close;
        }

        $changePct = null;
        if ($currentPriceFloat !== null && $prevCloseFloat !== null && $prevCloseFloat > 0) {
            $changePct = round((($currentPriceFloat - $prevCloseFloat) / $prevCloseFloat) * 100, 2);
        }

        $recentSignals = \App\Models\Screener::query()
            ->where('company_id', $company->id)
            ->orderByDesc('date')
            ->limit(5)
            ->get();

        return [
            'current_price' => $currentPriceFloat,
            'prev_close' => $prevCloseFloat,
            'change_pct' => $changePct,
            'latest_daily' => $latestDaily,
            'latest_hourly' => $latestHourly,
            'recent_signals' => $recentSignals,
        ];
    }

    /**
     * Get OHLCV candles and screener markers for Lightweight Charts.
     *
     * @return array<string, mixed>
     */
    public function getChartSeries(Company $company, string $timeframe = 'daily'): array
    {
        $signals = \App\Models\Screener::query()
            ->where('company_id', $company->id)
            ->orderBy('date', 'asc')
            ->get();

        if ($timeframe === 'hourly') {
            $rows = \App\Models\TransactionHourly::query()
                ->where('company_id', $company->id)
                ->orderByDesc('datetime')
                ->limit(250)
                ->get()
                ->reverse()
                ->values();

            $candles = [];
            $volumes = [];
            $firstCandleByDate = [];

            foreach ($rows as $row) {
                $dt = \Carbon\Carbon::parse((string) $row->datetime, 'Asia/Jakarta');
                // Lightweight Charts menggunakan Unix Timestamp (detik) untuk intraday
                // Offset +7 jam agar sumbu waktu chart menampilkan jam WIB
                $timestamp = $dt->timestamp + (7 * 3600);
                $dateKey = $dt->toDateString();

                if (! isset($firstCandleByDate[$dateKey])) {
                    $firstCandleByDate[$dateKey] = $timestamp;
                }

                $open = (float) $row->open;
                $close = (float) $row->close;

                $candles[] = [
                    'time' => $timestamp,
                    'open' => $open,
                    'high' => (float) $row->high,
                    'low' => (float) $row->low,
                    'close' => $close,
                ];

                $volumes[] = [
                    'time' => $timestamp,
                    'value' => (int) $row->volume,
                    'color' => $close >= $open ? 'rgba(25, 135, 84, 0.45)' : 'rgba(220, 53, 69, 0.45)',
                ];
            }

            $markers = [];
            foreach ($signals as $signal) {
                $sigDate = \Carbon\Carbon::parse((string) $signal->date)->toDateString();
                if (isset($firstCandleByDate[$sigDate])) {
                    $markers[] = [
                        'time' => $firstCandleByDate[$sigDate],
                        'position' => 'belowBar',
                        'color' => '#0d6efd',
                        'shape' => 'arrowUp',
                        'text' => $signal->pattern_name,
                    ];
                }
            }

            return [
                'timeframe' => 'hourly',
                'candles' => $candles,
                'volumes' => $volumes,
                'markers' => $markers,
            ];
        }

        // Default: daily
        $rows = \App\Models\TransactionDaily::query()
            ->where('company_id', $company->id)
            ->orderByDesc('date')
            ->limit(250)
            ->get()
            ->reverse()
            ->values();

        $candles = [];
        $volumes = [];
        $validDates = [];

        foreach ($rows as $row) {
            $dateStr = \Carbon\Carbon::parse((string) $row->date)->toDateString();
            $validDates[$dateStr] = true;

            $open = (float) $row->open;
            $close = (float) $row->close;

            $candles[] = [
                'time' => $dateStr,
                'open' => $open,
                'high' => (float) $row->high,
                'low' => (float) $row->low,
                'close' => $close,
            ];

            $volumes[] = [
                'time' => $dateStr,
                'value' => (int) $row->volume,
                'color' => $close >= $open ? 'rgba(25, 135, 84, 0.45)' : 'rgba(220, 53, 69, 0.45)',
            ];
        }

        $markers = [];
        foreach ($signals as $signal) {
            $sigDate = \Carbon\Carbon::parse((string) $signal->date)->toDateString();
            if (isset($validDates[$sigDate])) {
                $markers[] = [
                    'time' => $sigDate,
                    'position' => 'belowBar',
                    'color' => '#0d6efd',
                    'shape' => 'arrowUp',
                    'text' => $signal->pattern_name,
                ];
            }
        }

        return [
            'timeframe' => 'daily',
            'candles' => $candles,
            'volumes' => $volumes,
            'markers' => $markers,
        ];
    }
    /**
     * Stream historical OHLCV data (daily or hourly) with screener signals as CSV.
     */
    public function streamTransactionsCsv(Company $company, string $timeframe = 'daily'): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $timestamp = now()->format('Ymd_His');
        $filename = "{$company->company_code}_{$timeframe}_{$timestamp}.csv";

        $signalsByDate = \App\Models\Screener::query()
            ->where('company_id', $company->id)
            ->get()
            ->groupBy(fn($s) => \Carbon\Carbon::parse((string) $s->date)->toDateString())
            ->map(fn($items) => $items->pluck('pattern_name')->unique()->implode('|'));

        return response()->streamDownload(function () use ($company, $timeframe, $signalsByDate): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            if ($timeframe === 'hourly') {
                fputcsv($handle, ['company_code', 'timeframe', 'datetime', 'open', 'high', 'low', 'close', 'volume', 'screener_signal']);

                \App\Models\TransactionHourly::query()
                    ->where('company_id', $company->id)
                    ->orderBy('datetime', 'asc')
                    ->chunk(500, function ($rows) use ($handle, $company, $signalsByDate): void {
                        foreach ($rows as $row) {
                            $dateKey = \Carbon\Carbon::parse((string) $row->datetime)->toDateString();
                            fputcsv($handle, [
                                $company->company_code,
                                'hourly',
                                (string) $row->datetime,
                                $row->open,
                                $row->high,
                                $row->low,
                                $row->close,
                                $row->volume,
                                $signalsByDate->get($dateKey, ''),
                            ]);
                        }
                    });
            } else {
                fputcsv($handle, ['company_code', 'timeframe', 'date', 'open', 'high', 'low', 'close', 'volume', 'screener_signal']);

                \App\Models\TransactionDaily::query()
                    ->where('company_id', $company->id)
                    ->orderBy('date', 'asc')
                    ->chunk(500, function ($rows) use ($handle, $company, $signalsByDate): void {
                        foreach ($rows as $row) {
                            $dateKey = \Carbon\Carbon::parse((string) $row->date)->toDateString();
                            fputcsv($handle, [
                                $company->company_code,
                                'daily',
                                $dateKey,
                                $row->open,
                                $row->high,
                                $row->low,
                                $row->close,
                                $row->volume,
                                $signalsByDate->get($dateKey, ''),
                            ]);
                        }
                    });
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
    /**
     * Get department options for dropdown.
     *
     * @return array<int, string>
     */
    // public function getDepartmentDropdown(): array
    //{
    //   return Department::getDropdownOptions();
    //}
}
