Cashier Suggestions — Features and Endpoints
=========================================

This document describes the quick suggestion features added to the Cashier area to speed up payment processing.

Features added
--------------
- Student autocomplete/typeahead — search students by name or enrollment number.
- Suggested outstanding amount — shows unpaid bills and a suggested amount to collect.
- Fee presets — quick buttons for commonly used enrollment fees (pulled from `enrollment_fees`).
- Recent students — quick-pick of recently-handled students for faster lookup.
- Quick-create payments — cashier can create and record a payment immediately (with duplicate-protection and preset validation).

Server endpoints
----------------
- `PHP/search_students.php?q=...` — returns matching enrollments (JSON).
- `PHP/get_outstanding.php?enrollment_id=...` — returns unpaid bills and outstanding total for the enrollment (JSON).
- `PHP/recent_students.php?limit=N` — returns recent students from billing activity.
- `PHP/fee_presets.php` — returns entries from `enrollment_fees`.
- `PHP/create_cashier_payment.php` — POST endpoint (cashier only) used to record a quick payment. Accepts: `enrollment_id`, `amount`, `bill_type`, `description`, `payment_method`, `apply_to_existing`, optional `fee_preset_id`.

Notes & behavior
----------------
- Duplicate protection: quick-pay has a small duplicate detection to avoid double-recording the exact same payment for the same enrollment within 2 minutes.
- Fee preset validation: when creating payments from a fee preset, the server validates that the posted amount matches the preset amount to avoid mistakes.
- This implementation records cashier-created payments as `paid` immediately and inserts a row into the `payments` table; remaining unpaid bills are checked and enrollment `status` is updated to `paid` if there are no unpaid bills left.
