<?php

namespace Solspace\Calendar\Library\Scheduling;

use craft\db\Query;
use craft\db\Table;
use craft\elements\User;
use craft\helpers\Db;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Booking;
use Solspace\Calendar\Models\CalendarModel;
use Solspace\Calendar\Records\CalendarRecord;
use yii\db\Expression;
use yii\web\ConflictHttpException;

final class BookingData
{
    public const MAX_RETENTION_DAYS = 36500;

    public const BATCH_SIZE = 100;

    public static function canUse(User $user): bool
    {
        return Calendar::getInstance()->isPro()
            && $user->can('accessCp')
            && $user->can('accessPlugin-calendar')
            && $user->can(Calendar::PERMISSION_BOOKING_DATA);
    }

    public static function canAccess(User $user, CalendarModel $resource, bool $erase = false): bool
    {
        if (!self::canUse($user) || !Calendar::getInstance()->bookings->can($resource, $erase ? 'delete' : 'view', $user)) {
            return false;
        }
        if (\Craft::$app->getIsMultiSite()) {
            $siteIds = array_keys($resource->getSiteSettings());
            if (!$siteIds) {
                return false;
            }
            foreach ($siteIds as $siteId) {
                $site = \Craft::$app->getSites()->getSiteById($siteId);
                if (!$site || !$user->can('editSite:'.$site->uid)) {
                    return false;
                }
            }
        }

        return true;
    }

    /** @return array{bookings: int[], quarantine: int[]} */
    public static function selection(int $calendarId, string $email): array
    {
        return [
            'bookings' => self::customerIds(self::bookings(), $calendarId, $email, 'b'),
            'quarantine' => self::customerIds(self::quarantine(), $calendarId, $email, 'q'),
        ];
    }

    /** @return array<int, array{bookingCount: int, spamCount: int}> */
    public static function lookup(array $calendarIds, string $email): array
    {
        if (!$calendarIds) {
            return [];
        }

        $matches = [];
        foreach (['b' => [self::bookings(), 'bookingCount'], 'q' => [self::quarantine(), 'spamCount']] as $alias => [$query, $count]) {
            $rows = $query->select([$alias.'.calendarId', $alias.'.customerEmail'])
                ->where(self::customer($calendarIds, $email, $alias))
                ->each()
            ;
            foreach ($rows as $row) {
                if (mb_strtolower($row['customerEmail']) !== $email) {
                    continue;
                }
                $id = (int) $row['calendarId'];
                $matches[$id] ??= ['bookingCount' => 0, 'spamCount' => 0];
                ++$matches[$id][$count];
            }
        }

        return $matches;
    }

    public static function snapshot(array $selection): string
    {
        return hash('sha256', json_encode($selection, \JSON_THROW_ON_ERROR));
    }

    public static function export(CalendarModel $resource, string $email): array
    {
        $selection = self::selection($resource->id, $email);
        $rows = [];
        $bookings = $selection['bookings']
            ? Booking::find()->status(null)->trashed(null)->calendarId($resource->id)->id($selection['bookings'])->orderBy(['elements.id' => \SORT_ASC])->all()
            : [];
        foreach ($bookings as $booking) {
            if (mb_strtolower($booking->customerEmail) !== $email) {
                continue;
            }
            $data = $booking->getRecordData();
            unset($data['statusChangedByName'], $data['statusChangedById']);
            $activity = array_map(static function (array $row): array {
                unset($row['data']['actor'], $row['data']['previous']['resource'], $row['data']['current']['resource']);
                $row['dateCreated'] = $row['dateCreated']->format(\DATE_ATOM);

                return $row;
            }, BookingActivity::forBooking($booking->id));
            $rows[] = $data + [
                'trashed' => $booking->trashed,
                'createdAtUtc' => Db::prepareDateForDb($booking->dateCreated),
                'updatedAtUtc' => Db::prepareDateForDb($booking->dateUpdated),
                'customFields' => $booking->getSerializedFieldValues(),
                'activity' => $activity,
            ];
        }
        $quarantine = self::quarantine()->select(['q.id', 'q.customerSiteId', 'q.customerName', 'q.customerEmail', 'q.notes', 'q.startDate', 'q.endDate', 'q.dateCreated', 'q.reason', 'q.fields'])
            ->where(self::customer($resource->id, $email, 'q'))->andWhere(['q.id' => $selection['quarantine']])->orderBy(['q.id' => \SORT_ASC])->all()
        ;
        $quarantine = array_values(array_filter($quarantine, static fn (array $entry): bool => mb_strtolower($entry['customerEmail']) === $email));
        foreach ($quarantine as &$entry) {
            $entry['fields'] = json_decode($entry['fields'], true, flags: \JSON_THROW_ON_ERROR);
        }

        return [
            'calendar' => $resource->handle,
            'exportedAtUtc' => gmdate(\DATE_ATOM),
            'bookings' => $rows,
            'quarantine' => $quarantine,
        ];
    }

    /** Permanently remove only the reviewed selection from this calendar. */
    public static function erase(CalendarModel $resource, string $email, string $snapshot): int
    {
        $initial = self::selection($resource->id, $email);
        if (self::snapshot($initial) !== $snapshot) {
            throw self::changed();
        }

        return BookingSelection::locked($initial['bookings'], static function () use ($resource, $email, $snapshot, $initial): int {
            self::lockQuarantine($initial['quarantine']);
            if (self::snapshot(self::selection($resource->id, $email)) !== $snapshot) {
                throw self::changed();
            }

            foreach ($initial['bookings'] as $id) {
                $booking = self::booking($id, $resource->id);
                if (!$booking || mb_strtolower($booking->customerEmail) !== $email || !\Craft::$app->getElements()->deleteElement($booking, true)) {
                    throw self::changed();
                }
            }
            if ($initial['quarantine']) {
                $deleted = \Craft::$app->getDb()->createCommand()->delete(BookingSpam::TABLE, [
                    'and', ['id' => $initial['quarantine']], self::customer($resource->id, $email),
                ])->execute();
                if ($deleted !== \count($initial['quarantine'])) {
                    throw self::changed();
                }
            }

            return \count($initial['bookings']) + \count($initial['quarantine']);
        });
    }

    public static function expiredIds(int $days, \DateTimeImmutable $now, int $afterId = 0): array
    {
        if ($days < 1 || $days > self::MAX_RETENTION_DAYS || !Calendar::getInstance()->isPro()) {
            return [];
        }

        return self::ids(
            self::expired(self::retentionCutoff($days, $now))->andWhere(['>', 'b.id', $afterId])->limit(self::BATCH_SIZE),
            'b.id',
        );
    }

    public static function retentionCutoff(int $days, \DateTimeImmutable $now): \DateTimeImmutable
    {
        return $now->setTimezone(new \DateTimeZone('UTC'))->modify('-'.$days.' days');
    }

    public static function preview(\DateTimeImmutable $cutoff): iterable
    {
        return self::previewQuery($cutoff)->each();
    }

    public static function previewPage(\DateTimeImmutable $cutoff, int $offset, int $limit, bool $includeDetails = false): array
    {
        $query = self::previewQuery($cutoff);
        if ($includeDetails) {
            $query->addSelect(['b.customerName', 'b.customerEmail', 'b.startDate', 'calendarName' => 'c.name']);
        }

        return $query->offset($offset)->limit($limit)->all();
    }

    public static function previewCount(\DateTimeImmutable $cutoff): int
    {
        return (int) self::expired($cutoff)->count();
    }

    public static function previewCutoff(mixed $value): ?\DateTimeImmutable
    {
        if (!\is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
            return null;
        }

        $cutoff = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, new \DateTimeZone('UTC'));

        return $cutoff && $cutoff->format('Y-m-d') === $value && $cutoff <= new \DateTimeImmutable()
            ? $cutoff
            : null;
    }

    /** @return array{erased: int, skipped: int} */
    public static function purge(int $days, \DateTimeImmutable $now): array
    {
        ['erased' => $erased, 'skipped' => $skipped] = self::purgeBatch($days, $now);

        return compact('erased', 'skipped');
    }

    /** @return array{erased: int, skipped: int, nextAfterId: ?int} */
    public static function purgeBatch(int $days, \DateTimeImmutable $now, int $afterId = 0): array
    {
        $ids = self::expiredIds($days, $now, $afterId);
        $erased = $skipped = 0;
        $cutoff = self::retentionCutoff($days, $now);
        foreach ($ids as $id) {
            $deleted = BookingSelection::locked([$id], static function () use ($id, $cutoff): bool {
                if (!self::expired($cutoff)->andWhere(['b.id' => $id])->exists()) {
                    return false;
                }
                $booking = self::booking($id);

                return $booking && \Craft::$app->getElements()->deleteElement($booking, true);
            });

            if ($deleted) {
                ++$erased;
            } else {
                ++$skipped;
            }
        }

        $nextAfterId = \count($ids) === self::BATCH_SIZE ? end($ids) : null;

        return compact('erased', 'skipped', 'nextAfterId');
    }

    private static function previewQuery(\DateTimeImmutable $cutoff): Query
    {
        return self::expired($cutoff)
            ->select(['b.id', 'b.calendarId', 'calendarHandle' => 'c.handle', 'b.bookingStatus', 'b.endDate', 'e.dateUpdated', 'e.dateDeleted'])
            ->leftJoin(['c' => CalendarRecord::TABLE], '[[c.id]] = [[b.calendarId]]')
            ->orderBy(['b.id' => \SORT_ASC])
        ;
    }

    private static function expired(\DateTimeImmutable $cutoff): Query
    {
        $date = Db::prepareDateForDb($cutoff);

        return self::bookings()->where(['and', ['<=', 'b.endDate', $date], ['<=', 'e.dateUpdated', $date]]);
    }

    private static function booking(int $id, ?int $calendarId = null): ?Booking
    {
        $query = Booking::find()->id($id)->status(null)->trashed(null);
        if (null !== $calendarId) {
            $query->calendarId($calendarId);
        }

        return $query->one();
    }

    private static function bookings(): Query
    {
        return (new Query())->from(['b' => Booking::TABLE])->innerJoin(['e' => Table::ELEMENTS], '[[e.id]] = [[b.id]]');
    }

    private static function quarantine(): Query
    {
        return (new Query())->from(['q' => BookingSpam::TABLE]);
    }

    private static function ids(Query $query, string $column): array
    {
        return array_map('intval', $query->select($column)->orderBy([$column => \SORT_ASC])->column());
    }

    private static function customerIds(Query $query, int $calendarId, string $email, string $alias): array
    {
        $rows = $query->select([$alias.'.id', $alias.'.customerEmail'])
            ->where(self::customer($calendarId, $email, $alias))->orderBy([$alias.'.id' => \SORT_ASC])->all()
        ;
        // Some database collations equate more than letter case.
        $matches = array_filter($rows, static fn (array $row): bool => mb_strtolower($row['customerEmail']) === $email);

        return array_map('intval', array_column($matches, 'id'));
    }

    private static function customer(array|int $calendarId, string $email, string $alias = ''): array
    {
        $prefix = '' === $alias ? '' : $alias.'.';

        return ['and', [$prefix.'calendarId' => $calendarId], ['=', new Expression('LOWER([['.$prefix.'customerEmail]])'), $email]];
    }

    private static function lockQuarantine(array $ids): void
    {
        $db = \Craft::$app->getDb();
        if ($ids && \in_array($db->getDriverName(), ['mysql', 'pgsql'], true)) {
            $command = self::quarantine()->select('id')->where(['id' => $ids])->orderBy(['id' => \SORT_ASC])->createCommand($db);
            $db->createCommand($command->getSql().' FOR UPDATE', $command->params)->queryColumn();
        }
    }

    private static function changed(): ConflictHttpException
    {
        return new ConflictHttpException(Calendar::t('The booking selection changed. Review it again before erasing.'));
    }
}
