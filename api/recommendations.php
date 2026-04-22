<?php
/**
 * Recommendations API v2 — TravelMate
 * GET /api/recommendations.php?type=hotel&limit=6
 * Returns top-rated routes with image fallback and popularity score.
 */

require_once '../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$mysqli = getDBConnection();

// Params
$type  = isset($_GET['type'])  ? trim($_GET['type'])      : '';
$limit = isset($_GET['limit']) ? intval($_GET['limit'])   : 6;
$limit = max(1, min($limit, 20));

$validTypes = ['train', 'bus', 'flight', 'cab', 'hotel'];
if (empty($type) || !in_array($type, $validTypes)) {
    jsonResponse(['success' => false, 'message' => 'Invalid or missing route type.'], 400);
}

// Fallback images per type (Unsplash CDN)
$fallbackImages = [
    'hotel'  => [
        'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=600&q=70',
        'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?w=600&q=70',
        'https://images.unsplash.com/photo-1551882547-ff40c63fe5fa?w=600&q=70',
        'https://images.unsplash.com/photo-1582719508461-905c673771fd?w=600&q=70',
    ],
    'train'  => [
        'https://images.unsplash.com/photo-1540026145354-2d8bd21a3bcc?w=600&q=70',
        'https://images.unsplash.com/photo-1474487548417-781cb71495f3?w=600&q=70',
    ],
    'bus'    => [
        'https://images.unsplash.com/photo-1570125909517-53cb21c89ff2?w=600&q=70',
        'https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?w=600&q=70',
    ],
    'flight' => [
        'https://images.unsplash.com/photo-1436491865332-7a61a109cc05?w=600&q=70',
        'https://images.unsplash.com/photo-1464037866556-6812c9d1c72e?w=600&q=70',
    ],
    'cab'    => [
        'https://images.unsplash.com/photo-1610647752706-3bb12232b3ab?w=600&q=70',
        'https://images.unsplash.com/photo-1549317661-bd32c8ce0db2?w=600&q=70',
    ],
];

try {
    $query = "
        SELECT
            r.id,
            r.name,
            r.type,
            r.source,
            r.destination,
            r.price,
            r.available_seats,
            r.image,
            r.description,
            r.departure_time,
            r.arrival_time,
            r.details,
            COALESCE(AVG(rv.rating), 0)  AS avg_rating,
            COUNT(rv.id)                  AS review_count,
            (COALESCE(AVG(rv.rating), 0) * 0.6 + LEAST(COUNT(rv.id), 10) * 0.4) AS popularity_score
        FROM routes r
        LEFT JOIN bookings b ON r.id = b.route_id
        LEFT JOIN reviews rv ON b.id = rv.booking_id
        WHERE r.type = ?
        GROUP BY r.id
        ORDER BY popularity_score DESC, r.id DESC
        LIMIT ?
    ";

    $recommendations = mysqliFetchAll($mysqli, $query, [$type, $limit], 'si');

    // Post-process
    $imgPool = $fallbackImages[$type] ?? $fallbackImages['hotel'];
    foreach ($recommendations as $idx => &$row) {
        // Parse JSON details
        if (isset($row['details']) && is_string($row['details'])) {
            $row['details'] = json_decode($row['details'], true) ?: [];
        }
        // Image fallback
        if (empty($row['image'])) {
            $row['image'] = $imgPool[$idx % count($imgPool)];
        }
        // Cast numeric fields
        $row['avg_rating']       = round(floatval($row['avg_rating']), 1);
        $row['review_count']     = intval($row['review_count']);
        $row['popularity_score'] = round(floatval($row['popularity_score']), 2);
        $row['price']            = floatval($row['price']);
    }
    unset($row);

    jsonResponse([
        'success' => true,
        'data'    => $recommendations,
        'type'    => $type,
        'count'   => count($recommendations),
    ]);

} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Error fetching recommendations.'], 500);
}
