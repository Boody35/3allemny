<?php
// Admin: add a new user account (admin_user.php) or manage one (admin_user.php?id=3).
// The admin can change any account's details, role and password, delete it,
// and see which courses the user opened, how far they got, and their notes.
require_once 'includes/functions.php';
require_admin();

$me     = current_user();
$id     = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$target = false;
if ($id > 0) {
    $stmt = get_db()->prepare('SELECT * FROM users WHERE user_id = ?');
    $stmt->execute(array($id));
    $target = $stmt->fetch();
    if (!$target) {
        $_SESSION['flash'] = 'User not found.';
        redirect('admin.php#users');
    }
}
$isMe = $target && (int) $target['user_id'] === (int) $me['user_id'];

$form = array(
    'full_name'     => $target ? $target['full_name'] : '',
    'email'         => $target ? $target['email'] : '',
    'role'          => $target ? $target['role'] : 'student',
    'faculty'       => $target && $target['faculty'] !== null ? $target['faculty'] : 'Computer Science',
    'academic_year' => $target && $target['academic_year'] !== null ? (string) $target['academic_year'] : '1',
);
$errors = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_text('action');

    if (!is_valid_csrf()) {
        $errors['form'] = 'Your session expired. Please try again.';
    } elseif ($action === 'delete_user' && $target) {
        if ($isMe) {
            $errors['form'] = 'You cannot delete your own account.';
        } else {
            // Notes and progress of this user are deleted too (ON DELETE CASCADE).
            $stmt = get_db()->prepare('DELETE FROM users WHERE user_id = ?');
            $stmt->execute(array($target['user_id']));
            $_SESSION['flash'] = 'User deleted.';
            redirect('admin.php#users');
        }
    } elseif ($action === 'save_user') {
        foreach (array_keys($form) as $f) {
            $form[$f] = post_text($f);
        }
        $password = isset($_POST['password']) ? (string) $_POST['password'] : '';
        if ($isMe) {
            $form['role'] = 'admin';   // an admin cannot remove their own admin rights
        }

        // Server-side validation (matches js/admin.js).
        if (!is_valid_name($form['full_name'])) {
            $errors['full_name'] = 'Name must be 2-60 letters (spaces, dots, hyphens and apostrophes allowed).';
        }
        if (!is_valid_email($form['email'])) {
            $errors['email'] = 'Use an email like name@example.com.';
        }
        if (!in_array($form['role'], $ROLES, true)) {
            $errors['role'] = 'Unknown role.';
        }
        if ($form['role'] === 'student') {
            if (!in_array($form['faculty'], $FACULTIES, true)) {
                $errors['faculty'] = 'Please choose a faculty from the list.';
            }
            if (preg_match('/^[1-5]$/', $form['academic_year']) !== 1) {
                $errors['academic_year'] = 'Please choose an academic year from 1 to 5.';
            }
        }
        // A new account needs a password; for an existing one it is optional (empty = keep).
        if ((!$target || $password !== '') && !is_strong_password($password)) {
            $errors['password'] = 'Use 8-72 characters with at least one letter and one number.';
        }
        if (!isset($errors['email'])) {
            $stmt = get_db()->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND user_id <> ?');
            $stmt->execute(array($form['email'], $target ? $target['user_id'] : 0));
            if ((int) $stmt->fetchColumn() > 0) {
                $errors['email'] = 'Another account already uses this email.';
            }
        }

        if (count($errors) === 0) {
            // Admins run the website and have no faculty or year (stored as NULL).
            $faculty = $form['role'] === 'student' ? $form['faculty'] : null;
            $year    = $form['role'] === 'student' ? (int) $form['academic_year'] : null;
            $db      = get_db();

            if ($target) {
                $stmt = $db->prepare(
                    'UPDATE users SET full_name = ?, email = ?, role = ?, faculty = ?, academic_year = ? WHERE user_id = ?'
                );
                $stmt->execute(array($form['full_name'], $form['email'], $form['role'], $faculty, $year, $target['user_id']));
                if ($password !== '') {
                    $stmt = $db->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?');
                    $stmt->execute(array(password_hash($password, PASSWORD_DEFAULT), $target['user_id']));
                }
                $_SESSION['flash'] = $password !== '' ? 'User saved and password changed.' : 'User saved.';
                redirect('admin_user.php?id=' . $target['user_id']);
            } else {
                $stmt = $db->prepare(
                    'INSERT INTO users (full_name, email, password_hash, role, faculty, academic_year) VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute(array($form['full_name'], $form['email'], password_hash($password, PASSWORD_DEFAULT), $form['role'], $faculty, $year));
                $_SESSION['flash'] = 'User created.';
                redirect('admin_user.php?id=' . $db->lastInsertId());
            }
        }
    } else {
        $errors['form'] = 'Unknown action.';
    }
}

$flash    = take_flash();
$progress = $target ? user_progress($target['user_id']) : array();
$notes    = array();
if ($target) {
    $stmt = get_db()->prepare(
        'SELECT c.code, c.title AS course_title, l.lesson_number, l.title AS lesson_title, n.note_text, n.updated_at
         FROM lesson_notes n
         JOIN lessons l ON l.lesson_id = n.lesson_id
         JOIN courses c ON c.course_id = l.course_id
         WHERE n.user_id = ? ORDER BY n.updated_at DESC'
    );
    $stmt->execute(array($target['user_id']));
    $notes = $stmt->fetchAll();
}

// Print the error paragraph for one field (id = field id + "-error").
function user_field_error($errors, $name, $id)
{
    echo '<p class="field-error" id="' . $id . '-error">' . (isset($errors[$name]) ? e($errors[$name]) : '') . "</p>\n";
}

$pageTitle  = $target ? $target['full_name'] : 'Add user';
$activePage = 'admin';
$scripts    = array('admin.js');
require 'includes/header.php';
?>
<div class="container admin-page">
  <p class="breadcrumb"><a href="admin.php#users">Dashboard</a> <span>&rsaquo;</span> <?php echo $target ? e($target['full_name']) : 'Add user'; ?></p>
  <h1><?php echo $target ? 'Manage user' : 'Add a new user'; ?></h1>
<?php if ($flash !== '') { ?>
  <p class="notice"><?php echo e($flash); ?></p>
<?php } ?>
<?php if (isset($errors['form'])) { ?>
  <p class="alert"><?php echo e($errors['form']); ?></p>
<?php } ?>

  <form id="user-form" class="panel admin-form" action="admin_user.php<?php echo $target ? '?id=' . (int) $target['user_id'] : ''; ?>" method="post">
    <div>
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="save_user" />
      <div class="two-columns">
        <div>
          <label for="user-name">Full name</label>
          <input id="user-name" name="full_name" type="text" maxlength="60" value="<?php echo e($form['full_name']); ?>" />
          <?php user_field_error($errors, 'full_name', 'user-name'); ?>
        </div>
        <div>
          <label for="user-email">Email</label>
          <input id="user-email" name="email" type="text" maxlength="100" value="<?php echo e($form['email']); ?>" />
          <?php user_field_error($errors, 'email', 'user-email'); ?>
        </div>
      </div>
      <div class="three-columns">
        <div>
          <label for="user-role">Role</label>
<?php if ($isMe) { ?>
          <input type="hidden" name="role" value="admin" />
          <select id="user-role" name="role_shown" disabled="disabled"><option value="admin">Admin</option></select>
          <p class="hint">You cannot change your own role.</p>
<?php } else { ?>
          <select id="user-role" name="role">
            <option value="student"<?php if ($form['role'] === 'student') { echo ' selected="selected"'; } ?>>Student</option>
            <option value="admin"<?php if ($form['role'] === 'admin') { echo ' selected="selected"'; } ?>>Admin</option>
          </select>
<?php } ?>
          <?php user_field_error($errors, 'role', 'user-role'); ?>
        </div>
        <div class="student-only">
          <label for="user-faculty">Faculty (students)</label>
          <select id="user-faculty" name="faculty">
<?php foreach ($FACULTIES as $f) { ?>
            <option value="<?php echo e($f); ?>"<?php if ($f === $form['faculty']) { echo ' selected="selected"'; } ?>><?php echo e($f); ?></option>
<?php } ?>
          </select>
          <?php user_field_error($errors, 'faculty', 'user-faculty'); ?>
        </div>
        <div class="student-only">
          <label for="user-year">Academic year (students)</label>
          <select id="user-year" name="academic_year">
<?php for ($y = 1; $y <= 5; $y++) { ?>
            <option value="<?php echo $y; ?>"<?php if ((string) $y === $form['academic_year']) { echo ' selected="selected"'; } ?>>Year <?php echo $y; ?></option>
<?php } ?>
          </select>
          <?php user_field_error($errors, 'academic_year', 'user-year'); ?>
        </div>
      </div>
      <label for="user-password"><?php echo $target ? 'New password (leave empty to keep the current one)' : 'Password'; ?></label>
      <input id="user-password" name="password" type="password" maxlength="72" value="" />
      <?php user_field_error($errors, 'password', 'user-password'); ?>

      <button type="submit" class="btn btn-large"><?php echo $target ? 'Save changes' : 'Create user'; ?></button>
      <a class="btn btn-large btn-outline" href="admin.php#users">Cancel</a>
    </div>
  </form>

<?php if ($target && !$isMe) { ?>
  <form class="confirm-delete delete-user-form" action="admin_user.php?id=<?php echo (int) $target['user_id']; ?>" method="post">
    <div>
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="delete_user" />
      <button type="submit" class="btn btn-danger">Delete this account</button>
    </div>
  </form>
<?php } ?>

<?php if ($target && $target['role'] === 'student') { ?>
  <h2 class="section-title" id="progress">Course progress</h2>
  <div class="table-wrap">
    <table class="admin-table" id="progress-table">
      <thead><tr><th>Course</th><th>Lessons opened</th><th>Reached</th><th>Progress</th><th>Last visit</th></tr></thead>
      <tbody>
<?php if (count($progress) === 0) { ?>
        <tr><td colspan="5">This student has not opened any lesson yet.</td></tr>
<?php } ?>
<?php foreach ($progress as $p) { ?>
        <tr>
          <td><a href="course.php?code=<?php echo e($p['code']); ?>"><?php echo e($p['title']); ?></a></td>
          <td><?php echo (int) $p['viewed']; ?> of <?php echo (int) $p['total']; ?></td>
          <td>Lesson <?php echo (int) $p['furthest']; ?></td>
          <td><div class="progress table-progress"><div class="progress-bar <?php echo percent_class((int) $p['viewed'], (int) $p['total']); ?>"></div></div></td>
          <td><?php echo e(date('j M Y, H:i', strtotime($p['last_visit']))); ?></td>
        </tr>
<?php } ?>
      </tbody>
    </table>
  </div>

  <h2 class="section-title" id="user-notes">Notes (<?php echo count($notes); ?>)</h2>
<?php if (count($notes) === 0) { ?>
  <p class="muted">No notes.</p>
<?php } else { ?>
  <ul class="note-list panel">
<?php foreach ($notes as $n) { ?>
    <li>
      <strong><?php echo e($n['course_title']); ?> &middot; Lesson <?php echo (int) $n['lesson_number']; ?>: <?php echo e($n['lesson_title']); ?></strong>
      <p><?php echo e(mb_strimwidth($n['note_text'], 0, 200, '...', 'UTF-8')); ?></p>
    </li>
<?php } ?>
  </ul>
<?php } ?>
<?php } ?>
</div>
<?php require 'includes/footer.php'; ?>
