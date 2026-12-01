<?php

namespace Solspace\Tests\Unit\Calendar\Elements;

use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Elements\OccurrenceOverride;

/**
 * @internal
 *
 * @coversNothing
 */
class OccurrenceOverrideTest extends TestCase
{
    public function testFirstPropagationDropsTheCopiedTitleForAnotherTranslation(): void
    {
        $source = $this->makeOverride(2, 'French', 'site:2');
        $target = $this->makeOverride(1, 'French', 'site:1');
        $target->isNewForSite = true;

        $this->propagateOverrides($target, $source);

        self::assertNull($target->title);
        self::assertFalse($target->isFieldOverridden(OccurrenceOverride::TITLE));
    }

    public function testFirstPropagationKeepsTheTitleWhereTheSitesShareATranslation(): void
    {
        $source = $this->makeOverride(2, 'Shared', 'group:1');
        $target = $this->makeOverride(1, 'Shared', 'group:1');
        $target->isNewForSite = true;

        $this->propagateOverrides($target, $source);

        self::assertSame('Shared', $target->title);
        self::assertTrue($target->isFieldOverridden(OccurrenceOverride::TITLE));
    }

    public function testDuplicatingAnExistingVariantKeepsThatSitesOverride(): void
    {
        $source = $this->makeOverride(2, 'French', 'site:2');
        $target = $this->makeOverride(1, 'English', 'site:1');
        $target->isNewForSite = true;
        $target->duplicateOf = $this->makeOverride(1, 'English', 'site:1');

        $this->propagateOverrides($target, $source);

        self::assertSame('English', $target->title);
        self::assertTrue($target->isFieldOverridden(OccurrenceOverride::TITLE));
    }

    private function makeOverride(int $siteId, string $title, string $translationKey): OccurrenceOverride
    {
        $override = $this->getMockBuilder(OccurrenceOverride::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getFieldLayout', 'getTitleTranslationKey'])
            ->getMock()
        ;
        $override->method('getFieldLayout')->willReturn(null);
        $override->method('getTitleTranslationKey')->willReturn($translationKey);
        $override->siteId = $siteId;
        $override->overrideField(OccurrenceOverride::TITLE, $title);

        return $override;
    }

    private function propagateOverrides(OccurrenceOverride $target, OccurrenceOverride $source): void
    {
        (new \ReflectionMethod(OccurrenceOverride::class, 'mirrorSharedOverrides'))->invoke($target, $source);
    }
}
