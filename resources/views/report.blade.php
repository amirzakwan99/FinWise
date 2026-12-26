<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title>FinWise report</title>
<style>body{font-family:DejaVu Sans,sans-serif;font-size:11pt;color:#123145}table{border-collapse:collapse;width:100%}td,th{padding:8px;border-bottom:1px solid #71908f;text-align:right}th{background:#edf8f7}</style></head>
<body><h1>FinWise · {{ ucfirst($report->kind) }}</h1>
<p>{{ $report->start_date }} – {{ $report->end_date }}</p>
@if($report->account_id)<p>Account ID {{ $report->account_id }}</p>@endif
<table><caption>Signed account movements by currency</caption>
<thead><tr><th scope="col">Currency</th><th scope="col">Rows</th><th scope="col">Increases (debit)</th><th scope="col">Decreases (credit)</th><th scope="col">Net</th></tr></thead>
<tbody>@forelse($summary as $row)<tr><th scope="row">{{ $row->currency }}</th><td>{{ $row->entries }}</td><td>{{ $row->debits }}</td><td>{{ $row->credits }}</td><td>{{ $row->net }}</td></tr>@empty<tr><td colspan="5">No matching postings</td></tr>@endforelse</tbody></table>
<p>Liabilities have a negative balance. Transfers can appear on both sides. Each currency is independent.</p></body></html>
