<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\CompanyRequest;
use App\Models\Company;
use App\Services\CompanyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CompanyController extends Controller
{
    public function __construct(
        protected CompanyService $companyService
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View|JsonResponse
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:100']
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($this->companyService->getPaginatedList($filters));
        }

        return view('companies.index');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CompanyRequest $request): JsonResponse
    {
        $company = $this->companyService->store($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Data successfully created.',
            'data' => $company,
        ], 201);
    }

    /**
     * Show the specified resource for editing (JSON format).
     */
    public function edit(Company $company): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $company,
        ]);
    }
    /**
     * Display the specified stock summary, chart, and OHLCV history.
     */
    public function show(Company $company): View
    {
        $summary = $this->companyService->getDetailSummary($company);

        return view('companies.show', [
            'company' => $company,
            'summary' => $summary,
        ]);
    }

    /**
     * Return OHLCV chart data and screener markers as JSON.
     */
    public function chart(Request $request, Company $company): JsonResponse
    {
        $validated = $request->validate([
            'timeframe' => ['sometimes', 'in:daily,hourly'],
        ]);

        $timeframe = $validated['timeframe'] ?? 'daily';

        return response()->json([
            'status' => 'success',
            'data' => $this->companyService->getChartSeries($company, $timeframe),
        ]);
    }
    /**
     * Update the specified resource in storage.
     */
    public function update(CompanyRequest $request, Company $company): JsonResponse
    {
        $updatedCompany = $this->companyService->update($company, $request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Data successfully updated.',
            'data' => $updatedCompany,
        ]);
    }
    /**
     * Export historical OHLCV transactions (daily or hourly) to CSV.
     */
    public function exportTransactions(Request $request, Company $company): StreamedResponse
    {
        $validated = $request->validate([
            'timeframe' => ['sometimes', 'in:daily,hourly'],
        ]);

        $timeframe = $validated['timeframe'] ?? 'daily';

        return $this->companyService->streamTransactionsCsv($company, $timeframe);
    }
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Company $company): JsonResponse
    {
        try {
            $this->companyService->delete($company);

            return response()->json([
                'status' => 'success',
                'message' => 'Data successfully deleted.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
