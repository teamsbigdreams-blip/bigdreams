<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\TransactionDaily;
use Carbon\Carbon;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class TransactionDailyService
{
    /**
     * Get paginated and filtered transactionDailies list.
     *
     * @param array<string, mixed> $filters
     */
    public function getPaginatedList(array $filters): LengthAwarePaginator
    {
        $query = TransactionDaily::query()
            ->select('transaction_daily.*')
            ->leftJoin('company', 'transaction_daily.company_id', '=', 'company.id')
            ->with('company');

        if (! empty($filters['company_id'])) {
            $query->where('transaction_daily.company_id', (int) $filters['company_id']);
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);

            $query->whereHas('company', function ($q) use ($search): void {
                $q->where('company_code', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['start_date']) || ! empty($filters['end_date'])) {
            $start = ! empty($filters['start_date'])
                ? Carbon::parse((string) $filters['start_date'])->startOfDay()
                : Carbon::createFromTimestamp(0);

            $end = ! empty($filters['end_date'])
                ? Carbon::parse((string) $filters['end_date'])->endOfDay()
                : Carbon::now()->endOfDay();

            $query->whereBetween('transaction_daily.date', [$start, $end]);
        } elseif (empty($filters['company_id'])) {
            $latestDate = TransactionDaily::query()->max('date');
            $defaultDate = $latestDate ? Carbon::parse((string) $latestDate) : Carbon::today();

            $query->whereBetween('transaction_daily.date', [
                $defaultDate->copy()->startOfDay(),
                $defaultDate->copy()->endOfDay(),
            ]);
        }

        return $query
            ->orderBy('transaction_daily.date', 'desc')
            ->orderBy('company.company_code', 'asc')
            ->paginate(20);
    }
}
