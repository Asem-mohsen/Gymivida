<?php

declare(strict_types=1);

namespace App\Support\Marketing;

/**
 * "analytics": {"events": [{"name": "demo_started", "event_id": "<uuid>"}]} from the demo
 * and registration-submit responses. gymivida.com sends these events to GA4 itself; the
 * event_id is only used to de-duplicate the Meta Pixel event. May be missing or empty.
 */
final class AnalyticsEvents
{
    /**
     * @param  array{raw?: mixed, data?: mixed}  $result  a GymRegistrationClient::parse() result
     * @return list<array{name: string, event_id: string}>
     */
    public static function fromResponse(array $result): array
    {
        $events = data_get($result, 'raw.analytics.events') ?? data_get($result, 'data.analytics.events');
        if (! is_array($events)) {
            return [];
        }

        $clean = [];
        foreach (array_slice($events, 0, 10) as $event) {
            $name = is_array($event) ? ($event['name'] ?? null) : null;
            $id = is_array($event) ? ($event['event_id'] ?? null) : null;
            if (is_string($name) && preg_match('/^[a-z0-9_]{1,40}$/', $name)
                && is_string($id) && preg_match('/^[A-Za-z0-9\-]{8,64}$/', $id)) {
                $clean[] = ['name' => $name, 'event_id' => $id];
            }
        }

        return $clean;
    }
}
