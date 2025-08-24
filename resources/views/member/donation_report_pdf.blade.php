<!DOCTYPE html>
<html>
<head>
    <title>Donations Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f9f9f9;
        }
        h1 {
            text-align: center;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        .info {
            margin-bottom: 20px;
            font-size: 14px;
            color: #555;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #000;
            padding: 10px;
            text-align: left;
        }
        th {
            background-color: #007BFF;
            color: white;
        }
        tfoot {
            font-weight: bold;
            background-color: #f2f2f2;
        }
        .total {
            text-align: right;
            padding-right: 20px;
        }
    </style>
</head>
<body>
    <!-- 🔷 Header with logo + church name -->
<div style="text-align:center; margin-bottom: 20px;">
    <div style="display:inline-block; vertical-align:middle;">
        <img src="{{ $logo }}" alt="Logo" style="height:80px; width:auto;">
    </div>
    <div style="display:inline-block; text-align:left; margin-left:15px; vertical-align:middle;">
        <div style="font-size:24px; font-weight:bold; color:#1e40af;">
            SHINING LIGHT BAPTIST CHURCH
        </div>
        <div style="font-size:18px; font-weight:bold; color:#1e3a8a;">
            DONATIONS REPORT
        </div>
        <div style="font-size:14px; color:#2563eb;">
            From: {{ $from }} &nbsp;  To: {{ $to }}
        </div>
        <div style="font-size:14px; color:#2563eb;">
            Member Name: {{ $memberName }} &nbsp;  Branch: {{ $branch }}
        </div>
    </div>
</div>

    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Category</th>
                <th>Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($donations as $donation)
                <tr>
                    <td>{{ $donation->date }}</td>
                    <td>{{ $donation->category }}</td>
                    <td>{{ number_format($donation->amount, 2) }} PHP</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2" class="total">Total Donation:</td>
                <td class="total">{{ number_format($donations->sum('amount'), 2) }} PHP</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
