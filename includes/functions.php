<?php
// Shared helper functions used by every page.
// Each page starts with: require_once 'includes/functions.php';

require_once __DIR__ . '/db.php';

// Start the PHP session with safer cookie settings.
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(array('httponly' => true, 'samesite' => 'Lax'));
    session_start();
}

// Allowed values. The server only accepts values from these lists.
$COURSE_TYPES = array('LRA', 'Core', 'Major', 'Elective');
$COURSE_YEARS = array(1, 2, 3, 4);
$SUBJECTS     = array('Computer Science', 'Humanities', 'Engineering', 'Business', 'Sciences');
$FACULTIES    = array('Computer Science', 'Engineering', 'Sciences', 'Business', 'Pharmacy', 'Art & Design');
$ROLES        = array('student', 'admin');

// Regular expressions (the same rules are used in js/validation.js).
define('EMAIL_PATTERN',    '/^[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}$/');
define('NAME_PATTERN',     "/^[A-Za-z][A-Za-z .'-]{1,59}$/");
define('PASSWORD_PATTERN', '/^(?=.*[A-Za-z])(?=.*[0-9]).{8,72}$/');
define('SEARCH_PATTERN',   '/^[A-Za-z0-9 .&\'-]{0,50}$/');
define('CODE_PATTERN',     '/^[A-Z]{3,5}$/');
define('TITLE_PATTERN',    '/^[^<>]{3,80}$/u');
define('SKILLS_PATTERN',   '/^[A-Za-z0-9 ,.+#\/&\'-]{0,200}$/');
define('NOTE_MAX_LENGTH', 2000);

// Escape text before printing it into the page (prevents XSS).
function e($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

// Send the browser to another page and stop this script.
function redirect($page)
{
    header('Location: ' . $page);
    exit;
}

// Read a trimmed text value from $_POST ('' when missing).
function post_text($name)
{
    return isset($_POST[$name]) ? trim((string) $_POST[$name]) : '';
}

// Length of a text in characters (Arabic/Japanese letters count as one).
function text_length($text)
{
    return mb_strlen($text, 'UTF-8');
}

// ---------- Validation helpers (return true or false) ----------

function is_valid_email($email)
{
    return strlen($email) <= 100 && preg_match(EMAIL_PATTERN, $email) === 1;
}

// Used when signing in: any stored password is 6-72 characters.
function is_valid_password($password)
{
    return strlen($password) >= 6 && strlen($password) <= 72;
}

// Used for new accounts: 8-72 characters with at least one letter and one digit.
function is_strong_password($password)
{
    return preg_match(PASSWORD_PATTERN, $password) === 1;
}

function is_valid_name($name)
{
    return preg_match(NAME_PATTERN, $name) === 1;
}

function is_valid_search($text)
{
    return preg_match(SEARCH_PATTERN, $text) === 1;
}

// ---------- CSRF protection ----------

// Return the token for this session (create it the first time).
function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Hidden form field that carries the token.
function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '" />' . "\n";
}

// Return true when the submitted token matches the session token.
function is_valid_csrf()
{
    $sent = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    return is_string($sent) && $sent !== '' && hash_equals(csrf_token(), $sent);
}

// ---------- Sign-in, roles and authorization ----------

function is_logged_in()
{
    return isset($_SESSION['user_id']);
}

// Save the user id in the session after a successful sign-in or sign-up.
function log_in_user($userId)
{
    session_regenerate_id(true);   // new session id prevents session fixation
    $_SESSION['user_id'] = (int) $userId;
}

// Load the signed-in user's row from the database (cached per request).
// The role is read from the database every time, so a role change
// made by an admin takes effect on the next page load.
function current_user()
{
    static $user = null;
    if ($user === null && is_logged_in()) {
        $stmt = get_db()->prepare(
            'SELECT user_id, full_name, email, role, faculty, academic_year, created_at
             FROM users WHERE user_id = ?'
        );
        $stmt->execute(array($_SESSION['user_id']));
        $user = $stmt->fetch();
    }
    return $user;
}

function is_admin()
{
    $user = current_user();
    return $user && $user['role'] === 'admin';
}

// Protected pages call this first. Visitors who are not signed in
// are sent to the sign-in page.
function require_login()
{
    if (!is_logged_in() || !current_user()) {
        $_SESSION = array();
        $_SESSION['flash'] = 'Please log in to continue.';
        redirect('login.php');
    }
}

// Admin pages call this first. Students get "403 Forbidden".
function require_admin()
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        header('Content-Type: text/html; charset=utf-8');
        echo 'Forbidden: this page is only for administrators. <a href="home.php">Back to home</a>';
        exit;
    }
}

// Read a one-time message saved before a redirect.
function take_flash()
{
    $message = isset($_SESSION['flash']) ? $_SESSION['flash'] : '';
    unset($_SESSION['flash']);
    return $message;
}

// ---------- Progress helpers (admin reports) ----------

// Remember that a student opened a lesson (one row per user + lesson).
function record_progress($userId, $lessonId)
{
    $stmt = get_db()->prepare(
        'INSERT INTO lesson_progress (user_id, lesson_id) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE last_viewed = CURRENT_TIMESTAMP'
    );
    $stmt->execute(array($userId, $lessonId));
}

// For one user: every course they opened, how many lessons they viewed,
// the furthest lesson number and the last visit.
function user_progress($userId)
{
    $stmt = get_db()->prepare(
        'SELECT c.course_id, c.code, c.title,
                (SELECT COUNT(*) FROM lessons x WHERE x.course_id = c.course_id) AS total,
                COUNT(p.lesson_id) AS viewed, MAX(l.lesson_number) AS furthest,
                MAX(p.last_viewed) AS last_visit
         FROM lesson_progress p
         JOIN lessons l ON l.lesson_id = p.lesson_id
         JOIN courses c ON c.course_id = l.course_id
         WHERE p.user_id = ?
         GROUP BY c.course_id, c.code, c.title
         ORDER BY last_visit DESC'
    );
    $stmt->execute(array($userId));
    return $stmt->fetchAll();
}

// For one course: every user who opened it and how far they got.
function course_learners($courseId)
{
    $stmt = get_db()->prepare(
        'SELECT u.user_id, u.full_name, u.email,
                COUNT(p.lesson_id) AS viewed, MAX(l.lesson_number) AS furthest,
                MAX(p.last_viewed) AS last_visit
         FROM lesson_progress p
         JOIN lessons l ON l.lesson_id = p.lesson_id
         JOIN users u ON u.user_id = p.user_id
         WHERE l.course_id = ?
         GROUP BY u.user_id, u.full_name, u.email
         ORDER BY last_visit DESC'
    );
    $stmt->execute(array($courseId));
    return $stmt->fetchAll();
}

// Percent rounded up to steps of 10 for the CSS classes w10 ... w100.
function percent_class($done, $total)
{
    if ($total < 1 || $done < 1) {
        return 'w0';
    }
    return 'w' . (int) (ceil(min($done, $total) / $total * 10) * 10);
}

// Short text for a user's study details ("Website administrator" for admins).
function study_text($user)
{
    if ($user['role'] === 'admin') {
        return 'Website administrator';
    }
    return $user['faculty'] . ' · Year ' . (int) $user['academic_year'];
}

// ---------- Course and lesson helpers ----------

// Find one course by its code (for example WEB). Returns false if not found.
function find_course($code)
{
    if (preg_match(CODE_PATTERN, $code) !== 1) {
        return false;
    }
    $stmt = get_db()->prepare('SELECT * FROM courses WHERE code = ?');
    $stmt->execute(array($code));
    return $stmt->fetch();
}

// Return all lessons of a course in order.
function course_lessons($courseId)
{
    $stmt = get_db()->prepare(
        'SELECT lesson_id, lesson_number, title FROM lessons
         WHERE course_id = ? ORDER BY lesson_number'
    );
    $stmt->execute(array($courseId));
    return $stmt->fetchAll();
}

// All courses with their number of lessons, for cards.
function all_courses()
{
    return get_db()->query(
        'SELECT c.*, (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.course_id) AS lesson_count
         FROM courses c ORDER BY c.academic_year, c.title'
    )->fetchAll();
}

// Split "HTML, CSS, JavaScript" into an array of skills.
function skill_list($skills)
{
    $list = array();
    foreach (explode(',', $skills) as $skill) {
        if (trim($skill) !== '') {
            $list[] = trim($skill);
        }
    }
    return $list;
}

// List the image files in a folder (used by the admin forms).
function image_files($folder)
{
    $files = array();
    foreach (glob(__DIR__ . '/../images/' . $folder . '/*.svg') as $path) {
        $files[] = basename($path);
    }
    sort($files);
    return $files;
}

// Path of a course cover image (falls back to the default cover).
function cover_path($image)
{
    $file = basename((string) $image);
    if ($file === '' || !file_exists(__DIR__ . '/../images/courses/' . $file)) {
        $file = 'default.svg';
    }
    return 'images/courses/' . $file;
}

// Print lesson text as XHTML. Rules (simple enough for admins):
//   a blank line starts a new paragraph,
//   a block where every line starts with "- " becomes a bullet list.
// Everything is escaped, so no HTML from the database reaches the page.
function render_lesson_content($text)
{
    $text   = str_replace("\r\n", "\n", $text);
    $blocks = preg_split('/\n\s*\n/', trim($text));

    foreach ($blocks as $block) {
        $lines  = explode("\n", trim($block));
        $isList = true;
        foreach ($lines as $line) {
            if (strpos(trim($line), '- ') !== 0) {
                $isList = false;
            }
        }

        if ($isList) {
            echo "<ul class=\"lesson-list\">\n";
            foreach ($lines as $line) {
                echo '  <li>' . e(substr(trim($line), 2)) . "</li>\n";
            }
            echo "</ul>\n";
        } else {
            echo '<p>' . nl2br(e($block)) . "</p>\n";
        }
    }
}

// Print one course card (home page and landing page). The catalog
// builds the same markup in JavaScript from the JSON response.
function course_card($course, $link)
{
    echo '<div class="course-card">' . "\n";
    echo '  <a class="card-image" href="' . e($link) . '"><img src="' . e(cover_path($course['image'])) . '" alt="" width="320" height="180" /></a>' . "\n";
    echo '  <div class="card-body">' . "\n";
    echo '    <p class="provider"><img src="images/favicon.png" alt="" width="20" height="20" /> 3allemny &middot; ' . e($course['instructor']) . '</p>' . "\n";
    echo '    <h3><a href="' . e($link) . '">' . e($course['title']) . '</a></h3>' . "\n";
    echo '    <p class="card-skills"><strong>Skills you\'ll gain:</strong> ' . e($course['skills']) . '</p>' . "\n";
    echo '    <p class="card-meta">' . e($course['course_type']) . ' &middot; Year ' . e($course['academic_year']) . ' &middot; ' . (int) $course['lesson_count'] . ' lessons</p>' . "\n";
    echo '  </div>' . "\n";
    echo '</div>' . "\n";
}
