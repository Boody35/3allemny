<?php
// AJAX endpoint: returns matching courses as JSON.
// Example: api/courses.php?q=web&faculty=All&type=Core&year=2
// Response: {"ok":true,"count":1,"courses":[{...}]}
//       or  {"ok":false,"error":"message"}
require_once '../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

// Send a JSON answer with an HTTP status code and stop.
function send_json($data, $status)
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

// The catalog is public, so no sign-in is needed to search.
$q       = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$faculty = isset($_GET['faculty']) ? (string) $_GET['faculty'] : 'All';
$type    = isset($_GET['type']) ? (string) $_GET['type'] : 'All';
$year    = isset($_GET['year']) ? (string) $_GET['year'] : 'All';

// Server-side validation (same rules as the JavaScript).
if (!is_valid_search($q)) {
    send_json(array('ok' => false, 'error' => 'Search may use letters, numbers, spaces and . & \' - (max 50).'), 400);
}
if ($type !== 'All' && !in_array($type, $COURSE_TYPES, true)) {
    send_json(array('ok' => false, 'error' => 'Unknown course type.'), 400);
}
if ($year !== 'All' && !in_array((int) $year, $COURSE_YEARS, true)) {
    send_json(array('ok' => false, 'error' => 'Unknown academic year.'), 400);
}
if (strlen($faculty) > 40) {
    send_json(array('ok' => false, 'error' => 'Unknown subject.'), 400);
}

// Build the WHERE part step by step. Values are never put into the SQL
// text; they go into $params and are bound by the prepared statement.
$sql    = 'SELECT c.code, c.title, c.subject, c.course_type, c.academic_year, c.instructor, c.summary, c.skills, c.image,
                  (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.course_id) AS lesson_count
           FROM courses c WHERE 1 = 1';
$params = array();

if ($q !== '') {
    $sql .= ' AND (c.title LIKE ? OR c.code LIKE ? OR c.instructor LIKE ? OR c.summary LIKE ? OR c.skills LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $like);
}
if ($faculty !== 'All') {
    $sql .= ' AND c.subject = ?';
    $params[] = $faculty;
}
if ($type !== 'All') {
    $sql .= ' AND c.course_type = ?';
    $params[] = $type;
}
if ($year !== 'All') {
    $sql .= ' AND c.academic_year = ?';
    $params[] = (int) $year;
}
$sql .= ' ORDER BY c.academic_year, c.title';

try {
    $stmt = get_db()->prepare($sql);
    $stmt->execute($params);
    $courses = $stmt->fetchAll();
    // Send the full image path so JavaScript does not need to know the folders.
    foreach ($courses as $i => $course) {
        $courses[$i]['image'] = cover_path($course['image']);
        $courses[$i]['lesson_count'] = (int) $course['lesson_count'];
    }
} catch (PDOException $ex) {
    send_json(array('ok' => false, 'error' => 'The course list could not be loaded.'), 500);
}

send_json(array('ok' => true, 'count' => count($courses), 'courses' => $courses), 200);
