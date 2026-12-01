# Booking calendars

Choose **Events** or **Bookings** at the top of New Calendar. Bookings requires Calendar Pro. Existing calendars remain Events. A calendar represents one bookable resource, such as a room or consultant. Empty calendars can change type; review templates and integrations that use the calendar before switching. The type selector is locked while any events or bookings exist, including items in Trash and bookings in any status. Saves and project-config changes enforce the same rule. Create a new calendar to use a different type without affecting existing records; changing type does not convert events into bookings or vice versa.

Booking calendars have weekly opening periods, date exceptions (closed, replacement hours, or blocked times), duration, start increments, a gap after bookings, notice, and an advance booking window. A closed date wins over replacement hours. Multiple periods support lunch breaks. Empty weekly hours keep all weekdays closed; replacement hours can still open a particular date.

Fresh-install defaults: Active, no availability date limits, 8am–9pm each day, 60-minute bookings, 60-minute start increments, no buffer, 24 hours’ minimum notice, a 60-day booking window, no overlaps, guest requests disabled, and approval required. Saved booking defaults and existing calendars retain their configured values. The booking calendar’s timezone handles daylight saving changes; bookings are stored in UTC. When overlaps are off, the booking and its gap must fit within an opening period and clear any blocked time. Enabling **Allow Overlapping Bookings** hides **Gap After Bookings** and pauses the gap until overlaps are turned off again. Holiday closures and blocked times still apply. Overlapping bookings have no capacity limit.


Use **Active** to stop new bookings for a resource. **Available From** and **Available Until** optionally limit bookable dates; both are inclusive and use the booking calendar’s timezone. Visitors can book dates within a future season ahead of time, subject to the advance window and minimum notice. Inactive resources and resources whose final date has passed disappear from the public chooser. Existing bookings are retained: staff can review them, edit their details, decline, cancel, or delete them. Moving, confirming, or restoring a reservation must respect the active state and season. Changing these settings does not automatically cancel or notify existing customers.

## Booking defaults

Open **Settings → Booking Defaults** to set the initial duration, start increments, gap, minimum notice, advance window, overlap permission, approval requirement, staff notification email, and weekly opening hours for new booking calendars. The settings use the same validation as individual calendars, including split opening periods and all days closed.

New calendars receive a copy of these values and use Craft’s system timezone initially. Every value can be customized on the calendar. Saving new defaults does not change existing calendars or bookings; duplicating a calendar preserves the source calendar’s configuration. Active status, availability dates, holiday exceptions, timezone, and guest access remain specific to each calendar. CAPTCHA settings stay under **Settings → Spam Protection**.

## Control panel

In Calendar Pro, staff with access to a booking calendar can add Booking Requests, Today’s Bookings, Upcoming Bookings, Availability at a Glance, Recent Booking Activity, and Booking Overview from **Craft Dashboard → New widget**.

Enable **Show availability** in Booking Overview to see the remaining staff-bookable time this week for the selected calendars. The meter measures unique time across available slots and shows the share occupied by confirmed bookings. Buffers and gaps too short for another booking reduce open time. Calendars that allow overlapping bookings contribute open time, with the booked percentage hidden when those calendars have bookable time remaining.

The settings sidebar keeps General and Spam Protection at the top, with Events, Bookings, and Tools grouped below. Event Views controls calendar presentation; Event Settings includes overlap warnings and restricting staff to their own events. Booking Settings contains booking navigation and resource labels, while Booking Defaults configures new booking calendars. Demo Templates and Diagnostics are under Tools.

Set **Bookings Label** under **Settings → Booking Settings** to rename the booking list, navigation links, breadcrumbs, and Default Page option. For example, use “Appointments” or “Reservations”. Leave it blank to use the translated “Bookings” label.

**Settings → Booking Settings → Resource Label (Singular)** and **Resource Label (Plural)** customize how booking calendars are named in the booking control panel. For example, use “Dining Hall” / “Dining Halls”, “Massage Therapist” / “Massage Therapists”, or “Staff” in both fields. Leave each blank to keep its translated Calendar/Calendars default. The labels apply to Requests, Bookings, Schedule, booking and review forms, and booking configuration text. The main Calendars section, existing resource names, routes, and template/API identifiers retain their original names. The values are plain text and can also be set through `bookingResourceLabelSingular` and `bookingResourceLabelPlural` in `config/calendar.php`.

Select **Bookings** under **Settings → General → Default Page** to open the booking list when clicking Calendar in the control-panel navigation. Users without a manageable booking calendar fall back to Events.

**Settings → Booking Settings → Default Bookings Subpage** chooses whether the Bookings navigation item opens Requests, the list, or Schedule. It defaults to Bookings and also applies when Calendar’s **Default Page** is Bookings. The booking breadcrumb returns to that preferred page; the sidebar’s Requests, Bookings, and Schedule links always open their respective views directly.

**Bookings** appears when the current user can manage at least one Scheduling calendar. Booking permissions are independent of event permissions and can be granted globally or per calendar. The list supports customer search, calendar/status filters, and pagination. Its calendar picker defaults to **All Calendars** and lets staff select one or several calendars with checkboxes. Selections stay applied when sorting, paging, or switching to Trash; **Clear** restores All Calendars and clears the status and customer filters. Click a column heading to sort by customer, calendar, booking time, submitted date, last updated date, or status. **Booking Time** is the requested or confirmed appointment time in the calendar’s timezone. **Submitted** is when the booking was created; **Last Updated** is when it was most recently saved, including status changes. These two audit timestamps use the control-panel timezone. Click the same heading again to reverse the order. Sorting applies to all matching bookings and stays selected through filtering and pagination. The Schedule view provides Day/Week views and dragging to reschedule, without FullCalendar Scheduler. Week views follow **Settings → General → First Day of Week**, including the signed-in user’s Craft week-start preference when **User Preference** is selected. Its calendar picker defaults to **All Calendars** and lets staff select a subset with checkboxes. **Settings → Booking Settings → Default Schedule Layout** chooses **Combined** or **By Calendar** when opening the schedule. Fresh installs use **Combined**. A layout explicitly selected in the toolbar or URL overrides that default and stays selected through filtering and date navigation. The **Combined** layout has one column per day, showing all selected calendars together with their colors and names. Overlapping bookings share the day; dense groups use a **+N more** button to open the remaining bookings. **By Calendar** offers a separate column and availability shading for each selected calendar, with wider Week views scrolling horizontally. Multiple calendars share the control-panel timezone shown in the toolbar, while availability is still calculated in each resource’s timezone. In Combined, a white time is available on at least one selected calendar; shading means none can accept a new booking at that start. Click an available time or its **+** gutter to create a booking. One eligible calendar opens directly; several eligible calendars open a native chooser showing their names, colors, and booking times. Each choice follows that calendar’s hours, exceptions, duration, and booking rules. The gutter stays reachable beside existing bookings. Dragging keeps the original calendar and snaps to its start increment in either layout. Layout and calendar selections stay applied through date navigation and filtering; switching layouts keeps undo/redo history. Clicking a booking opens its editor. Decline or cancel from the status selector.

An amber warning beside **Booking Time** and on requested bookings in Schedule means the requested time is no longer available. Hover or focus the icon for an explanation; click it in the list, or click the booking in Schedule, to open the editor and review alternatives. The check uses the request’s existing duration, current opening hours, exceptions, active dates, and booking buffers. Only confirmed reservations in the same calendar block a request; permitted overlaps are respected. Requests retain their status until staff act. Warnings refresh after inline status changes, filtering, and schedule moves; bookings in Trash have no warning.

Staff with booking management permission can change status directly in the list; changes save automatically with a saving indicator and confirmation. Failed changes restore the previous selection and show the error. Inline changes use the same availability checks, status attribution, and notifications as the booking editor.

Calendar and status filters update the list immediately. Customer search updates after a short typing pause, without reloading the page or moving focus. Changing filters resets pagination; Clear removes all three filters.

Use the delete button in the list or booking editor to move a booking to **Trash**. To act on multiple bookings, select the row checkboxes and choose **Move to Trash** or **Restore** in the footer’s gear menu. The header checkbox selects only the current page (up to 50 bookings); changing filters, sorting, or pages clears the selection. In the active list, **Set status** beside the gear menu applies Requested, Confirmed, Declined, or Cancelled to the selected bookings and saves automatically. Each change uses normal booking validation, status attribution, and notifications; an unavailable confirmation keeps its previous status and remains selected with an explanation. Bookings already in the chosen status are not saved again or sent another notification. Bulk deletion uses one confirmation modal. Each booking uses the native element lifecycle; if an individual action is blocked, the other selected bookings can still succeed, and the failed bookings remain selected with an explanation for retry. Deletion uses Craft’s element lifecycle and requires booking management permission for the calendar. Trashed bookings disappear from the schedule and release reserved time, while retaining customer details, custom fields, and status history. Choose **Trash** in the list’s view dropdown to find and restore them. Restoration rechecks the calendar’s current availability and booking rules; a conflicting booking remains in Trash. Restoring preserves its status and attribution. Craft’s garbage collection and `softDeleteDuration` setting control how long deleted bookings remain recoverable; permanent element deletion also removes the related booking database row.

Bookings are separate Craft elements and have one shared custom field layout, configured under **Bookings → Booking fields**. The control panel includes built-in name, email, times, status, and notes fields. The guest form uses the custom fields you select for guest use, including simple text, number, dropdown, radio, and checkbox fields. Save new layout fields before selecting them for guest use.

The Bookings, Schedule, and Fields pages use Craft’s standard left sidebar. In the schedule, click an available start time to open a new booking with that slot selected. Shaded times cannot be selected. Opening hours, exceptions, booking duration, buffers, and confirmed reservations determine available slots; the overlap setting is respected. Staff retain access to historical dates and are not limited by the guest notice or advance window. Availability is checked again when opening the editor and saving.

Schedule hover previews span the full booking duration. Dragging a booking shows an animated blue preview that snaps to its calendar’s increment, while its original position fades to 10% opacity. Dropping at a new time opens a confirmation modal with the customer, calendar, current time, proposed time, and display timezone. Cancel leaves the booking unchanged; confirming saves through normal availability validation. Undo and Redo beside New Booking use the same controls and shortcuts as the Events calendar view. They track up to 50 saved moves in the current browser tab, per user, calendar selection, and display timezone, with server snapshots retained for two hours. Undo and redo preserve booking details and status attribution, recheck permissions and current availability, and refuse to overwrite a later time or status change. New moves clear the redo stack.

The booking editor offers a date picker and time slots instead of free-form start/end inputs. **Include booked time slots** is checked by default in the control panel: slots occupied by confirmed bookings or their buffers appear disabled and marked **Booked**. Uncheck it to show only selectable slots; changing this display option keeps the selected time and does not mark the booking as edited. Opening hours and exceptions still determine which slots exist, and calendars that allow overlaps keep those times selectable. Public forms continue to show only available slots. New bookings default to the next available slot within the booking window. Editing preserves the booking’s existing duration and excludes its own reservation when calculating availability. Staff can select historical dates; guest notice and advance limits apply to the public form. Availability is checked again when saving.

If a request’s original time is no longer available, the editor shows an amber warning with the requested date, time, and timezone. An occupied slot may be shown disabled, but no unavailable time can be selected. Choose an available alternative and contact the customer before saving or confirming, or decline or cancel the request without changing its original time. Opening the editor leaves the saved request unchanged.

Displayed dates and times follow the user's Craft formatting locale and Calendar's Auto/12-hour/24-hour time setting. Public slot labels use the current site's locale. Editor and public booking times remain in the booking calendar's timezone, including daylight saving offsets. Schedules use one shared clock in both Combined and By Calendar layouts. When all selected resources share a timezone, the grid uses that zone. With mixed timezones, it uses the staff member’s control-panel display timezone. Use the **Display timezone** picker to switch the entire grid to any timezone configured on a resource you can manage, or to your control-panel timezone. **Automatic** keeps the shared-resource/staff defaults described above. Explicit selections stay selected through calendar, date, layout, and Day/Week changes, previous/next navigation, and page reloads via the URL. Hover over the picker to see the displayed timezone identifier and the selected resources’ configured zones. Switching display timezone does not change resource settings or stored booking times. Bookings and available slots are converted into that shared zone, including their dates and daylight saving offsets. Booking editors continue to use the resource’s own timezone.

Timezone captions use friendly, localized names such as Central Time. Hover over a caption to see the precise identifier, such as `America/Winnipeg`. Requested-time warnings and schedule calendar choices show the abbreviation or UTC offset for the booking’s date, so summer and winter bookings are labeled correctly. Settings continue to use the timezone identifier.

The booking status shows a compact relative timestamp beside the selector (such as `3h 12m ago`), which refreshes every minute while the editor is open. It also shows who last changed it and when, with a link to their Craft account and a timestamp such as `on 2026-10-11 at 1:56 am` in the control panel’s timezone. Customer requests and automatic confirmations are identified separately. Saving other booking details does not replace the status attribution. Existing bookings show no attribution until their next status change.

Requests do not reserve a time. Confirmation checks availability again. Turning off Require Approval confirms guest bookings immediately. Confirmed saves serialize on the calendar row inside Craft's element transaction and recheck conflicts. The same validation applies to direct element saves. Ordinary event creation is not available for Booking calendars. Booking contact details are not exported through event queries or ICS.

### Reviewing requests

**Requests** is the first Bookings submenu item. Its count includes pending requests only in calendars the current staff member can manage, excluding Trash. The queue starts with the oldest submissions and supports automatic calendar, availability, and customer name/email filters, sortable headings, and pagination.

Enable **Settings → Booking Settings → Show Pending Request Badge** to show a count using Craft’s native gray badge beside Calendar in the main control-panel navigation. It defaults off, counts only Requested bookings in resources the current staff member can manage, and hides at zero. It refreshes when control-panel pages load and after moderation or Undo/Redo on the Requests page.

Confirm or decline directly, or open **Review** for the customer’s notes and custom fields. Requests whose original time is unavailable show **Needs attention** and **Choose another time** instead of Confirm. The native review slideout offers available alternatives in the same calendar’s timezone, preserving the booking’s duration. Use **Edit booking** for other changes.

Every moderation save rechecks permissions and current availability. A request already changed by another staff member is rejected instead of overwritten. Successful moderation updates the queue and count, and offers Undo/Redo for the most recent decision while the page remains open. Replay rechecks the booking and calendar rules; it can fail if another reservation now occupies the time or the calendar has closed. Notifications and status attribution follow the ordinary booking save lifecycle.

## Front end

### Spam protection

Public booking requests always use CSRF protection, a hidden honeypot, and an atomic per-IP rate limit. Open **Settings → Spam Protection** to add **Cloudflare Turnstile**, **hCaptcha**, **reCAPTCHA v2 (Checkbox)**, or **reCAPTCHA v3 (Score)**. Enter matching site and secret keys and configure your website's hostnames with the provider. Choose whether to **Protect Booking Requests**, **Protect Event Creation**, or both. The provider defaults to **None**; when a provider is selected, booking protection defaults on and event protection defaults off.

Protection covers direct public POSTs and submissions from signed-in visitors. Event protection applies to new events submitted to `calendar/events-api/save`; existing event edits are unaffected. Control-panel entry requires control-panel access and does not require CAPTCHA. Calendar verifies tokens itself and does not require Freeform.

Both keys support Craft environment variables. Prefer keeping secrets out of project config:

```php
// config/calendar.php
return [
    'captchaProvider' => 'turnstile',
    'captchaSiteKey' => '$CALENDAR_CAPTCHA_SITE_KEY',
    'captchaSecretKey' => '$CALENDAR_CAPTCHA_SECRET_KEY',
    'captchaProtectBookings' => true,
    'captchaProtectEvents' => false,
    'recaptchaMinimumScore' => 0.5,
];
```

Existing `bookingCaptchaProvider`, `bookingCaptchaSiteKey`, and `bookingCaptchaSecretKey` settings remain readable. Saving the shared settings replaces those legacy values.

For **reCAPTCHA v3**, use v3 keys. The browser executes on submission, with a fresh token for each attempt. The server checks success, the exact action (`calendar_booking` or `calendar_event`), and a numeric score at or above **Minimum reCAPTCHA Score** (default 0.5). Review scores in the provider console before changing the threshold. Enterprise assessments are not supported by this adapter.

`bookingForm()` renders the provider automatically. Both new-event demos include the helper. For your own regular HTML event form, place this inside the form alongside your existing CSRF and action inputs:

```twig
{{ craft.calendar.captcha('event', {theme: 'auto'}) }}
```

The helper returns an empty string when that form type is not protected. Use it once per form. It supports `auto`, `light`, and `dark` themes and resumes native submission only after verification, preserving native validation and the submit button. When updating installed demos, merge the helper into both framework `edit.twig` templates.

For AJAX forms, use `{autoSubmit: false}` and await `form.querySelector('[data-calendar-captcha]').calendarCaptcha.prepare()` inside your submit handler before constructing `FormData`. Proceed only if it returns true, retain a duplicate-submit guard, and call `.reset()` after a failed request. The hidden `captchaToken` input is included in `FormData`.

Checkbox widgets follow light/dark theme switches and fit narrow forms. Multiple forms have independent tokens and share one provider script. Booking retries preserve entered details and reset used tokens. Missing, expired, invalid, or unverifiable tokens reject the request without creating a record or queuing booking notifications; outages and missing configuration do not bypass protection. Only public configuration reaches the browser. v3 retains Google's visible badge.

For manually rendered widgets, `craft.calendar.spamProtection('booking')` or `craft.calendar.spamProtection('event')` returns `null` when disabled, or `{provider, siteKey, responseField, action}`. Submit a token under `captchaToken` or the standard provider `responseField`. Booking requests also accept the legacy `bookingCaptchaToken`. Set Turnstile's `action` to the returned action (`calendar-booking` or `calendar-event`). v3 must execute with the returned underscore action at submission time. `craft.calendar.bookingCaptcha()` remains an alias for booking configuration. Allow the provider's documented script, frame, and connection origins when using a Content Security Policy.

### Rendering a booking form

Enable Allow Guest Booking Requests on the booking calendar. **Guest Submission Calendars** lists event calendars only. Booking calendars use their own **Allow Guest Booking Requests** switch; membership in the guest event list is not required. Only active booking calendars enabled on the current site and within their final available date are offered. Bookings share one resource's availability across sites and are stored on the primary site.

```twig
{{ craft.calendar.bookingForm('meetingRoom') }}
```

The helper includes a responsive date/time picker, contact details, any configured public Booking Fields, validation messages, and a confirmation or request receipt. It loads available times for today automatically, keeps contact details after an error, and refreshes availability if someone else reserves the selected time. Each form has its own controls and scripts, so several forms can appear on one page.

Use a calendar handle or ID. The default style works without a CSS framework. Bootstrap and Tailwind options use their form classes alongside scoped booking styles:

```twig
{{ craft.calendar.bookingForm('meetingRoom', {
    framework: 'bootstrap',
    theme: 'auto',
    date: '2026-10-12'
}) }}

{{ craft.calendar.bookingForm('consultations', {framework: 'tailwind', theme: 'dark'}) }}
```

`framework` accepts `default`, `bootstrap`, or `tailwind`. `theme` accepts `auto`, `light`, or `dark`. Auto inherits an ancestor's `data-bs-theme` setting or Tailwind's `.dark` class, and otherwise follows the visitor's system appearance. An optional `date` starts the picker on that day; dates outside the advance or availability date window fall back to the first bookable date. The picker is restricted to the intersection of these windows. An optional `booking` restores submitted contact and custom field values. Unavailable or private calendars return an empty string. All form styles are scoped to `.calendar-booking-form`; override the `--booking-*` CSS variables to match your own site. The built-in JavaScript uses native browser APIs and does not require Bootstrap JavaScript or Tailwind.

Successful submissions dispatch a bubbling `calendar:booking-success` browser event on the form. `event.detail.confirmed` indicates whether the booking was confirmed immediately or received for review. A received request does not reserve the time.

For custom interfaces:

```twig
{% set resources = craft.calendar.schedulingCalendars() %}
{% set slots = craft.calendar.availableSlots('meetingRoom', '2026-10-12') %}
```

Each slot has `start`, `end` (ISO 8601 with timezone offsets) and a display `label`. Submit a CSRF-protected POST to `calendar/bookings/request` with `calendarId`, `start`, `customerName`, `customerEmail`, and selected custom values under `fields`. Clients cannot set status, duration, staff notes, or private field values. JSON responses distinguish a received request from confirmation. The included form requires JavaScript, retains input after errors, and uses a honeypot and per-IP submission throttle.

The demo event directory, sidebar calendar filters, and selected-calendar banners explicitly query `type: 'events'`. Booking calendars appear in the booking resource chooser. Event creation and FullCalendar selectors already use the event-only allowed-calendar list. For installed demos, merge the updated `calendars.twig`, `layouts/_sidebar.twig`, and `layouts/_calendar_banner.twig` in both Bootstrap and Tailwind. Custom templates can use `craft.calendar.calendars({type: 'events'})` to list event calendars only.

The demo installer includes a **Book a time** page in both Bootstrap and Tailwind navigation, with a resource chooser and the reusable booking form. Its URL is `<demo-prefix>/bookings`; the existing framework and Light/Dark/Auto controls apply to this page too. Updating Calendar does not overwrite installed demos: reinstall the codepack to a temporary prefix and merge the new `bookings.twig`, both framework booking pages/layouts, and updated Tailwind CSS. Enable **Allow Guest Booking Requests** and the appropriate site on a Scheduling calendar to list it publicly.

Customer and optional staff notifications use Craft's mail settings and queue. Run the queue normally to deliver them. Notification failure does not release a confirmed booking.

Administrators can open **Bookings → Notifications** to customize the shared **Admin** and **Requester** email templates. Each has a Twig subject and HTML body, with defaults ready to edit.

Each audience also has separate **From Email**, **From Name**, **Reply-To Email**, **CC**, and **BCC** fields. Sender name and email can be overridden independently; blank sender/reply-to fields retain Craft’s email settings, including site defaults. CC/BCC accept plain email addresses separated by commas or new lines (up to 100 unique addresses per field); blank lists add no recipients. Addresses and sender names are literal text, without Twig evaluation. Invalid addresses or control characters in single-line fields prevent saving. Invalid imported delivery fields are ignored individually, so delivery can still use valid fields and Craft’s defaults.

**Preview** uses example data without sending mail or reading a real booking. Choose **Preview Status** to review any of the four status messages. Blank fields restore their defaults. The page is available only when Craft allows administrative changes; templates are stored in project config.

The Requester template goes to the booking’s customer email. The Admin template goes to each calendar’s **Staff Notification Email**, when configured. Each audience has its own **Send Email Notifications** switch and **Send When** checkboxes:

- **New booking submitted**: a new booking created through the public form, control panel, or Craft’s element API, regardless of its initial status.
- **Booking confirmed**: approval of an existing booking, or a new booking confirmed immediately because approval is not required.
- **Booking declined** / **Booking cancelled**: an existing booking changes to that status.
- **Status changed to Requested**: an existing booking returns to Requested.
- **Booking time or calendar changed**: an existing booking is rescheduled or moved to another calendar.
- **Booking restored from Trash**: a successful restoration, preserving its existing status.

All switches and triggers are enabled by default for compatibility with existing setups. Disable an audience or clear all its triggers to send it no emails, including CC/BCC copies. For example, choose only **Booking confirmed** and **Booking cancelled** for requesters, and only **New booking submitted** for admins. Triggers apply to all booking calendars. Each audience receives at most one email per committed change, even when several selected triggers match. Several saves inside one database transaction are compared with the original booking and notify only for its final committed state; rolled-back intermediate statuses do not trigger emails. Unrelated edits, such as notes alone, do not send a notification. Previews remain available when sending is disabled and never send email.

Admin and Requester messages are separate deliveries even when both recipients use the same address. Staff notes are available in the control panel and excluded from both emails, including previews and copies. Booking notification jobs queued before this protection are held in Queue Manager for staff review.

Available Twig variables:

| Variable | Value |
| --- | --- |
| `booking` | Booking data such as `booking.customerName`, `booking.customerEmail`, `booking.bookingStatus`, or a custom field handle. Custom fields are provided as serialized data. |
| `calendar` | The booking calendar's ID, name, handle, description, and color. |
| `status` | The translated booking status. |
| `statusHandle` | `requested`, `confirmed`, `declined`, or `cancelled`. |
| `date`, `startTime`, `endTime` | Booking date (`YYYY-MM-DD`) and 24-hour times in the calendar’s booking timezone. |
| `timezone` | The calendar’s booking timezone. |
| `cpEditUrl` | The booking editor URL in Admin templates; unavailable in Requester templates. |

For example:

```twig
{% if statusHandle == 'confirmed' %}
    <p>Your appointment with {{ calendar.name }} is confirmed for {{ date }} at {{ startTime }}.</p>
{% endif %}
```

HTML bodies escape dynamic values automatically. Booking input is never evaluated as Twig. Notification templates use the supplied variables, translations, and standard Twig formatting and conditionals. Craft globals and site template includes are unavailable. Choose explicitly which custom fields a requester should receive. Previews use sample booking data, so they do not populate custom fields. Invalid syntax or unsupported template operations prevent saving; if an imported template or a later field change causes a rendering error, Calendar logs a warning and uses that audience’s default template. Every new email contains HTML and plain-text versions and uses the saved delivery settings with Craft’s mailer and test-recipient behavior. Craft’s `testToEmailAddress` redirects delivery and clears CC/BCC too. The main recipient is still the requester’s address or the calendar’s Staff Notification Email; CC/BCC do not enable an admin notification when that staff address is blank. Newly queued emails retain their delivery settings.


Notifications are registered by the booking element itself, including saves through Craft's element service. They are queued after the outer database transaction finishes and only for changes that remain committed. Several time/status changes within one transaction produce a notification for its final state; rolled-back changes do not notify. Restoring a deleted booking rechecks the current calendar rules and conflicts inside Craft's restore transaction.

Guest request attempts use an atomic database counter shared across workers (20 attempts per IP address per hour). Old counters are periodically removed. Availability checks normalize occupied intervals once, and finding the next available time skips closed days and reads occupied times in batches of up to 31 days.

If a notification job fails, check its error in Queue Manager. Transport failures include the underlying mail error when Craft exposes it. Test delivery from **Settings → Email** and check `storage/logs` for further details. Local development requires a working mail transport, such as a running local mail catcher or configured SMTP service. After correcting the mail configuration, retry the failed jobs; restart long-running workers after updating Calendar's code.

## Staff permissions

Configure permissions in Craft’s user or user-group settings, in addition to **Access the control panel** and **Access Calendar**. Booking permissions are independent of event permissions and calendar configuration permissions. **Access Bookings** is a grouping permission; it does not grant access to customer data on its own.

Grant **View All Bookings**, or check specific resources under **Booking Permissions by Calendar**, then select the actions that role needs. Every action requires View access to the same resource. Global action grants apply only to resources that the user can view. View access includes customer details, notes, and custom booking fields.

Global and calendar-specific permissions are additive, so they can be combined. **View All Bookings** grants visibility in every booking calendar; leaving a calendar unchecked does not hide it. Actions selected beneath it apply to every calendar the user can view. Calendar-specific grants can add actions but cannot restrict a global grant. To limit visibility to selected calendars, leave **View All Bookings** unchecked and choose resources under **Booking Permissions by Calendar**. The permission options include help notes explaining these scopes and the full-access Manage overrides.

| Permission | Allows |
| --- | --- |
| View Bookings | Read bookings, the Requests queue, availability, and Schedule for the granted resources. |
| Create Bookings | Create booking requests for the granted resources. Creating with another initial status also requires Change Booking Status. |
| Edit Booking Details | Change customer details, notes, enabled state, and custom booking fields. |
| Reschedule Bookings | Drag bookings, choose alternative times, and move bookings between resources. |
| Change Booking Status | Confirm, decline, cancel, or return bookings to Requested, including bulk actions and request review. |
| Delete Bookings | Move bookings to Trash and authorize native permanent deletion. |
| Restore Bookings | Restore bookings from Trash, subject to current availability and rules. |

For example, a viewer needs only View; a receptionist may need View, Create, and Edit Details; a scheduler needs View and Reschedule; and a moderator needs View and Change Status. Give moderators Reschedule too if they should choose alternative times. The full editor saves details and requires Edit Details for existing bookings; status-only staff use the list or request review, and reschedule-only staff use Schedule. Moving between resources requires Reschedule on both source and destination. Combined status/time changes require each applicable permission on both resources. Undo and Redo recheck the relevant permissions when replaying a change.

Existing **Manage All Bookings** and **Manage Bookings by Calendar** grants continue to provide full operational access. These override the individual action permissions, so uncheck the broad grants when setting up a granular role. Craft administrators retain full access. Booking Fields and Notification Templates remain administrator-only and require `allowAdminChanges`, because they change schema or evaluate administrator-authored Twig. Plugin settings use **Access Settings** and respect `allowAdminChanges`; calendar configuration uses the separate Calendar permissions.

Read-only staff can open booking details and see available times, with creation, editing, dragging, moderation, deletion, and restoration controls disabled or omitted as appropriate. Server checks also protect direct POST requests, bulk selections, native element saves/deletes/restores, and native control-panel queries. Public guest booking forms continue to use resource guest-access, availability, rate-limit, and spam-protection settings; trusted site templates and console operations are not staff control-panel permission contexts.

Event-calendar permissions remain separate: **Access Events** opens the area, while **Read All Events**, **Read Events by Calendar**, or the corresponding Manage grant determines which calendars are readable. Public guest-access settings do not grant control-panel read access. Native element permission checks use the supplied user, and control-panel event queries respect the same calendar scope.

**Limit Changes to Own Events** restricts non-admins to changing events they authored. Staff can still view events by other authors on the calendars and sites they can access.

**Access Calendars** lets staff see the calendar configuration list. **Manage All Calendars** or **Manage Calendars Individually** lets them edit settings and manage ICS sharing for the calendars in scope. Duplicating a calendar also requires **Create New Calendars**. Deleting a calendar also requires **Delete Calendars**. The Calendars area requires `allowAdminChanges`. Give staff **Manage Events by Calendar** or **Manage All Events** to create events from the Events List or calendar view.

## Validation before release

Exercise fresh install and upgrade, project-config apply/rebuild, creating both types of calendar, permission restrictions, guest booking on a secondary site, approval and cancellation, mail delivery, drag rescheduling, and simultaneous confirmations against both MySQL and PostgreSQL. Verify the live CP at narrow widths and the public form on mobile. Paid bookings, ticket inventory, recurring bookings, and Freeform integration are future work.

## Diagnostics

**Settings → Diagnostics** includes booking page defaults, CAPTCHA readiness, notification template customization, per-audience email switches and triggers, queue processing, new-calendar booking defaults, and counts for each booking status. Counts include all dates and exclude trashed bookings, drafts, and revisions; only confirmed bookings reserve time.

The **Event Calendar Details** table contains only event calendars. **Booking Calendar Details** opens by default and shows a separate table with one row per booking calendar, including each calendar’s timezone, active dates, opening hours, exception count, duration, interval, buffer, notice, advance limit, guest access, overlap and approval rules, notification setup, supported sites, and requested/confirmed counts. The booking table scrolls horizontally with calendar names kept visible; the support report retains counts for every status. Invalid rules, expired active calendars, missing opening hours, and incomplete booking CAPTCHA configuration appear in the diagnostic warning summary.

The copied support report includes these details without booking customer data, notification addresses, template source, or CAPTCHA keys. Notification delivery still depends on Craft’s email configuration and a running queue worker; diagnostics do not send test messages or verify delivery.
