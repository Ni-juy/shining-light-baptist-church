<div x-data="expenseDisplay()" x-init="fetchExpenses()" class="space-y-6">
    <h3 class="text-xl lg:text-3xl font-semibold text-black">Expenses</h3>

    <!-- Month Filter -->
    <div class="mb-4 relative w-48">
        <label for="monthFilter" class="block text-md lg:text-lg font-medium text-gray-700 mb-1">Filter by Month:</label>
        <div class="relative">
            <select id="monthFilter" class="w-full p-2 pr-8 border border-gray-300 rounded shadow-sm focus:ring focus:ring-red-200 focus:border-red-400 text-sm" 
                    x-model="selectedMonth" @change="filterExpenses">
                <option value="all">All Months</option>
                <template x-for="(month, index) in months" :key="index">
                    <option :value="index + 1" x-text="month"></option>
                </template>
            </select>
            <div class="absolute inset-y-0 right-0 flex items-center px-2 pointer-events-none">
                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </div>
        </div>
    </div>

    <!-- Detailed Expenses Table -->
    <div>
        <h4 class="text-lg lg:text-xl font-semibold mb-2 text-gray-700">Detailed Expenses</h4>
        <div class="overflow-x-auto rounded-lg shadow">
            <table class="min-w-full bg-white border border-gray-300 text-base lg:text-lg">
                <thead class="bg-red-600 text-white text-left">
                    <tr>
                        <th class="border px-4 py-2 font-semibold">Date</th>
                        <th class="border px-4 py-2 font-semibold">Taken From</th>
                        <th class="border px-4 py-2 font-semibold">Description</th>
                        <th class="border px-4 py-2 font-semibold">Amount</th>
                    </tr>
                </thead>
                <tbody class="text-center text-gray-700">
                    <template x-for="expense in filteredExpenses" :key="expense.id">
                        <tr class="border">
                            <td class="border px-4 py-2" x-text="formatDate(expense.date)"></td>
                            <td class="border px-4 py-2" x-text="expense.allocation?.partition?.category || 'N/A'"></td>
                            <td class="border px-4 py-2" x-text="expense.description"></td>
                            <td class="border px-4 py-2" x-text="'₱' + parseFloat(expense.amount).toFixed(2)"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Summary Table -->
    <div class="bg-white p-4 rounded-lg shadow-md border border-gray-200">
        <h4 class="text-lg lg:text-xl font-semibold mb-2 text-gray-700">Summary by Category</h4>
        <div class="overflow-x-auto rounded-lg shadow">
            <table class="min-w-full bg-white border border-gray-300 text-md lg:text-lg">
                <thead class="bg-gray-800 text-white text-left">
                    <tr>
                        <th class="border px-4 py-2 font-semibold">Category</th>
                        <th class="border px-4 py-2 font-semibold">Total Amount</th>
                    </tr>
                </thead>
                <tbody class="text-center text-gray-700">
                    <template x-for="(total, category) in categorySummary" :key="category">
                        <tr>
                            <td class="border px-4 py-2" x-text="category"></td>
                            <td class="border px-4 py-2" x-text="'₱' + total.toFixed(2)"></td>
                        </tr>
                    </template>
                    <tr class="bg-red-100 text-red-800 font-bold border-t-2 border-red-400">
                        <td class="border px-4 py-2 text-right">Total:</td>
                        <td class="border px-4 py-2 text-left" x-text="'₱' + totalExpenses.toFixed(2)"></td>
                    </tr>
                    
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
    function expenseDisplay() {
        return {
            expenses: [],
            filteredExpenses: [],
            selectedMonth: 'all',
            months: ['January', 'February', 'March', 'April', 'May', 'June',
             'July', 'August', 'September', 'October', 'November', 'December'],
    
            categorySummary: {},
            totalExpenses: 0,
    
            fetchExpenses() {
                fetch('/fund-expenses/list')
                    .then(res => res.json())
                    .then(data => {
                        this.expenses = data;
                        this.filteredExpenses = data; // show all at first
                        this.calculateSummary();      // calculate once at start
                    });
            },
    
            filterExpenses() {
                if (this.selectedMonth === 'all') {
                    this.filteredExpenses = this.expenses;
                } else {
                    this.filteredExpenses = this.expenses.filter(exp => {
                        return new Date(exp.date).getMonth() + 1 === parseInt(this.selectedMonth);
                    });
                }
                // do NOT call calculateSummary here — it should always be based on all data
            },
    
            calculateSummary() {
                const summary = {};
                let total = 0;
    
                // Use ALL expenses for the summary
                this.expenses.forEach(exp => {
                    const category = exp.allocation?.partition?.category || 'Unknown';
                    const amount = parseFloat(exp.amount) || 0;
                    summary[category] = (summary[category] || 0) + amount;
                    total += amount;
                });
    
                this.categorySummary = summary;
                this.totalExpenses = total;
            },
    
            formatDate(dateStr) {
                const date = new Date(dateStr);
                return date.toLocaleDateString('en-GB', {
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric'
                });
            }
        }
    }
    </script>
    