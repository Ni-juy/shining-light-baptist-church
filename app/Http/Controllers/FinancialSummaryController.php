<?php

namespace App\Http\Controllers;


use App\Models\Donation;
use App\Models\DonationAllocation;
use App\Models\FundExpense;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;


class FinancialSummaryController extends Controller
{
    public function getSummary($year)
    {
        try {
            Log::info("Fetching financial summary for year: $year");

            // Income grouped by month and category
            $income = Donation::with('offering')
                ->selectRaw('MONTH(donations.date) as month, offerings.category, SUM(donations.amount) as total')
                ->join('offerings', 'donations.offering_id', '=', 'offerings.id')
                ->whereYear('donations.date', $year)
                ->groupBy(DB::raw('MONTH(donations.date)'), 'offerings.category')
                ->get()
                ->groupBy('month');


            Log::info("Income data fetched", ['income' => $income]);

            // Expenses grouped by month and category
            $expenses = FundExpense::selectRaw('MONTH(fund_expenses.date) as month, partitions.category, SUM(fund_expenses.amount) as total')
                ->join('donation_allocations', 'fund_expenses.allocation_id', '=', 'donation_allocations.id')
                ->join('partitions', 'donation_allocations.partition_id', '=', 'partitions.id')
                ->whereYear('fund_expenses.date', $year)
                ->groupBy(DB::raw('MONTH(fund_expenses.date)'), 'partitions.category')
                ->get()
                ->groupBy('month');


            Log::info("Expense data fetched", ['expenses' => $expenses]);

            // Fund breakdown for current year
            $funds = DonationAllocation::selectRaw('partitions.id as partition_id, partitions.category, SUM(allocated_amount) as total')
                ->join('partitions', 'donation_allocations.partition_id', '=', 'partitions.id')
                ->whereYear('allocation_date', $year)
                ->groupBy('partitions.id', 'partitions.category')
                ->get();

            Log::info("Current year funds fetched", ['funds' => $funds]);

            // Fund breakdown for previous year
            $prevFunds = DonationAllocation::selectRaw('partitions.category, SUM(allocated_amount) as total')
                ->join('partitions', 'donation_allocations.partition_id', '=', 'partitions.id')
                ->whereYear('allocation_date', $year - 1)
                ->groupBy('partitions.category')
                ->get();

            Log::info("Previous year funds fetched", ['prevFunds' => $prevFunds]);

            // Expenses summary
            $expenseTotal = FundExpense::whereYear('date', $year)->sum('amount');
            Log::info("Total expense: $expenseTotal");

            // Net income calculation
            $netIncome = [];
            foreach ($funds as $f) {
                $net = $f->total - FundExpense::whereHas('allocation', function ($q) use ($f) {
                    $q->where('partition_id', $f->partition_id);
                })->whereYear('date', $year)->sum('amount');

                $netIncome[] = [
                    'category' => $f->category,
                    'amount' => $net
                ];
            }

            Log::info("Net income calculated", ['netIncome' => $netIncome]);

            // Combined fund totals
            $combined = [
                ['year' => $year - 1, 'total' => $prevFunds->sum('total')],
                ['year' => $year, 'total' => $funds->sum('total')]
            ];

            Log::info("Combined fund summary", ['combined' => $combined]);

            return response()->json([
                'income' => $income,
                'expenses' => $expenses,
                'funds' => $funds,
                'prevFunds' => $prevFunds,
                'netIncome' => $netIncome,
                'expenseTotal' => $expenseTotal,
                'combined' => $combined
            ]);
        } catch (\Exception $e) {
            Log::error('Error in FinancialSummaryController@getSummary', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Internal Server Error'], 500);
        }
    }

}
