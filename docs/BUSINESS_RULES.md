# Invoicify Business Rules (Love Realty)

These are the client's rules as the system implements them. Each rule has automated tests (see the last column).
Values in **bold** are settings in `invoicify-api/config/invoicify.php` and can be changed through environment variables.

## Installment schedule
- A client buys a property on an installment plan: **monthly amount × term (months)**, first due date chosen by staff.
- The system creates one invoice per month, due on the same day of each month.

## Invoice status (worked out from the due date every time, never stored)
| Status | Rule |
|---|---|
| Paid | nothing left to pay (installment + any late fee) |
| Overdue | unpaid and the due date is **before** today |
| Due Soon | unpaid and due today up to **7 days** from today (`INVOICIFY_DUE_SOON_DAYS`) |
| Upcoming | unpaid and due more than 7 days from today |

## Payments
- Payments are made outside the system (cash, bank transfer, check); staff **record** them.
- A payment is applied to the client's **oldest unpaid invoice first** and spills into the next one.
- A payment may not be more than the client's total outstanding balance (installments + late fees).

## Late fee
- If an invoice is still unpaid **more than 5 days** after its due date (`INVOICIFY_LATE_FEE_GRACE_DAYS`), a one-time
  fee of **5%** of the installment amount is added (`INVOICIFY_LATE_FEE_PERCENT`; 0 turns it off).
- The last day of the grace period (due date + 5 days) is still free of charge.
- The fee is charged **once** per invoice, and never on an invoice that was fully paid in time.
- The fee is added by a daily job (`php artisan invoicify:apply-late-fees`), on API start-up, and automatically
  when staff record a payment (as of the payment date).

## Client import (CSV / Excel)
- Every row is checked on its own. Good rows are imported; bad rows (blank required field, wrong date or number,
  duplicate email) are skipped and listed with their row number and the reason.
- If no row is valid, nothing is imported.

## Three boundary cases the panel can try
| # | Input | Expected result | Test |
|---|---|---|---|
| 1 | Invoice of ₱1,000 due 2027-02-01. Payment of ₱1,000 on **2027-02-06** (due + 5 days) vs on **2027-02-07** | 02-06: invoice is **Paid**, no fee. 02-07: ₱50.00 late fee added, ₱50.00 still owed, status **Overdue** | `LateFeeTest::test_payment_on_the_last_grace_day_has_no_fee`, `::test_payment_after_the_grace_period_must_also_cover_the_fee` |
| 2 | Client owes exactly ₱3,000. Payment of **₱3,000.00** vs **₱3,000.01** | ₱3,000.00 accepted, all invoices Paid. ₱3,000.01 rejected: "Amount exceeds the outstanding balance" | `BusinessRuleBoundaryTest::test_payment_equal_to_the_balance_is_accepted_but_one_centavo_more_is_rejected` |
| 3 | Invoice due **today** vs due **yesterday**; due in **7** days vs **8** days | today: **Due Soon** (not overdue). yesterday: **Overdue**. 7 days: **Due Soon**. 8 days: **Upcoming** | `BusinessRuleBoundaryTest` (status tests) |

## Live-change cheat sheet (for the defense)
- "Change the late fee from 5% to 10%": set `INVOICIFY_LATE_FEE_PERCENT` (default in `invoicify-api/config/invoicify.php`),
  update the expected values in `LateFeeTest`, push, watch CI.
- "Change the grace period": `INVOICIFY_LATE_FEE_GRACE_DAYS`.
