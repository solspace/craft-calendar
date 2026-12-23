<?php

namespace Solspace\Calendar\Bundles\Mcp;

use craft\mcp\attributes\RequiresPermission;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\ToolAnnotations;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Booking;
use Solspace\Calendar\Library\Scheduling\BookingActivity;
use Solspace\Calendar\Library\Scheduling\BookingConflictException;
use Solspace\Calendar\Library\Scheduling\BookingNotifications;
use Solspace\Calendar\Library\Scheduling\BookingSelection;
use Solspace\Calendar\Models\BookingNotificationSettings;

final class BookingLifecycleTools
{
    #[McpTool(name: 'calendar.bookings.activity', description: 'Read the activity timeline of an active or trashed booking, including status changes and email delivery outcomes.', annotations: new ToolAnnotations(readOnlyHint: true))]
    #[RequiresPermission('accessCp')]
    #[RequiresPermission('accessPlugin-calendar')]
    public function activity(string $site, string $calendar, int $bookingId, bool $trashed = false, int $limit = 25, int $offset = 0): array
    {
        $user = Access::user();
        $resource = Access::calendar($user, Access::site($user, $site), $calendar, scheduling: true);
        Input::validatePage($limit, $offset);
        if ($bookingId < 1 || !BookingTools::query($resource->id, $trashed)->id($bookingId)->exists()) {
            throw new ToolCallException('Booking is unavailable for this resource.');
        }

        [$rows, $nextOffset] = Input::page($limit, $offset, BookingActivity::forBooking($bookingId, $limit + 1, $offset));
        $activity = array_map(static function (array $row): array {
            $data = array_intersect_key($row['data'], array_flip(['source', 'actor', 'audience', 'notification', 'outcome']));
            foreach (['previous', 'current'] as $key) {
                if (isset($row['data'][$key])) {
                    // Historical resource names can belong to calendars outside the current selection.
                    $data[$key] = array_intersect_key($row['data'][$key], array_flip(['start', 'end', 'timezone']));
                }
            }

            return ['type' => $row['type'], 'dateCreated' => $row['dateCreated']->format(\DATE_ATOM), ...$data];
        }, $rows);

        return ['activity' => $activity, 'nextOffset' => $nextOffset];
    }

    /** @param int[] $bookingIds IDs of 1–50 bookings in this resource. */
    #[McpTool(name: 'calendar.bookings.trash', description: 'Preview moving one or more bookings to Trash. Confirmed bookings are cancelled and requested bookings are declined. Repeat with the confirmation token to apply. Email is opt-in.')]
    #[RequiresPermission('accessCp')]
    #[RequiresPermission('accessPlugin-calendar')]
    public function trash(string $site, string $calendar, array $bookingIds, ?string $declineReason = null, ?string $cancellationReason = null, bool $sendEmail = false, ?string $confirmationToken = null): array
    {
        return $this->apply($site, $calendar, $bookingIds, 'delete', null, $declineReason, $cancellationReason, $sendEmail, $confirmationToken);
    }

    /** @param int[] $bookingIds IDs of 1–50 trashed bookings in this resource. */
    #[McpTool(name: 'calendar.bookings.restore', description: 'Preview restoring one or more bookings from Trash, keeping their stored booking statuses. Repeat with the confirmation token to apply.')]
    #[RequiresPermission('accessCp')]
    #[RequiresPermission('accessPlugin-calendar')]
    public function restore(string $site, string $calendar, array $bookingIds, ?string $confirmationToken = null): array
    {
        return $this->apply($site, $calendar, $bookingIds, 'restore', null, null, null, false, $confirmationToken);
    }

    /** @param int[] $bookingIds IDs of 1–50 bookings in this resource. */
    #[McpTool(name: 'calendar.bookings.set-status', description: 'Preview setting a status for one or more bookings. Supports requested, confirmed, declined, and cancelled. Repeat with the confirmation token to apply. Configured status notifications apply.')]
    #[RequiresPermission('accessCp')]
    #[RequiresPermission('accessPlugin-calendar')]
    public function setStatus(string $site, string $calendar, array $bookingIds, string $status, ?string $reason = null, ?string $confirmationToken = null): array
    {
        if (!isset(Booking::statusOptions()[$status])) {
            throw new ToolCallException('Choose requested, confirmed, declined, or cancelled.');
        }
        if (null !== $reason && !\in_array($status, [Booking::DECLINED, Booking::CANCELLED], true)) {
            throw new ToolCallException('Reasons apply to declined or cancelled bookings.');
        }

        return $this->apply($site, $calendar, $bookingIds, 'status', $status, Booking::DECLINED === $status ? $reason : null, Booking::CANCELLED === $status ? $reason : null, true, $confirmationToken);
    }

    private function apply(string $site, string $calendar, array $ids, string $action, ?string $status, ?string $declineReason, ?string $cancellationReason, bool $sendEmail, ?string $token): array
    {
        $user = Access::user();
        $site = Access::site($user, $site);
        $resource = Access::calendar($user, $site, $calendar, scheduling: true);
        $service = Calendar::getInstance()->bookings;
        if (!$service->can($resource, $action, $user)) {
            throw new ToolCallException('You do not have permission for this booking action.');
        }
        if (!$ids || \count($ids) > 50 || array_filter($ids, static fn ($id) => !\is_int($id) || $id < 1)) {
            throw new ToolCallException('Select between 1 and 50 booking IDs.');
        }
        $ids = array_values(array_unique($ids));
        sort($ids, \SORT_NUMERIC);

        try {
            $reasons = [
                Booking::DECLINED => BookingSelection::reason(Booking::DECLINED, $declineReason),
                Booking::CANCELLED => BookingSelection::reason(Booking::CANCELLED, $cancellationReason),
            ];
        } catch (\InvalidArgumentException $exception) {
            throw new ToolCallException($exception->getMessage());
        }
        $settings = $resource->getSchedulingSettings();
        $zone = new \DateTimeZone($settings->timezone);
        $notifications = BookingNotificationSettings::fromProjectConfig();
        $trashed = 'restore' === $action;

        $review = static function () use ($ids, $action, $status, $sendEmail, $token, $resource, $site, $service, $settings, $zone, $notifications, $reasons, $trashed): array {
            $bookings = BookingTools::query($resource->id, $trashed)->id($ids)->orderBy(['elements.id' => \SORT_ASC])->all();
            if (\count($bookings) !== \count($ids)) {
                throw new ToolCallException('One or more bookings are unavailable for this resource and action.');
            }
            $records = $changes = [];
            foreach ($bookings as $booking) {
                $previous = $booking->getRecordData();
                $proposed = $status ?? ('delete' === $action ? Booking::statusAfterTrash($booking->bookingStatus) : $booking->bookingStatus);
                $events = BookingNotifications::events(array_replace($previous, ['bookingStatus' => $proposed]), $previous, $trashed);
                $audiences = [];
                if ($sendEmail || $trashed) {
                    foreach (['admin' => $settings->getNotificationEmails(), 'requester' => $booking->customerEmail] as $audience => $recipients) {
                        if ($recipients && $notifications->shouldSend($audience, $events)) {
                            $audiences[] = $audience;
                        }
                    }
                }
                $changes[] = [
                    ...BookingSelection::describe($booking, $zone),
                    'proposedStatus' => $proposed,
                    'proposedTrashed' => 'delete' === $action,
                    'notificationAudiences' => $audiences,
                ];
                $records[] = $previous;
            }

            $intent = [$site->id, $resource->id, $action, $status, $records, $reasons, $sendEmail, $changes, $settings->toArray(), $notifications->templates];

            return Review::run('booking-lifecycle', $intent, ['bookings' => $changes], $token, static function () use ($action, $status, $sendEmail, $service, $bookings, $reasons): array {
                $completedIds = $errors = [];
                foreach ($bookings as $booking) {
                    try {
                        $success = match ($action) {
                            'delete' => $service->moveToTrash($booking, $reasons[Booking::statusAfterTrash($booking->bookingStatus)] ?? null, $sendEmail),
                            'restore' => \Craft::$app->getElements()->restoreElement($booking),
                            'status' => self::saveStatus($booking, $status, $reasons[$status] ?? null),
                        };
                    } catch (BookingConflictException) {
                        $success = false;
                    }

                    if ($success) {
                        $completedIds[] = $booking->id;
                    } else {
                        $errors[] = ['bookingId' => $booking->id, 'message' => 'Could not apply the change. Check the current status and availability.'];
                    }
                }

                return ['completedIds' => $completedIds, 'errors' => $errors];
            });
        };

        return null === $token ? $review() : BookingSelection::locked($ids, $review);
    }

    private static function saveStatus(Booking $booking, string $status, ?array $reason): bool
    {
        if ($status === $booking->bookingStatus) {
            return true;
        }
        $booking->bookingStatus = $status;
        $booking->applyStatusReason($reason);

        return Calendar::getInstance()->bookings->save($booking);
    }
}
