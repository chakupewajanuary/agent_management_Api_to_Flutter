<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\ReportService;

class ReportController extends Controller
{
    // Report service
    protected $reportService;

    // Constructor
    public function __construct(ReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    // Dashboard summary
    public function dashboardSummary(Request $request)
    {
        return response()->json(
            $this->reportService->dashboardSummary($request)
        );
    }

    // Transaction report
    public function transactionReport(Request $request)
    {
        return response()->json(
            $this->reportService->transactionReport($request)
        );
    }

    // Commission report
    public function commissionReport(Request $request)
    {
        return response()->json(
            $this->reportService->commissionReport($request)
        );
    }

    // VAT report
    public function vatReport(Request $request)
    {
        return response()->json(
            $this->reportService->vatReport($request)
        );
    }

    // Cash and Float report
    public function cashFloatReport(Request $request)
    {
        return response()->json(
            $this->reportService->cashFloatReport($request)
        );
    }

    // Expense report
    public function expenseReport(Request $request)
    {
        return response()->json(
            $this->reportService->expenseReport($request)
        );
    }


    // 1) ONGEZA hii method ndani ya ReportController.php (App\Http\Controllers\API)

    public function businessSummaryReport(Request $request)
    {
        return response()->json(
            $this->reportService->businessSummaryReport($request)
        );
    }



    // -----------------------------------------------------------------------
// Mfano wa matumizi kutoka Flutter:
//   GET /reports/business-summary?period=daily
//   GET /reports/business-summary?period=weekly
//   GET /reports/business-summary?period=monthly
//   GET /reports/business-summary?period=daily&date=2026-07-15  (siku maalum)s/business-summary?period=daily&date=2026-07-15  (siku maalum)
}