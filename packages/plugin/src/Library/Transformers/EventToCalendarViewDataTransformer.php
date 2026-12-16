<?php

namespace Solspace\Calendar\Library\Transformers;

use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Event;

class EventToCalendarViewDataTransformer
{
    public function __construct(private Event $event) {}

    public function transform(): array
    {
        $event = $this->event;
        $calendar = $event->getCalendar();
        $site = $event->getSite();
        $isEditable = $event->isEditable();
        $isDragAndDropEnabled = Calendar::getInstance()->settings->isDragAndDropEnabled();

        return [
            'id' => (int) $event->id,
            'url' => $event->getUrl(),
            'title' => $event->title,
            'start' => $event->getStartDate()->toAtomString(),
            'end' => $event->getEndDate()->toAtomString(),
            'allDay' => $event->isAllDay(),
            'multiDay' => $event->isMultiDay(),
            'repeats' => $event->isRepeating(),
            'readableRepeatRule' => $this->getReadableRepeatRule(),
            'calendar' => [
                'name' => $calendar->name,
            ],
            'site' => [
                'id' => $site->id,
                'handle' => $site->handle,
            ],
            'canEdit' => $isEditable,
            'startEditable' => $isEditable && $isDragAndDropEnabled,
            'durationEditable' => $isEditable && $isDragAndDropEnabled,
            'enabled' => (bool) $event->enabled,
            'backgroundColor' => $calendar->color,
            'borderColor' => $calendar->getDarkerColor(),
            'textColor' => $calendar->getContrastColor(),
        ];
    }

    public function transformForControlPanel(): array
    {
        $data = $this->transform();
        if (!\Craft::$app->getRequest()->getIsCpRequest()) {
            return $data;
        }

        $site = $this->event->getSite();

        $data['slug'] = $this->event->slug;
        $data['site']['name'] = $site->name;
        $data['site']['language'] = $site->language;

        return $data;
    }

    private function getReadableRepeatRule(): ?string
    {
        $event = $this->event;
        if (!$event->repeatsOnSelectDates() || !$event->initialStartDate instanceof \DateTimeInterface) {
            return $event->getReadableRepeatRule();
        }

        $format = \Craft::$app->getLocale()->getDateFormat('medium', 'php');
        $dates = array_unique([$event->initialStartDate->format($format), ...$event->getSelectDatesAsString($format)]);

        return implode(', ', $dates);
    }
}
