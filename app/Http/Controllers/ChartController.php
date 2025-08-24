<?php

namespace App\Http\Controllers;


use App\Models\Donation;
use App\Models\FundExpense;
use Illuminate\Support\Facades\DB;

class ChartController extends Controller
{
    public function getChartData($year)
    {
        // Income: Group donations by month and sum only individual contributions (Tithes, Love, Loose)
        $income = Donation::select(
            DB::raw('MONTH(date) as month'),
            DB::raw('SUM(amount) as total')
        )
            ->whereYear('date', $year)
            ->whereNotNull('offering_id') // Exclude total donations
            ->groupBy('month')
            ->pluck('total', 'month');

        // Expenses: Group expenses by month and sum all amounts
        $expenses = FundExpense::select(
            DB::raw('MONTH(date) as month'),
            DB::raw('SUM(amount) as total')
        )
            ->whereYear('date', $year)
            ->groupBy('month')
            ->pluck('total', 'month');

        // Income Categories: Group by offering category and sum amounts
        $incomeCategories = Donation::select(
            'offerings.category', // Assuming you have a 'category' field in your offerings table
            DB::raw('SUM(donations.amount) as total')
        )
            ->join('offerings', 'donations.offering_id', '=', 'offerings.id')
            ->whereYear('donations.date', $year)
            ->whereNotNull('donations.offering_id') // Exclude total donations
            ->groupBy('offerings.category')
            ->pluck('total', 'category');

        // Expense Categories: Group by partition category and sum amounts
        $expenseCategories = FundExpense::select(
            'partitions.category', // Get category from partitions
            DB::raw('SUM(fund_expenses.amount) as total')
        )
            ->join('donation_allocations', 'fund_expenses.allocation_id', '=', 'donation_allocations.id')
            ->join('partitions', 'donation_allocations.partition_id', '=', 'partitions.id')
            ->whereYear('fund_expenses.date', $year)
            ->groupBy('partitions.category')
            ->pluck('total', 'category');

        return response()->json([
            'income' => $income,
            'expenses' => $expenses,
            'category' => [
                'income' => $incomeCategories,
                'expenses' => $expenseCategories,
            ],
        ]);
    }
}
