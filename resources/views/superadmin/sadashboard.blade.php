@extends('layouts.superadmin')

@section('title', 'Super Admin Dashboard')

@section('header', 'Super Admin Dashboard')

@section('content')
<div class="bg-white shadow rounded p-6">
    <!-- Notification -->
    <div id="alertBox" class="bg-yellow-200 text-black p-3 rounded flex justify-between text-base md:text-base lg:text-lg">
        <span>Welcome Super Admin! You can remove this message.</span>
        <button onclick="closeAlert()" class="hover-pointer text-red-600">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <!-- Dashboard Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 mt-6 ">
        @php
            $cards = [
                ['title' => 'Total Branches', 'value' => $totalBranches, 'icon' => 'church'],
                ['title' => 'Total Admins', 'value' => $totalAdmins, 'icon' => 'user-cog'],
                ['title' => 'Total Members', 'value' => $totalMembers, 'icon' => 'users'],
            ];
        @endphp

        @foreach($cards as $card)
            <div class="bg-[#FFD700] text-black p-6 rounded shadow">
                <p class="text-base md:text-base lg:text-xl font-bold">{{ $card['title'] }}</p>
                <p class="text-base md:text-base lg:text-2xl flex items-center">
                    <i class="fas fa-{{ $card['icon'] }} mr-2"></i> {{ $card['value'] }}
                </p>
            </div>
        @endforeach
    </div>

    <!-- Branch Type Counts -->
    @php
        $expectedTypes = ['main', 'mission', 'organized', 'extension'];
    @endphp

    <div class="mt-8">
        <h3 class="font-semibold mb-4 text-lg lg:text-2xl">Branch Types</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
            @foreach($expectedTypes as $type)
                <div class="bg-[#FFD700] text-black p-4 rounded shadow">
                    <p class="text-base md:text-base lg:text-xl uppercase text-gray-800 font-semibold">{{ ucfirst($type) }} Branches</p>
                    <p class="text-base md:text-base lg:text-2xl font-bold mt-1">
                        <i class="fas fa-code-branch mr-2"></i>
                        {{ $branchTypeCounts[$type] ?? 0 }}
                    </p>
                </div>
            @endforeach
        </div>
    </div>
</div>

<script>
    function closeAlert() {
        document.getElementById('alertBox').remove();
    }
</script>
@endsection
