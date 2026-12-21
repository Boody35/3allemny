<?php
// Admin: add a lesson (admin_lesson.php?course=1) or edit one (admin_lesson.php?course=1&id=5).
require_once 'includes/functions.php';
require_admin();

$courseId = isset($_GET['course']) ? (int) $_GET['course'] : 0;
$lessonId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = get_db()->prepare('SELECT * FROM courses WHERE course_id = ?');
$stmt->execute(array($courseId));
$course = $stmt->fetch();
if (!$course) {
    $_SESSION['flash'] = 'Course not found.';
    redirect('admin.php');
}

$lesson = false;
if ($lessonId > 0) {
    $stmt = get_db()->prepare('SELECT * FROM lessons WHERE lesson_id = ? AND course_id = ?');
    $stmt->execute(array($lessonId, $courseId));
    $lesson = $stmt->fetch();
    if (!$lesson) {
        $_SESSION['flash'] = 'Lesson not found.';
        redirect('admin_course.php?id=' . $courseId);
    }
}

// Suggest the next free lesson number for a new lesson.
$stmt = get_db()->prepare('SELECT COALESCE(MAX(lesson_number), 0) + 1 FROM lessons WHERE course_id = ?');
$stmt->execute(array($courseId));
$nextNumber = (int) $stmt->fetchColumn();

$images = image_files('lessons');
$fields = array('lesson_number', 'title', 'content', 'code_example', 'practice', 'image');
$form   = array();
foreach ($fields as $f) {
    $form[$f] = $lesson ? (string) $lesson[$f] : '';
}
if (!$lesson) {
    $form['lesson_number'] = (string) $nextNumber;
}
$errors = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($fields as $f) {
        $form[$f] = post_text($f);
    }

    // Server-side validation (matches js/admin.js).
    if (!is_valid_csrf()) {
        $errors['form'] = 'Your session expired. Please try again.';
    }
    if (preg_match('/^[0-9]{1,2}$/', $form['lesson_number']) !== 1 || (int) $form['lesson_number'] < 1) {
        $errors['lesson_number'] = 'Lesson number must be between 1 and 99.';
    }
    if (preg_match(TITLE_PATTERN, $form['title']) !== 1) {
        $errors['title'] = 'Title must be 3 to 80 characters (no < or >).';
    }
    if (text_length($form['content']) < 10 || text_length($form['content']) > 5000) {
        $errors['content'] = 'Lesson text must be 10 to 5000 characters.';
    }
    if (text_length($form['code_example']) > 3000) {
        $errors['code_example'] = 'Example must be at most 3000 characters.';
    }
    if (text_length($form['practice']) < 5 || text_length($form['practice']) > 255) {
        $errors['practice'] = 'Practice task must be 5 to 255 characters.';
    }
    if ($form['image'] !== '' && !in_array($form['image'], $images, true)) {
        $errors['image'] = 'Choose an image from the list.';
    }

    // Lesson numbers must be unique inside a course.
    if (!isset($errors['lesson_number'])) {
        $stmt = get_db()->prepare('SELECT COUNT(*) FROM lessons WHERE course_id = ? AND lesson_number = ? AND lesson_id <> ?');
        $stmt->execute(array($courseId, (int) $form['lesson_number'], $lesson ? $lesson['lesson_id'] : 0));
        if ((int) $stmt->fetchColumn() > 0) {
            $errors['lesson_number'] = 'This course already has a lesson with this number.';
        }
    }

    if (count($errors) === 0) {
        $values = array((int) $form['lesson_number'], $form['title'], $form['content'],
                        $form['code_example'] === '' ? null : $form['code_example'],
                        $form['practice'], $form['image'] === '' ? null : $form['image']);
        if ($lesson) {
            $values[] = $lesson['lesson_id'];
            $stmt = get_db()->prepare(
                'UPDATE lessons SET lesson_number = ?, title = ?, content = ?, code_example = ?, practice = ?, image = ?
                 WHERE lesson_id = ?'
            );
        } else {
            $values[] = $courseId;
            $stmt = get_db()->prepare(
                'INSERT INTO lessons (lesson_number, title, content, code_example, practice, image, course_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
        }
        $stmt->execute($values);
        $_SESSION['flash'] = 'Lesson saved.';
        redirect('admin_course.php?id=' . $courseId . '#lessons');
    }
}

// Print the error paragraph for one field.
// $id is the id of the input, so JavaScript can find the same paragraph.
function lesson_error($errors, $name, $id)
{
    echo '<p class="field-error" id="' . $id . '-error">' . (isset($errors[$name]) ? e($errors[$name]) : '') . "</p>\n";
}

$pageTitle  = $lesson ? 'Edit lesson' : 'Add lesson';
$activePage = 'admin';
$scripts    = array('admin.js');
require 'includes/header.php';
?>
<div class="container admin-page">
  <p class="breadcrumb"><a href="admin.php">Dashboard</a> <span>&rsaquo;</span> <a href="admin_course.php?id=<?php echo (int) $courseId; ?>"><?php echo e($course['title']); ?></a> <span>&rsaquo;</span> <?php echo $lesson ? 'Edit lesson' : 'Add lesson'; ?></p>
  <h1><?php echo $lesson ? 'Edit lesson' : 'Add a lesson'; ?></h1>
<?php if (isset($errors['form'])) { ?>
  <p class="alert"><?php echo e($errors['form']); ?></p>
<?php } ?>
  <form id="lesson-form" class="panel admin-form" action="admin_lesson.php?course=<?php echo (int) $courseId; ?><?php echo $lesson ? '&amp;id=' . (int) $lesson['lesson_id'] : ''; ?>" method="post">
    <div>
      <?php echo csrf_field(); ?>
      <div class="two-columns narrow-first">
        <div>
          <label for="lesson_number">Number</label>
          <input id="lesson_number" name="lesson_number" type="text" maxlength="2" value="<?php echo e($form['lesson_number']); ?>" />
          <?php lesson_error($errors, 'lesson_number', 'lesson_number'); ?>
        </div>
        <div>
          <label for="lesson-title">Title</label>
          <input id="lesson-title" name="title" type="text" maxlength="80" value="<?php echo e($form['title']); ?>" />
          <?php lesson_error($errors, 'title', 'lesson-title'); ?>
        </div>
      </div>
      <label for="lesson-content">Lesson text</label>
      <textarea id="lesson-content" name="content" rows="10" cols="60"><?php echo e($form['content']); ?></textarea>
      <p class="hint">Leave an empty line between paragraphs. Start lines with "- " to make a bullet list.</p>
      <?php lesson_error($errors, 'content', 'lesson-content'); ?>

      <label for="code_example">Example (optional, shown in a box with fixed-width font)</label>
      <textarea id="code_example" name="code_example" rows="5" cols="60"><?php echo e($form['code_example']); ?></textarea>
      <?php lesson_error($errors, 'code_example', 'code_example'); ?>

      <label for="practice">Practice task</label>
      <input id="practice" name="practice" type="text" maxlength="255" value="<?php echo e($form['practice']); ?>" />
      <?php lesson_error($errors, 'practice', 'practice'); ?>

      <label for="lesson-image">Picture (optional)</label>
      <select id="lesson-image" name="image">
        <option value="">No picture</option>
<?php foreach ($images as $img) { ?>
        <option value="<?php echo e($img); ?>"<?php if ($img === $form['image']) { echo ' selected="selected"'; } ?>><?php echo e($img); ?></option>
<?php } ?>
      </select>
      <?php lesson_error($errors, 'image', 'lesson-image'); ?>

      <button type="submit" class="btn btn-large">Save lesson</button>
      <a class="btn btn-large btn-outline" href="admin_course.php?id=<?php echo (int) $courseId; ?>">Cancel</a>
    </div>
  </form>
</div>
<?php require 'includes/footer.php'; ?>
