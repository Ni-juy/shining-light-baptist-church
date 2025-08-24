@extends('layouts.admin')

@section('title', 'Faith / Tracks')
@section('header', 'Faith Sharing and Track Distribution')

@section('content')

{{-- SweetAlert Messages --}}
@if(session('success'))
<script>
    Swal.fire({
        icon: 'success',
        title: 'Success',
        text: '{{ session('success') }}',
        timer: 2000,
        showConfirmButton: false
    });
</script>
@endif

@if(session('duplicate_error'))
<script>
    Swal.fire({
        icon: 'error',
        title: 'Duplicate Entry',
        text: '{{ session('duplicate_error') }}',
        confirmButtonText: 'OK',
    });
</script>
@endif

@if(session('number_error'))
<script>
    Swal.fire({
        icon: 'error',
        title: 'Invalid Contact Number',
        text: '{{ session('number_error') }}',
        confirmButtonText: 'OK',
    });
</script>
@endif


<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <!-- Shared Faith Form -->
    <div class="bg-white p-6 rounded shadow">
        <h2 class="text-2xl lg:text-3xl text-center font-bold">
  SHARED FAITH
</h2>
        <form method="POST" action="{{ route('faithtracks.store') }}">
            @csrf
            <input type="hidden" name="type" value="faith">

            <div class="mb-3">
                <label class="text-base lg:text-lg block font-medium">Name:</label>
                <input name="name" class="w-full border rounded p-2" required>
            </div>

            <div class="mb-3">
                <label class="block text-base lg:text-lg font-medium">Address:</label>
                <input name="address" class="w-full border rounded p-2" required>
            </div>

            <div class="mb-3">
                <label class="block text-base lg:text-lg font-medium">Contact Number:</label>
                <input name="contact_number" class="w-full border rounded p-2" required>
            </div>

            <div class="mb-3">
                <label class="block text-base lg:text-lg font-medium">Date Shared</label>
                <input type="date" name="date_shared" class="w-full border rounded p-2" required max="{{ date('Y-m-d') }}">
            </div>

            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded text-base lg:text-lg">Submit Faith</button>
        </form>
    </div>

    <!-- Tracks Given Form -->
    <div class="bg-white p-6 rounded shadow">
        <h2 class="text-2xl lg:text-3xl text-center font-bold mb-4">TRACKS GIVEN</h2>
        <form method="POST" action="{{ route('faithtracks.store') }}">
            @csrf
            <input type="hidden" name="type" value="track">

            <div class="mb-3">
                <label class="block text-base lg:text-lg font-medium">Date Given</label>
                <input type="date" name="date_shared" class="w-full border rounded p-2" required max="{{ date('Y-m-d') }}">
            </div>

            <div class="mb-3">
                <label class="block text-base lg:text-lg font-medium">Number of Tracks Given:</label>
                <input type="number" name="tracks_given" class="w-full border rounded p-2" min="1" required>
            </div>

            <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded text-base lg:text-lg">Submit Tracks</button>
        </form>
    </div>
</div>

<!-- Activity Records Table -->
<form method="POST" action="{{ route('faithtracks.destroyMultiple') }}" id="deleteForm">
    @csrf
    <div class="mt-10 bg-white p-6 rounded shadow">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl lg:text-2xl font-semibold">Activity Records</h2>
            <button type="button" onclick="confirmDelete()" class="text-red-600 hover:text-red-800" title="Delete Selected">
                <i class="fas fa-trash-alt fa-lg"></i>
            </button>
        </div>

        <!-- Responsive Table Wrapper -->
        <div class="overflow-x-auto">
            <table class="min-w-full text-left table-auto border-collapse">
                <thead class="bg-gray-100 text-base lg:text-lg">
                    <tr>
                        <th class="p-2"><input type="checkbox" id="selectAll"></th>
                        <th class="p-2">Type</th>
                        <th class="p-2">Name</th>
                        <th class="p-2">Address</th>
                        <th class="p-2">Contact</th>
                        <th class="p-2">Date</th>
                        <th class="p-2">Tracks</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tracks as $track)
                        <tr class="border-t">
                            <td class="p-2 text-center text-base lg:text-lg">
                                <input type="checkbox" name="selected_ids[]" value="{{ $track->id }}">
                            </td>
                            <td class="p-2 capitalize">{{ $track->type }}</td>
                            <td class="p-2">{{ $track->name ?? '-' }}</td>
                            <td class="p-2">{{ $track->address ?? '-' }}</td>
                            <td class="p-2">{{ $track->contact_number ?? '-' }}</td>
                            <td class="p-2">{{ $track->date_shared }}</td>
                            <td class="p-2">{{ $track->tracks_given ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">
            {{ $tracks->links() }}
        </div>
    </div>
</form>


<!-- JS: SweetAlert and Select All -->
<script>
    document.getElementById('selectAll').addEventListener('change', function () {
        const checkboxes = document.querySelectorAll('input[name="selected_ids[]"]');
        checkboxes.forEach(cb => cb.checked = this.checked);
    });

    function confirmDelete() {
        const selected = document.querySelectorAll('input[name="selected_ids[]"]:checked');
        if (selected.length === 0) {
            Swal.fire('No records selected', 'Please select at least one record to delete.', 'warning');
            return;
        }

        Swal.fire({
            title: 'Are you sure?',
            text: 'You are about to delete selected records.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Yes, delete',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('deleteForm').submit();
            }
        });
    }
</script>
@endsection
