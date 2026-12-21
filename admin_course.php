<?php
// Admin: add a new course (admin_course.php) or edit one (admin_course.php?id=3).
// Also lists the course's lessons with edit/delete buttons.
require_once 'includes/functions.php';
require_admin();

$id     = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$course = false;
if ($id > 0) {
    $stmt = get_db()->prepare('SELECT * FROM courses WHERE course_id = ?');
    $stmt->execute(array($id));
    $course = $stmt->fetch();
    if (!$course) {
        http_response_code(404);
        $_SESSION['flash'] = 'Course not found.';
        redirect('admin.php');
    }
}

$covers = image_files('courses');
$fields = array('code', 'title', 'subject', 'course_type', 'academic_year', 'instructor', 'summary', 'description', 'skills', 'image');
$form   = array();
foreach ($fields as $f) {
    $form[$f] = $course ? (string) $course[$f] : '';
}
if (!$course) {
    $form['image'] = 'default.svg';
}
$errors = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_text('action');

    if (!is_valid_csrf()) {
        $errors['form'] = 'Your session expired. Please try again.';
    } elseif ($action === 'delete_lesson' && $course) {
        $stmt = get_db()->prepare('DELETE FROM lessons WHERE lesson_id = ? AND course_id = ?');
        $stmt->execute(array((int) post_text('lesson_id'), $course['course_id']));
        $_SESSION['flash'] = 'Lesson deleted.';
        redirect('admin_course.php?id=' . $course['course_id'] . '#lessons');
    } else {
        foreach ($fields as $f) {
            $form[$f] = post_text($f);
        }
        $form['code'] = strtoupper($form['code']);

        // Server-side validation (matches js/admin.js).
        if (preg_match(CODE_PATTERN, $form['code']) !== 1) {
            $errors['code'] = 'Code must be 3 to 5 capital letters, for example WEB.';
        }
        if (preg_match(TITLE_PATTERN, $form['title']) !== 1) {
            $errors['title'] = 'Title must be 3 to 80 characters (no < or >).';
        }
        if (!in_array($form['subject'], $SUBJECTS, true)) {
            $errors['subject'] = 'Choose a subject from the list.';
        }
        if (!in_array($form['course_type'], $COURSE_TYPES, true)) {
            $errors['course_type'] = 'Choose a course type from the list.';
        }
        if (!in_array((int) $form['academic_year'], $COURSE_YEARS, true)) {
            $errors['academic_year'] = 'Choose a year from 1 to 4.';
        }
        if (!is_valid_name($form['instructor'])) {
            $errors['instructor'] = 'Instructor name must be 2-60 letters (dots allowed, e.g. Dr. Sara Ali).';
        }
        if (text_length($form['summary']) < 10 || text_length($form['summary']) > 160) {
            $errors['summary'] = 'Summary must be 10 to 160 characters.';
        }
        if (text_length($form['description']) < 20 || text_length($form['description']) > 2000) {
            $errors['description'] = 'Description must be 20 to 2000 characters.';
        }
        if (preg_match(SKILLS_PATTERN, $form['skills']) !== 1) {
            $errors['skills'] = 'Skills: up to 200 characters, separated by commas.';
        }
        if (!in_array($form['image'], $covers, true)) {
            $errors['image'] = 'Choose a cover image from the list.';
        }

        // The code must be unique.
        if (!isset($errors['code'])) {
            $stmt = get_db()->prepare('SELECT COUNT(*) FROM courses WHERE code = ? AND course_id <> ?');
            $stmt->execute(array($form['code'], $course ? $course['course_id'] : 0));
            if ((int) $stmt->fetchColumn() > 0) {
                $errors['code'] = 'Another course already uses this code.';
            }
        }

        if (count($errors) === 0) {
            $values = array($form['code'], $form['title'], $form['subject'], $form['course_type'], (int) $form['academic_year'],
                            $form['instructor'], $form['summary'], $form['description'], $form['skills'], $form['image']);
            if ($course) {
                $values[] = $course['course_id'];
                $stmt = get_db()->prepare(
                    'UPDATE courses SET code = ?, title = ?, subject = ?, course_type = ?, academic_year = ?,
                     instructor = ?, summary = ?, description = ?, skills = ?, image = ? WHERE course_id = ?'
                );
                $stmt->execute($values);
                $newId = $course['course_id'];
                $_SESSION['flash'] = 'Course saved.';
            } else {
                $stmt = get_db()->prepare(
                    'INSERT INTO courses (code, title, subject, course_type, academic_year, instructor, summary, description, skills, image)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute($values);
                $newId = get_db()->lastInsertId();
                $_SESSION['flash'] = 'Course created. Now add its lessons.';
            }
            redirect('admin_course.php?id=' . $newId);
        }
    }
}

$lessons  = $course ? course_lessons($course['course_id']) : array();
$learners = $course ? course_learners($course['course_id']) : array();
$flash   = take_flash();

// Print the error paragraph for one field.
function admin_error($errors, $name)
{
    echo '<p class="field-error" id="' . $name . '-error">' . (isset($errors[$name]) ? e($errors[$name]) : '') . "</p>\n";
}

// Print <option> tags for a list of values.
function admin_options($values, $current)
{
    foreach ($values as $value) {
        echo '<option value="' . e($value) . '"' . ((string) $value === (string) $current ? ' selected="selected"' : '') . '>' . e($value) . "</option>\n";
    }
}

$pageTitle  = $course ? 'Edit ' . $course['title'] : 'Add course';
$activePage = 'admin';
$scripts    = array('admin.js');
require 'includes/header.php';
?>
<div class="container admin-page">
  <p class="breadcrumb"><a href="admin.php">Dashboard</a> <span>&rsaquo;</span> <?php echo $course ? e($course['title']) : 'Add course'; ?></p>
  <h1><?php echo $course ? 'Edit course' : 'Add a new course'; ?></h1>
<?php if ($flash !== '') { ?>
  <p class="notice"><?php echo e($flash); ?></p>
<?php } ?>
<?php if (isset($errors['form'])) { ?>
  <p class="alert"><?php echo e($errors['form']); ?></p>
<?php } ?>

  <form id="course-form" class="panel admin-form" action="admin_course.php<?php echo $course ? '?id=' . (int) $course['course_id'] : ''; ?>" method="post">
    <div>
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="save_course" />
      <div class="two-columns">
        <div>
          <label for="code">Course code</label>
          <input id="code" name="code" type="text" maxlength="5" value="<?php echo e($form['code']); ?>" />
          <?php admin_error($errors, 'code'); ?>
        </div>
        <div>
          <label for="title">Title</label>
          <input id="title" name="title" type="text" maxlength="80" value="<?php echo e($form['title']); ?>" />
          <?php admin_error($errors, 'title'); ?>
        </div>
      </div>
      <div class="three-columns">
        <div>
          <label for="subject">Subject</label>
          <select id="subject" name="subject"><?php admin_options($SUBJECTS, $form['subject']); ?></select>
          <?php admin_error($errors, 'subject'); ?>
        </div>
        <div>
          <label for="course_type">Course type</label>
          <select id="course_type" name="course_type"><?php admin_options($COURSE_TYPES, $form['course_type']); ?></select>
          <?php admin_error($errors, 'course_type'); ?>
        </div>
        <div>
          <label for="academic_year">Academic year</label>
          <select id="academic_year" name="academic_year"><?php admin_options($COURSE_YEARS, $form['academic_year']); ?></select>
          <?php admin_error($errors, 'academic_year'); ?>
        </div>
      </div>
      <label for="instructor">Instructor</label>
      <input id="instructor" name="instructor" type="text" maxlength="60" value="<?php echo e($form['instructor']); ?>" />
      <?php admin_error($errors, 'instructor'); ?>

      <label for="summary">Short summary (shown on cards)</label>
      <input id="summary" name="summary" type="text" maxlength="160" value="<?php echo e($form['summary']); ?>" />
      <?php admin_error($errors, 'summary'); ?>

      <label for="description">Description</label>
      <textarea id="description" name="description" rows="4" cols="60"><?php echo e($form['description']); ?></textarea>
      <?php admin_error($errors, 'description'); ?>

      <label for="skills">Skills (comma separated)</label>
      <input id="skills" name="skills" type="text" maxlength="200" value="<?php echo e($form['skills']); ?>" />
      <?php admin_error($errors, 'skills'); ?>

      <label for="image">Cover image</label>
      <select id="image" name="image"><?php admin_options($covers, $form['image']); ?></select>
      <?php admin_error($errors, 'image'); ?>
      <p class="cover-preview"><img id="cover-preview" src="images/courses/<?php echo e(basename($form['image'] !== '' ? $form['image'] : 'default.svg')); ?>" alt="Cover preview" width="320" height="180" /></p>

      <button type="submit" class="btn btn-large"><?php echo $course ? 'Save changes' : 'Create course'; ?></button>
      <a class="btn btn-large btn-outline" href="admin.php">Cancel</a>
    </div>
  </form>

<?php if ($course) { ?>
  <div class="section-head">
    <h2 class="section-title" id="lessons">Lessons (<?php echo count($lessons); ?>)</h2>
    <a class="btn" href="admin_lesson.php?course=<?php echo (int) $course['course_id']; ?>">+ Add lesson</a>
  </div>
  <div class="table-wrap">
    <table class="admin-table">
      <thead><tr><th>#</th><th>Title</th><th>Actions</th></tr></thead>
      <tbody>
<?php if (count($lessons) === 0) { ?>
        <tr><td colspan="3">No lessons yet.</td></tr>
<?php } ?>
<?php foreach ($lessons as $lesson) { ?>
        <tr>
          <td><?php echo (int) $lesson['lesson_number']; ?></td>
          <td><?php echo e($lesson['title']); ?></td>
          <td class="actions">
            <a class="btn btn-small btn-outline" href="admin_lesson.php?course=<?php echo (int) $course['course_id']; ?>&amp;id=<?php echo (int) $lesson['lesson_id']; ?>">Edit</a>
            <form class="inline-form confirm-delete" action="admin_course.php?id=<?php echo (int) $course['course_id']; ?>" method="post">
              <div>
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="delete_lesson" />
                <input type="hidden" name="lesson_id" value="<?php echo (int) $lesson['lesson_id']; ?>" />
                <button type="submit" class="btn btn-small btn-danger">Delete</button>
              </div>
            </form>
          </td>
        </tr>
<?php } ?>
      </tbody>
    </table>
  </div>

  <h2 class="section-title" id="learners">Learners (<?php echo count($learners); ?>)</h2>
  <div class="table-wrap">
    <table class="admin-table" id="learner-table">
      <thead><tr><th>Student</th><th>Lessons opened</th><th>Reached</th><th>Progress</th><th>Last visit</th></tr></thead>
      <tbody>
<?php if (count($learners) === 0) { ?>
        <tr><td colspan="5">No student has opened this course yet.</td></tr>
<?php } ?>
<?php foreach ($learners as $l) { ?>
        <tr>
          <td><a href="admin_user.php?id=<?php echo (int) $l['user_id']; ?>"><?php echo e($l['full_name']); ?></a><br /><span class="muted"><?php echo e($l['email']); ?></span></td>
          <td><?php echo (int) $l['viewed']; ?> of <?php echo count($lessons); ?></td>
          <td>Lesson <?php echo (int) $l['furthest']; ?></td>
          <td><div class="progress table-progress"><div class="progress-bar <?php echo percent_class((int) $l['viewed'], count($lessons)); ?>"></div></div></td>
          <td><?php echo e(date('j M Y, H:i', strtotime($l['last_visit']))); ?></td>
        </tr>
<?php } ?>
      </tbody>
    </table>
  </div>
<?php } ?>
</div>
<?php require 'includes/footer.php'; ?>
