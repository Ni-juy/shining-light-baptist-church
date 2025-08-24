<!DOCTYPE html>
<html>
<head>
    <title>Financial Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            color: #333;
            background-color: #ffffff;
        }


        h2, h3 {
            text-align: center;
            margin: 10px 0;
        }

        h2 {
            color: #1e3a8a;
            font-size: 20px;
        }

        h3 {
            color: #2563eb;
            font-size: 16px;
        }

        .section-label {
            font-size: 16px;
            font-weight: bold;
            padding: 8px;
            color: white;
            margin-top: 20px;
        }

        .income-label {
            background-color: #10b981; /* green */
        }

        .expense-label {
            background-color: #ef4444; /* red */
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            background: white;
        }

        th, td {
            border: 1px solid #999;
            padding: 10px;
            font-size: 13px;
        }

        th {
            background-color: #1e40af;
            color: white;
            text-align: left;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        tr:nth-child(even) {
            background-color: #f3f4f6;
        }

        .totals {
            margin-top: 30px;
            font-weight: bold;
            font-size: 14px;
            text-align: right;
        }

        .totals p {
            margin: 6px 0;
        }

        .footer {
            margin-top: 40px;
            text-align: center;
            font-size: 12px;
            color: #777;
        }

        @media print {
            body {
                margin: 0;
                background-color: white !important;
            }

            .church-name-banner,
            .section-label,
            th {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            tr:nth-child(even) {
                background-color: transparent !important;
            }
        }
    </style>
</head>
<body>

<!-- 🔷 Header Block with Logo and Text (No Table) -->
<div style="text-align: center; margin-bottom: 20px;">
    <div style="display: inline-block; vertical-align: middle;">
        <img src="{{ $logo }}" alt="Church Logo" style="height: 80px; width: auto;">
    </div>
    <div style="display: inline-block; text-align: left; margin-left: 15px; vertical-align: middle;">
        <div style="font-size: 24px; font-weight: bold; color: #1e40af;">SHINING LIGHT BAPTIST CHURCH</div>
        <div style="font-size: 18px; color: #1e3a8a; font-weight: bold;">FINANCIAL REPORT</div>
        <div style="font-size: 14px; color: #2563eb;">
            Date Range: {{ date('F j, Y', strtotime($from)) }} to {{ date('F j, Y', strtotime($to)) }}
        </div>
        <div style="font-size: 14px; color: #2563eb;">
            Branch: {{ auth()->user()->branch->name ?? 'N/A' }}
        </div>
    </div>
</div>



    <div class="section-label income-label">CASH INFLOWS (INCOME)</div>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Category</th>
                <th>Amount (₱)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($income as $item)
                <tr>
                    <td>{{ date('F j, Y', strtotime($item->date)) }}</td>
                    <td>{{ $item->category }}</td>
                    <td style="text-align:right;">{{ number_format($item->amount, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="section-label expense-label">CASH OUTFLOWS (EXPENSES)</div>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Category</th>
                <th>Description</th>
                <th>Amount (₱)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($expenses as $item)
                <tr>
                    <td>{{ date('F j, Y', strtotime($item->date)) }}</td>
                    <td>{{ $item->category }}</td>
                    <td>{{ $item->description }}</td>
                    <td style="text-align:right;">{{ number_format($item->amount, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <p>Total Cash Inflows: ₱{{ number_format($totalIncome, 2) }}</p>
        <p>Total Cash Outflows: ₱{{ number_format($totalExpenses, 2) }}</p>
        <p>Net Cash Flow: ₱{{ number_format($netIncome, 2) }}</p>
    </div>

    <div class="footer">
        <p>Generated on {{ date('F j, Y') }}</p>
    </div>
</body>
</html>
