<?php

namespace Solspace\Calendar\Bundles\Mcp;

use craft\mcp\attributes\RequiresPermission;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\ToolAnnotations;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Library\Scheduling\BookingSpam;

final class BookingSpamTools
{
    #[McpTool(name: 'calendar.bookings.spam', description: 'List quarantined booking requests and the reason they were flagged. Customer contact details, notes, and submitted field values are excluded.', annotations: new ToolAnnotations(readOnlyHint: true))]
    #[RequiresPermission('accessCp')]
    #[RequiresPermission('accessPlugin-calendar')]
    public function spam(string $site, string $calendar, int $page = 1): array
    {
        $user = Access::user();
        $resource = Access::calendar($user, Access::site($user, $site), $calendar, scheduling: true);
        $result = (new BookingSpam())->page([$resource->id], '', max(1, $page));
        $zone = new \DateTimeZone($resource->getSchedulingSettings()->timezone);
        $result['rows'] = array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'start' => $row['startDate']->setTimezone($zone)->format(\DATE_ATOM),
            'end' => $row['endDate']->setTimezone($zone)->format(\DATE_ATOM),
            'dateCreated' => $row['dateCreated']->format(\DATE_ATOM),
            'reason' => $row['reason'],
        ], $result['rows']);

        return $result;
    }

    /** @param int[] $spamIds IDs of 1–50 quarantined requests in this resource. */
    #[McpTool(name: 'calendar.bookings.review-spam', description: 'Preview restoring quarantined bookings to Requests or permanently discarding them. Repeat with the confirmation token to apply. One request can be restored with a replacement time.')]
    #[RequiresPermission('accessCp')]
    #[RequiresPermission('accessPlugin-calendar')]
    public function review(string $site, string $calendar, array $spamIds, string $action, ?string $replacementStart = null, ?string $confirmationToken = null): array
    {
        $user = Access::user();
        $site = Access::site($user, $site);
        $resource = Access::calendar($user, $site, $calendar, scheduling: true);
        if (!\in_array($action, ['restore', 'discard'], true)) {
            throw new ToolCallException('Choose restore or discard.');
        }
        $restore = 'restore' === $action;
        if (!Calendar::getInstance()->bookings->can($resource, $restore ? 'create' : 'delete', $user)) {
            throw new ToolCallException('You do not have permission for this spam action.');
        }
        if (!$spamIds || \count($spamIds) > BookingSpam::PAGE_SIZE || array_filter($spamIds, static fn ($id) => !\is_int($id) || $id < 1)) {
            throw new ToolCallException('Select between 1 and 50 quarantined request IDs.');
        }
        $ids = array_values(array_unique($spamIds));
        if (null !== $replacementStart && (!$restore || 1 !== \count($ids))) {
            throw new ToolCallException('A replacement time is available when restoring one request.');
        }
        $replacement = null === $replacementStart ? null : Input::instant($replacementStart);
        $spam = new BookingSpam();
        $rows = $spam->find($ids, [$resource->id]);
        if (\count($rows) !== \count($ids)) {
            throw new ToolCallException('One or more quarantined requests are unavailable for this resource.');
        }

        $preview = ['spamIds' => array_map('intval', array_column($rows, 'id')), 'action' => $action, 'replacementStart' => $replacementStart];

        return Review::run('booking-spam', [$site->id, $resource->uid, $action, $replacementStart, $rows], $preview, $confirmationToken, static function () use ($rows, $restore, $replacement, $spam): array {
            $completedIds = $errors = [];
            foreach ($rows as $row) {
                $success = $restore ? null === $spam->restore($row, $replacement) : $spam->discard($row);
                if ($success) {
                    $completedIds[] = (int) $row['id'];
                } else {
                    $errors[] = ['spamId' => (int) $row['id'], 'message' => 'Could not process this quarantined request. Check its availability and current state.'];
                }
            }

            return ['completedIds' => $completedIds, 'errors' => $errors];
        });
    }
}
