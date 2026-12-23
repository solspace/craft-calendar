<?php

namespace Solspace\Calendar\Models;

use craft\base\Model;
use Solspace\Calendar\Library\Scheduling\Availability;
use yii\validators\EmailValidator;

class SchedulingSettings extends Model
{
    public const BOOKING_RULE_LIMITS = [
        'duration' => [1, 1440],
        'increment' => [0, 1440],
        'buffer' => [0, 1440],
        'minimumNotice' => [0, 8760],
        'maximumAdvance' => [1, 730],
    ];

    public const CUSTOMER_NOTICE_LIMITS = [
        'cancellationNotice' => [0, 8760],
        'reschedulingNotice' => [0, 8760],
    ];

    public bool $active = true;
    public ?string $availableFrom = null;
    public ?string $availableUntil = null;
    public string $timezone = 'UTC';
    public int $duration = 30;
    public int $increment = 15;
    public int $buffer = 0;
    public int $minimumNotice = 0;
    public int $maximumAdvance = 90;
    public bool $allowOverlap = false;
    public bool $allowGuests = false;
    public bool $requireApproval = true;
    public bool $allowCustomerCancellation = false;
    public bool $allowCustomerRescheduling = false;
    public int $cancellationNotice = 0;
    public int $reschedulingNotice = 0;
    public string $bookingManagementPath = '';
    public array|string $notificationEmail = '';
    public array $hours = [
        ['day' => 7, 'start' => '08:00', 'end' => '21:00'],
        ['day' => 1, 'start' => '08:00', 'end' => '21:00'],
        ['day' => 2, 'start' => '08:00', 'end' => '21:00'],
        ['day' => 3, 'start' => '08:00', 'end' => '21:00'],
        ['day' => 4, 'start' => '08:00', 'end' => '21:00'],
        ['day' => 5, 'start' => '08:00', 'end' => '21:00'],
        ['day' => 6, 'start' => '08:00', 'end' => '21:00'],
    ];
    public array $exceptions = [];

    public function getEffectiveIncrement(): int
    {
        return Availability::effectiveIncrement($this->increment, $this->duration);
    }

    public static function normalizeNotificationEmail(mixed $value): array|string
    {
        if (\is_string($value)) {
            return trim($value);
        }

        $addresses = [];
        foreach ((array) $value as $row) {
            $address = \is_array($row) ? ($row['address'] ?? $row) : $row;
            $address = \is_string($address) ? trim($address) : $address;
            if ('' !== $address) {
                $addresses[] = $address;
            }
        }

        return $addresses;
    }

    public function getNotificationEmails(): array
    {
        $addresses = [];
        foreach ((array) self::normalizeNotificationEmail($this->notificationEmail) as $address) {
            if (\is_string($address) && '' !== $address) {
                $addresses[strtolower($address)] ??= $address;
            }
        }

        return array_values($addresses);
    }

    public function validateNotificationEmail(string $attribute): void
    {
        $validator = new EmailValidator();
        foreach ((array) self::normalizeNotificationEmail($this->notificationEmail) as $address) {
            if ('' !== $address && (!\is_string($address) || !$validator->validate($address))) {
                $this->addError($attribute, \Craft::t('calendar', 'Enter one valid email address per row.'));

                return;
            }
        }
    }

    /** Show Sunday first, preserving split-period order and the saved configuration. */
    public function getHoursForDisplay(): array
    {
        $hours = $this->hours;
        $weekday = static function ($row): int {
            $day = \is_array($row) ? filter_var($row['day'] ?? null, \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 7]]) : false;

            return false === $day ? 7 : $day % 7;
        };
        usort($hours, static fn ($a, $b) => $weekday($a) <=> $weekday($b));

        return $hours;
    }

    public function validateAvailability(): void
    {
        foreach (Availability::configurationErrors($this->toArray()) as $attribute => $messages) {
            foreach ($messages as $message) {
                $this->addError($attribute, \Craft::t('calendar', $message));
            }
        }
    }

    protected function defineRules(): array
    {
        $limits = self::BOOKING_RULE_LIMITS + self::CUSTOMER_NOTICE_LIMITS;

        return [
            [['timezone'], 'required'],
            [['timezone'], 'in', 'range' => \DateTimeZone::listIdentifiers()],
            ...array_map(
                static fn (string $rule, array $range) => [[$rule], 'integer', 'min' => $range[0], 'max' => $range[1]],
                array_keys($limits),
                array_values($limits),
            ),
            [['notificationEmail'], 'validateNotificationEmail'],
            [['bookingManagementPath'], function (string $attribute): void {
                if (!preg_match('~^/?[a-z0-9_-]+(?:/[a-z0-9_-]+)*/?$~iD', $this->bookingManagementPath)) {
                    $this->addError($attribute, \Craft::t('calendar', 'Enter a path on this site, such as manage-booking.'));
                }
            }],
            [['hours'], 'validateAvailability', 'skipOnEmpty' => false],
        ];
    }
}
