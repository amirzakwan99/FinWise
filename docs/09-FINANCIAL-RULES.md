# Financial rules (normative)
Use signed debit-positive / credit-negative journal lines, sum zero per currency. Asset/expense normal debit; liability/equity/income normal credit. Display liability positive as owed. Store bigint minor units, use exact decimal parsing and checked integer/decimal arithmetic; JSON amounts strings; ISO currency exponent (MYR 2, JPY 0, KWD 3). Reject excessive precision, overflow and unknown currencies. Rates/quantities fixed precision; explicit rounding half-even unless a documented product rule requires otherwise. Do not use JS Number or PHP float for authoritative amounts. Effective local date distinct from UTC created_at; reporting uses workspace timezone. Opening balances offset equity, never income. Draft not included in balances; posting atomic. Posted lines immutable, corrections through reversal and replacement with links. Idempotency key + canonical payload hash; conflict for different payload. No auto mutation of ledger from projections, goals, commitments or AI.

| Example (MYR) | Debit | Credit |
|---|---|---|
| Salary 5200 | Bank 5200 | Income 5200 |
| Food 80 | Expense 80 | Bank 80 |
| Transfer 500 | Savings 500 | Bank 500 |
| Card purchase 100 | Expense 100 | Card liability 100 |
| Card repayment 100 | Card liability 100 | Bank 100 |
| Refund 20 | Bank 20 | Expense 20 |
| Loan payment 300 | Liability 250 + interest expense 50 | Bank 300 |
| Opening 1000 | Bank 1000 | Opening equity 1000 |

Split expenses sum exactly to total. Income/expense reports use corresponding ledger accounts net of reversals, excluding transfers/equity. Net cash flow label must distinguish income minus expenses from cash-account movement. Savings rate=(income-expense)/income, undefined at zero income. Net worth=assets-liabilities, with dated valuation/FX coverage and no double-count. Separate currency totals until explicit conversion; initial cross-currency transfers rejected. A future approved FX posting design must balance each currency via clearing accounts and record rate/rounding; never fake equal nominal amounts. Planned bills, allocated savings and manual valuations are not cash movements. Imports require review and duplicate handling; no silent deletion.
