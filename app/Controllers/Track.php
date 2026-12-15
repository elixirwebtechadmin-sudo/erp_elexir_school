<?php

namespace App\Controllers;

/**
 * Live bus location, no login: each bus has a secret link /track/{token}.
 *  - GET  /track/{token}                      → page for the driver's phone: "Start sharing location"
 *  - POST /track/{token}                      → from that page: lat, lng, speed (m/s)
 *  - GET  /track/{token}/update?lat=&lng=&speed=  → for GPS devices that can call a URL (speed in km/h)
 * The token is the only key, so the school can make a new one from Buses if a link leaks.
 */
class Track extends BaseController
{
    protected function bus(string $token): ?array
    {
        if (! preg_match('/^[a-f0-9]{32}$/', $token)) {
            return null;
        }

        return db_connect()->query('SELECT v.id, v.reg_no, v.bus_no, v.driver_name, v.status, v.location_at, s.name school_name, s.logo_url
            FROM vehicles v JOIN schools s ON s.id = v.school_id WHERE v.track_token = ?', [$token])->getRowArray();
    }

    public function page(string $token)
    {
        $bus = $this->bus($token);
        if (! $bus) {
            return $this->response->setStatusCode(404)->setBody('This live location link is not valid any more. Ask the school office for the new link.');
        }

        return view('track', ['bus' => $bus, 'token' => $token]);
    }

    public function post(string $token)
    {
        $s = $this->request->getPost('speed');

        return $this->save($token, $this->request->getPost('lat'), $this->request->getPost('lng'), is_numeric($s) ? (float) $s * 3.6 : null);   // browser speed is m/s
    }

    public function get(string $token)
    {
        $speed = $this->request->getGet('speed');

        return $this->save($token, $this->request->getGet('lat'), $this->request->getGet('lng') ?? $this->request->getGet('lon'), $speed !== null && $speed !== '' ? (float) $speed : null);
    }

    protected function save(string $token, $lat, $lng, ?float $kmph)
    {
        $bus = $this->bus($token);
        if (! $bus || $bus['status'] !== 'Active') {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'error' => 'Unknown or inactive bus link.']);
        }
        if (! is_numeric($lat) || ! is_numeric($lng) || abs((float) $lat) > 90 || abs((float) $lng) > 180 || ((float) $lat == 0.0 && (float) $lng == 0.0)) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => 'Send lat and lng.']);
        }
        // at most one update every 5 seconds per bus
        if ($bus['location_at'] && time() - strtotime($bus['location_at']) < 5) {
            return $this->response->setJSON(['ok' => true, 'skipped' => true]);
        }
        db_connect()->table('vehicles')->where('id', $bus['id'])->update(['latitude' => round((float) $lat, 7), 'longitude' => round((float) $lng, 7),
            'speed_kmph' => $kmph !== null && $kmph >= 0 && $kmph < 200 ? round($kmph, 1) : null, 'location_at' => date('Y-m-d H:i:s')]);

        return $this->response->setJSON(['ok' => true, 'at' => date('H:i:s')]);
    }
}
