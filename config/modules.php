<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CommitmentsController;
use App\Http\Controllers\DebtsController;
use App\Http\Controllers\ImportsController;
use App\Http\Controllers\InvestmentsController;
use App\Http\Controllers\NetworthController;
use App\Http\Controllers\ReconcileController;
use App\Http\Controllers\RecurringController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\SavingsController;

return [
    'reports' => [env('FEATURE_REPORTS_ENABLED', false) === true, 'report_exports', ReportsController::class],
    'calendar' => [env('FEATURE_CALENDAR_ENABLED', false) === true, 'calendar_events', CalendarController::class],
    'networth' => [env('FEATURE_NETWORTH_ENABLED', false) === true, 'worth_snapshots', NetworthController::class],
    'investments' => [env('FEATURE_INVESTMENTS_ENABLED', false) === true, 'investment_trades', InvestmentsController::class],
    'debts' => [env('FEATURE_DEBTS_ENABLED', false) === true, 'loan_payments', DebtsController::class],
    'analytics' => [env('FEATURE_ANALYTICS_ENABLED', false) === true, 'postings', AnalyticsController::class],
    'reconcile' => [env('FEATURE_RECONCILE_ENABLED', false) === true, 'reconciliation_status', ReconcileController::class],
    'imports' => [env('FEATURE_IMPORTS_ENABLED', false) === true, 'import_rows', ImportsController::class],
    'savings' => [env('FEATURE_SAVINGS_ENABLED', false) === true, 'goal_progress', SavingsController::class],
    'commitments' => [env('FEATURE_COMMITMENTS_ENABLED', false) === true, 'commitment_status', CommitmentsController::class],
    'recurring' => [env('FEATURE_RECURRING_ENABLED', false) === true, 'recurring_occurrences', RecurringController::class],
];
