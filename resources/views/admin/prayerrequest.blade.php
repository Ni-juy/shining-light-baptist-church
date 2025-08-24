@extends('layouts.admin')

@section('title', 'Manage Prayer Requests')

@section('header', 'Manage Prayer Requests')

@section('content')
<div class="p-0">
    <div class="bg-white shadow-lg p-6 rounded-lg">
        <h2 class="text-xl lg:text-3xl font-bold mb-4">Manage Prayer Requests</h2>

        <!-- Filter Section -->
        <div class="flex flex-wrap gap-2 mb-3">
            <select id="statusFilter" class="p-2 border rounded" onchange="filterTable()">
                <option value="ALL">All Status</option>
                <option value="Pending">Pending</option>
                <option value="Acknowledged">Acknowledged</option>
            </select>
            <select id="typeFilter" class="p-2 border rounded" onchange="filterTable()">
                <option value="ALL">All Types</option>
                <option value="Prayer Request">Prayer Request</option>
                <option value="Blessing">Blessing</option>
            </select>
        </div>

        <!-- Table Section -->
        <div class="overflow-x-auto">
            <table class="w-full border-collapse border min-w-[400px] " id="prayerTable">
                <thead>
                    <tr class="bg-gray-300 text-base lg:text-lg">
                        <th class="border p-2">Date Submitted</th>
                        <th class="border p-2">Member Name</th>
                        <th class="border p-2">Type</th>
                        <th class="border p-2">Message</th>
                        <th class="border p-2">Status</th>
                        <th class="border p-2">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($prayerRequests as $request)
                    <tr class="text-center text-base lg:text-lg ">
                        <td class="border p-2">{{ $request->created_at->format('M d, Y') }}</td>
                        <td class="border p-2">{{ $request->member->first_name }} {{ $request->member->last_name }}</td>
                        <td class="border p-2">{{ $request->type }}</td>
                        <td class="border p-2">
                            <span class="cursor-pointer text-blue-600 underline" onclick="showMessageModal(`{{ addslashes($request->request) }}`)">
                                {{ \Illuminate\Support\Str::limit($request->request, 30, '...') }}
                            </span>
                        </td>
                        <td class="border p-2 status">{{ $request->status }}</td>
                       <td class="border p-2">
    @if ($request->status === 'Reviewed')
        <button class="bg-gray-400 text-white px-4 py-1 rounded" disabled>Reviewed</button>
    @else
        <button onclick="reviewRequest({{ $request->id }}, this)" class="bg-green-600 text-white px-4 py-1 rounded">Review</button>
    @endif
</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Pagination Links -->
        <div class="mt-4">
            {{ $prayerRequests->links() }} <!-- This will render the pagination links -->
        </div>
    </div>
</div>

<!-- Message Modal -->
<div id="messageModal" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-50 z-[9999] hidden" style="z-index: 9999;">
    <div class="bg-white rounded-lg shadow-lg max-w-lg w-full max-h-[80vh] flex flex-col p-0">
        <div class="p-6 flex-1 overflow-y-auto">
            <h3 class="text-lg font-bold mb-2">Full Message</h3>
            <div id="modalMessage" class="break-words"></div>
        </div>
        <button onclick="closeMessageModal()" class="px-4 py-2 bg-blue-600 text-white rounded-b w-full">Close</button>
    </div>
</div>

<script>
    function filterTable() {
        let statusFilter = document.getElementById("statusFilter").value;
        let typeFilter = document.getElementById("typeFilter").value;
        let rows = document.querySelectorAll("#prayerTable tbody tr");

        rows.forEach(row => {
            let status = row.querySelector(".status").innerText;
            let type = row.cells[2].innerText;

            let showRow = (statusFilter === "ALL" || status === statusFilter) &&
                (typeFilter === "ALL" || type === typeFilter);

            row.style.display = showRow ? "" : "none";
        });
    }

    function showMessageModal(message) {
        document.getElementById('modalMessage').innerText = message;
        document.getElementById('messageModal').classList.remove('hidden');
    }

    function closeMessageModal() {
        document.getElementById('messageModal').classList.add('hidden');
    }

    function reviewRequest(id, button) {
        fetch(`/admin/prayerrequests/review/${id}`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": "{{ csrf_token() }}"
                }
            }).then(response => response.json())
            .then(data => {
                if (data.success) {
                    let row = button.closest("tr");
                    let statusCell = row.querySelector(".status");
                    statusCell.innerText = "Reviewed";
                    button.disabled = true;
                    button.classList.add("bg-gray-400");
                    button.innerText = "Reviewed";
                } else {
                    alert(data.message);
                }
            });
    }
</script>

<style>
    #messageModal {
        z-index: 9999 !important;
    }

    #messageModal>div {
        max-height: 80vh;
        overflow-y: auto;
    }
</style>
@endsection