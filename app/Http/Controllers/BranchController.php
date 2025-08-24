<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Branch;
use Illuminate\Support\Facades\Auth;

class BranchController extends Controller
{
   public function index()
{
    return Branch::with('parent_branch')
        ->where('is_archived', false)   // only active branches
        ->get();
}

public function archive($id)
{
    $branch = Branch::findOrFail($id);
    $branch->is_archived = true;
    $branch->save();

    // Logging
    $user = Auth::user();
    $userName = $user ? (
        $user->name ??
        trim(($user->first_name ?? '') . ' ' . ($user->middle_name ?? '') . ' ' . ($user->last_name ?? ''))
    ) : 'Super Admin';
    $userRole = $user->role ?? 'Super Admin';

    file_put_contents(
        storage_path('logs/system.log'),
        '[' . now() . '] User: ' . $userName .
        ' | Role: ' . $userRole .
        ' | Action: Archive Branch | Details: Archived branch "' . $branch->name . '" at "' . $branch->address . '"' . PHP_EOL,
        FILE_APPEND
    );

    return response()->json(['success' => true, 'message' => 'Branch archived successfully.']);
}

    // New method to get branches filtered by branch_type for donation form
    public function getBranchesForDonation()
    {
        $branches = Branch::whereIn('branch_type', ['Organized', 'Main'])->get(['id', 'name', 'branch_type']);
        return response()->json($branches);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'branch_type' => 'nullable|string|max:50',
        ]);

        // Prevent creating another Main branch if one already exists
        if (strtolower($request->branch_type) === 'main') {
            $mainExists = Branch::whereRaw('LOWER(branch_type) = ?', ['main'])->exists();

            if ($mainExists) {
                return response()->json([
                    'error' => 'A Main branch already exists. Only one Main branch is allowed.'
                ], 422);
            }
        }

        $branch = Branch::create([
            'name' => $request->name,
            'address' => $request->address,
            'branch_type' => $request->branch_type,
            'extension_of' => $request->extension_of, // still accepted
        ]);

        // Logging...
        $user = Auth::user();
        $userName = $user ? (
            $user->name ?? trim(($user->first_name ?? '') . ' ' . ($user->middle_name ?? '') . ' ' . ($user->last_name ?? ''))
        ) : 'Super Admin';
        $userRole = $user->role ?? 'Super Admin';

        file_put_contents(
            storage_path('logs/system.log'),
            '[' . now() . '] User: ' . $userName .
            ' | Role: ' . $userRole .
            ' | Action: Add Branch | Details: Added branch "' . $branch->name . '" at "' . $branch->address . '"' . PHP_EOL,
            FILE_APPEND
        );

        return response()->json($branch, 201);
    }


    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'branch_type' => 'nullable|string|max:50',
        ]);

        $branch = Branch::findOrFail($id);
        $oldName = $branch->name;
        $oldAddress = $branch->address;

        // ❌ Prevent setting another Main branch
        if (strtolower($request->branch_type) === 'main') {
            $mainExists = Branch::whereRaw('LOWER(branch_type) = ?', ['main'])
                ->where('id', '!=', $branch->id)
                ->exists();

            if ($mainExists) {
                return response()->json([
                    'error' => 'A Main branch already exists. Only one Main branch is allowed.'
                ], 422);
            }
        }

        $updateData = [
            'name' => $request->name,
            'address' => $request->address,
            'branch_type' => $request->branch_type,
        ];

        // ✅ Automatically unlink if promoted to "Organized"
        if (strtolower($request->branch_type) === 'organized') {
            $updateData['extension_of'] = null;
        }

        $branch->update($updateData);

        // Logging...
        $user = Auth::user();
        $userName = $user ? (
            $user->name ??
            trim(($user->first_name ?? '') . ' ' . ($user->middle_name ?? '') . ' ' . ($user->last_name ?? ''))
        ) : 'Super Admin';
        $userRole = $user->role ?? 'Super Admin';

        file_put_contents(
            storage_path('logs/system.log'),
            '[' . now() . '] User: ' . $userName .
            ' | Role: ' . $userRole .
            ' | Action: Edit Branch | Details: Edited branch "' . $oldName . '" at "' . $oldAddress . '" to "' . $branch->name . '" at "' . $branch->address . '"' . PHP_EOL,
            FILE_APPEND
        );

        return response()->json($branch);
    }

    public function destroy($id)
    {
        $branch = Branch::findOrFail($id);
        $branchName = $branch->name;
        $branchAddress = $branch->address;
        $branch->delete();

        // Logging
        $user = Auth::user();
        $userName = $user ? (
            $user->name ??
            trim(($user->first_name ?? '') . ' ' . ($user->middle_name ?? '') . ' ' . ($user->last_name ?? ''))
        ) : 'Super Admin';
        $userRole = $user->role ?? 'Super Admin';

        file_put_contents(
            storage_path('logs/system.log'),
            '[' . now() . '] User: ' . $userName .
            ' | Role: ' . $userRole .
            ' | Action: Delete Branch | Details: Deleted branch "' . $branchName . '" at "' . $branchAddress . '"' . PHP_EOL,
            FILE_APPEND
        );

        return response()->json(['success' => true]);
    }
}

