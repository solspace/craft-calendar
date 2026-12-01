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

        $http = curl_init();
        curl_setopt_array($http, [
            \CURLOPT_RETURNTRANSFER => true,
            \CURLOPT_COOKIEFILE => '',
            \CURLOPT_TIMEOUT => 20,
            \CURLOPT_USERAGENT => 'Calendar control panel integration test',
        ]);
        $request = static function (string $path, int $expectedStatus, ?array $post = null, bool $json = true) use ($http, $baseUrl): mixed {
            curl_setopt($http, \CURLOPT_URL, rtrim($baseUrl, '/').'/'.$path);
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

        $index = $request('actions/element-indexes/get-elements', 200, $csrf + [
            'elementType' => Event::class, 'source' => '*',
            'criteria' => ['siteId' => $data['siteId']],
            'viewState' => ['mode' => 'table', 'static' => false],
        ]);
        foreach (['staff-event', 'colleague-event', 'read-only-event'] as $title) {
            self::assertStringContainsString($title, $index['html']);
        }
        self::assertStringNotContainsString('hidden-event', $index['html']);

        $range = ['start' => '2030-05-01', 'end' => '2030-05-02', 'calendars' => implode(',', $data['calendarIds'])];
        $feed = $request('calendar/api/events?'.http_build_query(['siteId' => $data['siteId']] + $range), 200);
        $events = [];
        foreach ($feed as $event) {
            $events[(int) $event['id']] = $event;
        }
        self::assertEqualsCanonicalizing([$data['ownEvent'], $data['otherAuthorEvent'], $data['readOnlyEvent']], array_keys($events));
        self::assertTrue($events[$data['ownEvent']]['canEdit']);
        foreach (['otherAuthorEvent', 'readOnlyEvent'] as $key) {
            $event = $events[$data[$key]];
            self::assertFalse($event['canEdit']);
            self::assertFalse($event['editable']);
            self::assertStringContainsString('/calendar/events/'.$data[$key], $event['url']);
            $request('calendar/events/'.$data[$key].'?'.$site, 200, json: false);
        }

        $request('calendar/events/new/readOnly?'.$site, 403, json: false);
        $request('calendar/events/new/managed?'.http_build_query(['site' => $data['otherSite']]), 403, json: false);
        $request('calendar/api/events?'.http_build_query(['siteId' => $data['otherSiteId']] + $range), 403);
        $request('calendar/api/events/prepare', 403, $csrf + ['siteId' => $data['otherSiteId'], 'calendarId' => $data['calendarIds'][0]]);
        foreach (['otherAuthorEvent', 'readOnlyEvent'] as $key) {
            $eventParams = $csrf + ['siteId' => $data['siteId'], 'eventId' => $data[$key]];
            $request('calendar/api/events/save', 404, $eventParams);
            $request('calendar/api/events/delete', 404, $eventParams);
        }
        $save = $request('calendar/api/events/save', 200, $csrf + ['siteId' => $data['siteId'], 'eventId' => $data['ownEvent']]);
        self::assertTrue($save['success']);
    }
}
