<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\FaithTrack;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FaithTrackController extends Controller
{
    // 📋 Display records by branch
    public function index()
    {
        $branchId = auth()->user()->branch_id;
        $tracks = FaithTrack::where('branch_id', $branchId)->latest()->paginate(5);

        return view('admin.faithtracks', compact('tracks'));
    }

    // 📝 Store new faith or track record
    public function store(Request $request)
{
    $type = $request->input('type');

    $rules = [
        'type' => 'required|in:faith,track',
        'date_shared' => 'required|date',
    ];

    if ($type === 'faith') {
        $rules = array_merge($rules, [
            'name' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'contact_number' => 'required|digits:11',
            'date_shared' => [
                'required',
                'date',
                Rule::unique('faith_tracks')->where(function ($query) use ($request) {
                    return $query->where('name', $request->name)
                        ->where('contact_number', $request->contact_number)
                        ->where('date_shared', $request->date_shared)
                        ->where('type', 'faith')
                        ->where('branch_id', auth()->user()->branch_id);
                }),
            ],
        ]);
    } elseif ($type === 'track') {
        $rules['tracks_given'] = 'required|integer|min:1';
    }

    try {
        $validated = $request->validate($rules);
    } catch (ValidationException $e) {
        // Check if it's an 11-digit error
        if ($e->validator->errors()->has('contact_number')) {
            return redirect()->back()
                ->withInput()
                ->with('number_error', 'The contact number must be exactly 11 digits.');
        }

        // Check if it's a duplicate error
        if ($e->validator->errors()->has('date_shared')) {
            return redirect()->back()
                ->withInput()
                ->with('duplicate_error', 'This faith record already exists for that date.');
        }

        // Fallback: generic error
        return redirect()->back()
            ->withInput()
            ->with('error', 'Validation failed.');
    }

    $validated['branch_id'] = auth()->user()->branch_id;

    FaithTrack::create($validated);

    return redirect()->back()->with('success', ucfirst($type) . ' record added successfully.');
}


    // ❌ Delete multiple records by checkbox
    public function destroyMultiple(Request $request)
    {
        $ids = $request->input('selected_ids');

        if ($ids && is_array($ids)) {
            FaithTrack::whereIn('id', $ids)
                ->where('branch_id', auth()->user()->branch_id)
                ->delete();

            return redirect()->back()->with('success', 'Selected records deleted successfully.');
        }

        return redirect()->back()->with('error', 'No records selected for deletion.');
    }
}
