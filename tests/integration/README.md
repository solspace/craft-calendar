# Signed-in control panel regression

Use a fresh, disposable Craft installation with Calendar from this checkout installed. Run Craft Pro with `CRAFT_ENVIRONMENT=test` and `CRAFT_EDITION=pro`. The web root must be reachable over loopback, and the PHP CLI needs cURL.

From the Calendar repository, seed the installation, then run the test against its control panel URL.

```sh
umask 077
CRAFT_ENVIRONMENT=test CRAFT_EDITION=pro php tests/integration/calendar-control-panel-fixture.php /path/to/disposable-craft > /tmp/calendar-role-fixture.json
CALENDAR_TEST_CP_URL=http://127.0.0.1:8080/admin \
  CALENDAR_TEST_CP_FIXTURE=/tmp/calendar-role-fixture.json \
  vendor/bin/phpunit tests/integration/CalendarControlPanelPermissionsTest.php
```

The fixture adds a second site, three event calendars, and a synthetic staff user. The JSON contains the generated test password. Reuse it when rerunning the HTTP test against the same fixture.
