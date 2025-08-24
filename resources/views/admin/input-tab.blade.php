<div x-data="donationForm()" x-init="init()">
    <h2 class="text-xl lg:text-3xl font-semibold mb-4">OFFERING SLIP</h2>

    <!-- ✅ NORMAL DONATION FORM -->
    <form @submit.prevent="submitNormal" class="mb-10 bg-gray-50 p-4 rounded shadow">
        <h3 class="text-md md:text-base lg:text-lg font-semibold mb-2">Normal Donation</h3>

        <!-- Member -->
        <div class="mb-4">
            <label class="block text-md md:text-base lg:text-lg font-medium text-gray-700">Member Name:</label>
            <select x-model="donation.name" required class="mt-1 block w-full p-2 border border-gray-300 rounded">
                <option value="">Select Member</option>
                <template x-for="member in members" :key="member.id">
                    <option :value="member.id" x-text="member.first_name + ' ' + member.last_name"></option>
                </template>
            </select>
        </div>

        <!-- Date -->
        <div class="mb-4">
            <label class="block text-md md:text-base lg:text-lg font-medium text-gray-700">Date:</label>
            <input 
                type="date"
                x-model="donation.date"
                :min="'2014-01-01'"
                :max="today"
                required
                class="mt-1 block w-full p-2 border border-gray-300 rounded"
            >
        </div>

        <!-- Tithes / Love / Loose -->
      <div class="grid grid-cols-3 gap-4 mb-4">
    <template x-for="offering in offerings" :key="offering.id">
        <div>
            <label class="block text-md md:text-base lg:text-md font-medium text-gray-700" x-text="offering.category.toUpperCase()"></label>
            <input type="number" step="any" 
                   x-model="offering.amount"
                   class="mt-1 block w-full p-2 border border-gray-300 rounded">
        </div>
    </template>
</div>


        <button type="submit" class="px-3 py-2 bg-blue-600 text-white rounded text-md md:text-base lg:text-lg">Submit</button>
    </form>


<!-- ✅ Recent Donations Table -->
<h3 class="text-md md:text-base lg:text-lg font-bold mt-8 mb-4">Recent Donations (Last 24 Hours)</h3>

<div class="overflow-x-auto">
    <table class="min-w-full bg-white border border-gray-200 text-md sm:text-base">
        <thead class="bg-gray-100">
            <tr>
                <th class="py-2 px-4 border-b whitespace-nowrap text-md md:text-base font-semibold">Member Name</th>
                <th class="py-2 px-4 border-b whitespace-nowrap text-md md:text-base font-semibold">Date</th>
                <th class="py-2 px-4 border-b whitespace-nowrap text-md md:text-base font-semibold">Amount</th>
                <th class="py-2 px-4 border-b whitespace-nowrap text-md md:text-base font-semibold">Action</th>
            </tr>
        </thead>
        <tbody>
            <template x-for="donation in recentDonations" :key="donation.id">
                <tr>
                    <td class="py-2 px-4 border-b" x-text="donation.member_name"></td>
                    <td class="py-2 px-4 border-b" x-text="donation.date"></td>
                    <td class="py-2 px-4 border-b" x-text="'₱' + donation.amount.toFixed(2)"></td>
                    <td class="py-2 px-4 border-b">
                        <button @click="deleteDonation(donation.id)" class="text-red-600 hover:underline">Delete</button>
                    </td>
                </tr>
            </template>
            <tr x-show="recentDonations.length === 0">
                <td colspan="4" class="text-center text-gray-500 py-4">No recent donations.</td>
            </tr>
        </tbody>
    </table>
</div>

</div>

<script>
function donationForm() {
    return {
        donation: {
            name: '',
            date: '',
        },
        members: @json($members),
        recentDonations: @json($recentDonations),
        offerings: @json($offerings).map(o => ({...o, amount: null})),
        selectedFile: null,
        today: '',

        init() {
            this.today = new Date().toISOString().split('T')[0];
        },

        handleFileUpload(event) {
            this.selectedFile = event.target.files[0];
        },

        submitNormal() {
        const hasAmount = this.offerings.some(o => Number(o.amount) > 0);
        if (!hasAmount) {
            Swal.fire('Warning!', 'Provide at least one amount.', 'warning');
            return;
        }

        Swal.fire({
            title: 'Confirm Submission',
            text: 'Submit this donation?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, submit',
        }).then(result => {
            if (result.isConfirmed) {
                const formData = new FormData();
                formData.append('name', this.donation.name);
                formData.append('date', this.donation.date);

                this.offerings.forEach((o) => {
    const key = o.category.toLowerCase(); // "tithes", "love", "loose"
    formData.append(key, o.amount || 0);
});


                fetch('/donations', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire('Success!', data.message, 'success');
                        this.resetForm();
                        this.fetchRecent();
                    } else {
                        Swal.fire('Error!', data.message || 'Something went wrong.', 'error');
                    }
                });
            }
        });
    },
   

        submitBatch() {
            if (!this.selectedFile) {
                Swal.fire('Error!', 'Please upload an Excel file.', 'error');
                return;
            }

            Swal.fire({
                title: 'Confirm Upload',
                text: 'Upload batch donation file?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Upload',
            }).then(result => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('file', this.selectedFile);

                    fetch('/donations', {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        },
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Uploaded!', data.message, 'success');
                            this.resetForm();
                            this.fetchRecent();
                        } else {
                            Swal.fire('Error!', data.message || 'Upload failed.', 'error');
                        }
                    });
                }
            });
        },

        deleteDonation(id) {
            Swal.fire({
                title: 'Delete donation?',
                text: 'This cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Delete',
            }).then(result => {
                if (result.isConfirmed) {
                    fetch(`/donations/${id}`, {
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            this.recentDonations = this.recentDonations.filter(d => d.id !== id);
                            Swal.fire('Deleted!', data.message, 'success');
                        } else {
                            Swal.fire('Error!', data.message, 'error');
                        }
                    });
                }
            });
        },

        fetchRecent() {
            fetch('/recent-donations')
                .then(res => res.json())
                .then(data => {
                    this.recentDonations = data.donations;
                });
                
        },

       resetForm() {
        this.donation = { name: '', date: '' };
        this.offerings.forEach(o => o.amount = null);
    }
}
}

</script>
