<?php

namespace App\Http\Controllers;

use App\Models\Donation;
use App\Models\DonationAllocation;
use App\Models\Partition;
use App\Models\Offering;
use App\Models\User;
use App\Models\DonationConfirmation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DonationController extends Controller
{

   public function store(Request $request)
{
    // Get all offerings for this branch
    $offerings = Offering::where('branch_id', Auth::user()->branch_id)->get();

    // Validate dynamically
    $rules = [
        'name' => 'required|exists:users,id,role,Member',
        'date' => 'required|date',
    ];
    foreach ($offerings as $offering) {
        $rules[strtolower($offering->category)] = 'nullable|numeric|min:0';
    }
    $validated = $request->validate($rules);

    // Check at least one amount is > 0
    $hasAmount = false;
    foreach ($offerings as $offering) {
        if (($validated[strtolower($offering->category)] ?? 0) > 0) {
            $hasAmount = true;
            break;
        }
    }
    if (!$hasAmount) {
        return response()->json(['success' => false, 'message' => 'Provide at least one amount.'], 400);
    }

    DB::beginTransaction();
    try {
        $member = User::find($validated['name']);
        $totalAmount = 0;
        foreach ($offerings as $offering) {
            $totalAmount += $validated[strtolower($offering->category)] ?? 0;
        }

        // Parent donation
        $parentDonation = Donation::create([
            'user_id' => $member->id,
            'offering_id' => null,
            'amount' => $totalAmount,
            'date' => $validated['date'],
            'branch_id' => Auth::user()->branch_id,
        ]);

        // Create child donations for each offering
        foreach ($offerings as $offering) {
            $amount = $validated[strtolower($offering->category)] ?? 0;
            if ($amount > 0) {
                Donation::create([
                    'user_id' => $member->id,
                    'offering_id' => $offering->id,
                    'amount' => $amount,
                    'date' => $validated['date'],
                    'branch_id' => Auth::user()->branch_id,
                    'parent_donation_id' => $parentDonation->id,
                ]);
            }
        }

        // Get all partitions and allocate based on your rules
       $partitions = Partition::where('branch_id', Auth::user()->branch_id)->get();

foreach ($partitions as $partition) {
    // Extract categories from the description, e.g. "LOVE, LOOSE, FRUIT"
    preg_match('/\((.*?)\)/', $partition->description, $matches);
    $includedCategories = [];
    if (!empty($matches[1])) {
        $includedCategories = array_map('trim', explode(',', $matches[1]));
    }

    // Sum only the amounts for the included categories
    $baseAmount = 0;
    foreach ($includedCategories as $cat) {
        $key = strtolower($cat); // e.g. "love", "loose"
        $baseAmount += $validated[$key] ?? 0;
    }

    // Calculate allocation
    $allocatedAmount = $baseAmount * ($partition->partition / 100);

    DonationAllocation::create([
        'donation_id' => $parentDonation->id,
        'partition_id' => $partition->id,
        'allocated_amount' => $allocatedAmount,
        'allocation_date' => $validated['date'],
    ]);
}


        DB::commit();
        return response()->json(['success' => true, 'message' => 'Donation submitted successfully!']);
    } catch (\Exception $e) {
        DB::rollBack();
        Log::error($e->getMessage());
        return response()->json(['error' => 'Something went wrong'], 500);
    }
}


    public function submitVisitorDonation(Request $request)
    {
        $rules = [
            'name' => 'nullable|string|max:255',

            // ✨ EXACTLY 13 digits and unique
            'referenceNumber' => [
                'required',
                'digits:13',                                      // numeric + length = 13
                Rule::unique('donation_confirmations', 'reference_number'),
            ],

            // ✨ Must be > 0 (₱0 rejected; ₱0.23 allowed)
            'amount' => 'required|numeric|min:0.01',
            'message' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',

            // New validation for branch_id
            'branch_id' => 'required|exists:branches,id',
        ];

        $messages = [
            'referenceNumber.digits' => 'The GCash reference number must be exactly 13 digits.',
            'amount.min' => 'The donation amount must be at least ₱0.01.',
            'branch_id.required' => 'Please select a branch to donate to.',
            'branch_id.exists' => 'Selected branch is invalid.',
        ];

        $validated = $request->validate($rules, $messages);

        // Save the donation confirmation with branch_id
        $donationConfirmation = new \App\Models\DonationConfirmation();
        $donationConfirmation->name = $validated['name'] ?? null;
        $donationConfirmation->reference_number = $validated['referenceNumber'];
        $donationConfirmation->amount = $validated['amount'];
        $donationConfirmation->message = $validated['message'] ?? null;
        $donationConfirmation->branch_id = $validated['branch_id'];

        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $path = $image->store('donation_images', 'public');
            $donationConfirmation->image_path = $path;
        }

        $donationConfirmation->save();

        return response()->json(['success' => true, 'message' => 'Donation submitted successfully!']);
    }

    public function showDonations()
    {
        // Only retrieve donation confirmations for the admin's branch
        $branchId = Auth::user()->branch_id;

        $donationConfirmations = DonationConfirmation::where('branch_id', $branchId)->get();

        // Debugging: Log the filtered donations
        Log::info('Filtered Donation Confirmations:', $donationConfirmations->toArray());

        return view('admin.donations', ['donationConfirmations' => $donationConfirmations]);
    }


    public function approveDonation($id)
    {
        $donationConfirmation = DonationConfirmation::find($id);
        if (!$donationConfirmation) {
            return response()->json(['success' => false, 'message' => 'Donation not found.'], 404);
        }

        // Start a database transaction
        DB::beginTransaction();

        try {
            // Create a new donation record for the Loose Offering
            $looseOffering = Offering::where('category', 'Loose')->first(); // Fetch the Loose offering ID
            if (!$looseOffering) {
                Log::error("Loose offering not found for donation approval", ['donation_confirmation_id' => $id]);
                return response()->json(['error' => 'Loose offering not found'], 404);
            }

            // Get the visitor user ID (assuming it's 31, change as necessary)
            $visitorUserId = 31; // Replace with the actual ID of the visitor user

            // Create the donation record
            $donation = Donation::create([
                'user_id' => $visitorUserId, // Set to the visitor user ID
                'offering_id' => $looseOffering->id, // Set offering ID to Loose
                'amount' => $donationConfirmation->amount,
                'date' => $donationConfirmation->created_at, // Use the date from the confirmation
                'branch_id' => Auth::user()->branch_id, // Use the admin's branch
            ]);

            // Log the created donation
            Log::info("Donation created from confirmation", [
                'donation_id' => $donation->id,
                'amount' => $donation->amount,
                'date' => $donation->date,
            ]);

            // Fetch offering IDs for Tithes, Love, and Loose
            $tithesOffering = Offering::where('category', 'Tithes')->first();
            $loveOffering = Offering::where('category', 'Love')->first();

            // Check if offerings exist, if not return an error
            if (!$tithesOffering || !$loveOffering || !$looseOffering) {
                return response()->json(['error' => 'One or more offerings not found'], 404);
            }

            // Precompute donation amounts
            $tithes = 0; // Assuming no tithes for visitor donations
            $love = 0;   // Assuming no love for visitor donations
            $loose = $donationConfirmation->amount; // The amount for Loose

            // Fetch partitions based on the user's branch
            $partitions = Partition::where('branch_id', Auth::user()->branch_id)->get();
            if ($partitions->isEmpty()) {
                Log::error("No partitions found for branch", ['branch_id' => Auth::user()->branch_id]);
                return response()->json(['error' => 'No partitions found for this branch'], 404);
            }

            // Find partition percentages dynamically
            $tithesOfTithesPartition = $partitions->firstWhere('category', 'Tithes of Tithes')?->partition ?? 0;
            $pastorSupportPartition = $partitions->firstWhere('category', "PASTOR'S SUPPORT")?->partition ?? 0;

            // Calculate Tithes of Tithes and Pastor Support amounts
            $tithesOfTithesAmount = $tithes * ($tithesOfTithesPartition / 100);
            $pastorSupportAmount = $tithes * ($pastorSupportPartition / 100);

            // Base amount for GENERAL, UTILITY, STANDBY = (Tithes of Tithes + Love + Loose)
            $totalForGeneralUtilityStandby = $tithesOfTithesAmount + $love + $loose;

            // Now allocate per partition correctly
            foreach ($partitions as $partition) {
                $category = strtoupper($partition->category);
                $baseAmount = 0;

                if (in_array($category, ['GENERAL', 'UTILITY', 'STANDBY'])) {
                    $baseAmount = $totalForGeneralUtilityStandby;
                } elseif ($category === "PASTOR'S SUPPORT") {
                    $baseAmount = $tithes; // Full tithes
                } elseif ($category === "TITHES OF TITHES") {
                    $baseAmount = $tithes; // Full tithes
                } else {
                    // Fallback (you can customize this later)
                    $baseAmount = $donation->amount; // Use the donation amount
                }

                $allocatedAmount = $baseAmount * ($partition->partition / 100);

                Log::info("Allocating donation to partition", [
                    'donation_id' => $donation->id,
                    'partition_category' => $partition->category,
                    'partition_percent' => $partition->partition,
                    'base_amount' => $baseAmount,
                    'allocated_amount' => $allocatedAmount,
                ]);

                // Create a donation allocation record for each partition
                DonationAllocation::create([
                    'donation_id' => $donation->id,
                    'partition_id' => $partition->id,
                    'allocated_amount' => $allocatedAmount,
                    'allocation_date' => $donationConfirmation->created_at,
                ]);
            }

            // Delete the donation confirmation record
            $donationConfirmation->delete();

            // Commit the transaction
            DB::commit();

            // Log successful transaction
            Log::info("Donation transaction completed successfully from confirmation");

            return response()->json(['success' => true, 'message' => 'Donation approved and recorded successfully!']);
        } catch (\Exception $e) {
            // Rollback the transaction in case of an error
            DB::rollBack();

            // Log error with exception message
            Log::error("Error occurred in donation approval transaction", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Something went wrong, please try again later'], 500);
        }
    }

    public function rejectDonation($id)
    {
        // Find the donation confirmation record by ID
        $donationConfirmation = DonationConfirmation::find($id);
        if (!$donationConfirmation) {
            return response()->json(['success' => false, 'message' => 'Donation confirmation not found.'], 404);
        }

        // Start a database transaction
        DB::beginTransaction();

        try {
            // Delete the donation confirmation record
            $donationConfirmation->delete();

            // Commit the transaction
            DB::commit();

            // Log successful rejection
            Log::info("Donation confirmation rejected and deleted", ['donation_confirmation_id' => $id]);

            return response()->json(['success' => true, 'message' => 'Donation rejected successfully!']);
        } catch (\Exception $e) {
            // Rollback the transaction in case of an error
            DB::rollBack();

            // Log error with exception message
            Log::error("Error occurred while rejecting donation confirmation", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['success' => false, 'message' => 'Something went wrong, please try again later.'], 500);
        }
    }



    public function recentDonations()
    {
        $donations = Donation::with(['user', 'children']) // eager load children
            ->whereNull('offering_id') // parent donations only
            ->where('created_at', '>=', Carbon::now()->subDay()) // 🟢 submitted within last 24 hours
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($donation) {
                $totalAmount = $donation->children->sum('amount'); // Sum TITHES, LOVE, LOOSE
    
                return [
                    'id' => $donation->id,
                    'member_name' => $donation->user->first_name . ' ' . $donation->user->last_name,
                    'date' => $donation->date,
                    'amount' => $totalAmount,
                ];
            });

        return response()->json(['donations' => $donations]);
    }


    public function deleteDonation($id)
    {
        DB::beginTransaction();

        try {
            $parent = Donation::findOrFail($id);

            // Delete related partitioned allocations
            DonationAllocation::where('donation_id', $parent->id)->delete();

            // Delete children (Tithes, Love, Loose)
            Donation::where('parent_donation_id', $parent->id)->delete();

            // Delete parent donation
            $parent->delete();

            DB::commit();

            return response()->json(['success' => true, 'message' => 'Donation deleted successfully.']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting donation', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json(['success' => false, 'message' => 'Failed to delete donation.'], 500);
        }
    }

   public function downloadBatchTemplate()
{
    // Get all active offerings dynamically
    $offerings = Offering::pluck('category', 'id')->toArray();

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    // First row headers
    $headers = ['Date', 'Name', 'Reference Number', 'Amount', 'Message', 'Branch ID'];
    foreach ($offerings as $offeringName) {
        $headers[] = $offeringName; // dynamic offering columns
    }

    $sheet->fromArray($headers, NULL, 'A1');

    // Optional styling
    foreach (range('A', $sheet->getHighestColumn()) as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    $writer = new Xlsx($spreadsheet);
    $filename = 'batch_upload_template.xlsx';

    // Return file as download
    return response()->streamDownload(function() use ($writer) {
        $writer->save('php://output');
    }, $filename);
}

}