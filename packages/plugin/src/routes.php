<?php

return [
    'calendar/bookings' => 'calendar/bookings/index',
    'calendar/bookings/requests' => 'calendar/bookings/requests',
    'calendar/bookings/privacy' => 'calendar/booking-data/index',
    'calendar/bookings/spam' => 'calendar/bookings/spam',
    'calendar/bookings/schedule' => 'calendar/bookings/schedule',
    'calendar/bookings/new' => 'calendar/bookings/edit',
    'calendar/bookings/<bookingId:\d+>' => 'calendar/bookings/edit',
    // Overview
    'calendar' => 'calendar/settings/default-view',
    'calendar/overview' => 'calendar/overview',
    'calendar/<year:\d+>/<month:\d+>/<day:\d+>' => 'calendar/overview',
    'calendar/<year:\d+>/<month:\d+>/<day:\d+>/<view:day|week|month|agenda|year>' => 'calendar/overview',

    // Calendars
    'calendar/calendars' => 'calendar/calendars/calendars-index',
    'calendar/calendars/new' => 'calendar/calendars/create-calendar',
    'calendar/calendars/duplicate' => 'calendar/calendars/duplicate',
    'calendar/calendars/delete' => 'calendar/calendars/delete',
    'calendar/calendars/<handle:[\w\-]+>' => 'calendar/calendars/edit-calendar',

    // Events
    'calendar/events' => 'calendar/events/events-index',
    'calendar/events/delete' => 'elements/delete',
    'calendar/events/new' => 'calendar/events/create-event',
    'calendar/events/new/<handle:[\w\-]+>' => 'calendar/events/create-event',
    'calendar/events/<elementId:\d+>' => 'elements/edit',

    // API calls
    'GET calendar/api/calendars' => 'calendar/api/calendars',
    'GET calendar/api/events' => 'calendar/api/events',
    'POST calendar/api/events' => 'calendar/api/create-event',
    'POST calendar/api/events/overlaps' => 'calendar/overlaps/preview',
    'POST calendar/api/events/prepare' => 'calendar/api/prepare-event',
    'POST calendar/api/events/save' => 'calendar/events-api/save',
    'POST calendar/api/events/delete' => 'calendar/events-api/delete',
    'POST calendar/api/events/move' => 'calendar/events-api/move',
    'POST calendar/api/events/resize' => 'calendar/events-api/resize',
    'POST calendar/api/events/history' => 'calendar/events-api/history',
    'POST calendar/api/events/duplicate' => 'calendar/events-api/duplicate',
    'POST calendar/api/events/cancel' => 'calendar/events-api/cancel',
    'POST calendar/api/events/edit-following' => 'calendar/events-api/edit-following',

    'POST calendar/api/ai/generate-event' => 'calendar/solspace-ai/generate-event',
    'POST calendar/api/ai/generate-calendar' => 'calendar/solspace-ai/generate-calendar',

    'calendar/events/api/first-occurrence-date' => 'calendar/events-api/first-occurrence-date',
    'calendar/events/api/create' => 'calendar/events-api/create',
    'calendar/events/api/attributes' => 'calendar/events-api/attributes',
    'calendar/events/api/custom-fields' => 'calendar/events-api/custom-fields',

    // Settings
    'calendar/settings/diagnostics' => 'calendar/diagnostics/index',
    'calendar/settings/license' => 'calendar/settings/license',
    'calendar/settings/general' => 'calendar/settings/general',
    'calendar/settings/overview' => 'calendar/settings/overview',
    'calendar/settings/events' => 'calendar/settings/events',
    'calendar/settings/bookings' => 'calendar/settings/bookings',
    'calendar/settings/booking-defaults' => 'calendar/settings/booking-defaults',
    'calendar/settings/booking-fields' => 'calendar/bookings/fields',
    'calendar/settings/booking-notifications' => 'calendar/bookings/notifications',
    'calendar/settings/guest-access' => 'calendar/settings/guest-access',
    'calendar/settings/spam-protection' => 'calendar/settings/spam-protection',
    'calendar/settings/ics' => 'calendar/settings/ics',
    'GET calendar/settings/solspaceai/usage' => 'calendar/solspace-ai/usage',
    'GET calendar/settings/solspaceai/plans' => 'calendar/solspace-ai/plans',
    'POST calendar/settings/solspaceai/create-checkout-session' => 'calendar/solspace-ai/create-checkout-session',
    'calendar/settings/solspaceai' => 'calendar/settings/solspaceai',
    'calendar/settings/demo-templates' => 'calendar/code-pack/list-contents',

    // Legacy redirect
    'calendar/solspace-ai' => 'calendar/settings/solspaceai',
];
