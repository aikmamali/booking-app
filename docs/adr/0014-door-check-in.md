# ADR 0014: Check-in at the door

- Status: accepted
- Date: 2026-11-28

## Context

CI-02: a tablet at the door scans the customer's card (CI-01 QR) and shows who they are, the booking for the class, balances and warnings. The booking becomes attended.

## Decision

- **Scanning in the browser.** The admin page "Check-in" opens the rear camera (`getUserMedia`) and decodes the QR with `jsqr`. The library is bundled by Vite, so the CSP stays same-origin. A text field also accepts a typed code or a USB/Bluetooth scanner that "types" it. The card code is HMAC-signed, and a forged or reissued one is rejected.
- **Camera permission.** The Permissions-Policy now allows the camera for this origin (`camera=(self)`) and still blocks it for any embedded content. Microphone and location stay off.
- **Window.** Check-in is accepted from `checkin_opens_minutes_before` (a new setting, default 60) before the start until the class ends. It reuses `MarkAttendance::apply`, so a fixed seat's cancellation streak resets as with any attendance.
- **What the screen shows.**
  - The customer's name and contacts.
  - Today's bookings, with a check-in button on the one whose window is open.
  - Active memberships with balance and end date.
  - Warnings: current terms not accepted (GDPR), no active membership, membership ending within `membership_expiry_warning_days`, a booking waiting for credits.
- **Who.** The page needs `page_CheckIn`, which only the admin has for now. Reception gets it when that role arrives (ADR 0002).
- **`checkin_required`** stays off. Bookings not checked in still close as attended until the studio switches it on. Then unchecked bookings become no-shows.
