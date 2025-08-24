<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Donation;
use App\Models\Branch;
use App\Models\FundExpense;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Auth;

class FinancialReportController extends Controller
{
    // Method to fetch financial report data based on date range
    public function getData(Request $request)
    {
        try {
            Log::info("Fetching financial report data.");

            $from = $request->input('from');
            $to = $request->input('to');

            // Query to fetch income data from donations
            $incomeQuery = Donation::select([
                'donations.date',
                DB::raw("'Income' as type"),
                'offerings.category',
                'donations.amount'
            ])
                ->join('offerings', 'donations.offering_id', '=', 'offerings.id');

            // Apply date range filter if both dates are provided
            if ($from && $to) {
                $incomeQuery->whereBetween('donations.date', [$from, $to]);
            }

            // Execute the income query
            $income = $incomeQuery->get();

            // Query to fetch expense data
            $expenseQuery = FundExpense::select([
                'fund_expenses.date',
                'partitions.category',
                'fund_expenses.description',
                'fund_expenses.amount'
            ])
                ->join('donation_allocations', 'fund_expenses.allocation_id', '=', 'donation_allocations.id')
                ->join('partitions', 'donation_allocations.partition_id', '=', 'partitions.id');

            // Apply date range filter for expenses
            if ($from && $to) {
                $expenseQuery->whereBetween('fund_expenses.date', [$from, $to]);
            }

            // Execute the expense query
            $expenses = $expenseQuery->get();

            // Calculate total income and expenses
            $totalIncome = $income->sum('amount');
            $totalExpenses = $expenses->sum('amount');
            $netIncome = $totalIncome - $totalExpenses;

            Log::info('Income transactions fetched successfully', ['count' => $income->count()]);

            return response()->json([
                'income' => $income,
                'expenses' => $expenses,
                'total_income' => $totalIncome,
                'total_expenses' => $totalExpenses,
                'net_income' => $netIncome
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching financial report data', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json(['error' => 'Failed to fetch financial data.'], 500);
        }
    }

    // Method to generate and download the financial report as a PDF
    public function downloadPdf(Request $request)
    {
        $from = $request->input('from');
        $to = $request->input('to');

        // Validate that both dates are provided
        if (!$from || !$to) {
            return response()->json(['error' => 'Both from and to dates are required.'], 400);
        }

        // Fetch income data for the specified date range
        $income = Donation::select('donations.date', 'offerings.category', 'donations.amount')
            ->join('offerings', 'donations.offering_id', '=', 'offerings.id')
            ->whereBetween('donations.date', [$from, $to])
            ->get();

        // Fetch expense data for the specified date range
        $expenses = FundExpense::select('fund_expenses.date', 'partitions.category', 'fund_expenses.description', 'fund_expenses.amount')
            ->join('donation_allocations', 'fund_expenses.allocation_id', '=', 'donation_allocations.id')
            ->join('partitions', 'donation_allocations.partition_id', '=', 'partitions.id')
            ->whereBetween('fund_expenses.date', [$from, $to])
            ->get();

        // Calculate total income, expenses, and net income
        $totalIncome = $income->sum('amount');
        $totalExpenses = $expenses->sum('amount');
        $netIncome = $totalIncome - $totalExpenses;

        // Generate PDF using Dompdf
        $options = new Options();
        $options->set('defaultFont', 'Arial');
        $dompdf = new Dompdf($options);


        // absolute path to the image file
        $logoPath = public_path('images/logo.png');

        // build a data-URI for <img src="">
        $logo = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));




        // Prepare HTML for the PDF
        $html = view('admin.financial_report_print', compact('income', 'expenses', 'totalIncome', 'totalExpenses', 'netIncome', 'from', 'to', 'logo'))->render();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->stream('financial_report.pdf', ['Attachment' => true]);
    }

    // Print view
    public function printReport(Request $request)
    {
        $from = $request->input('from');
        $to = $request->input('to');

        if (!$from || !$to) {
            abort(400, 'Both from and to dates are required.');
        }

        $income = Donation::select('donations.date', 'offerings.category', 'donations.amount')
            ->join('offerings', 'donations.offering_id', '=', 'offerings.id')
            ->whereBetween('donations.date', [$from, $to])
            ->get();

        $expenses = FundExpense::select('fund_expenses.date', 'partitions.category', 'fund_expenses.description', 'fund_expenses.amount')
            ->join('donation_allocations', 'fund_expenses.allocation_id', '=', 'donation_allocations.id')
            ->join('partitions', 'donation_allocations.partition_id', '=', 'partitions.id')
            ->whereBetween('fund_expenses.date', [$from, $to])
            ->get();

        $totalIncome = $income->sum('amount');
        $totalExpenses = $expenses->sum('amount');
        $netIncome = $totalIncome - $totalExpenses;
        // absolute path to the image file
        $logoPath = public_path('images/logo.png');

        // build a data-URI for <img src="">
        $logo = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));

        return view('admin.financial_report_print', compact('income', 'expenses', 'totalIncome', 'totalExpenses', 'netIncome', 'from', 'to', 'logo'));
    }

    public function getFrontendTrackingData(Request $request)
    {
        // Check if the user is authenticated
        if (!Auth::check()) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $user = Auth::user(); // Get the authenticated user
        $userId = $user->id;
        $userBranchId = $user->branch_id;

        Log::info('Fetching financial tracking data for user ID:', ['user_id' => $userId]);

        // Filter donations by authenticated user and branch
        $query = Donation::select([
            'donations.date',
            'offerings.category as category',
            'donations.amount'
        ])->join('offerings', 'donations.offering_id', '=', 'offerings.id')
            ->where('donations.user_id', $userId);

        // If user has a branch_id, filter donations by branch_id
        if ($userBranchId) {
            $query->where('donations.branch_id', $userBranchId);
        }

        $donations = $query->orderBy('donations.date', 'desc')->get();

        Log::info('Total donations fetched:', ['count' => $donations->count()]);

        return response()->json($donations);
    }



    public function downloadReport(Request $request)
    {
        // Check if the user is authenticated
        if (!Auth::check()) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $userId = Auth::id(); // Get the currently authenticated user's ID
        $from = $request->input('from');
        $to = $request->input('to');

        // Validate the date range
        if (!$from || !$to) {
            return response()->json(['error' => 'Both start and end dates are required.'], 400);
        }

        // Check if the start date is later than the end date
        if (strtotime($from) > strtotime($to)) {
            return response()->json(['error' => 'Start date cannot be later than end date.'], 400);
        }

        // Check if the dates are in the future
        if (strtotime($from) > time() || strtotime($to) > time()) {
            return response()->json(['error' => 'Future dates are not allowed.'], 400);
        }

        // Fetch donations based on the filters
        $donations = Donation::select([
            'donations.date',
            'offerings.category as category',
            'donations.amount'
        ])
            ->join('offerings', 'donations.offering_id', '=', 'offerings.id')
            ->where('donations.user_id', $userId)
            ->whereBetween('donations.date', [$from, $to])
            ->orderBy('donations.date', 'desc')
            ->get();

        // Check if there are no donations in the specified range
        if ($donations->isEmpty()) {
            return response()->json(['error' => 'No donations found for the specified date range.'], 404);
        }

        // Retrieve member's name and branch
        $user = Auth::user(); // Get the authenticated user
        $memberName = $user->first_name . ' ' . $user->last_name; // Full name
        $branchName = null;

        // Get the branch name using the branch_id
        if ($user->branch_id) {
            $branch = Branch::find($user->branch_id); // Assuming you have a Branch model
            $branchName = $branch ? $branch->name : 'N/A'; // Get branch name or set to 'N/A' if not found
        } else {
            $branchName = 'N/A'; // No branch for Super Admin
        }

        // Initialize Dompdf
        $options = new Options();
        $options->set('defaultFont', 'Arial');
        $dompdf = new Dompdf($options);

        $logoPath = public_path('images/logo.png');
        $logo = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));

        // Load the view into Dompdf
        try {
            $html = view('member.donation_report_pdf', [
                'donations' => $donations,
                'from' => $from,
                'to' => $to,
                'memberName' => $memberName,
                'branch' => $branchName,
                'logo' => $logo           // ⬅️ pass it
            ])->render();
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'landscape'); // Set paper size and orientation
            $dompdf->render();

            // Set the Content-Type header
            return response($dompdf->output(), 200)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'attachment; filename="donations_report.pdf"');
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to generate PDF: ' . $e->getMessage()], 500);
        }
    }


}
