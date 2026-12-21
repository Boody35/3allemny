<?php
// Profile page: shows the user's details and notes, and saves changes to MySQL.
require_once 'includes/functions.php';
require_login();

$errors  = array();
$message = take_flash();
$userId  = current_user()['user_id'];
$isAdmin = is_admin();   // admins have no faculty or academic year

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = post_text('full_name');
    $faculty = post_text('faculty');
    $year    = post_text('academic_year');

    // Server-side validation (matches js/profile.js).
    if (!is_valid_csrf()) {
        $errors['form'] = 'Your session expired. Please try again.';
    }
    if (!is_valid_name($name)) {
        $errors['full_name'] = 'Name must be 2-60 letters (spaces, dots, hyphens and apostrophes allowed).';
    }
    if (!$isAdmin && !in_array($faculty, $FACULTIES, true)) {
        $errors['faculty'] = 'Please choose a faculty from the list.';
    }
    if (!$isAdmin && preg_match('/^[1-5]$/', $year) !== 1) {
        $errors['academic_year'] = 'Please choose an academic year from 1 to 5.';
    }

    if (count($errors) === 0) {
        // The WHERE uses the id from the session, so a user can only change their own row.
        if ($isAdmin) {
            $stmt = get_db()->prepare('UPDATE users SET full_name = ? WHERE user_id = ?');
            $stmt->execute(array($name, $userId));
        } else {
            $stmt = get_db()->prepare('UPDATE users SET full_name = ?, faculty = ?, academic_year = ? WHERE user_id = ?');
            $stmt->execute(array($name, $faculty, (int) $year, $userId));
        }
        $_SESSION['flash'] = 'Profile saved.';
        redirect('profile.php');
    }
}

$user = current_user();
// After a failed submit, show what the user typed.
$formName    = isset($name) ? $name : $user['full_name'];
$formFaculty = isset($faculty) ? $faculty : $user['faculty'];
$formYear    = isset($year) ? $year : (string) $user['academic_year'];

// The user's notes with their lessons and courses.
$stmt = get_db()->prepare(
    'SELECT c.code, c.title AS course_title, l.lesson_number, l.title AS lesson_title, n.note_text, n.updated_at
     FROM lesson_notes n
     JOIN lessons l ON l.lesson_id = n.lesson_id
     JOIN courses c ON c.course_id = l.course_id
     WHERE n.user_id = ?
     ORDER BY n.updated_at DESC'
);
$stmt->execute(array($userId));
$notes = $stmt->fetchAll();

$progress = user_progress($userId);

$courseCount = array();
foreach ($notes as $n) {
    $courseCount[$n['code']] = true;
}

$pageTitle  = 'Profile';
$activePage = 'profile';
$scripts    = array('profile.js');
require 'includes/header.php';
?>
<div class="page-band">
  <div class="container profile-head">
    <p class="avatar" id="avatar"><?php echo e(strtoupper(substr($user['full_name'], 0, 1))); ?></p>
    <div>
      <h1 id="profile-name"><?php echo e($user['full_name']); ?></h1>
      <p id="profile-email"><?php echo e($user['email']); ?></p>
      <p id="profile-study"><?php echo e(study_text($user)); ?></p>
      <p><span class="role-badge role-<?php echo e($user['role']); ?>"><?php echo $user['role'] === 'admin' ? 'Administrator' : 'Student'; ?></span> <span class="muted">Member since <?php echo e(date('F Y', strtotime($user['created_at']))); ?></span></p>
    </div>
  </div>
</div>

<div class="container">
<?php if (!$isAdmin) { ?>
  <div class="stat-cards">
    <div class="stat-card"><p class="stat-number"><?php echo count($progress); ?></p><p>courses started</p></div>
    <div class="stat-card"><p class="stat-number"><?php echo count($notes); ?></p><p>saved notes</p></div>
    <div class="stat-card"><p class="stat-number"><?php echo count($courseCount); ?></p><p>courses with notes</p></div>
  </div>
<?php } ?>

  <div class="profile-layout">
    <form id="profile-form" class="panel" action="profile.php" method="post">
      <div>
        <h2>Edit profile</h2>
        <?php echo csrf_field(); ?>
<?php if (isset($errors['form'])) { ?>
        <p class="alert"><?php echo e($errors['form']); ?></p>
<?php } ?>
        <label for="full-name">Full name</label>
        <input id="full-name" name="full_name" type="text" maxlength="60" value="<?php echo e($formName); ?>" />
        <p class="field-error" id="full-name-error"><?php echo isset($errors['full_name']) ? e($errors['full_name']) : ''; ?></p>

<?php if (!$isAdmin) { ?>
        <label for="student-faculty">Faculty</label>
        <select id="student-faculty" name="faculty">
<?php foreach ($FACULTIES as $f) { ?>
          <option value="<?php echo e($f); ?>"<?php if ($f === $formFaculty) { echo ' selected="selected"'; } ?>><?php echo e($f); ?></option>
<?php } ?>
        </select>
        <p class="field-error" id="faculty-error"><?php echo isset($errors['faculty']) ? e($errors['faculty']) : ''; ?></p>

        <label for="student-year">Academic year</label>
        <select id="student-year" name="academic_year">
<?php for ($y = 1; $y <= 5; $y++) { ?>
          <option value="<?php echo $y; ?>"<?php if ((string) $y === $formYear) { echo ' selected="selected"'; } ?>>Year <?php echo $y; ?></option>
<?php } ?>
        </select>
        <p class="field-error" id="year-error"><?php echo isset($errors['academic_year']) ? e($errors['academic_year']) : ''; ?></p>
<?php } ?>

        <p class="hint">Your email (<?php echo e($user['email']); ?>) is your login name and cannot be changed here.</p>
        <button class="btn" type="submit">Save changes</button>
<?php if ($message !== '') { ?>
        <span class="success" id="profile-status"><?php echo e($message); ?></span>
<?php } ?>
      </div>
    </form>

<?php if ($isAdmin) { ?>
    <div class="panel my-notes">
      <h2>Administrator</h2>
      <p>You manage the website. Open the <a href="admin.php">Dashboard</a> to manage courses, lessons and user accounts and to see each student's progress.</p>
    </div>
<?php } else { ?>
    <div class="panel my-notes">
      <h2>My notes</h2>
<?php if (count($notes) === 0) { ?>
      <p class="muted">You have no notes yet. Open a lesson and write your first note.</p>
<?php } else { ?>
      <ul class="note-list">
<?php foreach ($notes as $n) { ?>
        <li>
          <a href="lesson.php?code=<?php echo e($n['code']); ?>&amp;n=<?php echo (int) $n['lesson_number']; ?>"><?php echo e($n['course_title']); ?> &middot; Lesson <?php echo (int) $n['lesson_number']; ?>: <?php echo e($n['lesson_title']); ?></a>
          <p><?php echo e(mb_strimwidth($n['note_text'], 0, 140, '...', 'UTF-8')); ?></p>
        </li>
<?php } ?>
      </ul>
<?php } ?>
    </div>
<?php } ?>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
