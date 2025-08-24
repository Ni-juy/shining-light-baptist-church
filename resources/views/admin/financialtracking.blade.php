@extends('layouts.admin')

@section('title', 'Financial Tracking')

@section('header', 'Financial Tracking')

@section('content')
<div class="p-0">
<div class="bg-white shadow-lg p-6 rounded-lg" x-data="financialTrackingData()" x-init="init()">
        <!-- Tabs Navigation -->
        <div class="border-b border-gray-300">
            <div class="flex space-x-2 overflow-x-auto scrollbar-hide">
                <template x-for="tab in ['input-donation', 'input-expenses', 'confirmation', 'setup', 'chart', 'offerings', 'expenses', 'summary', 'report']">
                    <button @click="onTabClick(tab)"
                        :class="activeTab === tab ? 'border-b-4 border-blue-600 text-blue-600 font-semibold ' : 'text-gray-700 hover:text-blue-500'"
                        class="px-4 py-3 text-sm md:text-base transition-all duration-300"
                        x-text="tab.replace('_', ' ').toUpperCase()">
                    </button>
                </template>
            </div>
        </div>

        <!-- Setup Tab Content -->
        <div x-show="activeTab === 'setup'" x-cloak class="p-4 bg-gray-50 rounded shadow">
            <h3 class="text-lg lg:text-3xl font-semibold">Setup</h3>
            <p class="text-gray-700 mb-4 text-sm md:text-base">Configure offering categories, expenses, and pledges.</p>

            <!-- Offering Partition Section -->
            <div>
                <h4 class="text-lg md:text-base lg:text-lg font-semibold">Configure Offering Partition</h4>
                <div class="overflow-x-auto">
                    <table class="min-w-full border border-gray-300 bg-white text-sm md:text-base">
                        <thead>
                            <tr class="bg-gray-100">
                                <th class="border px-4 py-2">ITEM NUMBER</th>
                                <th class="border px-4 py-2">CATEGORY</th>
                                <th class="border px-4 py-2">PARTITION (%)</th>
                                <th class="border px-4 py-2">OFFERINGS</th>
                                <th class="border px-4 py-2">DESCRIPTION</th>
                                <th class="border px-4 py-2">ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(row, index) in partitions" :key="index">
                                <tr>
                                    <td class="border px-4 py-2 text-center" x-text="index + 1"></td>

                                    <td class="border px-4 py-2">
                                        <select class="w-full p-1 border rounded" x-model="row.category" @change="saveCategorySelection(row)">
                                            <template x-for="expense in expenses" :key="expense.id">
                                                <option :value="expense.description" x-text="expense.description"
                                                    :selected="expense.description === row.category"></option>
                                            </template>

                                    </td>

                                    <td class="border px-4 py-2">
                                        <input type="number" class="w-full p-1 border rounded text-center" x-model="row.partition" @input="calculatePartition(row)">
                                    </td>
                                    <td class="border px-4 py-2">
                                        <select class="w-full p-1 border rounded" x-model="row.selectedOfferings" @change="saveOfferingSelection(row)" multiple>
                                            <template x-for="offering in offerings" :key="offering.id">
                                                <option :value="offering.id" x-text="offering.category"></option>
                                            </template>
                                        </select>
                                    </td>
                                    <td class="border px-4 py-2">
                                        <textarea class="w-full p-1 border rounded" x-model="row.description" readonly rows="2"></textarea>
                                    </td>
                                    <td class="border px-4 py-2 text-center">
                                        <button @click="deletePartitionRow(row.id, index)" class="px-2 py-1 bg-red-600 text-white rounded">Delete</button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <div class="mt-4 flex space-x-2">
                    <button @click="addPartitionRow()" class="px-4 py-2 bg-green-600 text-white rounded">Add Row</button>
                    <button @click="savePartitionChanges()" class="px-4 py-2 bg-blue-600 text-white rounded">Save Changes</button>
                </div>
            </div>

            <!-- Offerings Section -->
            <div class="mt-6">
                <h4 class="text-lg md:text-base lg:text-lg font-semibold">Create New Offerings</h4>
                <div class="overflow-x-auto">
                    <table class="min-w-full border border-gray-300 bg-white text-sm md:text-base">
                        <thead>
                            <tr class="bg-gray-100">
                                <th class="border px-4 py-2">ITEM NUMBER</th>
                                <th class="border px-4 py-2">CATEGORY</th>
                                <th class="border px-4 py-2">ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(row, index) in offerings" :key="index">
                                <tr>
                                    <td class="border px-4 py-2 text-center" x-text="index + 1"></td>
                                    <td class="border px-4 py-2">
                                        <input type="text" class="w-full p-1 border rounded" x-model="row.category" placeholder="Category Name">
                                    </td>
                                    <td class="border px-4 py-2 text-center">
                                        <button @click="deleteOfferingRow(row.id, index)" class="px-2 py-1 bg-red-600 text-white rounded">Delete</button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <div class="mt-4 flex space-x-2">
                    <button @click="addOfferingRow()" class="px-4 py-2 bg-green-600 text-white rounded">Add Row</button>
                    <button @click="saveOfferingChanges()" class="px-4 py-2 bg-blue-600 text-white rounded">Save Changes</button>
                </div>
            </div>

            <!-- Expenses Section -->
            <div class="mt-6">
                <h4 class="text-lg md:text-base lg:text-lg font-semibold">Create New Expenses</h4>
                <div class="overflow-x-auto">
                    <table class="min-w-full border border-gray-300 bg-white">
                        <thead>
                            <tr class="bg-gray-100">
                                <th class="border px-4 py-2 text-sm md:text-base">ITEM NUMBER</th>
                                <th class="border px-4 py-2 text-sm md:text-base">DESCRIPTION</th>
                                <th class="border px-4 py-2 text-sm md:text-base">ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(row, index) in expenses" :key="index">
                                <tr>
                                    <td class="border px-4 py-2 text-center" x-text="index + 1"></td>
                                    <td class="border px-4 py-2">
                                        <input type="text" class="w-full p-1 border rounded" x-model="row.description">
                                    </td>
                                    <td class="border px-4 py-2 text-center">
                                        <button @click="deleteExpenseRow(row.id, index)" class="px-2 py-1 bg-red-600 text-white rounded">Delete</button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <div class="mt-4 flex space-x-2">
                    <button @click="addExpenseRow()" class="px-4 py-2 bg-green-600 text-white rounded">Add Row</button>
                    <button @click="saveExpenseChanges()" class="px-4 py-2 bg-blue-600 text-white rounded">Save Changes</button>
                </div>
            </div>

            <!-- Pledges Section -->
            <div class="mt-6">
                <h4 class="text-lg md:text-base lg:text-lg font-semibold">Create New Pledges</h4>
                <div class="overflow-x-auto">
                    <table class="min-w-full border border-gray-300 bg-white">
                        <thead>
                            <tr class="bg-gray-100">
                                <th class="border px-4 py-2 text-sm md:text-base">ITEM NUMBER</th>
                                <th class="border px-4 py-2 text-sm md:text-base">DESCRIPTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(row, index) in pledges" :key="index">
                                <tr>
                                    <td class="border px-4 py-2 text-center" x-text="index + 1"></td>
                                    <td class="border px-4 py-2">
                                        <input type="text" class="w-full p-1 border rounded" x-model="row.description">
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <div class="mt-4 flex space-x-2">
                    <button @click="addPledgeRow()" class="px-4 py-2 bg-green-600 text-white rounded">Add Row</button>
                    <button @click="savePledgeChanges()" class="px-4 py-2 bg-blue-600 text-white rounded">Save Changes</button>
                </div>
            </div>
        </div>

        <!-- Other Tabs -->
        <!-- Input-Donation (first) tab -->
        <div
            x-show="activeTab === 'input-donation'"
            x-cloak
            class="p-4 bg-gray-50 rounded shadow">
            @include('admin.input-tab', [
            'members' => $members,
            'donationTypes' => $donationTypes,
            'donations' => $donations,
            'recentDonations' => $recentDonations,
            ])
        </div>



        <div x-show="activeTab === 'input-expenses'" x-cloak class="p-4 bg-gray-50 rounded shadow">
            @include('admin.individual-tab')
        </div>

        <div x-show="activeTab === 'confirmation'" x-cloak class="p-6 bg-white shadow rounded-md">
            @include('admin.donations', ['donationConfirmations' => $donationConfirmations])
        </div>

        <div x-show="activeTab === 'chart'" x-cloak class="p-4 bg-gray-50 rounded shadow">
            @include('admin.chart-tab')
        </div>

        <div x-show="activeTab === 'offerings'" x-cloak class="p-4 bg-gray-50 rounded shadow">
            @include('admin.offerings-tab')
        </div>

        <div x-show="activeTab === 'expenses'" x-cloak class="p-4 bg-gray-50 rounded shadow">
            @include('admin.expenses-tab')
        </div>

        <div x-show="activeTab === 'summary'" x-cloak class="p-4 bg-gray-50 rounded shadow">
            @include('admin.summary-tab')
        </div>

        <div x-show="activeTab === 'report'" x-cloak class="p-4 bg-gray-50 rounded shadow">
            @include('admin.report-tab')
        </div>

    </div>
</div>

<script>
     function financialTrackingData() {
        return {
            activeTab: localStorage.getItem('activeTab') || 'input-donation', // Load from localStorage or default to 'input-donation'
            partitions: @json($partitions ?? []),
            offerings: @json($offerings ?? []),
            expenses: @json($expenses ?? []),
            pledges: @json($pledges ?? []),
            
addPartitionRow(savedRow = null) {
    this.partitions.push({
        id: savedRow?.id || null,
        category: savedRow?.category || (this.expenses?.[0]?.description || ''),  // ⬅️ Only default if empty
        partition: savedRow?.partition || 0,
        selectedOfferings: savedRow?.selectedOfferings || [],
        description: savedRow?.description || ''
    });
}
,

saveCategorySelection(row) {
    console.log('🎯 Category selected:', row.category);
},

            addOfferingRow() {
                this.offerings.push({
                    category: ''
                });
            },
            addExpenseRow() {
                this.expenses.push({
                    description: ''
                });
            },
            addPledgeRow() {
                this.pledges.push({
                    description: ''
                });
            },
           deletePartitionRow(id, index) {
    Swal.fire({
        title: 'Are you sure?',
        text: 'This will permanently delete the partition.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, delete it!',
        cancelButtonText: 'No, cancel!',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            fetch(`/financial-tracking/partitions/${id}`, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.partitions.splice(index, 1);
                    Swal.fire('Deleted!', 'Partition has been deleted.', 'success');
                } else {
                    Swal.fire('Error', data.error || 'Failed to delete.', 'error');
                }
            });
        }
    });
},
            deleteExpenseRow(id, index) {
                Swal.fire({
                    title: 'Are you sure?',
                    text: 'This will permanently delete the expense.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, delete it!',
                    cancelButtonText: 'No, cancel!',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch(`/financial-tracking/expenses/${id}`, {
                                method: 'DELETE',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                }
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    this.expenses.splice(index, 1);
                                    Swal.fire('Deleted!', 'Expense has been deleted.', 'success');
                                } else {
                                    Swal.fire('Error', data.error || 'Failed to delete.', 'error');
                                }
                            });
                    }
                });
            },
            deleteOfferingRow(id, index) {
                Swal.fire({
                    title: 'Are you sure?',
                    text: 'This will permanently delete the offering.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, delete it!',
                    cancelButtonText: 'No, cancel!',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch(`/financial-tracking/offerings/${id}`, {
                                method: 'DELETE',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                }
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    this.offerings.splice(index, 1);
                                    Swal.fire('Deleted!', 'Offering has been deleted.', 'success');
                                } else {
                                    Swal.fire('Error', data.error || 'Failed to delete.', 'error');
                                }
                            });
                    }
                });
            },
            deletePledgeRow(index) {
                this.pledges.splice(index, 1);
            },

            init() {
                this.loadSelections();
                console.log('Initial partitions data:', this.partitions);
            },

            // Save the active tab to localStorage whenever it changes
            setActiveTab(tab) {
                this.activeTab = tab;
                localStorage.setItem('activeTab', tab); // Save the active tab to localStorage
            },

            // Call this method when a tab is clicked
            onTabClick(tab) {
                this.setActiveTab(tab);
            },

            saveCategorySelection(row) {
                localStorage.setItem('selectedCategory_' + row.id, row.category);
                console.log('Saved category for row ID', row.id, ':', row.category);
            },

            saveOfferingSelection(row) {
                localStorage.setItem('selectedOfferings_' + row.id, JSON.stringify(row.selectedOfferings));
                console.log('Saved offerings for row ID', row.id, ':', row.selectedOfferings);
            },

loadSelections() {
    this.partitions.forEach(row => {
        const savedCategory = localStorage.getItem('selectedCategory_' + row.id);
        if (savedCategory) {
            row.category = savedCategory;
            console.log('Loaded category for row ID', row.id, ':', row.category);
        }

        const savedOfferings = localStorage.getItem('selectedOfferings_' + row.id);
        if (savedOfferings) {
            // Parse and convert each to Number to match option values
            row.selectedOfferings = JSON.parse(savedOfferings).map(id => Number(id));
            console.log('Loaded offerings for row ID', row.id, ':', row.selectedOfferings);
        } else {
            console.log('No saved offerings found for row ID', row.id);
        }

        console.log('Row after loading selections:', row);
    });
},

            savePartitionChanges() {
                Swal.fire({
                    title: 'Are you sure?',
                    text: 'Do you want to save these partition changes?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, save it!',
                    cancelButtonText: 'No, cancel!',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch('/financial-tracking/partitions', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                },
                                body: JSON.stringify({
                                    partitions: this.partitions
                                })
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    Swal.fire('Saved!', 'Your partition changes have been saved.', 'success');
                                }
                            });
                    } else {
                        Swal.fire('Cancelled', 'Your partition changes were not saved.', 'info');
                    }
                });
            },

            saveOfferingChanges() {
                Swal.fire({
                    title: 'Are you sure?',
                    text: 'Do you want to save these offering changes?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, save it!',
                    cancelButtonText: 'No, cancel!',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch('/financial-tracking/offerings', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                },
                                body: JSON.stringify({
                                    offerings: this.offerings
                                })
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    Swal.fire('Saved!', 'Your offering changes have been saved.', 'success');
                                }
                            });
                    } else {
                        Swal.fire('Cancelled', 'Your offering changes were not saved.', 'info');
                    }
                });
            },

            saveExpenseChanges() {
                Swal.fire({
                    title: 'Are you sure?',
                    text: 'Do you want to save these expense changes?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, save it!',
                    cancelButtonText: 'No, cancel!',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch('/financial-tracking/expenses', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                },
                                body: JSON.stringify({
                                    expenses: this.expenses
                                })
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    Swal.fire('Saved!', 'Your expense changes have been saved.', 'success');
                                }
                            });
                    } else {
                        Swal.fire('Cancelled', 'Your expense changes were not saved.', 'info');
                    }
                });
            },

            savePledgeChanges() {
                Swal.fire({
                    title: 'Are you sure?',
                    text: 'Do you want to save these pledge changes?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, save it!',
                    cancelButtonText: 'No, cancel!',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch('/financial-tracking/pledges', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                },
                                body: JSON.stringify({
                                    pledges: this.pledges
                                })
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    Swal.fire('Saved!', 'Your pledge changes have been saved.', 'success');
                                }
                            });
                    } else {
                        Swal.fire('Cancelled', 'Your pledge changes were not saved.', 'info');
                    }
                });
            },

            calculatePartition(row) {
    let totalOfferings = this.offerings.reduce((total, offering) => {
        if (row.selectedOfferings.includes(offering.id)) {
            return total + (offering.amount || 0);
        }
        return total;
    }, 0);

    let partitionAmount = (totalOfferings * row.partition) / 100;
    row.description = `₱${partitionAmount.toFixed(2)}`;
}

        }


    }
</script>
@endsection