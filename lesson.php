<?php
// One lesson with the course outline, previous/next links and personal notes.
// Example: lesson.php?code=WEB&n=2   (signed-in users only)
require_once 'includes/functions.php';
require_login();

$code   = isset($_GET['code']) ? (string) $_GET['code'] : '';
$number = isset($_GET['n']) ? (int) $_GET['n'] : 1;
$course = find_course($code);
$lesson = false;

if ($course) {
    $stmt = get_db()->prepare('SELECT * FROM lessons WHERE course_id = ? AND lesson_number = ?');
    $stmt->execute(array($course['course_id'], $number));
    $lesson = $stmt->fetch();
}

$userId    = current_user()['user_id'];
$isAdmin   = is_admin();
$noteError = '';

// Students: remember that this lesson was opened (admins only preview).
if ($lesson && !$isAdmin && $_SERVER['REQUEST_METHOD'] === 'GET') {
    record_progress($userId, $lesson['lesson_id']);
}

// ----- Save the note (POST) -----
if ($lesson && !$isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $noteText = post_text('note');

    if (!is_valid_csrf()) {
        $noteError = 'Your session expired. Please reload the page and try again.';
    } elseif (text_length($noteText) > NOTE_MAX_LENGTH) {
        $noteError = 'Notes can be at most ' . NOTE_MAX_LENGTH . ' characters.';
    } else {
        if ($noteText === '') {
            // An empty note removes the saved note.
            $stmt = get_db()->prepare('DELETE FROM lesson_notes WHERE user_id = ? AND lesson_id = ?');
            $stmt->execute(array($userId, $lesson['lesson_id']));
            $_SESSION['flash'] = 'Note cleared.';
        } else {
            // Insert a new note or update the existing one for this user + lesson.
            $stmt = get_db()->prepare(
                'INSERT INTO lesson_notes (user_id, lesson_id, note_text) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE note_text = VALUES(note_text)'
            );
            $stmt->execute(array($userId, $lesson['lesson_id'], $noteText));
            $_SESSION['flash'] = 'Note saved.';
        }
        // Post/Redirect/Get: reloading the page will not resubmit the form.
        redirect('lesson.php?code=' . urlencode($course['code']) . '&n=' . $lesson['lesson_number'] . '#notes-panel');
    }
}

if (!$lesson) {
    http_response_code(404);
}

$lessons = $course ? course_lessons($course['course_id']) : array();
$note    = '';
if ($lesson) {
    if (isset($noteText) && $noteError !== '') {
        $note = $noteText; // keep what the user typed after an error
    } else {
        $stmt = get_db()->prepare('SELECT note_text FROM lesson_notes WHERE user_id = ? AND lesson_id = ?');
        $stmt->execute(array($userId, $lesson['lesson_id']));
        $row  = $stmt->fetch();
        $note = $row ? $row['note_text'] : '';
    }
}
$flash = take_flash();

$pageTitle  = $lesson ? $lesson['title'] : 'Lesson not found';
$activePage = 'courses';
$scripts    = array('lesson.js');
require 'includes/header.php';

if (!$lesson) {
?>
<div class="container">
  <div class="panel empty-state">
    <h1>Lesson not found</h1>
    <p>This lesson does not exist. Please choose a lesson from the course page.</p>
    <p><a class="btn" href="<?php echo $course ? 'course.php?code=' . e($course['code']) : 'courses.php'; ?>">Back</a></p>
  </div>
</div>
<?php
} else {
    $base     = 'lesson.php?code=' . e($course['code']) . '&amp;n=';
    $total    = count($lessons);
    $position = 0;
    foreach ($lessons as $i => $item) {
        if ($item['lesson_id'] === $lesson['lesson_id']) {
            $position = $i;
        }
    }
    $previous = $position > 0 ? $lessons[$position - 1] : null;
    $next     = $position < $total - 1 ? $lessons[$position + 1] : null;
    // Progress bar width in steps of 10% (CSS classes w10 ... w100, no inline style).
    $percent  = (int) (ceil(($position + 1) / $total * 10) * 10);
?>
<div class="container lesson-page">
  <p class="breadcrumb"><a href="courses.php">Courses</a> <span>&rsaquo;</span> <a href="course.php?code=<?php echo e($course['code']); ?>"><?php echo e($course['title']); ?></a> <span>&rsaquo;</span> Lesson <?php echo (int) $lesson['lesson_number']; ?></p>

  <div class="lesson-layout">
    <div class="lesson-menu" id="lesson-list">
      <p class="menu-course"><?php echo e($course['title']); ?></p>
      <div class="progress"><div class="progress-bar w<?php echo $percent; ?>"></div></div>
      <p class="hint">Lesson <?php echo $position + 1; ?> of <?php echo $total; ?></p>
      <ol>
<?php foreach ($lessons as $item) { ?>
        <li><a href="<?php echo $base . (int) $item['lesson_number']; ?>"<?php if ($item['lesson_id'] === $lesson['lesson_id']) { echo ' class="current"'; } ?>><?php echo e($item['title']); ?></a></li>
<?php } ?>
      </ol>
    </div>

    <div class="lesson-main">
      <div class="panel lesson">
        <p class="meta">Lesson <?php echo (int) $lesson['lesson_number']; ?></p>
        <h1><?php echo e($lesson['title']); ?></h1>
<?php render_lesson_content($lesson['content']); ?>
<?php if ($lesson['image'] !== null && $lesson['image'] !== '') { ?>
        <p class="lesson-figure"><img src="images/lessons/<?php echo e(basename($lesson['image'])); ?>" alt="Illustration for <?php echo e($lesson['title']); ?>" /></p>
<?php } ?>
<?php if ($lesson['code_example'] !== null && $lesson['code_example'] !== '') { ?>
        <h2 class="example-title">Example</h2>
        <pre><?php echo e($lesson['code_example']); ?></pre>
<?php } ?>
        <div class="practice-box">
          <h2>Practice</h2>
          <p><?php echo e($lesson['practice']); ?></p>
        </div>

        <div class="lesson-nav">
<?php if ($previous) { ?>
          <a class="btn btn-outline" href="<?php echo $base . (int) $previous['lesson_number']; ?>">&larr; Previous lesson</a>
<?php } else { ?>
          <span></span>
<?php } ?>
<?php if ($next) { ?>
          <a class="btn" href="<?php echo $base . (int) $next['lesson_number']; ?>">Next lesson &rarr;</a>
<?php } else { ?>
          <a class="btn" href="course.php?code=<?php echo e($course['code']); ?>">Finish course</a>
<?php } ?>
        </div>
      </div>

<?php if (!$isAdmin) { ?>
      <div class="panel" id="notes-panel">
        <form id="note-form" action="<?php echo $base . (int) $lesson['lesson_number']; ?>" method="post">
          <div>
            <?php echo csrf_field(); ?>
            <label for="notes">My notes for this lesson</label>
            <textarea id="notes" name="note" rows="5" cols="60"><?php echo e($note); ?></textarea>
            <p class="hint"><span id="note-count"><?php echo text_length($note); ?></span> / <?php echo NOTE_MAX_LENGTH; ?> characters. Only you can see your notes. Save an empty note to delete it.</p>
            <p class="field-error" id="note-error"><?php echo e($noteError); ?></p>
            <button class="btn" type="submit">Save note</button>
<?php if ($flash !== '') { ?>
            <span class="success" id="lesson-status"><?php echo e($flash); ?></span>
<?php } ?>
          </div>
        </form>
        <p class="back-link"><a href="#lesson-list">Back to lesson list</a></p>
      </div>
<?php } else { ?>
      <p class="back-link"><a href="admin_course.php?id=<?php echo (int) $course['course_id']; ?>">Edit this course in the admin panel</a></p>
<?php } ?>
    </div>
  </div>
</div>
<?php
}
require 'includes/footer.php';
