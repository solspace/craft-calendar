# Solspace Calendar plugin for Craft CMS 5.x

The most powerful event management and calendaring plugin for Craft!

![Calendar icon](packages/plugin/src/icon.svg)

## Overview

Calendar is an effective event management and calendaring plugin. Its user-friendly interface simplifies the creation of events with complex recurring rules and exclusions.

## Requirements

Calendar 6 requires Craft CMS 5.12.7 or newer, PHP 8.2 or newer, and Carbon 3.15.2 or newer within the 3.x series.

## Model Context Protocol (MCP)

On Craft CMS 5.12 or later, Calendar registers tools with Craft’s authenticated MCP server. Generate Craft’s OAuth signing keys with `php craft oauth/generate-keys`, enable the server under **Settings → MCP → Authenticated**, and give your client the Authorization Endpoint URL. For local clients, run `php craft mcp/serve --user=<username>`. [Craft MCP setup](https://craftcms.com/docs/5.x/system/mcp)

Use `calendar.sites.list` and `calendar.calendars.list` to discover the sites, event calendars, and scheduling resources your account can access. Calendar’s tools use the connected user’s control panel, plugin, site, and calendar permissions. Saving events requires edit access to every site configured for the calendar.

- Use `calendar.events.field-schema` to discover writable custom fields. Supply values in `fields` when creating or editing an event. Use `calendar.events.get` with `fieldHandles` to read selected visible fields.
- Create timed or all-day events with `calendar.events.create`. New events start disabled by default. Use `calendar.events.update` to edit titles, custom fields, or the global enabled state, or to reschedule a one-time event.
- Use `calendar.occurrences.list` for live dates with recurrence and overrides applied. For Calendar Pro, `calendar.events.change-schedule` replaces a repeat rule and previews its impact on edited occurrences. Use `calendar.occurrences.change` to move, cancel, or uncancel one occurrence, or `calendar.events.edit-following` to split a series and edit its later part.
- On Calendar Pro, use `calendar.bookings.availability` and `calendar.bookings.list` for staff availability and booking metadata. Use `calendar.bookings.create` and `calendar.bookings.change` to make, move, confirm, decline, or cancel a booking. Previews show the audiences whose notification settings match the change. Booking customer data stays out of tool results and Craft’s generic MCP element search.
- Use `calendar.bookings.activity` for a booking’s timeline and email delivery outcomes. Pass `trashed: true` to list bookings in Trash or read their activity. Use `calendar.bookings.trash`, `calendar.bookings.restore`, and `calendar.bookings.set-status` for up to 50 bookings on one resource. Trash automatically declines requested bookings and cancels confirmed bookings. Set `sendEmail: true` to send configured Trash notifications. Restoring a booking keeps its stored status.
- Use `calendar.bookings.spam` to list quarantined requests and `calendar.bookings.review-spam` to preview restoring or permanently discarding them.
- Use `calendar.calendars.create` to create an event calendar or scheduling resource when Project Config changes are allowed. Use `calendar.resources.get-rules` to inspect resource settings and `calendar.resources.change-rules` to replace weekly opening hours or dated exceptions. Administrators can render saved booking emails with sample data using `calendar.bookings.preview-notification`.

For recurring event, booking, and resource-rule changes that offer a preview, first call the tool without a `confirmationToken`. Review the returned changes and repeat the same call with the token to apply them. Tokens expire after ten minutes and can be used once.

Event times use local wall time with a separate timezone. For all-day writes, use the day after the last event day as the end date. Date ranges for listing occurrences and bookings include the last requested day.

## Booking GraphQL API

On Calendar Pro, grant **View Bookings** to a private Craft GraphQL schema to use `booking`, `bookings`, and `bookingAvailability`. Each takes a booking calendar handle and `siteId`. To include names, email addresses, and notes, also grant **View Booking Customer Details** and give the schema access to the booking’s customer site. For older bookings without a recorded customer site, the schema needs access to every site sharing the resource. Public schemas cannot access booking operations.

Grant **Create Bookings**, **Update Bookings**, **Delete Bookings**, or **Restore Bookings** to enable `createBooking`, `updateBooking`, `trashBooking`, or `restoreBooking`, respectively. A schema needs access to every site sharing a resource to change its bookings. Use ISO 8601 timestamps with seconds and a timezone offset for writes. For availability and date-range filters, use local dates in `YYYY-MM-DD` format.

`updateBooking` can change contact details, notes, time, resource, or status. Pass custom field input values as a JSON object in the `fields` string argument. To look up a booking in Trash, pass `trashed: true` to either booking query. Trash emails are opt-in via `sendEmail: true`. Other status changes use the configured booking notification rules.

## Booking data retention and privacy requests

Booking retention is disabled until an administrator sets a retention period in **Calendar → Settings → Bookings → Settings**. A booking is eligible once its end time and last update both predate the cutoff. The policy covers bookings in Trash and permanently deletes eligible records and their Activity. Spam follows the separate 30-day quarantine policy.

When retention is enabled, Calendar schedules the first cleanup through Craft’s queue for 24 hours later. It processes eligible bookings in batches and schedules the next cleanup after the current run. Jobs run when [Craft’s queue runner](https://craftcms.com/docs/5.x/system/queue) is active.

Administrators can use **Retention Preview** under **Calendar → Settings → Bookings → Settings** to see which bookings are eligible using the retention period entered on that page. The preview leaves bookings and settings untouched.

To list eligible bookings from the console:

```sh
php craft calendar/booking-data/preview --cutoff=2026-11-23
```

Count eligible bookings in the next batch using the saved retention period:

```sh
php craft calendar/booking-data/prune --dryRun=1
```

Run `php craft calendar/booking-data/prune` manually or from an existing cron schedule to apply the same policy. Each invocation processes up to 100 records.

Staff with **Manage Booking Privacy Requests** can use **Bookings → Privacy** to find records by email on a calendar they can view. On multisite installs, staff need access to every site sharing that calendar. Staff can download booking records, custom fields, Activity, and quarantined requests as JSON for review. Erasure additionally requires permission to delete bookings on the calendar. It permanently deletes the reviewed records and releases any reserved times without sending email.

Review downloads before sharing them. Calendar's erasure applies to Craft's booking data. Handle copies in email, exports, backups, and external systems according to your retention policy. Pending booking notification jobs skip bookings that have been erased. Their queued contents can remain until the queue clears them.

## Development

Install the JavaScript dependencies with pnpm 11 or newer using `pnpm install --frozen-lockfile`. Use `pnpm build` for production assets, `pnpm lint` for JavaScript checks, and `pnpm --filter @cal/app test --run` for the application tests. `pnpm audit` checks the workspace dependencies for known vulnerabilities.

## Calendar diagnostics

Run `php craft calendar/doctor` for a read-only report of pending Calendar migrations, failed jobs in Craft's built-in database queue, the retention setting, and invalid booking rules. The command exits with a nonzero status when a check finds a problem. Queue counts describe the database state, and worker health should be checked separately.

## Booking email delivery status

Calendar Pro can record **Delivered** and **Bounced** in booking Activity for sites already sending through SendGrid, Postmark, or Mailgun. Calendar uses Craft's existing **Settings → Email** configuration. Other transports continue to report **Sent** or **Send failed**.

Use a publicly reachable HTTPS URL for the booking site's Craft action endpoint. The examples below assume your site uses Craft's default `/actions` trigger. Set the webhook credential on both the web application and queue workers and restart long-running workers.

- **SendGrid** supports the [API adapter](https://plugins.craftcms.com/sendgrid) and SMTP at `smtp.sendgrid.net` or `smtp.eu.sendgrid.net`. Create an Event Webhook for `https://example.com/actions/calendar/booking-email-delivery/sendgrid`, select **Delivered** and **Bounced**, and enable **Signature Verification**. Set `CALENDAR_SENDGRID_WEBHOOK_PUBLIC_KEY` to the base64 public key shown in SendGrid, without PEM delimiters.
- **Postmark** supports the [official API adapter](https://plugins.craftcms.com/postmark) and SMTP at `smtp.postmarkapp.com` or `smtp-broadcasts.postmarkapp.com`. In the sending Message Stream, add a webhook for `https://example.com/actions/calendar/booking-email-delivery/postmark`. Enable **Delivery** and **Bounce**, and leave **Include message content** off. Generate a random token of at least 32 characters, set `CALENDAR_POSTMARK_WEBHOOK_TOKEN` to that value, and configure Postmark to send the same value in the custom `X-Calendar-Webhook-Token` header.
- **Mailgun** supports the [official API adapter](https://plugins.craftcms.com/mailgun) and SMTP at `smtp.mailgun.org` or `smtp.eu.mailgun.org`. On the sending domain, point the **Delivered** and **Permanent Failure** webhooks at `https://example.com/actions/calendar/booking-email-delivery/mailgun`. Set `CALENDAR_MAILGUN_WEBHOOK_SIGNING_KEY` to the HTTP webhook signing key from Mailgun's API Security settings.

Calendar links new customer notifications with one primary recipient. **Delivered** means the recipient's mail server accepted the message. Calendar records permanent failures and skips temporary failures. Provider events need the metadata from the original send to match a booking. Calendar stores the resulting status without copying the webhook payload into Activity. The delivery reference is removed when the booking is permanently erased.

## Resaving events

Resave all Calendar events with `php craft calendar/events/resave`, or limit the operation to one calendar by handle or ID:

```sh
php craft calendar/events/resave --calendar=holidays
php craft calendar/events/resave --calendar=17
```

The calendar filter can be combined with `--site`, `--elementId`, `--status`, `--offset`, and `--limit`. An unknown or empty calendar value stops the command with an error.

## Helpful Links

- [Buy Calendar at the Plugin Store](https://plugins.craftcms.com/calendar)
- [Calendar Documentation](https://docs.solspace.com/craft/calendar/v6/)
- [Report an Issue](https://github.com/solspace/craft-calendar/issues)
- [Feature Requests](https://github.com/solspace/craft-calendar/discussions)
- [Ask a Question](https://github.com/solspace/craft-calendar/discussions)
- [Private Support Ticket](https://docs.solspace.com/support/)
- [Craft Stack Exchange](https://craftcms.stackexchange.com/questions/tagged/solspace)
