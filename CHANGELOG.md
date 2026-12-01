# Solspace Calendar Changelog

## 6.0.0 - Unreleased

### Upgrading from Calendar 5 on Craft 5

- Calendar 6 requires Craft 5.12.3 or later and PHP 8.2 or later. Apply any pending Craft Project Config changes before upgrading Calendar. Back up the database and keep a copy of the Calendar 5 Composer files and Project Config.
- Update the Calendar Composer package and run `php craft up` on a development or staging copy. Craft migrates event schedules, calendar field layouts, existing permissions, and the default calendar view. Commit the updated Composer files and Project Config, then deploy them and run `php craft up` on each environment.
- For GraphQL integrations that used `events(loadOccurrences: …)` to list individual dates, use the `occurrences` query. The legacy argument is still accepted, and `events` returns the event records.
- Query `eventSeries` for the events in a split series. Existing custom fields named `series` keep their original name on the calendar's GraphQL event type.
- Copy new ICS subscription URLs from Calendar after upgrading. Previous URLs expire, and each new URL is scoped to one site. Remove `icsHash` from GraphQL queries.
- To roll back to Calendar 5, restore the database, Composer files, and Project Config together.

### Added
- Added six Craft dashboard widgets for Calendar Pro bookings: Booking Requests, Today’s Bookings, Upcoming Bookings, Availability at a Glance, Recent Booking Activity, and Booking Overview.
- Added an optional availability meter to Booking Overview showing how much staff-bookable time remains this week.
- Added authenticated MCP tools on Craft 5.12 and later for calendar setup, event and custom-field authoring, recurring schedule edits, occurrence changes, booking operations, resource rules, and notification previews. Booking customer details stay out of MCP results, including Craft’s generic search.
- Added separate booking view, create, details-edit, reschedule, status, delete, and restore permissions globally and per scheduling calendar, enforced throughout the control panel and native element lifecycle while retaining existing full-access grants.
- Added independent Admin and Requester email switches and triggers for booking submission, confirmation, decline, cancellation, return to Requested, rescheduling, and restoration.
- Added an optional pending booking request count to the main Calendar navigation item, respecting staff access and updating after request moderation.
- Added a display-timezone picker to the booking Schedule, offering manageable resource timezones and the staff timezone, with automatic defaults and selections preserved through filtering and navigation.
- Added singular and plural booking resource labels under Settings → Bookings, replacing Calendar/Calendars in booking filters, table headings, editor/review forms, and Schedule layout choices.
- Added a Requests moderation queue as the first Bookings submenu item, with a pending count, automatic filters, availability warnings, native review slideouts, alternate times, and Undo/Redo. Requests can also be the default Bookings subpage.
- Added a checked-by-default Include booked time slots option to the control-panel booking editor, showing occupied slots as disabled and allowing staff to hide them.
- Added booking configuration, status counts, per-calendar availability checks, and notification/CAPTCHA details to Diagnostics and its support report.
- Added a Bookings settings page for the booking label, default subpage, and default Schedule layout.
- Added a setting for the default booking Schedule layout, with Combined selected for fresh installs and By Calendar available.
- Added amber warnings for unavailable booking requests in the list and schedule, with links to the editor and automatic updates after status changes.
- Added per-audience From Email, From Name, Reply-To Email, CC, and BCC settings for booking notifications.
- Added a setting to open either the Bookings list or Schedule from the Bookings navigation item.
- Added an All Calendars checkbox picker to the Bookings list, with multiple calendar selections preserved through sorting and pagination.
- Added separate Admin and Requester booking notification templates with editable Twig subjects, HTML email bodies, and sample previews.
- Added an All Calendars checkbox picker to booking schedules, with separate resource columns and availability shading in Day and Week views.
- Added an All, Events, and Scheduling type filter to the Calendars list, defaulting to All.
- Added a Bookings Label setting to customize the booking list title, navigation, breadcrumbs, and Default Page option.
- Added a native Set status menu for selected bookings, with per-booking availability checks and failure reporting.
- Added Booking Defaults settings for the initial rules, approval, staff notification email, and weekly opening hours of new scheduling calendars.
- Added booking checkboxes with page selection, bulk Move to Trash and Restore actions, and a compact Craft-style view dropdown with icons.
- Added optional Cloudflare Turnstile, hCaptcha, and reCAPTCHA v2 spam protection for public booking forms, with environment-variable keys and server-side verification.
- Added booking deletion through Craft’s element lifecycle, a Trash view with restoration, and availability checks when restoring bookings.
- Added separate Booking Time, Submitted, and Last Updated columns to the Bookings list, with sorting for each timestamp.
- Added a sort dropdown and clickable column headings to the Bookings list, with sorting preserved through filters and pagination.
- Added a public booking demo in Bootstrap and Tailwind, with light/dark themes, a resource chooser, and a reusable `bookingForm()` helper with framework and theme options.
- Added automatically saved booking status dropdowns to the Bookings list.
- Added Undo and Redo controls to the booking schedule for saved drag moves.
- Added booking creation from available times in the schedule, with availability checks and a native Craft sidebar for booking navigation.
- Added the linked user and timestamp of the latest booking status change, with separate labels for customer requests and automatic confirmations.
- Added Scheduling calendars with weekly availability, holiday exceptions, booking rules, guest requests, and a dedicated Bookings area with approval and schedule views.
- Added repeating event presets to quick creation in the control panel calendar, with weekday repeats, end dates or occurrence limits, and a summary. Repeat settings carry through to the full event editor.
- Added a calendar selector on the event editor with a field-mapping slideout. Similar fields are preselected, unmapped content is flagged, and event and occurrence changes move together within a draft.
- Added an optional **Expiry Date** for events, with Live, Pending, and Expired statuses like Craft entries.
- Added optional **overlap warnings** for scheduling conflicts within a calendar, with live checks in event editors and conflict indicators in control panel calendar views.
- Added a **Diagnostics** page with system and compatibility checks, timezone details, Calendar configuration and event statistics, and a copyable support report.
- Added **Tailwind CSS 4** demo templates alongside the upgraded **Bootstrap 5.3** templates, with a framework selector and Light, Dark, and Auto color modes.
- Added hourly **Grid views** for Week and Day, including side-by-side positioning for overlapping events and an Agenda/Grid switcher. Grid is the default view.
- Added editing of single occurrences of repeating events: their own title and custom field values, their own times, a custom slug, or cancelling them. Everything an occurrence doesn't change keeps following its event. Edit occurrences from the control panel calendar or from the event editor's **Schedule Preview** and **Edited occurrences** lists.
- Added **This and following** for changing a repeating event from one occurrence onward. The event is split into a series: the part from that occurrence keeps the event's ID, URL and relations, and the earlier occurrences become a new event with their changes. The parts of a series can't overlap, so a draft started before its event was split can't bring the earlier occurrences back.
- Added a code and a slug to every occurrence, so single occurrences can be linked to and looked up.
- Added `occurrence.content`, which returns an occurrence's own title and field values where it changes them and the event's everywhere else, along with `recurrenceId`, `code`, `slug`, `cancelled`, `isEdited` and `duration` on occurrences.
- Added the `recurrenceId`, `code`, `slug`, `cancelled`, `search` and `relatedTo` parameters to occurrence queries, and the `seriesId` parameter and `event.series` to events.
- Added edited occurrences and series to GraphQL.
- Added `OccurrencesService` and `SeriesService` for editing occurrences and series from PHP.

### Changed
- Simplified the Feed Me mapping screen for Calendar events. It shows supported match fields, explains date and status defaults, and keeps separately mapped recurrence settings under Advanced recurrence.
- Raised the minimum Craft CMS version to 5.12.3 so Composer can install the patched Twig, Symfony, and WebAuthn dependencies. PHP 8.2 remains required.
- Collapsed Booking Calendar Details by default on the Diagnostics page, matching Event Calendar Details.
- Clarified global, calendar-specific, and full-access booking permissions with native help notes in Craft's permission settings.
- Aligned alternate time slots in booking request reviews into an equal-width, responsive grid with consistent spacing and centered time labels.
- Grouped settings navigation into Events, Bookings, and Tools, clarified Event Views and Booking Settings labels, and moved event overlap warnings and author restrictions from General to Event Settings.
- Removed the booking schedule’s status explanation and moved its interaction hint below the grid.
- Styled request moderation Undo/Redo messages as compact informational banners.
- Made request moderation banners identify the customer and the resulting booking status, including Undo/Redo.
- Refined request review slide-outs with a compact customer header, request summary cards, and clearer notes, fields, and availability sections.
- Moved request review availability controls above notes and fields, and grouped actions in the slide-out footer alongside Cancel and Confirm Booking.
- Hid the request review’s “Choose another time” button while its time picker is expanded.
- Added animated booking drop previews, faded original positions, and a confirmation modal before rescheduling from the Schedule view.
- Removed the redundant Bookings sort dropdown and aligned the Calendars list with Craft's native toolbar, table headings, and column sorting.
- Restored the Requested status banner's original colors and aligned the separate availability warning icon with its heading.
- Changed booking diagnostics to an expanded table with one row per calendar, and excluded scheduling calendars from the event diagnostics table.
- Refined booking warning icon spacing, highlighted unavailable requests in the Bookings list, and matched warning colors across booking views.
- Ordered booking opening-hour defaults, saved schedules, and weekday menus from Sunday through Saturday.
- Shortened booking list timezones to date-aware abbreviations beside the time range, and adopted Craft's native sortable table headings.
- Aligned the Bookings list with Craft's native index layout, with filters and New booking in the page toolbar and a single table pane.

- Changed new-booking hover and keyboard-focus previews to Craft’s blue selection colors.
- Display friendly, localized timezone names in booking editors, schedules, and public forms, with date-specific abbreviations and precise timezone tooltips.
- Warn when a booking request’s original time is no longer available, requiring staff to select an available alternative before saving or confirming it.

- Removed plus signs from available schedule times, retaining the booking preview on hover and keyboard focus.
- Tidied booking notification settings with aligned sender fields, compact CC/BCC help, and a variable reference beside the template editor.
- Renamed the Bookings area’s Booking Fields page to Fields.
- Made Combined the default booking schedule layout, with shared day columns, calendar colors and names, a native available-calendar chooser, and overflow lists for dense bookings. By Calendar remains available.
- Arranged scheduling availability, booking rules, and booking requests in responsive columns, including Booking Defaults settings.
- Refined the booking schedule calendar picker with native Craft checkbox and color controls, aligned rows, and full-row hover targets.
- Set fresh-install booking defaults to 60-minute bookings and start increments, no gap, 24 hours’ notice, and a 60-day booking window, with overlaps disabled.
- Renamed Overview to Events and the element listing to Event List throughout control-panel navigation, page titles, breadcrumbs, and settings.
- Matched booking row selection and the footer action menu to native Craft element lists.
- Replaced browser booking-deletion confirmations with a shared Craft-style modal in the list and editor.
- Disabled calendar type changes when events or bookings exist, with an explanation covering items in Trash and guidance for empty calendars.
- Added a compact relative timestamp beside the booking status selector, refreshing while the editor is open.
- Reduced availability calculation overhead and batched the search for the next available booking time.
- Made booking list filters, customer search, and schedule controls update results automatically.
- Refined the Bookings list with native Craft controls, status dots, and cleaner table spacing.
- Made booking slot previews span the booking duration and refined the status banner and controls.
- Made booking statuses more prominent with colored banners and icons.
- Refined the occurrence editor with clearer headings, compact scheduling controls, consistent conflict warnings, and a separate reset area.
- Simplified Schedule Preview rows with date-only labels and hover details, subtle markers for edited occurrences, and a wider preview column.
- Expanded the event schedule preview with counts of additional and excluded dates, edited and cancelled occurrences, edits off schedule, and split-series date ranges.
- Made the publishing calendar clearer on the create/edit event page with a color indicator beside its name and a calendar breadcrumb linking to its events.
- Clarified labels and descriptions in **General Settings**, **Event Settings**, **Guest Access**, and calendar creation and editing, including site settings, event titles, and ICS exports.
- Refreshed the Month, Week, Day, Upcoming Events, Calendars, and event detail demos with more consistent navigation, responsive layouts, calendar color accents, and expandable sidebars.
- Improved the Create Event demo with clearer date, time, and recurrence controls.
- Updated the custom **FullCalendar** integration demo with refined event styling and dialogs, plus links to FullCalendar and its v6 documentation.
- Moving, resizing, cancelling or deleting one occurrence in the control panel calendar now changes that occurrence instead of adding excluded and additional dates to its event.
- Changing an event's schedule now keeps edited occurrences with their dates. When every occurrence moves the same distance, the changes move with them. Otherwise, changes to a date the schedule no longer has are kept but hidden, and the event editor shows which dates are affected before the change is saved.
- ICS exports now include edited and cancelled occurrences, write additional dates as `RDATE` lines instead of separate events, and write excluded dates and end dates in the same time format as the event's start.
- The demo templates now show each occurrence's own title and fields, link to occurrences by slug, and show cancelled occurrences.
- Repeating events without an end now list their occurrences up to ten years ahead.
- Occurrence queries can only be ordered by occurrence columns and field handles.

### Fixed
- Fixed Calendar Events field previews, preserved the saved order of legacy relations, and applied GraphQL calendar permissions before paginating related events.
- Restored date-range filtering on event queries, using rescheduled times and excluding cancelled occurrences.
- Fixed offset-only pagination when occurrence queries are ordered by title or a custom field.
- Fixed “Save as a new event” losing edits made just before creating the copy.
- Fixed Feed Me imports of all-day and recurring Calendar events, including existing feeds with separate recurrence fields. Invalid import targets and missing match values now produce actionable errors.
- Feed Me skips ambiguous event matches. When the import strategy deletes or disables missing events, a row error stops the feed before that cleanup runs.
- Feed Me rejects invalid recurrence dates and preserves the event’s enabled status when a mapped value is blank and there is no default.
- Fixed the first site-specific edit to a recurring occurrence copying translated titles and field values to other sites.
- Fixed booking opening hours and exception times reversing AM and PM when PHP and ICU use different timezone data.
- Fixed event read access leaking beyond per-calendar grants through the parent Access Events permission, public calendar settings, and native control-panel queries.
- Fixed settings-save requests bypassing the control-panel and `allowAdminChanges` restrictions.
- Fixed the booking move confirmation timezone sentence to use the grid’s resolved timezone name instead of duplicated dropdown text.
- Fixed notification template previews showing an error after rendering successfully because the response was missing its success flag.
- Clarified the booking Schedule display timezone and listed configured resource timezones in its tooltip. Selected resources sharing a timezone now use it automatically; mixed zones use the staff display timezone. Hour labels retain the correct local clock.
- Fixed the request review Confirm Booking button reverting to Craft’s red primary color, with distinct darker blue hover and pressed states.
- Fixed stale selected calendar indicators in request review menus, using native Craft menu rows and keeping selection, labels, colors, and resets in sync after the menu moves outside the form.
- Fixed booking schedules starting on Monday instead of respecting Calendar’s first day of week setting and Craft user preferences.
- Fixed false unsaved-change warnings when leaving an unchanged booking editor or after deleting a booking.
- Fixed restored bookings bypassing conflict checks, booking notifications escaping rolled-back changes, and concurrent guest requests bypassing the booking rate limit.
- Fixed Craft's paragraph styles overriding the booking status details spacing and restored native styling on the schedule view dropdown.
- Fixed booking status autosave failing when Craft initialized its dropdowns after the page's status handler.
- Fixed booking notification failures hiding the underlying mail transport error in Queue Manager.
- Fixed missing control panel translations and completed Latvian translation and date-picker coverage.
- Fixed the event editor’s schedule preview showing original dates for moved occurrences. It now shows edited dates, titles, and times while keeping occurrence actions tied to the correct scheduled occurrence.
- Fixed hovering over another event replacing the quick creation form and leaving its unsaved event stuck on the calendar.
- Fixed control panel date and time formats ignoring the user's formatting locale.
- Improved demo accessibility and navigation consistency, including event labels, dropdown controls, focus states, recurring event links, and calendar filters in the mini calendar.
- Fixed multi-day all-day events showing a day short in the control panel calendar and in ICS exports.
- Fixed dragging a repeating event in the control panel calendar on multi-site installs moving the whole event to the dropped date.
- Fixed all-day events created in the control panel calendar ending a day late.
- Fixed resizing a repeating event from its start leaving its excluded and additional dates where they were.

### Security
- Reserved event templates and field layouts for Craft administrators, and bound layout updates to the owning calendar.
- Required write access to every affected site for shared event changes and deletes, including GraphQL saves and publishing.
- Restricted event feeds to calendars the viewer can read and enforced site edit permissions on front-end event mutations.
- Capped recurrence work during validation and occurrence generation. Existing schedules above the limit must be simplified before they can be regenerated.
- Moved ICS sharing to site-scoped signed URLs and removed the sharing credential from GraphQL.
- Fixed a SQL injection vulnerability in GraphQL calendar ordering.
- Updated Vite, Vitest, React Router, and vulnerable transitive JavaScript dependencies.

## 5.0.31 - 2026-08-31

### Fixed
- Fixed an issue when adding additional events in the CP Month, Week, and Day views.

## 5.0.30 - 2026-08-27

### Changed
- Added deprecation messages for upcoming GraphQL query changes.

### Fixed
- Fixed an issue where GraphQL event queries could truncate results before applying non-date `orderBy` criteria.
- Fixed handling of multiple `orderBy` criteria when using Carbon date values.

## 5.0.29 - 2026-07-03

### Added
- Added the ability to disable drag-and-drop event editing in the control panel Month/Week/Day views.

### Fixed
- Fixed an issue where the field mapping source for the Freeform element integration was stored as a numeric ID instead of the field handle.
- Fixed a tooltip positioning issue in the control panel Month/Week/Day views.

## 5.0.28 - 2026-05-08

### Changed
- Migrated event popups in the CP Month/Week/Day views from **qTip JS** to **Tippy JS** to address some display issues.

### Fixed
- Fixed an issue where event content could fail to migrate correctly when multiple calendars used different field layouts while running the `calendar/events/fix-titles` and `calendar/events/fix-contents` console commands.
- Fixed a `TypeError` in `EventQuery::setAllDay()` by allowing `null` values.
- Fixed an issue where recurring events could be missing from the search index due to a six-month end date limit.
- Fixed formatting of **Start Date** and **End Date** columns in the CP Events list view for timed vs. all-day events.
- Fixed an issue where control panel-specific CSS was being registered on non-CP requests.

## 5.0.27 - 2026-03-19

### Changed
- Replaced the **Title** column in the **Events** control panel page with a new **Event** column that displays the event title and properly respects **Manage Events** permissions.

### Fixed
- Fixed an issue where sorting by date columns such as _Date Created_ and _Date Updated_ in the **Events** control panel page was not always accurate.
- Fixed an issue where **Manage Events** permissions did not display event titles correctly in the **Events** control panel page.
- Fixed an issue where **Start Date** and **End Date** values were not localized correctly in the **Events** control panel page.
- Fixed styling issues in the Calendar event date picker.

## 5.0.26 - 2026-01-14

### Added
- **GraphQL**: Added an `eventCount` argument to calendar interfaces.

### Fixed
- Fixed a **Craft 5.8.22+** compatibility issue where saving Calendar settings could partially save and drop values from other settings pages.
- **GraphQL**: Fixed a `relatedToEntries` filter issue in the event resolver on Craft 5.
- Fixed the **New Event** button when viewing a custom source in the CP Events Index page.
- Fixed event ordering and pagination in the CP Events Index page.

## 5.0.25 - 2025-11-17

### Fixed
- Fixed compatibility issues with the **Blitz** plugin.
- Fixed an issue where **ICS Export** could generate an invalid file.
- Fixed an issue where deleting events could error in multi-site environments when the event's calendar doesn't have the primary site enabled.
- Fixed an issue where filtering by **Date Created** could throw a `server error occurred` message.
- Fixed an issue where the GraphQL field resolver did not work correctly for the **Calendars** field type.
- Fixed a `TypeError` in `EventQuery` when date filters (`dateCreated` / `dateUpdated` / `postDate`) were provided as arrays.

## 5.0.24 - 2025-08-18

### Fixed
- Fixed a bug where months that had days spanning across 6 rows of weeks were being cut off at 5.

## 5.0.23.1 - 2025-08-15

### Fixed
- Fixed the Blitz integration to use the correct event type for `afterDelete` handlers, preventing type errors when deleting events.

## 5.0.23 - 2025-08-14

### Fixed
- Fixed the Blitz integration to use Blitz's `addElement()` and `refresh()` methods instead of the non-existent `purgeElement()` method for cache purging.

## 5.0.22 - 2025-08-07

### Fixed
- Fixed a bug where events couldn't be deleted.

## 5.0.21 - 2025-07-25

### Fixed
- Fixed a potential issue with the Blitz plugin in the Calendar 5.0.20 update.

## 5.0.20 - 2025-07-15

### Fixed
- Fixed a bug where pagination was not showing in the CP Events index.
- Fixed a _Call to a member function getStartDate() on null_ error when using Blitz caching.
- Fixed a bug where an error could occur when editing or creating a calendar in Craft 5.x.

## 5.0.19 - 2025-06-06

### Fixed
- Fixed a bug where modifying an event's date on the CP Month, Week, or Day pages would trigger an error.
- Fixed a bug with querying events by custom fields in GraphQL.
- Fixed a bug where an invalid date fed to the `targetDate` parameter in `calendar.event` would not fail gracefully.

## 5.0.18 - 2025-05-06

### Fixed
- Fixed a bug where events could not be removed from a Calendar field type in another element.

## 5.0.17 - 2025-04-15

### Added
- Verified support for Craft 5.7 and 4.15.

### Fixed
- Fixed a bug where editing events in a multi-site setup with Site Groups would cause an error.

## 5.0.16 - 2025-03-21

### Added
- Added support for ordering events in the CP Events page by _Calendar_, _Post Date_, _Date Created_, and _Date Updated_.

### Changed
- Updated the _Delete_ button in the CP Event edit page to match Craft 5.

### Fixed
- Fixed a bug where attempting to order the CP Events page by custom fields would result in an error and show no results.
- Fixed a bug where an error would display if a _FeedMe_ feed exists for a deleted Calendar.
- Fixed a bug where some events might not have titles generated for them on multi-sites.
- Fixed a bug where ordering events in the CP Events page by _Post Date_ could result in an error.
- Fixed a bug where viewing an event in the CP Event edit page might cause an error if an exclusion exists for the event's _Start Date_.

## 5.0.15 - 2025-02-19

### Added
- Added `calendar/events/fix-contents` command to help fix missing event data after upgrading from Craft 4 to Craft 5.

## 5.0.14 - 2025-02-11

### Changed
- Updated the plugin icon.
- Updated the Calendar dashboard widgets and field types to include the Calendar icon.

### Fixed
- Fixed a bug where some parts of the event details popup window were not translatable.
- Fixed a bug where events could not be ordered by multiple criteria on the front end.
- Fixed a deprecation warning in the control panel (`ucfirst` to `capitalize`).

## 5.0.13 - 2024-12-23

### Fixed
- Fixed a bug where exporting events would fail if the ICS Description and Location fields were not filled in.
- Fixed a bug that prevented orphaned event field layouts from being deleted during garbage collection.
- Fixed a bug where `getOccurrences` would sometimes not correctly retrieve events results when `rangeEnd` was not set for neverending repeating events.
- Fixed a bug where uploading files to events via the front-end form would not work as of Calendar 5.0.7.
- Fixed various issues with Neo fields.

## 5.0.12 - 2024-11-12

### Fixed
- Fixed a bug that prevented orphaned event field layouts from being deleted during garbage collection.
- Fixed a bug that stopped Neo field translations from working in some situations.
- Fixed a deprecation notice when using Calendar in Craft 5.x.

## 5.0.11 - 2024-10-28

### Changed
- Updated the `fix-field-layout-tabs-elements-uids` console command to address orphaned field layout tabs belonging to the Calendar Event element type. 

### Fixed
- Fixed a bug where the **Author** attribute was included by mistake in the Sort options list for the CP Events index.

## 5.0.10 - 2024-10-09

### Added
- Added support for `Elements::EVENT_REGISTER_ELEMENT_TYPES`.
- Added `calendar/calendars/fix-field-layout-tabs-elements-uids --rebuildProjectConfig` CLI command to resolve issues for Calendar 4.x and earlier versions of 5.0.x where unique UIDs were not being generated for field layout elements when duplicating calendars. This CLI command only applies to sites on Craft 4 that may have duplicated calendars in earlier versions of Calendar 4.x and 5.x. This command will not work on Craft 5 due to bigger differences in storing the data.

### Fixed
- Fixed a bug where Calendar event titles and fields were not translating correctly in Craft 5.

### Removed
- Removed the migration that attempted to resolve the issue of unique UIDs not being generated for field layout elements when duplicating calendars.
- Removed unnecessary Craft version helper.

## 5.0.9 - 2024-10-07

### Added
- Added the ability to filter events by _Author_ in the control panel Events index.

### Fixed
- Fixed a bug where calendars with reused instanced fields in the same field layout (Craft 5) were not saving values.
- Fixed a bug where the _ICS Description_ and _ICS Location_ field dropdowns would not show reused instanced fields (Craft 5) in calendar settings.
- Fixed a bug where the _Calendar Events_ field type could trigger a `Serialization of 'Closure is not allowed'` error.
- Fixed a bug where unique UIDs were not generated for field layout elements when duplicating calendars. Added a migration for Craft 4 installs.

## 5.0.8 - 2024-09-12

### Fixed
- Fixed a bug where unique UIDs were not generated for field layout elements when duplicating calendars.

## 5.0.7 - 2024-08-10

### Fixed
- Fixed issues with permissions when using the Craft Team edition.
- Fixed a bug where using the `groupedBy` methods would return an error when listing events.
- Fixed a bug where importing Calendar events with empty RRULES via Feed Me would fail.
- Fixed a bug where importing Calendar events via _Feed Me_ was incorrectly updating translatable fields.
- Fixed a bug where data from some third-party field types were not saving correctly.

## 5.0.6 - 2024-07-12

### Fixed
- Fixed a bug where installation of Craft CMS would break if the Calendar plugin was enabled in Project Config.
- Fixed a bug where using the `groupedByWeek()` method returns an error.

## 5.0.5 - 2024-06-07

### Changed
- Replaced the custom `UpdateEventsUriJob` with Craft's `UpdateElementSlugsAndUris` job to correctly parse URI parameters.
- Updated the plugin icon with subtle improvements for Craft 5.

### Fixed
- Fixed a bug where CP breadcrumbs for events in Craft 5 were not displaying correctly.
- Fixed a bug where viewing an event in the CP would sometimes error in Craft 4.

## 5.0.4 - 2024-05-09

### Added
- Added favicons to the demo templates.
- Added `calendar/events/fix-titles` CLI command to fix the migration of Element titles for sites that have upgraded from Craft 4 to Craft 5. This command needs to be run once after the migration.

### Changed
- Updated the `nesbot/carbon` dependency to include `^3.0.0"`.
- Updated Calendar to support Carbon 3.x.

### Fixed
- Fixed a bug where reoccurring events were not returning when using batch calls.
- Fixed a number of breadcrumbs throughout Calendar control panel pages.

## 5.0.3 - 2024-04-08

### Changed
- Updated the `symfony/property-access`, `symfony/finder`, and `symfony/filesystem` dependencies to include `^7.0`.

## 5.0.2 - 2024-04-04

### Added
- Added `selectDatesAsDatesLocalized` and `exceptionsLocalized` to aid with timezone issues when using `|date` to translate dates.

### Fixed
- Fixed a bug where running any GraphQL query would result in an Internal Server Error.
- Fixed a bug where events with "Selected Dates" repeat rules would not always save correctly via a front-end form.

## 5.0.1 - 2024-04-03

### Fixed
- Fixed several potential issues with queries to better support prefixes and updated variable names to be more meaningful.

## 5.0.0 - 2024-03-26

### Added
- Added compatibility with Craft 5.x (in addition to Craft 4.x).

### Changed
- Updated plugin icon.
- Removed _Resources_ area in control panel.

## 4.0.17 - 2025-01-14

### Changed
- Updated the `fix-field-layout-tabs-elements-uids` console command to address orphaned field layout tabs belonging to the Calendar Event element type.
- Removed the _Resources_ subnav link.

### Fixed
- Fixed a translation issue in the event details popup in the CP Month/Week/Day pages.
- Fixed various issues with Neo fields.

## 4.0.16 - 2024-10-17

### Added
- Added `calendar/calendars/fix-field-layout-tabs-elements-uids --rebuildProjectConfig` CLI command to resolve issues where unique UIDs were not generated for field layout elements when duplicating calendars.

### Fixed
- Fixed a bug where soft-deleted (_Trashed_) events were not visible on the CP Events index page.

## 4.0.15 - 2024-09-12

### Fixed
- Fixed a bug where data from some third-party field types were not saving correctly.
- Fixed a bug where unique UIDs were not generated for field layout elements when duplicating calendars.

## 4.0.14 - 2024-06-07

### Changed
- Replaced the custom `UpdateEventsUriJob` with Craft's `UpdateElementSlugsAndUris` job to correctly parse URI parameters.

### Fixed
- Fixed a bug where reoccurring events were not returning when using batch calls.

## 4.0.13 - 2024-04-04

### Added
- Added `selectDatesAsDatesLocalized` and `exceptionsLocalized` to aid with timezone issues when using `|date` to translate dates.

### Fixed
- Fixed a bug where events with "Selected Dates" repeat rules would not always save correctly via a front-end form.

## 4.0.12 - 2024-03-07

### Added
- Added support for an element integration in Freeform 5. Allows users to create Calendar events from Freeform forms.

### Changed
- Updated Calendar to use a custom job to resave events instead of using Craft's own resave elements functionality, which seems to cause event dates to jump forward by roughly 6 months to 1 year into the future. Reverted previous changes in 4.0.10 thought to have resolved the issue.

## 4.0.11 - 2023-11-29

### Fixed
- Fixed a missing FROM-clause entry for table subquery.

## 4.0.10 - 2023-11-06

### Changed
- Updated the plugin icon.

### Fixed
- Fixed a bug where updating a calendar's settings could shift all associated recurring event start/end dates to be the same as the End Repeat date.

## 4.0.9 - 2023-04-17

### Fixed
- Fixed a bug where saving events as a user without edit permissions to other sites would trigger an error. It now only shows statuses for sites the user has access to.
- Fixed a bug where the CP Month/Week/Day pages' Site selector dropdown wasn't only showing Sites the user has access to.

## 4.0.8 - 2023-03-23

### Fixed
- Fixed a bug where disabled events were not displaying in the CP events index on sites with only one Craft Site.
- Fixed a bug where events were not loading with PostgreSQL.
- Fixed a bug where an `argument must be of type string, array given` error could occur in rare cases.

## 4.0.7 - 2023-03-02

### Fixed
- Fixed a bug where it wasn't possible to query for events in multiple sites in GraphQL.

## 4.0.6 - 2023-02-07

### Fixed
- Fixed a bug where editing Statuses for other sites was not working.

## 4.0.5 - 2023-02-03

### Changed
- Improved Calendar date field logic to only reset End Time when the Start Time is set past it.
- Updated the Status area in the Calendar create/edit event page to be a closer match to native Craft Entries.

### Fixed
- Fixed a bug where page tabs were no longer showing in the Calendar create/edit event page.
- Fixed a bug where the Calendar date field was appearing at the bottom of the page. Updated to very top (above Title field) temporarily until it can become part of the flow of the regular field layout.
- Fixed a bug where the Title field was no longer showing custom labels.
- Fixed a bug where events were no longer showing in the correct order.
- Fixed a bug where Calendar title translations were not working correctly.

## 4.0.4 - 2023-01-26

### Fixed
- Fixed a bug where sites with just 1 site would encounter a `titleTranslationMethod cannot be null` error when attempting to create a new calendar.
- Fixed a bug where `titleTranslationMethod` and `titleTranslationKeyFormat` fields were sometimes not being added during a fresh install or update.
- Fixed a bug where Calendar could error if a calendar had no field layout.
- Fixed a bug where calendars that have titles set to be NOT TRANSLATABLE were still being translated per site.
- Fixed a bug where attempting to edit a Calendar event through the Craft element editor modal would fail.

## 4.0.3 - 2023-01-17

### Added
- Added `cp.solspace.calendar.filters` hook to customize calendar filters in the CP Month/Week/Day view.

### Fixed
- Fixed a bug where events would not correctly display in alphabetical order when sorted by element title in the CP Events index when paginated.
- Fixed a bug where event titles were not always being translated per site, when applicable.

## 4.0.2 - 2022-12-28

### Changed
- Updated the demo templates to include a helper to set date bounds to prevent endless search engine crawling.

### Fixed
- Fixed a bug where `readableRepeatRule` would output the days in the order they were chosen, not chronologically.
- Fixed a bug where the Events CP index was showing both an "Element" and "Title" column.
- Fixed a bug where the ICS feed subscription URL for a whole calender would sometimes return an "undefined array key 1" exception.

## 4.0.1 - 2022-11-21

### Fixed
- Fixed a bug where links to view/edit individual events in the CP disappeared in Craft 4.3.2+.
- Fixed a bug where the "Set status" actions were greyed out in the CP events index, making it not possible to change the status from this menu.

## 4.0.0 - 2022-12-27

### Added
- Added compatibility with Craft 4.x.
- Added an on-demand option (`addFirstOccurrenceDate()`) to display the first occurrence date result in an occurrences list of events that use the "Select Dates" repeat rule.
- Added `defineRules` to `CalendarModel` so users can define their validation rulesets.

### Changed
- Changed the package name from `solspace/craft3-calendar` to `solspace/craft-calendar`.
- Updated Symfony dependencies to allow version `^6.0`.
- Updated FullCalendar demo so URL path always includes date segments if recurring event.
- Updated the Preview button to only be visible for saved events. Live Preview will only work with saved elements or ones with a saved draft, which is not currently available.

### Fixed
- Fixed a bug where calendars with no fields in the layout would error when attempting to create new events.
- Fixed a bug where duplicating calendars no longer worked due to the removal of dash `-` in validation.
- Fixed a bug where ordering by `endDate DESC` would not return the latest event end date in GraphQL.
- Fixed a bug where `uri` and `typeHandle` were unavailable for events in GraphQL.
- Fixed a bug where calendar handles could have dashes in them.
- Fixed a bug where saving an event with required fields in a multi-site environment could miss some error validation.
- Fixed a bug where some sites making heavy use of the "Select Dates" repeat rule could experience performance issues.
- Fixed a bug where removing event occurrences from the CP Month/Week/Day view pages would sometimes use the day before, depending on your timezone.
- Fixed a bug where fields that are not translatable were still being translated per site.
- Fixed a bug where events that had exceptions for all occurrences would throw an error in the CP.
- Fixed a bug where mass changing of event statuses was allowed when the user did not have the correct permissions.
- Fixed a bug where `siteId` was not available in the GraphQL Event Interface.
- Fixed a bug where editing existing events could trigger an error if using multiple sites.
- Fixed a potential PHP 8.1 compatibility issue.
- Fixed a bug where sites using Feed Me with Calendar could see errors in the control panel.
- Fixed a bug where deleting an event from inside the event edit page would not work.
- Fixed a bug where an error would show when using the "Save and add another" feature while creating a new calendar.
- Fixed a bug where displaying event recurrences could sometimes error.
- Fixed a bug where events that repeat on "Select Dates" do not include the original event date as an occurrence in some areas of Calendar.
- Fixed a compatibility issue with GraphQL.

## 3.3.21 - 2023-03-23

### Fixed
- Fixed a bug where events were not loading with PostgreSQL.
- Fixed a bug where an `argument must be of type string, array given` error could occur in rare cases.

## 3.3.20 - 2023-02-21

### Changed
- Reverted the Status area improvements in the Calendar create/edit event page due to conflicts with field translations.

## 3.3.19 - 2023-02-15

### Changed
- Improved Calendar date field logic to only reset End Time when the Start Time is set past it.
- Updated the Status area in the Calendar create/edit event page to be a closer match to native Craft Entries.

## 3.3.18 - 2023-01-17

### Added
- Added `cp.solspace.calendar.filters` hook to customize calendar filters in the CP Month/Week/Day view.

### Changed
- Updated `symfony/property-access`, `symfony/finder` and `symfony/filesystem` dependency version requirements to resolve potential conflicts.

## 3.3.17 - 2022-12-27

### Fixed
- Fixed a bug where duplicating calendars no longer worked due to the removal of dash `-` in validation.
- Fixed a bug where ordering by `endDate DESC` would not return the latest event end date in GraphQL.
- Fixed a bug where `uri` and `typeHandle` were unavailable for events in GraphQL.

## 3.3.16 - 2022-09-12

### Fixed
- Fixed a bug where calendars with no fields in the layout would error when attempting to create new events.

## 3.3.15 - 2022-08-02

### Changed
- Changed the package name from `solspace/craft3-calendar` to `solspace/craft-calendar`.

### Fixed
- Fixed a bug where calendar handles could have dashes in them.
- Fixed a bug where saving an event with required fields in a multi-site environment could miss some error validation.

## 3.3.14 - 2022-07-27

### Added
- Added an on-demand option (`addFirstOccurrenceDate()`) to display the first occurrence date result in an occurrences list of events that use the "Select Dates" repeat rule.

### Fixed
- Fixed a bug where some sites making heavy use of the "Select Dates" repeat rule could experience performance issues.

## 3.3.13.1 - 2022-06-28

### Fixed
- Fixed a bug where fields that are not translatable were still being translated per site.
- Fixed a bug where the End Repeat date was overriding the Start Date (in 3.3.13 only).

## 3.3.13 - 2022-06-28

### Added
- Added `defineRules` to `CalendarModel` so users can define their validation rulesets.

### Fixed
- Fixed a bug where removing event occurrences from the CP Month/Week/Day view pages would sometimes use the day before, depending on your timezone.
- Fixed a bug where events that had exceptions for all occurrences would throw an error in the CP.
- Fixed a bug where mass changing of event statuses was allowed when the user did not have the correct permissions.
- Fixed a bug where `siteId` was not available in the GraphQL Event Interface.
- Fixed a potential PHP 8.1 compatibility issue.

## 3.3.12 - 2022-05-25

### Fixed
- Fixed a bug where editing existing events could trigger an error if using multiple sites in Craft 3.7.42+.

## 3.3.11 - 2022-04-25

### Changed
- Updated the Preview button to only be visible for saved events. Live Preview will only work with saved elements or ones with a saved draft, which is not currently available.

### Fixed
- Fixed a bug where deleting an event from inside the event edit page would not work.
- Fixed a bug where an error would show when using the "Save and add another" feature while creating a new calendar.
- Fixed a bug where displaying event recurrences could sometimes error.

## 3.3.10 - 2022-04-21

### Fixed
- Fixed a bug where various repeat rules were no longer working correctly when creating and editing events in the front end.
- Fixed a bug where events that repeat on "Select Dates" do not include the original event date as an occurrence in some areas of Calendar.

## 3.3.9 - 2022-03-01

### Fixed
- Fixed a bug where user groups and sites were not always being processed before performing project config updates.
- Fixed a bug where a database table alias in a query could break on some sites.
- Fixed a bug where passing GraphQL field definitions through `TypeManager` to fetch custom fields wouldn't always work.
- Fixed a bug where the "Restrict users to editing their own events only?" would not apply correctly on the front end templates.
- Fixed an issue where calling `Carbon::clone()` did not work for some sites.
- Fixed a bug where `EventQuery::count()` was not being compatible with the interface signature for PHP 8.1.

## 3.3.8 - 2021-12-27

### Fixed
- Fixed a bug where updates to Calendar via Project Config wouldn't always work on the first attempt.
- Fixed a bug where Calendar was not automatically resaving Event URI paths in the database when making changes to the path in the calendar settings.
- Fixed a bug where events that spanned multiple days/weeks/months could potentially cause issues with the month/week/day groupedBy methods.
- Fixed a bug where editing the "Select Dates" and "Exceptions" of events in the Element editor slideout were not working.
- Fixed a bug where attempting to edit any event data in Live Preview mode would make no difference at all.

## 3.3.7.1 - 2021-11-30

### Fixed
- Adjusted the 3.3.7 migration for primary key column in the `calendar_events` table to check if one already exists.

## 3.3.7 - 2021-11-09

### Changed
- Updated minimum Craft version requirement to 3.6+ to account for supporting GraphQL features.

### Fixed
- Fixed a bug where the `calendar_events` table did not have a primary key column for MySQL 8 support.
- Fixed a bug where there could be potential performance issues when loading CP Month/Week/Day view pages.
- Fixed a bug where Calendar permissions were using IDs instead of UIDs.
- Fixed a bug where `groupedByMonth()` and others were display an error when no events were found.

## 3.3.5 - 2021-09-21

### Added
- Added support for Craft 3.7+ element Slideout Editor.

### Fixed
- Fixed a bug where reordering events in the Calendar Events relation field would not work.

## 3.3.4 - 2021-09-15

### Fixed
- Fixed a bug where some native Element query arguments would not work with Calendar in GraphQL.
- Fixed a bug where `loadOccurrences` in GraphQL would not allow `int` values.

## 3.3.3 - 2021-07-30

### Fixed
- Fixed a bug where installing Craft with Calendar via Project Config would trigger an error about the default calendar.
- Fixed a bug where disabled events could not be deleted from the CP Month/Week/Day views.

## 3.3.2 - 2021-07-06

### Added
- Added `url`, `slug`, `multiDay` and `duration` GraphQL variables to the event query.

### Changed
- Adjusted the `z-index` of date and time pickers for better compatibility with other plugins.

### Fixed
- Fixed a bug where sites with PostgreSQL could fail while running the update migration.
- Fixed a bug where some field labels were not translatable in the event editor.

## 3.3.1 - 2021-06-16

### Fixed
- Fixed a bug where GraphQL support did not work with regular fields.
- Fixed a bug where the Site dropdown menu for the CP Month/Week/Day views would not filter out sites without calendars.
- Fixed a bug where sites with PostgreSQL could fail while running the update migration.
- Fixed a bug where the "Install Demo Templates" banner would re-appear after updates.

## 3.3.0 - 2021-05-26

> {warning} Calendar 3.3+ introduces support for Project Config on calendar settings and layouts. This means that if you have the `allowAdminChanges` Craft config setting set to `false`, that environment will no longer be able to add or modify calendars.

### Added
- Added support for GraphQL.
- Added support for Project Config on calendar settings and layouts.
- Added a Time Format setting to optionally override formatting of times in the Calendar control panel for all users.
- Added the ability to duplicate calendars.
- Added ability to set/change the status of multiple events from the CP Event index page.

### Fixed
- Fixed a bug where using the quick create event feature for an event that belongs to a calendar that is NOT enabled for the primary Craft site would not work.
- Fixed a bug where creating new events using the "New Event" dropdown from the CP Month/Week/Day views for calendars that don't have the primary Craft site enabled would run into issues.
- Fixed a bug where not specifying the `FREQ` setting for Calendar Feed Me mapping would cause the import to fail.
- Fixed a bug where saving and continuing a calendar would give a "Request contained an invalid body param" error.
- Fixed a bug where "Slug" was missing from the column options in the CP Events list index view.

## 3.2.1 - 2021-02-25

### Fixed
- Fixed a bug where ICS fields were not selectable from the custom field layout for each calendar.
- Fixed a bug where the Feed Me integration would not work smoothly in some cases with repeating events.
- Fixed a bug where the Feed Me integration might error when using relationship fields.

## 3.2.0 - 2021-02-11

### Added
- Added official support for importing data to Calendar events via the Craft Feed Me plugin.

## 3.1.0 - 2021-01-28

### Changed
- Updated the file structure of the Calendar plugin and updated Resources areas to show latest support options, etc.

## 3.0.15 - 2020-11-24

### Fixed
- Fixed a bug where the front end Guest Access feature could error in some cases.

## 3.0.14 - 2020-10-23

### Added
- Added `previousDateLocalized` and `nextDateLocalized` property as a more reliable replacement for `previousDate` and `nextDate` when needing to use `|date` filter on `month`/`week`/`day` objects to display translatable dates in calendar views.

### Fixed
- Fixed a bug where Live Preview was not working correctly for non-Calendar fields in Craft 3.5+.

## 3.0.13 - 2020-10-06

### Fixed
- Fixed a bug where the Occurrences object's default was not loading correctly for some recurring events.
- Fixed a bug where the Events CP index could trigger errors after upgrading from Craft 2 for installs that use database table prefixes.
- Fixed a bug where calendars on single-site installs were not taking into account the event enabled/disabled state in calendar site settings when creating new events.

## 3.0.12 - 2020-08-19

### Added
- Added a datepicker to the CP Month/Week/Day views to allow for much quicker navigating to months/weeks/days in the distant past or future.
- Added ability to set 5 and 10 minute time picker increments in addition to the previous 15, 30 and 60 minute increments.

### Fixed
- Fixed a bug where manually editing an end time was not possible at times.
- Fixed a bug where Calendar event elements could not be reordered inside the element fieldtype.

## 3.0.11 - 2020-07-29

### Fixed
- Fixed an issue where creating and editing events would trigger a deprecation notice about `enabledForSite`.

## 3.0.10 - 2020-07-24

### Changed
- Updated Calendar field layouts to now include support for Craft 3.5+ layout column improvements.

### Fixed
- Fixed some compatibility issues with Craft 3.5+.

## 3.0.9 - 2020-07-17

### Fixed
- Fixed a bug where Calendar was no longer compatible with PHP 7.0.

## 3.0.8 - 2020-07-14

### Fixed
- Fixed a bug where saving events in some time formats would error about the Post Date.

## 3.0.7 - 2020-07-08

### Fixed
- Fixed a bug where the 3.0.5 Post Date migration would fail for sites with a custom table prefix.

## 3.0.6 - 2020-07-08

### Fixed
- Fixed a bug where attempting to filter event results on `postDate` in front end templates was not working.
- Fixed a bug where the 3.0.5 Post Date migration would fail for PostgreSQL users.

## 3.0.5 - 2020-07-06

### Fixed
- Fixed a bug where Post Dates were not being recorded correctly for events.

## 3.0.4 - 2020-06-04

### Added
- Added `./craft calendar/events/resave` console command for the ability to resave all Calendar events. Most of the arguments available to `resave/entries` are available too, so if you need to also update the Craft Search Index, be sure to add `--update-search-index`.

### Changed
- Updated ICS subscriptions to allow passing of `site=siteHandle` into the URL to specify a certain site's translation of the data.

### Fixed
- Fixed a bug where some CP Month/Week/Day views didn't work correctly with Craft 3.4.18+ update to jQuery.
- Fixed a bug where saving "late night" events that overflow into the next day might not load correctly in the UI when editing.
- Fixed a bug where clicking the EDIT button inside the CP Month/Week/Day views on an event was not being linked correctly to include the site handle.

## 3.0.3 - 2020-04-28

### Fixed
- Fixed a bug where pagination and element results count was not displaying on CP Events index page.
- Fixed a bug where adding multi-day events to FullCal JS demo template were not displaying correctly when first added.
- Fixed a bug where creating new events that started late at night and needed to end after midnight were not correctly being accounted for.
- Fixed a bug where the main asset bundle wasn't loaded for action requests anymore.

## 3.0.2 - 2020-02-21

### Added
- Added `dateLocalized` property as a more reliable replacement for `date` when needing to use `|date` filter on `month`/`week`/`day` objects to display translatable date headings or highlight 'today' in calendar views.

### Fixed
- Fixed a bug where `startDateLocalized` and `endDateLocalized` were not working correctly.

## 3.0.1 - 2020-02-20

### Fixed
- Fixed a bug where some timezones would see incorrect behaviour with Month/Week/Day template functions.

## 3.0.0 - 2020-02-04

> {warning} This major version introduces editions support ('Lite' edition introduced - existing customers 'Standard' licenses become 'Pro' licenses) and requires Craft 3.4+ as well. Please ensure you have a recent database backup, and we recommend you test the update on a local/staging environment before updating your production server. [Please follow the upgrading guide available here](https://docs.solspace.com/craft/calendar/v3/setup/updating-calendar-2/)!

### Added
- Added Lite edition for Calendar for simpler setups. The key differences are no ICS export/subscriptions, repeating rules, dashboard widgets and renaming of plugin name.
- Added ability to group a list of upcoming events by day, week or month, and display a heading for each.
- Added ability to show a list of upcoming events, but only display one (or a specified amount) of the next upcoming recurrences for repeating events, instead of all available ones.
- Added setting to disable (hide) the repeat rule options per calendar when editing/creating events.
- Added a 'Calendars' fieldtype, which allows for relating an entire calendar (ID) to other Craft elements.
- Added a setting that allows you to force a first day of week (overriding anything else in current locale-based behavior) for all users.
- Added ability to rename the plugin (Pro).

### Changed
- Overhauled the Create/Edit event UI to be more intuitive and also match Craft 3.4 styling.
- Updated dashboard widgets to be able to display data from other Craft sites, not just the current site.
- Improved demo templates to be a bit cleaner and easier to understand.

### Fixed
- Fixed a bug where the "Restrict users to editing their own events only?" feature was not working.
- Fixed a bug where if you use the Select Dates repeat rule and there's a required field that is empty, when you attempt to save the event, it'll return a hard error.
- Fixed a bug where clicking on any day number in the mini calendar in CP Month/Week/Day views and Dashboard Widget return an `Invalid data received for parameter "month".` error.
- Fixed a bug where using the 'Save and continue editing' option while creating a new event would advance to a different Site instead of staying on the current one.
- Fixed various IE11 display issues.

## 2.0.25 - 2019-10-30

### Changed
- Updated all Calendar CP page headings to be cleaner (removal of `Calendar: `, etc) and translatable.
- Updated the plugin icon.

### Fixed
- Fixed a bug where the Craft 3.2+ Element Export feature on Events index page would error.
- Fixed a bug where Calendar event data was not being included for all Sites in the Craft search index.
- Fixed a bug where including a Calendar Event field type in another Craft element CP index page's visible columns would error.
- Fixed a bug where the Calendar Event field type in another Craft element CP index page would only display 1 related event.
- Fixed a bug where the `Today` button in Month/Week/Day CP views wasn't translatable.
- Fixed a bug where the `calendar.calendars` function did not work with `orderBy` parameter.

## 2.0.24 - 2019-08-14

### Fixed
- Fixed a bug where ICS export was not exporting correctly for Safari.
- Fixed a bug where ICS subscription URL's were no longer working at all.

## 2.0.23 - 2019-08-13

### Fixed
- Fixed a bug where ICS export was not working correctly when `devMode` was disabled.

## 2.0.22 - 2019-07-31

### Fixed
- Fixed a bug where newly created events were not respecting the default site status setting in each calendar.
- Fixed a bug where events that were disabled couldn't be deleted from inside the edit event page.

## 2.0.21 - 2019-07-26

### Changed
- Updated `carbon` dependency to `^1.22.1|^2.19` for better compatibility with other plugins, and to reduce the chances of seeing deprecation notice.
- Updated event fetching to prevent from crashing when events have invalid dates.

### Fixed
- Fixed a bug in the database relation for the Calendar record.
- Fixed a bug where the developer event names were wrong for the Calendars and Events service files.

## 2.0.20 - 2019-05-14

### Changed
- Updated plugin icon.

### Fixed
- Fixed a bug where date pickers in the Create/Edit event CP page were not respecting the Week Start Day setting.
- Fixed a bug where Settings area in CP was still visible when the `allowAdminChanges` setting is disabled for Project Config.
- Fixed a bug where users/groups could still delete events in calendars they don't have permission to.

## 2.0.19 - 2019-04-15

### Fixed
- Fixed a bug where the `occurrences` object date ranges were not working correctly with events using the Select Dates repeat rule type.
- Fixed a bug where Calendar would hard error for events attempting to be created without times.
- Fixed a bug where events couldn't be ordered by `RAND()`.

## 2.0.18 - 2019-04-05

### Fixed
- Fixed a bug where events that started early in day but repeated daily and ended on a specific date would error due to timezone issues.
- Fixed a bug where an error would be triggered by Postgres when creating an Upcoming Events widget.
- Fixed a bug where demo templates were not correctly handling multi-day all-day events in the Month view.

## 2.0.17 - 2019-03-13

### Fixed
- Fixed a bug where the Share button token feature was not working on disabled events for logged out users.
- Fixed a bug where the CP Month/Week/Day views were not correctly adjusting exclude dates when dragging and dropping events to different days.

## 2.0.16 - 2019-02-26

### Changed
- Improved Calendar for better compatibility with other third party plugins such as Smart Maps.

### Fixed
- Fixed a bug where 'today' would highlight the wrong date in some edge cases in CP Month/Week/Day views.
- Fixed a bug where events were not able to be restored (from soft delete) in Craft 3.1+.
- Fixed a bug where upgrading from Craft 2 to Craft 3 version of Calendar could possibly trigger an error in the `AddIcsTimezoneToCalendar` migration.
- Fixed a bug where dragging and dropping events in CP Month/Week/Day views skipping a month in some edge cases in Craft 3.1+.
- Fixed a bug where saving recurring events with multiple sites enabled could cause an issue if the event is far enough in the future.

## 2.0.15 - 2019-02-06

### Fixed
- Fixed a bug where dragging and dropping events in CP Month/Week/Day views weren't working correctly (would shuffle by several days) in Craft 3.1+.

## 2.0.14 - 2019-01-30

### Fixed
- Fixed a bug where the mini calendar and date pickers in Month/Week/Day CP views was not respecting the 'First Day of Week' user account setting.
- Fixed some potential visual issues in create/edit event CP page.

## 2.0.13 - 2019-01-22

### Fixed
- Fixed a bug where Live Preview was not working correctly in Craft 3.0.
- Fixed a bug where Craft 2 to 3 migration was incorrectly migrating the Calendar Event Element type.

## 2.0.12 - 2018-12-28

### Changed
- Updated Demo Templates installer to be compatible with Craft 3.1.
- Updated Live Preview feature to be compatible with Craft 3.1.

### Fixed
- Fixed a bug where pagination was not working reliably for `calendar.events`.
- Fixed a bug where editing events with Select Dates repeat rule via front end could trigger some errors or was showing blank.

## 2.0.11 - 2018-12-13

### Changed
- Updated the Full Calendar JS demo templates to have a limit of 500 events to allow websites with many events to work more reliably by default.

### Fixed
- Fixed a bug where `status: null` was not working for displaying disabled events for `calendar.event`.
- Fixed a bug where `firstDay` parameter was not working correctly for front end templating.
- Fixed a bug where pagination was not working at all for `calendar.events`. An upcoming update will include a fix where pagination may show extra pages in some cases.
- Fixed a bug where exclusions might not save reliably in some cases.

## 2.0.10 - 2018-11-08

### Changed
- Updated demo templates to use Bootstrap 4.1 and made some general improvements.
- Updated event validation to no longer allow multi-day events to span longer than 365 days to prevent performance issues.

### Fixed
- Fixed a bug where editing events on the front end with Select Dates rule enabled would result in an error.
- Fixed a bug where the `.one()` method was not working correctly for Event query.

## 2.0.9 - 2018-11-01

### Changed
- Updated demo templates approach for viewing individual recurrences to validate that the date segments in URL match against an available recurrence.

### Fixed
- Fixed a bug where `startDateLocalized|date()` was not displaying the correct date when viewing recurrences.
- Fixed a bug where the `occurrenceDate` parameter was not working (was originally named `targetDate` - aliased now).

## 2.0.8 - 2018-10-17

### Fixed
- Fixed a bug where the CP Events list page would not load because of an accidental reference to Freeform.

## 2.0.7 - 2018-10-17

### Added
- Added `timezone` parameter for `calendar.export` function, allowing users to simulate a localized timezone, more-so as a workaround for Google Calendar not correctly supporting floating timezones.

### Changed
- Updated Events list CP page to only show available calendars when switching Sites, and to always append Site handle in URL when creating new events.

### Fixed
- Fixed a bug where CP and front end templates (month/week/day functions) were not localizing correctly for today's date.
- Fixed a bug where the End Repeat on Date input was incorrectly localizing the selected date when editing events.
- Fixed a bug where disabling the "Display Mini Calendar" setting for Calendar Month/Week/Day CP views would gives a JS error on those pages.
- Fixed a bug where CP Month/Week/Day views were looking for `jquery.qtip.min.map` and resulted in a JS error.
- Fixed a bug where CP Month/Week/Day views were not loading correctly if Fruit Studios Linkit fields were being used.
- Fixed a bug where querying manually for a list of events in a month was not always including all events that overlapped before the current month.

## 2.0.6 - 2018-09-06

### Fixed
- Fixed a bug where the `readableRepeatRule` was using the currently viewed occurrence of the event as the "starting from..." date, and not the original main start date of the event.
- Fixed a bug where the list of occurrences (`event.occurrences`) was being incorrectly incremented based on the currently viewed occurrence and the number of "times" it's supposed to repeat.
- Fixed a bug where the list of Select Dates recurrences in CP Edit event view was displaying the previous day when going back to edit an event.
- Fixed a bug where the Share button in CP Create/Edit event view was not generating a token in URL for disabled events.
- Fixed a bug where Live Preview template was not correctly showing all date formatting options correctly.
- Fixed a bug where Live Preview template was not displaying at all when the Select Dates repeat rule was used.
- Fixed a bug where the `simplifiedRepeatRule` property was not parsing as anything.
- Fixed a bug where required fields were not being validated when creating/editing events (in main create/edit CP page).

## 2.0.5 - 2018-07-26

### Fixed
- Fixed a bug where disabled events would error when being viewed/edited.
- Fixed a bug where Guest access for submitting events on front end was broken.
- Fixed a bug where Live Preview was not correctly showing some repeat rule options.

## 2.0.4 - 2018-07-04

### Added
- Added `endsBefore`, `endsBeforeOrAt`, `startsAfter` and `startsAfterOrAt` parameters to `calendar.events` function, for more flexibility to narrow down results.

### Fixed
- Fixed a bug where editing events would display a localized time in time pickers for start and end dates in recent versions of Craft.
- Fixed a bug where events with Select Dates rule were not having selected dates show up in calendars.
- Fixed a bug where the `rangeEnd` parameter was not correctly setting end time to `23:59:59`.
- Fixed a bug where dragging and dropping disabled events in CP Month/Week/Day views was not working.
- Fixed a bug where the Calendar 1.x to 2.x (Craft 2.x to 3.x) migration was not correctly fully migrating the Calendar fieldtype.

## 2.0.3 - 2018-06-12

### Changed
- Updated Demo Templates routes to be extension agnostic (no longer specifically include `.html` in route path).

### Fixed
- Fixed a bug where default start times would show a localized time when creating new events.
- Fixed a bug where excluding multiple calendar ID's in the `calendar.calendars` function would not work.
- Fixed a bug where the CP Events list page was not displaying status indicators.
- Fixed a bug where Demo Templates would strip dashes from specified URI path.

## 2.0.2 - 2018-06-05

### Added
- Added `startsBefore`, `endsAfter`, `startsBeforeOrAt`, and `endsAfterOrAt` parameters to `calendar.events` function, for more flexibility to narrow down results.

### Changed
- Updated Symfony dependencies to avoid conflicting with other plugins.

### Fixed
- Fixed a bug where the Calendar 1.x to 2.x (Craft 2.x to 3.x) migration was not migrating the Calendar fieldtype for elements.
- Fixed a bug where the Demo Templates installer would install duplicate routes if they already existed.
- Fixed a bug where searching on events in the control panel was not always reliable and would sometimes error.
- Fixed a bug where the EventQuery would not process negative limits properly.

## 2.0.1 - 2018-05-16

### Fixed
- Fixed a bug where the Event UI dates and times were being localized while editing an existing event in control panel.
- Fixed a bug where switching the Site selector while creating a new event would use the wrong CP URL path.

## 2.0.0 - 2018-05-15

### Changed
- Nothing to report here, other than that Calendar is now officially out of beta!

## 2.0.0-beta.10 - 2018-05-03

### Added
- Added `startDateLocalized` and `endDateLocalized` workaround properties to Event object for use with `|date` filter, which is compatible with translations.

### Fixed
- Fixed a bug where deleting calendars would not work.
- Fixed a bug where adding an Author column in Events list in CP would error.
- Fixed a bug where references to `dateRangeStart` and `dateRangeEnd` parameters would not work because they were renamed to `rangeStart` and `rangeEnd` for Calendar 2. They are now aliased so both ways work for legacy.
- Fixed a bug where the Calendar fieldtype (for relating events to Craft Entries) wouldn't let you reorder the events in the list (if you have more than 1).
- Fixed a bug where the Start Date and End Date columns in the Events list in CP incorrectly showed localized dates/times.
- Fixed a bug where Calendar's `get userID` could potentially conflict with other plugins.
- Fixed a bug where editing Sites could trigger a Calendar error.

## 2.0.0-beta.9 - 2018-04-04

### Fixed
- Fixed a bug where Calendar would error about `Client` constant in Craft 3.0.0 GA release, as the Client edition was removed without warning.

## 2.0.0-beta.8 - 2018-04-03

### Fixed
- Fixed a bug where sorting events in control panel by Post Date would error.
- Fixed several visual bugs in control panel.

## 2.0.0-beta.7 - 2018-03-26

### Fixed
- Updated Calendar to work with PostgreSQL.
- Fixed a bug where Calendar events were not routing correctly.
- Fixed a bug where some translations were missing in event creation UI.

## 2.0.0-beta.6 - 2018-03-20

### Fixed
- Actually added Calendar 1.x to 2.x (Craft 2.x to 3.x) migration path.
- Fixed a bug where Live Preview would show duplicates of some Calendar fields if the calendar layout didn't have any custom fields assigned to it.
- Fixed a bug where the `calendar.events` function was localizing date ranges.
- Fixed a bug where translations were not correctly being rendered in some areas.
- Fixed a bug where reinstalling Demo Templates would generate extra duplicate routes.
- Fixed a bug where Calendar CP would not respect non-US date formatting.
- Fixed a bug where adding new Sites wouldn't populate the necessary event and calendar sites tables.

## 2.0.0-beta.5 - 2018-03-19

### Fixed
- Added Live Preview functionality back.
- Added Calendar 1.x to 2.x (Craft 2.x to 3.x) migration path.
- Fixed a bug where the Calendar Event fieldtype was not available.
- Fixed a bug where the Agenda widget would visually allow you to drag and drop events (locked now).
- Fixed a bug where the Agenda widget would not correctly display all day and multi-day events.
- Fixed some deprecation errors with dashboard widgets.
- Fixed a bug where Quick Creating events with title format option was not working correctly.
- Fixed a bug where Events function wasn't correctly including multi-day events.
- Fixed a bug where translations were not being loaded.

## 2.0.0-beta.4 - 2018-03-15

### Fixed
- Added back all Calendar widgets.
- Fixed a bug where custom fields were not displaying in the Calendar CP area and on front end `calendar.events` function.
- Fixed a bug where events could not be sorted by calendar name in CP Events list.
- Fixed a bug where the 'Share this calendar' button for ICS subscriptions was not working inside CP.
- Fixed a bug where custom fields were not being included in ICS exports.

## 2.0.0-beta.3 - 2018-03-14

### Fixed
- Fixed a bug where the `calendar.events` function was not correctly filtering events by start and end date ranges.
- Fixed a bug where the Events service was calling `site` instead of `siteId`.
- Fixed a bug where CP Month/Week/Day views where events that were disabled for some sites were still being included when filtering by those sites.
- Fixed a bug where the Quick Create events feature in CP Month/Week/Day views was not correctly creating slugs.

## 2.0.0-beta.2 - 2018-03-13

### Fixed
- Fixed a bug where the `calendar.events` function was not displaying events in order.
- Fixed a bug where the `calendar.month` function was not prioritizing multi-day events to be displayed first (to improve overall display of month view).
- Fixed a bug where the time picker was showing behind the Quick Create feature in CP Month/Week/Day views.
- Fixed a bug where Calendar wouldn't work correctly with sites using database table prefixes.
- Fixed a bug where the Quick Create feature would not work with title format option.
- Fixed a bug where URI and slug generation was not working correctly.
- Fixed a bug where the 'Enabled for Site' toggle was missing on Event Create/Edit view.
- Fixed a bug where the `calendar.events` function was not ordering events correctly.
- Fixed a bug where the `calendar.events` function would display an error when filtering with a calendar handle and searching.
- Fixed a bug where an error would show when attempting to edit events on the front end templates.

## 2.0.0-beta.1 - 2018-03-09

### Added
- Added compatibility for Craft 3.x.
