<?php

namespace Solspace\Calendar\Elements;

use craft\base\Element;
use craft\db\Query;
use craft\elements\db\ElementQueryInterface;
use craft\elements\User;
use craft\helpers\Db;
use craft\helpers\UrlHelper;
use craft\models\FieldLayout;
use Solspace\Calendar\Bundles\Mcp\BookingPrivacy;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Db\BookingQuery;
use Solspace\Calendar\Library\Scheduling\BookingActivity;
use Solspace\Calendar\Models\CalendarModel;
use yii\web\ForbiddenHttpException;

class Booking extends Element
{
    public const TABLE = '{{%calendar_bookings}}';
    public const REQUESTED = 'requested';
    public const CONFIRMED = 'confirmed';
    public const DECLINED = 'declined';
    public const CANCELLED = 'cancelled';

    public ?int $calendarId = null;
    public ?int $customerSiteId = null;
    public ?\DateTimeImmutable $startDate = null;
    public ?\DateTimeImmutable $endDate = null;
    public string $customerName = '';
    public string $customerEmail = '';
    public string $notes = '';
    public string $bookingStatus = self::REQUESTED;
    public ?string $declineReasonLabel = null;
    public ?string $declineReasonMessage = null;
    public ?string $declineReasonIcon = null;
    public ?string $cancellationReasonLabel = null;
    public ?string $cancellationReasonMessage = null;
    public ?string $cancellationReasonIcon = null;
    public ?\DateTimeImmutable $statusChangedAt = null;
    public ?int $statusChangedById = null;
    public ?string $statusChangedByName = null;
    public ?string $statusChangeSource = null;
    public int $buffer = 0;
    public bool $restoringSpamRequest = false;
    public bool $restoringDeclinedRequest = false;
    public bool $customerManaged = false;

    /** Set only after the GraphQL resolver has authorized the requested change. */
    public bool $savedThroughGraphql = false;

    public function __construct($config = [])
    {
        foreach (['startDate', 'endDate', 'statusChangedAt'] as $key) {
            if (isset($config[$key]) && \is_string($config[$key])) {
                $config[$key] = new \DateTimeImmutable($config[$key], new \DateTimeZone('UTC'));
            }
        }
        parent::__construct($config);
    }

    public function init(): void
    {
        parent::init();
        $this->siteId = \Craft::$app->getSites()->getPrimarySite()->id;
    }

    public static function displayName(): string
    {
        return Calendar::t('Booking');
    }

    public static function lowerDisplayName(): string
    {
        return Calendar::t('booking');
    }

    public static function pluralDisplayName(): string
    {
        return Calendar::t('Bookings');
    }

    public static function pluralLowerDisplayName(): string
    {
        return Calendar::t('bookings');
    }

    public static function hasTitles(): bool
    {
        return true;
    }

    public static function hasContent(): bool
    {
        return true;
    }

    public static function find(): ElementQueryInterface
    {
        return new BookingQuery(static::class);
    }

    public static function statusOptions(): array
    {
        return [self::REQUESTED => Calendar::t('Requested'), self::CONFIRMED => Calendar::t('Confirmed'), self::DECLINED => Calendar::t('Declined'), self::CANCELLED => Calendar::t('Cancelled')];
    }

    public function getCalendar(): ?CalendarModel
    {
        return Calendar::getInstance()->calendars->getCalendarById($this->calendarId);
    }

    public function getFieldLayout(): ?FieldLayout
    {
        return Calendar::getInstance()->bookings->getFieldLayout();
    }

    public function getCpEditUrl(): ?string
    {
        return UrlHelper::cpUrl('calendar/bookings/'.$this->id);
    }

    public function canView(User $user): bool
    {
        return !BookingPrivacy::isMcpRequest() && Calendar::getInstance()->bookings->can($this->getCalendar(), 'view', $user);
    }

    public function canSave(User $user): bool
    {
        $service = Calendar::getInstance()->bookings;
        if ($this->trashed) {
            return $service->can($this->getCalendar(), 'restore', $user);
        }
        $previous = $this->id ? (new Query())->from(self::TABLE)->where(['id' => $this->id])->one() : null;

        return $service->can($this->getCalendar(), $previous ? 'edit' : 'create', $user) && $service->canSaveChanges($this, $previous ?: null, $user);
    }

    public function canDelete(User $user): bool
    {
        return Calendar::getInstance()->bookings->can($this->getCalendar(), 'delete', $user);
    }

    public function canDuplicate(User $user): bool
    {
        return false;
    }

    public function canCreateDrafts(User $user): bool
    {
        return false;
    }

    public function beforeValidate(): bool
    {
        $this->updateBookingTitle();

        return parent::beforeValidate();
    }

    public function beforeSave(bool $isNew): bool
    {
        $this->fieldLayoutId = $this->getFieldLayout()?->id;
        $this->updateBookingTitle();

        return parent::beforeSave($isNew);
    }

    public function afterSave(bool $isNew): void
    {
        // This runs inside Craft's element transaction, including saves through native APIs.
        $previous = (new Query())
            ->from(self::TABLE)->where(['id' => $this->id])->one()
        ;
        $request = \Craft::$app->getRequest();
        $isCp = !$request->getIsConsoleRequest() && $request->getIsCpRequest();
        $isStaff = $isCp || BookingPrivacy::isMcpRequest();
        $user = $isStaff || $this->savedThroughGraphql ? \Craft::$app->getUser()->getIdentity() : null;
        if ($isStaff && (!$user || !Calendar::getInstance()->bookings->canSaveChanges($this, $previous ?: null, $user))) {
            throw new ForbiddenHttpException();
        }
        $restoringSpamRequest = $isNew && self::REQUESTED === $this->bookingStatus && $this->restoringSpamRequest;
        Calendar::getInstance()->bookings->assertSaveAllowed($this);
        $source = $user ? 'user' : ($this->customerManaged ? 'customer' : 'system');
        if (!$previous && !$request->getIsConsoleRequest() && !$isStaff && !$this->savedThroughGraphql) {
            $source = self::CONFIRMED === $this->bookingStatus ? 'automatic' : 'customer';
        }
        $this->applyStatusChangeMetadata($previous ?: null, $user, $source, new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
        if (self::DECLINED !== $this->bookingStatus) {
            $this->declineReasonLabel = $this->declineReasonMessage = $this->declineReasonIcon = null;
        } elseif (self::DECLINED === ($previous['bookingStatus'] ?? null)) {
            $this->declineReasonLabel = $previous['declineReasonLabel'];
            $this->declineReasonMessage = $previous['declineReasonMessage'];
            $this->declineReasonIcon = $previous['declineReasonIcon'];
        }
        if (self::CANCELLED !== $this->bookingStatus) {
            $this->cancellationReasonLabel = $this->cancellationReasonMessage = $this->cancellationReasonIcon = null;
        } elseif (self::CANCELLED === ($previous['bookingStatus'] ?? null)) {
            $this->cancellationReasonLabel = $previous['cancellationReasonLabel'];
            $this->cancellationReasonMessage = $previous['cancellationReasonMessage'];
            $this->cancellationReasonIcon = $previous['cancellationReasonIcon'];
        }
        Db::upsert(self::TABLE, $this->getRecordData());
        BookingActivity::recordSave($this, $previous ?: null, $user, $source, $restoringSpamRequest);
        parent::afterSave($isNew);
        if (!$restoringSpamRequest) {
            Calendar::getInstance()->bookings->scheduleNotification($this, $previous ?: null);
        }
    }

    public function beforeDelete(): bool
    {
        $this->requireCpBookingAction('delete');

        return parent::beforeDelete();
    }

    public function beforeRestore(): bool
    {
        $this->requireCpBookingAction('restore');

        return parent::beforeRestore();
    }

    public function afterDelete(): void
    {
        if (!$this->hardDelete) {
            BookingActivity::recordLifecycle($this, 'trashed', $this->activityUser());
        }

        parent::afterDelete();
    }

    public function afterRestore(): void
    {
        // Craft restores elements without calling afterSave(), inside its restore transaction.
        Calendar::getInstance()->bookings->assertSaveAllowed($this, true);
        Db::update(self::TABLE, ['buffer' => $this->buffer], ['id' => $this->id]);
        BookingActivity::recordLifecycle($this, 'restored', $this->activityUser());
        parent::afterRestore();
        Calendar::getInstance()->bookings->scheduleNotification($this, $this->getRecordData(), true);
    }

    public static function statusAfterTrash(string $status): string
    {
        return match ($status) {
            self::REQUESTED => self::DECLINED,
            self::CONFIRMED => self::CANCELLED,
            default => $status,
        };
    }

    public function applyStatusReason(?array $reason): void
    {
        if (null === $reason) {
            return;
        }
        $resource = $this->getCalendar()->name;
        $label = str_replace('{resource}', $resource, $reason['label']);
        $message = str_replace('{resource}', $resource, $reason['message']);
        $icon = $reason['icon'] ?: null;
        if (self::DECLINED === $this->bookingStatus) {
            $this->declineReasonLabel = $label;
            $this->declineReasonMessage = $message;
            $this->declineReasonIcon = $icon;
        } elseif (self::CANCELLED === $this->bookingStatus) {
            $this->cancellationReasonLabel = $label;
            $this->cancellationReasonMessage = $message;
            $this->cancellationReasonIcon = $icon;
        }
    }

    public function applyTrashStatus(?array $reason, ?User $user): void
    {
        $this->bookingStatus = self::statusAfterTrash($this->bookingStatus);
        $this->declineReasonLabel = $this->declineReasonMessage = $this->declineReasonIcon = null;
        $this->cancellationReasonLabel = $this->cancellationReasonMessage = $this->cancellationReasonIcon = null;
        $this->applyStatusReason($reason);
        $this->applyStatusChangeMetadata(null, $user, $user ? 'user' : 'system', new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
    }

    public function getRecordData(): array
    {
        return [
            'id' => $this->id,
            'calendarId' => $this->calendarId,
            'customerSiteId' => $this->customerSiteId,
            'startDate' => Db::prepareDateForDb($this->startDate),
            'endDate' => Db::prepareDateForDb($this->endDate),
            'customerName' => $this->customerName,
            'customerEmail' => $this->customerEmail,
            'notes' => $this->notes,
            'bookingStatus' => $this->bookingStatus,
            'declineReasonLabel' => $this->declineReasonLabel,
            'declineReasonMessage' => $this->declineReasonMessage,
            'declineReasonIcon' => $this->declineReasonIcon,
            'cancellationReasonLabel' => $this->cancellationReasonLabel,
            'cancellationReasonMessage' => $this->cancellationReasonMessage,
            'cancellationReasonIcon' => $this->cancellationReasonIcon,
            'statusChangedAt' => Db::prepareDateForDb($this->statusChangedAt),
            'statusChangedById' => $this->statusChangedById,
            'statusChangedByName' => $this->statusChangedByName,
            'statusChangeSource' => $this->statusChangeSource,
            'buffer' => $this->buffer,
        ];
    }

    /** Persist the actor only for a real status change, using stored data on ordinary saves. */
    protected function applyStatusChangeMetadata(?array $previous, ?User $user, string $source, \DateTimeImmutable $now): void
    {
        if ($previous && $previous['bookingStatus'] === $this->bookingStatus) {
            $this->statusChangedAt = !empty($previous['statusChangedAt']) ? new \DateTimeImmutable($previous['statusChangedAt'], new \DateTimeZone('UTC')) : null;
            $this->statusChangedById = isset($previous['statusChangedById']) ? (int) $previous['statusChangedById'] : null;
            $this->statusChangedByName = $previous['statusChangedByName'] ?? null;
            $this->statusChangeSource = $previous['statusChangeSource'] ?? null;

            return;
        }

        $this->statusChangedAt = $now;
        $this->statusChangedById = $user?->id;
        $this->statusChangedByName = $user ? mb_substr($user->getFriendlyName(), 0, 255) : null;
        $this->statusChangeSource = $source;
    }

    protected function defineRules(): array
    {
        return array_merge(parent::defineRules(), [
            [['calendarId', 'startDate', 'endDate', 'customerName', 'customerEmail'], 'required'],
            [['customerName', 'customerEmail'], 'string', 'max' => 255],
            [['customerEmail'], 'email'],
            [['notes'], 'string', 'max' => 10000],
            [['bookingStatus'], 'in', 'range' => array_keys(self::statusOptions())],
        ]);
    }

    private function activityUser(): ?User
    {
        return \Craft::$app->getRequest()->getIsConsoleRequest() && !BookingPrivacy::isMcpRequest()
            ? null
            : \Craft::$app->getUser()->getIdentity();
    }

    private function requireCpBookingAction(string $action): void
    {
        $request = \Craft::$app->getRequest();
        if (!$request->getIsConsoleRequest() && $request->getIsCpRequest()) {
            Calendar::getInstance()->bookings->assertPermission($this->getCalendar(), $action);
        }
    }

    private function updateBookingTitle(): void
    {
        $this->title = mb_substr($this->customerName.' — '.$this->startDate?->format('Y-m-d H:i'), 0, 255);
    }
}
