<?php

namespace Solspace\Calendar\Bundles\ExternalPluginSupport\FeedMe;

use Cake\Utility\Hash;
use Carbon\Carbon;
use craft\base\ElementInterface;
use craft\elements\User as UserElement;
use craft\feedme\base\Element;
use craft\feedme\events\FeedProcessEvent;
use craft\feedme\helpers\BaseHelper;
use craft\feedme\helpers\DataHelper;
use craft\feedme\models\FeedModel;
use craft\feedme\Plugin;
use craft\feedme\services\Process;
use craft\helpers\DateTimeHelper;
use craft\helpers\Db;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Event as EventElement;
use Solspace\Calendar\Library\Helpers\DateHelper;
use Solspace\Calendar\Models\CalendarModel;
use yii\base\Event;
use yii\base\UnknownPropertyException;

if (class_exists('craft\feedme\base\Element')) {
    class CalendarIntegration extends Element
    {
        public const RRULE_MAP = [
            'BYMONTH' => 'byMonth',
            'BYYEARDAY' => 'byYearDay',
            'BYMONTHDAY' => 'byMonthDay',
            'BYDAY' => 'byDay',
            'UNTIL' => 'until',
            'INTERVAL' => 'interval',
            'FREQ' => 'freq',
            'COUNT' => 'count',
        ];

        public static string $name = 'Solspace Calendar Event';

        public static string $class = EventElement::class;

        private bool $ruleMapped = false;

        private ?string $rule = null;

        private array $recurrenceAttributes = [];

        private ?array $selectDates = null;

        public function getGroupsTemplate(): string
        {
            return 'calendar/_integrations/feed-me/groups';
        }

        public function getColumnTemplate(): string
        {
            return 'feed-me/_includes/elements/calendar-events/column';
        }

        public function getMappingTemplate(): string
        {
            return 'calendar/_integrations/feed-me/map';
        }

        public function init(): void
        {
            parent::init();

            Event::on(
                Process::class,
                Process::EVENT_STEP_BEFORE_ELEMENT_SAVE,
                function (FeedProcessEvent $event) {
                    if ($event->element instanceof EventElement
                        && EventElement::class === ($event->feed['elementType'] ?? null)
                        && Plugin::$plugin->elements->getRegisteredElement(EventElement::class) === $this
                    ) {
                        $this->_onBeforeElementSave($event);
                    }
                }
            );
        }

        public function getGroups(): array
        {
            if (Calendar::getInstance()) {
                return Calendar::getInstance()->calendars->getAllAllowedCalendars();
            }

            return [];
        }

        public function getQuery($settings, $params = []): mixed
        {
            [$calendar, $siteId] = $this->getTarget($settings);
            $query = EventElement::find()->status(null);

            foreach ($params as $handle => $value) {
                try {
                    $query->{$handle} = $value;
                } catch (UnknownPropertyException $exception) {
                    throw new \InvalidArgumentException(Calendar::t(
                        'Calendar events cannot be matched by “{field}”. Choose another unique identifier.',
                        ['field' => $handle],
                    ), previous: $exception);
                }
            }

            return $query->setCalendarId($calendar->id)->siteId($siteId);
        }

        public function matchExistingElement($data, $settings): mixed
        {
            if (!empty($settings['singleton']) || empty($settings['fieldUnique'])) {
                return parent::matchExistingElement($data, $settings);
            }

            $criteria = [];
            foreach (array_keys(array_filter($settings['fieldUnique'])) as $handle) {
                $value = $data[$handle] ?? null;
                if (null === $value || '' === $value) {
                    throw new \InvalidArgumentException(Calendar::t(
                        'The feed item is missing a value for the unique identifier “{field}”.',
                        ['field' => $handle],
                    ));
                }
                if (!\is_scalar($value) && !$value instanceof \DateTimeInterface && !$value instanceof \Stringable) {
                    throw new \InvalidArgumentException(Calendar::t(
                        'The unique identifier “{field}” must supply a single value.',
                        ['field' => $handle],
                    ));
                }

                $value = match (true) {
                    $value instanceof \DateTimeInterface => $value->format('Y-m-d H:i:s'),
                    \is_bool($value) => (string) (int) $value,
                    default => (string) $value,
                };
                $criteria[$handle] = DataHelper::prepValueForElementMatch($value);
            }

            if (!$criteria) {
                return parent::matchExistingElement($data, $settings);
            }

            $matches = $this->getQuery($settings, $criteria)->limit(2)->all();
            if (\count($matches) > 1) {
                throw new \InvalidArgumentException(Calendar::t('More than one Calendar event matches this feed item. Choose a unique identifier that identifies a single event.'));
            }

            return $matches[0] ?? null;
        }

        public function setModel($settings): ElementInterface
        {
            $this->resetRecurrenceData();
            [$calendar, $siteId] = $this->getTarget($settings);
            $this->element = EventElement::create($siteId, $calendar->id);

            return $this->element;
        }

        public function parseAttribute($feedData, $fieldHandle, $fieldInfo): mixed
        {
            // Feed Me's enabled parser must return a boolean. Omit blanks before it can disable the event.
            if ('enabled' === $fieldHandle && null === $this->fetchBooleanValue($feedData, $fieldInfo)) {
                return null;
            }

            return parent::parseAttribute($feedData, $fieldHandle, $fieldInfo);
        }

        protected function parseEnabled($feedData, $fieldInfo): bool
        {
            return (bool) BaseHelper::parseBoolean($this->fetchBooleanValue($feedData, $fieldInfo) ?? '');
        }

        protected function parseStartDate($feedData, $fieldInfo): ?Carbon
        {
            return $this->parseMappedDate($feedData, $fieldInfo, 'Start Date');
        }

        protected function parseEndDate($feedData, $fieldInfo): ?Carbon
        {
            return $this->parseMappedDate($feedData, $fieldInfo, 'End Date');
        }

        protected function parseAllDay($feedData, $fieldInfo): ?bool
        {
            $value = $this->fetchBooleanValue($feedData, $fieldInfo);

            return null === $value ? null : BaseHelper::parseBoolean($value);
        }

        protected function parseUntil($feedData, $fieldInfo): ?Carbon
        {
            $this->recurrenceAttributes['UNTIL'] = $this->parseMappedDate($feedData, $fieldInfo, 'Until');

            return null;
        }

        protected function parseAuthorId($feedData, $fieldInfo): ?int
        {
            $value = $this->fetchSimpleValue($feedData, $fieldInfo);
            $match = Hash::get($fieldInfo, 'options.match') ?: 'id';
            if (\is_array($value)) {
                $value = reset($value);
                // The author picker stores element IDs, regardless of the source's match setting.
                $match = 'id';
            }
            if (null === $value || '' === $value || false === $value) {
                return null;
            }

            if (!\in_array($match, ['id', 'email', 'username', 'fullName'], true)
                && !\Craft::$app->getFields()->getLayoutByType(UserElement::class)?->getFieldByHandle($match)
            ) {
                throw new \InvalidArgumentException(Calendar::t('The Feed Me author match field “{field}” does not exist.', ['field' => $match]));
            }

            $query = UserElement::find()->status(null);
            $query->{$match} = Db::escapeParam((string) $value);
            $element = $query->one();
            if ($element) {
                return $element->id;
            }

            if ('email' === $match && Hash::get($fieldInfo, 'options.create')) {
                $element = new UserElement();
                $element->username = $value;
                $element->email = $value;

                if (!\Craft::$app->getElements()->saveElement($element)) {
                    Plugin::error(
                        'Event error: Could not create author - `{e}`.',
                        ['e' => json_encode($element->getErrors())]
                    );
                } else {
                    Plugin::info('Author `#{id}` added.', ['id' => $element->id]);
                }

                return $element->id;
            }

            return null;
        }

        protected function parseRrule($feedData, $fieldInfo)
        {
            $this->ruleMapped = true;
            $value = $this->fetchSimpleValue($feedData, $fieldInfo);
            if (null !== $value && !\is_string($value)) {
                throw new \InvalidArgumentException(Calendar::t('The Feed Me repeat rule must be text.'));
            }
            $this->rule = $value;

            return null;
        }

        protected function parseSelectDates($feedData, $fieldInfo)
        {
            $this->selectDates = [];

            foreach ($this->fetchArrayValue($feedData, $fieldInfo) ?? [] as $value) {
                foreach (\is_array($value) && array_is_list($value) ? $value : [$value] as $selected) {
                    $date = $this->parseCalendarDate($selected, $fieldInfo, 'Select Dates');
                    if ($date) {
                        $this->selectDates[] = $date;
                    }
                }
            }

            return null;
        }

        protected function parseFreq($feedData, $fieldInfo)
        {
            $value = $this->fetchSimpleValue($feedData, $fieldInfo);
            $this->recurrenceAttributes['FREQ'] = '' === $value ? null : $value;

            return null;
        }

        protected function parseInterval($feedData, $fieldInfo)
        {
            $value = $this->fetchSimpleValue($feedData, $fieldInfo);
            $this->recurrenceAttributes['INTERVAL'] = '' === $value ? null : $value;

            return null;
        }

        protected function parseCount($feedData, $fieldInfo)
        {
            $value = $this->fetchSimpleValue($feedData, $fieldInfo);
            $this->recurrenceAttributes['COUNT'] = '' === $value ? null : $value;

            return null;
        }

        protected function parseByMonth($feedData, $fieldInfo)
        {
            $value = $this->fetchSimpleValue($feedData, $fieldInfo);
            $this->recurrenceAttributes['BYMONTH'] = '' === $value ? null : $value;

            return null;
        }

        protected function parseByYearDay($feedData, $fieldInfo)
        {
            $value = $this->fetchSimpleValue($feedData, $fieldInfo);
            $this->recurrenceAttributes['BYYEARDAY'] = '' === $value ? null : $value;

            return null;
        }

        protected function parseByMonthDay($feedData, $fieldInfo)
        {
            $value = $this->fetchSimpleValue($feedData, $fieldInfo);
            $this->recurrenceAttributes['BYMONTHDAY'] = '' === $value ? null : $value;

            return null;
        }

        protected function parseByDay($feedData, $fieldInfo)
        {
            $value = $this->fetchSimpleValue($feedData, $fieldInfo);
            $this->recurrenceAttributes['BYDAY'] = '' === $value ? null : $value;

            return null;
        }

        private function _onBeforeElementSave(FeedProcessEvent $event): void
        {
            $attributes = $this->recurrenceAttributes;
            $ruleMapped = $this->ruleMapped;
            $rule = $this->rule;
            $dates = $this->selectDates;
            $this->resetRecurrenceData();

            $element = $event->element;
            $hasStart = isset($event->contentData['startDate']);
            $hasEnd = isset($event->contentData['endDate']);
            if (!$element->id && !$hasStart) {
                throw new \InvalidArgumentException(Calendar::t('A Start Date is required to import a new event.'));
            }

            $hasAllDay = isset($event->contentData['allDay']);
            if ($element->allDay && ($hasStart || $hasEnd || $hasAllDay)) {
                $element->startDate = $element->startDate->copy()->startOfDay();
                $lastDay = $hasEnd || $element->id ? $element->endDate : $element->startDate;
                $element->endDate = DateHelper::allDayEnd($lastDay);
                $event->contentData['startDate'] = $element->startDate;
                $event->contentData['endDate'] = $element->endDate;
            } elseif (!$element->id && !$hasEnd) {
                $duration = Calendar::getInstance()->settings->getEventDuration();
                $element->endDate = $element->startDate->copy()->addMinutes($duration);
                $event->contentData['endDate'] = $element->endDate;
            }

            (new RecurrenceImporter())->apply($element, $attributes, $ruleMapped, $rule, $dates, $hasStart || $hasAllDay);
            foreach (['rrule', 'repeatType', 'repeatEndType', 'until'] as $attribute) {
                $event->contentData[$attribute] = $element->{$attribute};
            }

            if ($element->seriesId && ($hasStart || $hasEnd || $hasAllDay || $ruleMapped || $attributes || null !== $dates)) {
                $element->validateSeriesOverlap();
                if ($element->hasErrors('startDate')) {
                    throw new \InvalidArgumentException($element->getFirstError('startDate'));
                }
            }
        }

        private function resetRecurrenceData(): void
        {
            $this->recurrenceAttributes = [];
            $this->ruleMapped = false;
            $this->rule = null;
            $this->selectDates = null;
        }

        private function fetchBooleanValue(array $feedData, array $fieldInfo): mixed
        {
            $value = $this->fetchSimpleValue($feedData, $fieldInfo);
            if (null === $value || '' === $value) {
                $value = $fieldInfo['default'] ?? null;
            }

            return '' === $value ? null : $value;
        }

        /**
         * @return array{CalendarModel, int}
         */
        private function getTarget(array|FeedModel $settings): array
        {
            $calendarId = filter_var($settings['elementGroup'][EventElement::class] ?? null, \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $calendar = $calendarId ? Calendar::getInstance()->calendars->getCalendarById($calendarId) : null;
            if (!$calendar || $calendar->getIsScheduling()) {
                throw new \InvalidArgumentException(Calendar::t('Choose an existing event calendar as the Feed Me import target.'));
            }

            $siteId = (int) ($settings['siteId'] ?? 0) ?: \Craft::$app->getSites()->getPrimarySite()->id;
            if (!$calendar->getSiteSettingsForSite($siteId) || !\Craft::$app->getSites()->getSiteById($siteId, false)) {
                throw new \InvalidArgumentException(Calendar::t('The Feed Me target calendar is unavailable for the selected site.'));
            }

            return [$calendar, $siteId];
        }

        private function parseMappedDate($feedData, $fieldInfo, string $label): ?Carbon
        {
            return $this->parseCalendarDate($this->fetchSimpleValue($feedData, $fieldInfo), $fieldInfo, $label);
        }

        private function parseCalendarDate(mixed $value, array $fieldInfo, string $label): ?Carbon
        {
            $value = \is_string($value) ? trim($value) : $value;
            if (null === $value || '' === $value || (\is_array($value) && !$value)) {
                return null;
            }

            $format = Hash::get($fieldInfo, 'options.match') ?: 'auto';
            if (\is_array($value) && (\array_key_exists('date', $value) || \array_key_exists('datetime', $value))) {
                if (empty($value['date']) && empty($value['datetime'])) {
                    return null;
                }
                $date = DateTimeHelper::toDateTime($value, true, false);
            } elseif ('seconds' === $format || 'milliseconds' === $format) {
                $date = null;
                if (is_numeric($value) && is_finite((float) $value)) {
                    // Timestamp imports keep the same meaning under both supported Carbon versions.
                    $date = 'milliseconds' === $format ? Carbon::createFromTimestampMsUTC($value) : Carbon::createFromTimestampUTC($value);
                    $date->setTimezone(\Craft::$app->getTimeZone());
                }
            } elseif ($value instanceof \DateTimeInterface) {
                $date = $value;
            } else {
                $date = $this->parseDateAttribute($value, $format);
                if (Carbon::getLastErrors()['warning_count'] ?? 0) {
                    $date = null;
                }
            }

            if ($date) {
                return DateHelper::parseFloatingCarbon($date);
            }

            throw new \InvalidArgumentException(Calendar::t('The feed item has an invalid date for “{field}”.', ['field' => Calendar::t($label)]));
        }
    }
} else {
    class CalendarIntegration {}
}
