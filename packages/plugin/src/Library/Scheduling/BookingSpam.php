<?php

namespace Solspace\Calendar\Library\Scheduling;

use craft\db\Query;
use craft\helpers\Db;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Booking;
use Solspace\Calendar\Library\SpamProtection\CaptchaResult;

class BookingSpam
{
    public const TABLE = '{{%calendar_booking_spam}}';

    public const PAGE_SIZE = 50;

    public function quarantine(Booking $booking, array $publicValues, CaptchaResult $reason): bool
    {
        $fields = json_encode($publicValues, \JSON_INVALID_UTF8_SUBSTITUTE);
        if (false === $fields || \strlen($fields) > 32768) {
            $booking->addError('bookingCaptchaToken', Calendar::t('Please complete the spam protection check and try again.'));

            return false;
        }

        $data = array_intersect_key($booking->getRecordData(), array_flip(['calendarId', 'customerSiteId', 'startDate', 'endDate', 'customerName', 'customerEmail', 'notes']));
        Db::insert(self::TABLE, $data + ['fields' => $fields, 'reason' => $reason->value]);

        return true;
    }

    public function page(array $calendarIds, string $search, int $page): array
    {
        $query = $this->query($calendarIds);
        if ('' !== $search) {
            $query->andWhere(['or', ['like', 'customerName', $search], ['like', 'customerEmail', $search]]);
        }
        $total = (int) (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min($page, $lastPage);
        $rows = $query->select(['id', 'calendarId', 'customerName', 'customerEmail', 'startDate', 'endDate', 'dateCreated', 'reason'])
            ->orderBy(['dateCreated' => \SORT_DESC, 'id' => \SORT_DESC])
            ->limit(self::PAGE_SIZE)->offset(($page - 1) * self::PAGE_SIZE)->all()
        ;
        $rows = array_map(self::displayRow(...), $rows);

        return ['rows' => $rows, 'page' => $page, 'lastPage' => $lastPage, 'total' => $total];
    }

    public function count(array $calendarIds): int
    {
        return (int) $this->query($calendarIds)->count();
    }

    public function find(array $ids, array $calendarIds): array
    {
        return $this->query($calendarIds)->andWhere(['id' => $ids])->orderBy(['id' => \SORT_ASC])->all();
    }

    public function details(int $id, array $calendarIds): ?array
    {
        $row = $this->query($calendarIds)->andWhere(['id' => $id])->one();
        if (!$row) {
            return null;
        }

        $row['fields'] = json_decode($row['fields'], true, flags: \JSON_THROW_ON_ERROR);

        return self::displayRow($row);
    }

    public function discard(array $row): bool
    {
        return 1 === \Craft::$app->getDb()->createCommand()->delete(self::TABLE, [
            'and',
            ['id' => $row['id'], 'calendarId' => $row['calendarId']],
            ['>', 'dateCreated', $this->cutoff()],
        ])->execute();
    }

    public function restore(array $row, ?\DateTimeImmutable $replacement = null): ?string
    {
        $bookings = Calendar::getInstance()->bookings;
        $zone = new \DateTimeZone('UTC');
        $originalStart = new \DateTimeImmutable($row['startDate'], $zone);
        $originalEnd = new \DateTimeImmutable($row['endDate'], $zone);
        $duration = self::duration($originalStart, $originalEnd);
        if (null === $duration) {
            return Calendar::t('Choose a valid timeslot.');
        }

        $booking = new Booking([
            'calendarId' => (int) $row['calendarId'],
            'customerSiteId' => isset($row['customerSiteId']) ? (int) $row['customerSiteId'] : null,
            'startDate' => $replacement ?? $originalStart,
            'endDate' => $replacement?->setTimestamp($replacement->getTimestamp() + $duration * 60) ?? $originalEnd,
            'customerName' => $row['customerName'],
            'customerEmail' => $row['customerEmail'],
            'notes' => $row['notes'],
            'bookingStatus' => Booking::REQUESTED,
            'restoringSpamRequest' => true,
        ]);
        $fields = json_decode($row['fields'], true, flags: \JSON_THROW_ON_ERROR);
        foreach ($bookings->getPublicFields() as $uid => $element) {
            if (\array_key_exists($uid, $fields)) {
                $booking->setFieldValue($element->getField()->handle, $fields[$uid]);
            }
        }

        $transaction = \Craft::$app->getDb()->beginTransaction();

        try {
            // Claim the row first. Concurrent restore/discard operations can only process it once.
            if (!$this->discard($row)) {
                return Calendar::t('This spam request is no longer available.');
            }
            if (!$bookings->save($booking)) {
                return implode(' ', $booking->getErrorSummary(true)) ?: Calendar::t('Could not restore booking.');
            }
            $transaction->commit();

            return null;
        } finally {
            if ($transaction->getIsActive()) {
                $transaction->rollBack();
            }
        }
    }

    public static function duration(\DateTimeInterface $start, \DateTimeInterface $end): ?int
    {
        $seconds = $end->getTimestamp() - $start->getTimestamp();

        return $seconds > 0 && $seconds <= 86400 && 0 === $seconds % 60 ? intdiv($seconds, 60) : null;
    }

    public function prune(): void
    {
        \Craft::$app->getDb()->createCommand()->delete(self::TABLE, ['<=', 'dateCreated', $this->cutoff()])->execute();
    }

    private static function displayRow(array $row): array
    {
        foreach (['startDate', 'endDate', 'dateCreated'] as $attribute) {
            $row[$attribute] = new \DateTimeImmutable($row[$attribute], new \DateTimeZone('UTC'));
        }
        $row['reason'] = match (CaptchaResult::tryFrom($row['reason'])) {
            CaptchaResult::LowScore => Calendar::t('reCAPTCHA score below the minimum'),
            CaptchaResult::TurnstileRejected => Calendar::t('Cloudflare Turnstile rejected the verification token'),
            CaptchaResult::HcaptchaRejected => Calendar::t('hCaptcha rejected the verification token'),
            CaptchaResult::RecaptchaRejected => Calendar::t('reCAPTCHA rejected the verification token'),
            default => Calendar::t('Flagged by spam protection'),
        };

        return $row;
    }

    private function query(array $calendarIds): Query
    {
        return (new Query())->from(self::TABLE)->where(['calendarId' => $calendarIds])->andWhere(['>', 'dateCreated', $this->cutoff()]);
    }

    private function cutoff(): string
    {
        return Db::prepareDateForDb(new \DateTimeImmutable('-30 days', new \DateTimeZone('UTC')));
    }
}
