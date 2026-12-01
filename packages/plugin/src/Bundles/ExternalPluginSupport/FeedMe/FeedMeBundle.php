<?php

namespace Solspace\Calendar\Bundles\ExternalPluginSupport\FeedMe;

use craft\feedme\elements\CalenderEvent;
use craft\feedme\events\RegisterFeedMeElementsEvent;
use craft\feedme\helpers\DuplicateHelper;
use craft\feedme\queue\jobs\FeedImport;
use craft\feedme\services\Elements;
use Solspace\Calendar\Elements\Event as EventElement;
use Solspace\Calendar\Library\Bundles\BundleInterface;
use yii\base\Event;
use yii\queue\ExecEvent;
use yii\queue\Queue;

class FeedMeBundle implements BundleInterface
{
    public function __construct()
    {
        if (class_exists('craft\feedme\Plugin')) {
            Event::on(
                Elements::class,
                Elements::EVENT_REGISTER_FEED_ME_ELEMENTS,
                static function (RegisterFeedMeElementsEvent $event) {
                    // Feed Me also constructs its legacy adapter, even when another adapter wins registration.
                    // Its process listeners are global and still run against Calendar 6 events.
                    $event->elements = array_values(array_filter(
                        $event->elements,
                        static fn (mixed $element) => CalenderEvent::class !== (\is_array($element) ? ($element['type'] ?? null) : $element),
                    ));
                    $event->elements[] = CalendarIntegration::class;
                }
            );

            Event::on(Queue::class, Queue::EVENT_BEFORE_EXEC, static function (ExecEvent $event): void {
                $job = $event->job;
                if ($job instanceof FeedImport && EventElement::class === $job->feed->elementType
                    && (DuplicateHelper::isDelete($job->feed) || DuplicateHelper::isDisable($job->feed) || DuplicateHelper::isDisableForSite($job->feed))
                ) {
                    // Feed Me treats a failed row with no processed ID the same way it treats an absent row.
                    $job->continueOnError = false;
                }
            });
        }
    }
}
