<?php

namespace Solspace\Tests\Unit\Calendar\FieldTypes;

use craft\base\ElementInterface;
use craft\elements\ElementCollection;
use craft\elements\Entry;
use PHPUnit\Framework\TestCase;
use Solspace\Calendar\FieldTypes\EventFieldType;

/**
 * @internal
 *
 * @coversNothing
 */
class EventFieldTypeTest extends TestCase
{
    public function testPreviewPassesAnOrderedCollectionToCraft(): void
    {
        $owner = $this->getMockBuilder(Entry::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getBehavior'])
            ->getMock()
        ;
        $events = [$this->createMock(ElementInterface::class), $this->createMock(ElementInterface::class)];
        $field = $this->getMockBuilder(EventFieldType::class)
            ->setConstructorArgs([['handle' => 'relatedEvents']])
            ->onlyMethods(['previewHtml'])
            ->getMock()
        ;
        $field->expects(self::once())->method('previewHtml')->with(
            self::callback(static fn (ElementCollection $collection): bool => $events === $collection->all())
        )->willReturn('preview');

        self::assertSame('preview', $field->getPreviewHtml($events, $owner));
    }
}
