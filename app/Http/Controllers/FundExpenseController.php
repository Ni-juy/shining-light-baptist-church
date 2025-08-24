<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\FundExpense;
use Illuminate\Support\Facades\Log;
class FundExpenseController extends Controller
{
    public function store(Request $request)
    {
        Log::info('Incoming request data:', $request->all());

        try {
            $validated = $request->validate([
                'date' => 'required|date',
                'taken_from' => 'required|exists:donation_allocations,id', // ✅ Validates donation_allocations.id properly
                'amount' => 'required|numeric|min:0.01',
                'description' => 'required|string|max:1000',
            ]);



            Log::info('Validated data:', $validated);

            FundExpense::create([
                'date' => $validated['date'],
                'allocation_id' => $validated['taken_from'], // 🔥 Correct id
                'amount' => $validated['amount'],
                'description' => $validated['description'],
            ]);



            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            Log::error('Error storing fund expense: ' . $e->getMessage(), [
                'request_data' => $request->all(),
                'error' => $e->getMessage()
            ]);
            return response()->json(['success' => false, 'error' => 'An error occurred while saving the fund expense.']);
        }
    }


    public function list()
    {
        $expenses = \App\Models\FundExpense::with('allocation.partition')
            ->orderByDesc('date')
            ->get();

        return response()->json($expenses);
    }


}
