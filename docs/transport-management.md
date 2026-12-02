# Transport Management

The transport module is an additive feature built on the existing PHP MVC,
MySQL, authentication, permission, audit, student, and finance services.

## Installation

Back up the database, then run the migration from the application root:

```bash
php database/migrate.php --only=020_transport_management.sql
```

The migration creates the transport tables and permissions. It grants the
transport permissions to existing `Admin` and `Super Admin` roles. Other roles
must be granted only the permissions they need through the application's role
management.

## Permissions

- `transport.view`: dashboard and transport registers
- `transport.manage`: vehicles, staff, routes, allocations, costs, and fee generation
- `transport.attendance`: daily trip scheduling and attendance
- `transport.approve`: approve or reject school trip requests
- `transport.export`: PDF and Excel reports

All form submissions use the application's CSRF middleware. Driver and
conductor portal access also requires linking the authenticated user account
to an active transport staff profile. A transport manager can do this under
Transport → Drivers and conductors by editing a profile and selecting the
driver's or conductor's active portal login account. Linking an existing school
staff member uses that person's school account automatically. Student and
Parent accounts cannot be linked, and the transport profile itself must be
Active. Parent contact details are shown only to users with
`transport.attendance`. Users with `transport.manage` can also select an active
driver or conductor in the driver portal for a read-only preview; parent contact
details and attendance controls are hidden in that mode.

## Finance, notifications, and GPS

Transport charges are posted as invoice items and journal entries through the
existing Finance service. The transport fee table records which allocation and
academic period were billed to prevent duplicate charges; it is not a separate
student balance or payment ledger.

Boarding, drop-off, delay, incident, and route-change messages are stored in
`transport_notifications` with status `Ready`. This is an SMS-ready queue only:
outbound SMS requires configuring and implementing a school-approved SMS
provider. GPS coordinates can be saved on route stops, but no live GPS provider
is connected. The interface reports GPS as unavailable rather than showing
simulated locations.

## Reports and uploads

Users with `transport.export` can download the vehicle, allocation, route,
attendance, trip, fuel, maintenance, and fee registers as PDF or Excel.
Vehicle documents are stored under private `storage/uploads/transport` and are
served through an authenticated controller route.
