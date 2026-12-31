<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 6px; text-align: left; }
        h1 { font-size: 18px; }
    </style>
</head>
<body>
    <h1>{{ $wedding->bride_name }} & {{ $wedding->groom_name }} — Expense Report</h1>
    <p>Total expenses: {{ $report['totals']['amount'] }} · Paid: {{ $report['totals']['paid'] }} · Remaining: {{ $report['totals']['remaining'] }}</p>
    <table>
        <thead>
            <tr>
                <th>Name</th><th>Type</th><th>Members</th><th>Cash from</th><th>Date</th><th>Amount</th><th>Paid</th><th>Remaining</th>
            </tr>
        </thead>
        <tbody>
        @foreach ($report['rows'] as $row)
            <tr>
                <td>{{ $row['name'] }}</td>
                <td>{{ $row['expense_type'] }}</td>
                <td>{{ $row['members'] }}</td>
                <td>{{ $row['cash_from'] }}</td>
                <td>{{ $row['expense_date'] }}</td>
                <td>{{ $row['amount'] }}</td>
                <td>{{ $row['paid'] }}</td>
                <td>{{ $row['remaining'] }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</body>
</html>
