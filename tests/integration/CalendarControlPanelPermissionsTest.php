<?php

namespace Solspace\Tests\Calendar\Integration;

use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Elements\Event;

/**
 * @group integration
 *
 * @coversNothing
 */
final class CalendarControlPanelPermissionsTest extends TestCase
{
    public function testSignedInStaffAreScopedByCalendarSiteAndOwnership(): void
    {
        $baseUrl = getenv('CALENDAR_TEST_CP_URL');
        $fixture = getenv('CALENDAR_TEST_CP_FIXTURE');
        if (!$baseUrl || !$fixture) {
            self::markTestSkipped('Set CALENDAR_TEST_CP_URL and CALENDAR_TEST_CP_FIXTURE for a disposable multisite Craft installation.');
        }
        self::assertContains(parse_url($baseUrl, \PHP_URL_HOST), ['127.0.0.1', 'localhost', '::1']);
        $data = json_decode(file_get_contents($fixture), true, flags: \JSON_THROW_ON_ERROR);
        $siteUrl = preg_replace('~/[^/]+$~', '', rtrim($baseUrl, '/'));

        $http = curl_init();
        curl_setopt_array($http, [
            \CURLOPT_RETURNTRANSFER => true,
            \CURLOPT_COOKIEFILE => '',
            \CURLOPT_TIMEOUT => 20,
            \CURLOPT_USERAGENT => 'Calendar control panel integration test',
        ]);
        $request = static function (string $path, int $expectedStatus, ?array $post = null, bool $json = true, bool $cp = true) use ($http, $baseUrl, $siteUrl): mixed {
            curl_setopt($http, \CURLOPT_URL, rtrim($cp ? $baseUrl : $siteUrl, '/').'/'.$path);
            curl_setopt($http, \CURLOPT_HTTPHEADER, $json ? ['Accept: application/json'] : ['Accept: text/html']);
            if (null === $post) {
                curl_setopt($http, \CURLOPT_HTTPGET, true);
            } else {
                curl_setopt($http, \CURLOPT_POSTFIELDS, http_build_query($post));
                curl_setopt($http, \CURLOPT_POST, true);
            }
            $body = curl_exec($http);
            self::assertIsString($body, curl_error($http));
            self::assertSame($expectedStatus, curl_getinfo($http, \CURLINFO_RESPONSE_CODE), $path.' '.strip_tags(substr($body, 0, 1000)));

            return $json && 200 === $expectedStatus ? json_decode($body, true, flags: \JSON_THROW_ON_ERROR) : $body;
        };

        $sessionPath = 'actions/users/session-info';
        $guest = $request($sessionPath, 200);
        self::assertTrue($guest['isGuest']);
        $request('actions/users/login', 200, [
            'loginName' => $data['username'], 'password' => $data['password'],
            $guest['csrfTokenName'] => $guest['csrfTokenValue'],
        ]);
        $session = $request($sessionPath, 200);
        self::assertSame($data['userId'], $session['id']);
        $csrf = [$session['csrfTokenName'] => $session['csrfTokenValue']];

        $site = http_build_query(['site' => $data['site']]);
        $list = $request('calendar/events?'.$site, 200, json: false);
        self::assertStringContainsString('/calendar/events/new/managed', $list);
        self::assertStringNotContainsString('/calendar/events/new/readOnly', $list);
        self::assertStringNotContainsString('/calendar/events/new/hidden', $list);
        self::assertStringNotContainsString('/calendar/events/new/shared', $list);

        $index = $request('actions/element-indexes/get-elements', 200, $csrf + [
            'elementType' => Event::class, 'source' => '*',
            'criteria' => ['siteId' => $data['siteId']],
            'viewState' => ['mode' => 'table', 'static' => false],
        ]);
        foreach (['staff-event', 'colleague-event', 'read-only-event', 'shared-event'] as $title) {
            self::assertStringContainsString($title, $index['html']);
        }
        self::assertStringNotContainsString('hidden-event', $index['html']);

        $range = ['start' => '2030-05-01', 'end' => '2030-05-02', 'calendars' => implode(',', $data['calendarIds'])];
        $feed = $request('calendar/api/events?'.http_build_query(['siteId' => $data['siteId']] + $range), 200);
        $events = [];
        foreach ($feed as $event) {
            $events[(int) $event['id']] = $event;
        }
        self::assertEqualsCanonicalizing([$data['ownEvent'], $data['otherAuthorEvent'], $data['readOnlyEvent'], $data['sharedEvent']], array_keys($events));
        self::assertTrue($events[$data['ownEvent']]['canEdit']);
        foreach (['otherAuthorEvent', 'readOnlyEvent', 'sharedEvent'] as $key) {
            $event = $events[$data[$key]];
            self::assertFalse($event['canEdit']);
            self::assertFalse($event['editable']);
            self::assertStringContainsString('/calendar/events/'.$data[$key], $event['url']);
            $request('calendar/events/'.$data[$key].'?'.$site, 200, json: false);
        }

        $request('calendar/events/new/readOnly?'.$site, 403, json: false);
        $request('calendar/events/new/shared?'.$site, 403, json: false);
        $siteFeed = $request('actions/calendar/api/events?'.http_build_query(['siteId' => $data['otherSiteId']] + $range), 200, cp: false);
        self::assertEqualsCanonicalizing(array_keys($events), array_map(static fn (array $event): int => (int) $event['id'], $siteFeed));
        $request('actions/calendar/events-api/save', 403, $csrf + ['siteId' => $data['otherSiteId'], 'eventId' => $data['ownEvent']], cp: false);
        $request('actions/calendar/events-api/delete', 403, $csrf + ['siteId' => $data['otherSiteId'], 'eventId' => $data['ownEvent']], cp: false);
        $request('calendar/events/new/managed?'.http_build_query(['site' => $data['otherSite']]), 403, json: false);
        $request('calendar/api/events?'.http_build_query(['siteId' => $data['otherSiteId']] + $range), 403);
        $request('calendar/api/events/prepare', 403, $csrf + ['siteId' => $data['otherSiteId'], 'calendarId' => $data['calendarIds'][0]]);
        foreach (['otherAuthorEvent', 'readOnlyEvent', 'sharedEvent'] as $key) {
            $eventParams = $csrf + ['siteId' => $data['siteId'], 'eventId' => $data[$key]];
            $request('calendar/api/events/save', 404, $eventParams);
            $request('calendar/api/events/delete', 404, $eventParams);
        }
        $save = $request('calendar/api/events/save', 200, $csrf + ['siteId' => $data['siteId'], 'eventId' => $data['ownEvent']]);
        self::assertTrue($save['success']);

        $calendarForm = $request('calendar/calendars/managed', 200, json: false);
        self::assertStringNotContainsString('name="titleFormat"', $calendarForm);
        self::assertStringNotContainsString('data-calendar-field-layout', $calendarForm);
        $request('actions/calendar/calendars/save-calendar', 302, $csrf + [
            'calendarId' => $data['calendarIds'][0],
            'name' => 'Renamed delegated calendar', 'handle' => 'managed', 'color' => '#881122',
            'titleLabel' => 'Delegated event title', 'titleFormat' => 'Unapproved title format',
            'sites' => [$data['site'] => ['enabled' => '1', 'enabledByDefault' => '1']],
        ], json: false);
        $calendarForm = $request('calendar/calendars/managed', 200, json: false);
        self::assertStringContainsString('Renamed delegated calendar', $calendarForm);
        $save = $request('calendar/api/events/save', 200, $csrf + ['siteId' => $data['siteId'], 'eventId' => $data['ownEvent']]);
        self::assertSame('staff-event', $save['event']['title']);

        $copy = $request('actions/elements/duplicate', 200, $csrf + [
            'elementId' => $data['ownEvent'],
            'siteId' => $data['siteId'],
            'asUnpublishedDraft' => 1,
            'calendarCopyEditorValues' => 1,
            'title' => 'Edited title for the copy',
            'start' => '2030-05-01 14:00:00',
            'end' => '2030-05-01 15:00:00',
        ]);
        self::assertIsInt($copy['element']['id']);
        self::assertNotSame($data['ownEvent'], $copy['element']['id']);
        self::assertSame('Edited title for the copy', $copy['element']['title']);
        self::assertSame('2030-05-01 14:00:00', (new \DateTimeImmutable($copy['element']['startDate']))->format('Y-m-d H:i:s'));
        $original = $request('calendar/events/'.$data['ownEvent'].'?'.$site, 200, json: false);
        self::assertStringContainsString('staff-event', $original);
        self::assertStringNotContainsString('Edited title for the copy', $original);
    }
}
