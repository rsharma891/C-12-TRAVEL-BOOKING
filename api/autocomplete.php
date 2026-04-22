<?php
/**
 * Autocomplete API — TravelMate
 * GET /api/autocomplete.php?type=train&field=source&q=del
 * GET /api/autocomplete.php?type=hotel&q=goa
 *
 * type  : train | bus | flight | hotel | cab
 * field : source | destination (ignored for hotel)
 * q     : search query (min 1 char)
 */

error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'data' => []]);
    exit;
}

$type  = isset($_GET['type'])  ? trim($_GET['type'])  : '';
$field = isset($_GET['field']) ? trim($_GET['field']) : 'source';
$q     = isset($_GET['q'])     ? trim($_GET['q'])     : '';

if (strlen($q) < 1) {
    echo json_encode(['success' => true, 'data' => []]);
    exit;
}

$mysqli = getDBConnection();

$suggestions = [];

switch ($type) {
    case 'train':
        $col   = ($field === 'destination') ? 'destination' : 'source';
        $stmt  = $mysqli->prepare("SELECT DISTINCT {$col} as val FROM trains WHERE {$col} LIKE ? ORDER BY {$col} LIMIT 8");
        $like  = "%{$q}%";
        $stmt->bind_param('s', $like);
        $stmt->execute();
        $res   = $stmt->get_result();
        while ($row = $res->fetch_assoc()) { $suggestions[] = $row['val']; }
        $stmt->close();
        break;

    case 'bus':
        $col   = ($field === 'destination') ? 'destination' : 'source';
        $stmt  = $mysqli->prepare("SELECT DISTINCT {$col} as val FROM buses WHERE {$col} LIKE ? ORDER BY {$col} LIMIT 8");
        $like  = "%{$q}%";
        $stmt->bind_param('s', $like);
        $stmt->execute();
        $res   = $stmt->get_result();
        while ($row = $res->fetch_assoc()) { $suggestions[] = $row['val']; }
        $stmt->close();
        break;

    case 'flight':
        $col   = ($field === 'destination') ? 'destination' : 'source';
        $stmt  = $mysqli->prepare("SELECT DISTINCT {$col} as val FROM flights WHERE {$col} LIKE ? ORDER BY {$col} LIMIT 8");
        $like  = "%{$q}%";
        $stmt->bind_param('s', $like);
        $stmt->execute();
        $res   = $stmt->get_result();
        while ($row = $res->fetch_assoc()) { $suggestions[] = $row['val']; }
        $stmt->close();
        break;

    case 'hotel':
        $stmt  = $mysqli->prepare("SELECT DISTINCT location as val FROM hotels WHERE location LIKE ? ORDER BY location LIMIT 8");
        $like  = "%{$q}%";
        $stmt->bind_param('s', $like);
        $stmt->execute();
        $res   = $stmt->get_result();
        while ($row = $res->fetch_assoc()) { $suggestions[] = $row['val']; }
        $stmt->close();
        break;

    default:
        break;
}

echo json_encode(['success' => true, 'data' => array_values($suggestions)]);
