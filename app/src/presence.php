<?php

declare(strict_types=1);

// Who is sitting in the 3D hall (port of app/api/presence/route.ts). A visitor claims a seat for a video,
// refreshes it every few seconds and gets back everybody else. No personal data: a random id and a colour.

const HALL_SEATS = 42;       // 6 rows x 7 seats in hall.glb
const HALL_VIEWER_SEAT = 19; // every visitor's own camera sits here, nobody is assigned to it
const PRESENCE_TTL = 25;     // seconds
const SEAT_COLORS = ['#d6a45d', '#7596b5', '#c0504d', '#5aa57b', '#9b7bd1', '#e8edf5', '#e07a5f', '#4cc9f0'];

function handle_presence(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        presence_reply(['error' => 'method not allowed'], 405);
        return;
    }

    $body = json_decode((string) file_get_contents('php://input', false, null, 0, 1000), true);
    $videoId = is_array($body) ? ($body['videoId'] ?? null) : null;
    $visitorId = is_array($body) ? ($body['visitorId'] ?? null) : null;
    if (!is_string($videoId) || !preg_match('/^[A-Za-z0-9_-]{1,40}$/', $videoId)
        || !is_string($visitorId) || !preg_match('/^[A-Za-z0-9-]{8,64}$/', $visitorId)) {
        presence_reply(['error' => 'bad request'], 400);
        return;
    }

    if (!empty($body['leave'])) {
        db()->prepare('DELETE FROM presence WHERE video_id = ? AND visitor_id = ?')->execute([$videoId, $visitorId]);
        presence_reply(['ok' => true]);
        return;
    }

    if (published_video($videoId) === null) {
        presence_reply(['error' => 'not found'], 404);
        return;
    }

    take_seat($videoId, $visitorId);

    $others = db()->prepare('SELECT seat, color FROM presence WHERE video_id = ? AND visitor_id <> ?');
    $others->execute([$videoId, $visitorId]);
    $occupants = [];
    foreach ($others->fetchAll() as $row) {
        $occupants[] = ['seat' => (int) $row['seat'], 'color' => $row['color']];
    }
    presence_reply(['occupants' => $occupants]);
}

/** Keeps the visitor's seat alive, or gives them a free one. A full hall just means no seat. */
function take_seat(string $videoId, string $visitorId): void
{
    $now = gmdate('Y-m-d H:i:s');
    db()->prepare('DELETE FROM presence WHERE video_id = ? AND last_seen < ?')
        ->execute([$videoId, gmdate('Y-m-d H:i:s', time() - PRESENCE_TTL)]);

    for ($attempt = 0; $attempt < 6; $attempt++) {
        $query = db()->prepare('SELECT visitor_id, seat FROM presence WHERE video_id = ?');
        $query->execute([$videoId]);
        $taken = [];
        foreach ($query->fetchAll() as $row) {
            if ($row['visitor_id'] === $visitorId) {
                db()->prepare('UPDATE presence SET last_seen = ? WHERE video_id = ? AND visitor_id = ?')
                    ->execute([$now, $videoId, $visitorId]);
                return;
            }
            $taken[] = (int) $row['seat'];
        }

        $free = array_values(array_diff(range(0, HALL_SEATS - 1), $taken, [HALL_VIEWER_SEAT]));
        if ($free === []) {
            return;
        }

        try {
            db()->prepare('INSERT INTO presence (video_id, visitor_id, seat, color, last_seen) VALUES (?, ?, ?, ?, ?)')
                ->execute([
                    $videoId,
                    $visitorId,
                    $free[random_int(0, count($free) - 1)],
                    SEAT_COLORS[abs(crc32($visitorId)) % count(SEAT_COLORS)],
                    $now,
                ]);
            return;
        } catch (PDOException $error) {
            // 23000: somebody else took the seat in between. Try again.
            if ($error->getCode() !== '23000') {
                throw $error;
            }
        }
    }
}

function presence_reply(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    echo json_encode($data);
}
