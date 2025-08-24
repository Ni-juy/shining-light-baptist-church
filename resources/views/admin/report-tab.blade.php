<div x-data="financialReport" x-init="init()">
    <h3 class="text-xl lg:text-3xl font-semibold mb-2">Financial Report</h3>

<!-- Date Filter for PDF Export and Print -->
<div class="flex flex-col sm:flex-row sm:space-x-4 space-y-2 sm:space-y-0 mb-4">
    <input type="date" class="border p-2 rounded w-full sm:w-auto" x-model="fromDate" :max="today">
    <input type="date" class="border p-2 rounded w-full sm:w-auto" x-model="toDate" :max="today">
    <button @click="confirmExport()" class="bg-blue-600 text-white px-4 py-2 rounded w-full text-base sm:w-auto">Export PDF</button>
    <button @click="printReport()" class="bg-green-600 text-white px-4 py-2 rounded w-full text-base sm:w-auto">Print Report</button>
</div>


    <!-- Report Table -->
    <div class="overflow-x-auto">
        <table class="min-w-full border border-gray-300 bg-white text-md lg:text-lg">
            <thead>
                <tr class="bg-gray-100">
                    <th class="border px-4 py-2">Date</th>
                    <th class="border px-4 py-2">Category</th>
                    <th class="border px-4 py-2">Amount</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="transaction in transactions" :key="transaction.date + transaction.category">
                    <tr>
                        <td class="border px-4 py-2 text-center" x-text="transaction.date"></td>
                        <td class="border px-4 py-2 text-center" x-text="transaction.category"></td>
                        <td class="border px-4 py-2 text-center" x-text="'₱' + transaction.amount.toLocaleString()"></td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    <!-- Totals -->
    <div class="mt-4 p-4 bg-white border rounded shadow-md text-md lg:text-lg">
        <p class=" font-semibold">Total Income: <span x-text="'₱' + getTotalIncome().toLocaleString()"></span></p>
        <p class=" font-semibold">Total Expenses: <span x-text="'₱' + totalExpenses.toLocaleString()"></span></p>
        <p class=" font-semibold">Net Income: <span x-text="'₱' + getNetIncome().toLocaleString()"></span></p>
    </div>

   <script>
document.addEventListener('alpine:init', () => {
  Alpine.data('financialReport', () => ({
    fromDate: '',
    toDate  : '',
    transactions : [],
    totalExpenses: 0,
    today : '',

    /* ---------- helpers ---------- */
    formatMoney(value) {
      return new Intl.NumberFormat('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
      }).format(value || 0);
    },

    getTotalIncome() {
      return this.transactions.reduce((sum, t) => {
        const amt = Number(t.amount) || 0;
        return sum + amt;
      }, 0);
    },

    getNetIncome() {
      return this.getTotalIncome() - this.totalExpenses;
    },

    /* ---------- data fetch ---------- */
    async fetchTransactions() {
      try {
        const res  = await fetch(
          `/api/financial-report-data?from=${this.fromDate}&to=${this.toDate}`
        );
        const data = await res.json();
        if (data.error) {
          alert('Error: ' + data.error);
          return;
        }
        this.transactions   = data.income || [];
        this.totalExpenses  = Number(data.total_expenses) || 0;
      } catch (e) {
        console.error(e);
        alert('Failed to fetch transactions.');
      }
    },

                async confirmExport() {
                    if (!this.fromDate || !this.toDate) {
                        alert("Please select both dates.");
                        return;
                    }

                    if (new Date(this.toDate) < new Date(this.fromDate)) {
                        alert("The 'To' date cannot be earlier than the 'From' date.");
                        return;
                    }

                    const confirmed = await Swal.fire({
                        title: 'Are you sure?',
                        text: "You are about to export the financial report as PDF.",
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Yes, export it!',
                        cancelButtonText: 'Cancel',
                    });

                    if (confirmed.isConfirmed) {
                        await this.exportPDF();
                    } else {
                        Swal.fire('Export cancelled', '', 'info');
                    }
                },

                async exportPDF() {
                    try {
                        const url = `/download-financial-report-pdf?from=${this.fromDate}&to=${this.toDate}`;
                        const response = await fetch(url);
                        if (!response.ok) {
                            const errorData = await response.json();
                            alert("Failed to download PDF: " + (errorData.error || "Unknown error"));
                            return;
                        }

                        const blob = await response.blob();
                        const link = document.createElement('a');
                        link.href = URL.createObjectURL(blob);
                        link.download = 'financial_report.pdf';
                        document.body.appendChild(link);
                        link.click();
                        document.body.removeChild(link);
                    } catch (err) {
                        alert("An error occurred while downloading the PDF.");
                        console.error(err);
                    }
                },

                printReport() {
                    if (!this.fromDate || !this.toDate) {
                        alert("Please select both 'From' and 'To' dates to print.");
                        return;
                    }
                    if (new Date(this.toDate) < new Date(this.fromDate)) {
                        alert("The 'To' date cannot be earlier than the 'From' date.");
                        return;
                    }

                    const url = `/financial-report-print?from=${this.fromDate}&to=${this.toDate}`;
                    const printWindow = window.open(url, '_blank');
                    printWindow.focus();

                    printWindow.onload = function() {
                        printWindow.print();
                    };
                },

                init() {
                    const now = new Date();
                    this.today = now.toISOString().split('T')[0];
                    this.fetchTransactions();
                }
            }));
        });
    </script>
</div>
