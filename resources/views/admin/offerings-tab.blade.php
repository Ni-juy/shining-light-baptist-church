<h3 class="text-lg lg:text-3xl font-semibold mb-4">Offerings Summary</h3>

<!-- Current Fund Table -->
<div class="mb-6 p-4 bg-white border border-gray-300 rounded-lg shadow-lg">
    <h4 class="text-md lg:text-lg font-semibold mb-4 text-blue-600">Current Fund</h4>
    <div class="overflow-x-auto">
        <table class="min-w-full bg-white border border-gray-300 rounded-lg text-md lg:text-base">
            <thead class="bg-blue-600 text-white">
                <tr>
                    <th class="border px-6 py-3 text-left font-semibold">Offering Category</th>
                    <th class="border px-6 py-3 text-right font-semibold">Total Amount</th>
                </tr>
            </thead>
            <tbody class="text-center">
                @foreach($currentFund as $fund)
                    @if($fund->total > 0) <!-- Only include rows where the total is greater than zero -->
                        <tr class="border-b hover:bg-gray-100">
                            <td class="border px-6 py-4 font-semibold">{{ $fund->offer_category }}</td>
                            <td class="border px-6 py-4 text-right">₱{{ number_format($fund->total, 2) }}</td>
                        </tr>
                    @endif
                @endforeach
                @if($currentFund->sum('total') > 0)
                    <tr class="border-b bg-gray-200">
                        <td class="border px-6 py-4 font-bold text-lg">Total Current Fund</td>
                        <td class="border px-6 py-4 text-right font-bold text-lg text-blue-700">
                            ₱{{ number_format($currentFund->sum('total'), 2) }}
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>

<!-- Offerings List Table -->

<!-- Filter Dropdown -->


<!-- Offerings List Table -->
<div class="mb-6">
    <h3 class="font-semibold text-lg lg:text-xl mb-4">Offerings List</h3>

    <form method="GET" action="{{ url()->current() }}">
        <label for="category" class=" text-md lg:text-lg">Filter by Category:</label>
        <select name="category" id="category" class="border border-gray-300 rounded pr-8 py-2" onchange="this.form.submit()">
            <option value="" {{ $categoryFilter == '' ? 'selected' : '' }}>All</option>
            <option value="TITHES" {{ $categoryFilter == 'TITHES' ? 'selected' : '' }}>Tithes</option>
            <option value="LOVE" {{ $categoryFilter == 'LOVE' ? 'selected' : '' }}>Love</option>
            <option value="LOOSE" {{ $categoryFilter == 'LOOSE' ? 'selected' : '' }}>Loose</option>
        </select>
    </form>
    <div class="overflow-x-auto">
        <table class="min-w-full bg-white border border-gray-300 ">
            <thead class="bg-green-600 text-white">
                <tr>
                    <th class="border px-4 py-2">Date</th>
                    <th class="border px-4 py-2">Name</th>
                    <th class="border px-4 py-2">Description</th>
                    <th class="border px-4 py-2">Amount</th>
                </tr>
            </thead>
            <tbody class="text-center">
                @foreach($offeringsList as $offering)
                    <tr class="border">
                        <td class="border px-4 py-2">{{ \Carbon\Carbon::parse($offering->date)->format('d-M') }}</td>
                        <td class="border px-4 py-2">{{ $offering->member_name }}</td>
                        <td class="border px-4 py-2">{{ $offering->offer_category }}</td>
                        <td class="border px-4 py-2">₱{{ number_format($offering->amount, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

<!-- Pagination Links for Offerings List -->
<div class="mt-4 overflow-x-auto">
    <!-- “inline-flex” keeps the nav as one line; overflow‑x forces a gentle swipe/scroll on phones -->
    <nav class="inline-flex">
        {{ $offeringsList->appends(['category' => $categoryFilter])->links() }}
    </nav>
</div>

</div>

<!-- Financial Tables -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <!-- Net Income Table -->
    <div class="p-4 bg-white border border-gray-300 rounded">
        <h4 class="text-lg font-semibold mb-2">Net Income</h4>
        <table class="min-w-full bg-white border border-gray-300">
            <thead class="bg-blue-600 text-white">
                <tr>
                    <th class="border px-4 py-2">Description</th>
                    <th class="border px-4 py-2">Amount</th>
                </tr>
            </thead>
            <tbody class="text-center">
                <tr class="border">
                    <td class="border px-4 py-2">General</td>
                    <td class="border px-4 py-2">₱1,800</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Gross Income Table -->
    <div class="p-4 bg-white border border-gray-300 rounded">
        <h4 class="text-lg font-semibold mb-2">Gross Income</h4>
        <table class="min-w-full bg-white border border-gray-300">
            <thead class="bg-blue-600 text-white">
                <tr>
                    <th class="border px-4 py-2">Description</th>
                    <th class="border px-4 py-2">Amount</th>
                </tr>
            </thead>
            <tbody class="text-center">
                <tr class="border">
                    <td class="border px-4 py-2">General</td>
                    <td class="border px-4 py-2">₱2,710</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Expenses Table -->
    <div class="p-4 bg-white border border-gray-300 rounded">
        <h4 class="text-lg font-semibold mb-2">Expenses</h4>
        <table class="min-w-full bg-white border border-gray-300">
            <thead class="bg-red-600 text-white">
                <tr>
                    <th class="border px-4 py-2">Description</th>
                    <th class="border px-4 py-2">Amount</th>
                </tr>
            </thead>
            <tbody class="text-center">
                <tr class="border">
                    <td class="border px-4 py-2">General</td>
                    <td class="border px-4 py-2">₱1,000</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
