# Database Schema

## Core

- `users` — accounts, locale, active flag, current family
- `families` — one family record
- `family_user` — membership, role, active flag
- `weddings` — unique `family_id`

## Guests and invitations

- `guest_categories`
- `guests` — unique `(wedding_id, mobile_normalized)`
- `invitation_templates` — card image and text box settings
- `invitations` — current generated card per guest/template
- `invitation_generations` — generation history
- `invitation_send_logs` — share attempts and statuses

## Expenses

- `expense_categories`
- `vendors`
- `expenses` — `expense_type` is `general` or `member`; money is `DECIMAL(12,2)`
- `expense_payments` — multiple payments per expense
- `expense_payment_audits`
- `expense_attachments`

## Activity

- `activity_logs`

Paid amount is the sum of non-reversed `expense_payments`. Remaining = deal amount − paid.
