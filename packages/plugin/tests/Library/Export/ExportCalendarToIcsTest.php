<?php

namespace Solspace\Tests\Unit\Calendar\Library\Export;

use craft\web\Response;
use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Elements\Db\EventQuery;
use Solspace\Calendar\Library\Export\ExportCalendarToIcs;

/** @coversNothing */
class ExportCalendarToIcsTest extends TestCase
{
    public function testTemplateDownloadAppliesTheSiteOptionAndSendsIcsHeaders(): void
    {
        $previousApp = \Craft::$app;
        $response = new Response(['charset' => 'UTF-8']);
        $response->getHeaders()->set('Content-Type', 'application/octet-stream');
        \Craft::$app = new class($response) {
            public function __construct(private Response $response) {}

            public function getResponse(): Response
            {
                return $this->response;
            }
        };

        try {
            $query = $this->createMock(EventQuery::class);
            $query->expects(self::once())->method('site')->with('translated')->willReturnSelf();
            $query->expects(self::once())->method('all')->willReturn([]);
            $this->expectOutputString("BEGIN:VCALENDAR\r\nPRODID:-//Solspace/Calendar//EN\r\nVERSION:2.0\r\nCALSCALE:GREGORIAN\r\nEND:VCALENDAR\r\n");

            (new ExportCalendarToIcs($query, ['site' => 'translated']))->export(true, false);

            $headers = $response->getHeaders();
            self::assertSame('text/calendar; charset=utf-8', $headers->get('Content-Type'));
            self::assertMatchesRegularExpression('/^attachment; filename="\d+\.ics"$/', $headers->get('Content-Disposition'));
        } finally {
            \Craft::$app = $previousApp;
        }
    }
}
