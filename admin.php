<?php
// Admin dashboard: overview of the website, all courses with their learners,
// and all user accounts with their progress.
// Only users with role 'admin' can open it (checked on the server).
require_once 'includes/functions.php';
require_admin();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_text('action');

    if (!is_valid_csrf()) {
        $error = 'Your session expired. Please try again.';
    } elseif ($action === 'delete_course') {
        // Deleting a course also deletes its lessons, notes and progress (ON DELETE CASCADE).
        $stmt = get_db()->prepare('DELETE FROM courses WHERE course_id = ?');
        $stmt->execute(array((int) post_text('course_id')));
        $_SESSION['flash'] = $stmt->rowCount() === 1 ? 'Course deleted.' : 'Course not found.';
        redirect('admin.php');
    } else {
        $error = 'Unknown action.';
    }
}

$db    = get_db();
$flash = take_flash();

// Courses with lesson count and number of learners (users who opened at least one lesson).
$courses = $db->query(
    'SELECT c.course_id, c.code, c.title, c.subject, c.instructor, c.course_type, c.academic_year,
            (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.course_id) AS lesson_count,
            (SELECT COUNT(DISTINCT p.user_id) FROM lesson_progress p
               JOIN lessons l ON l.lesson_id = p.lesson_id WHERE l.course_id = c.course_id) AS learners
     FROM courses c ORDER BY c.course_id'
)->fetchAll();

// Users with their activity.
$users = $db->query(
    'SELECT u.user_id, u.full_name, u.email, u.role, u.faculty, u.academic_year,
            (SELECT COUNT(DISTINCT l.course_id) FROM lesson_progress p
               JOIN lessons l ON l.lesson_id = p.lesson_id WHERE p.user_id = u.user_id) AS courses_started,
            (SELECT COUNT(*) FROM lesson_progress p WHERE p.user_id = u.user_id) AS lessons_viewed,
            (SELECT COUNT(*) FROM lesson_notes n WHERE n.user_id = u.user_id) AS note_count,
            (SELECT MAX(p.last_viewed) FROM lesson_progress p WHERE p.user_id = u.user_id) AS last_active
     FROM users u ORDER BY u.role, u.full_name'
)->fetchAll();

$lessonTotal  = (int) $db->query('SELECT COUNT(*) FROM lessons')->fetchColumn();
$studentTotal = (int) $db->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
$viewTotal    = (int) $db->query('SELECT COUNT(*) FROM lesson_progress')->fetchColumn();

$pageTitle  = 'Dashboard';
$activePage = 'admin';
$scripts    = array('admin.js');
require 'includes/header.php';
?>
<div class="page-band admin-band">
  <div class="container">
    <h1>Admin dashboard</h1>
    <p class="lead">Manage courses, lessons and user accounts, and follow every student's progress.</p>
  </div>
</div>
<div class="container">
<?php if ($flash !== '') { ?>
  <p class="notice"><?php echo e($flash); ?></p>
<?php } ?>
<?php if ($error !== '') { ?>
  <p class="alert"><?php echo e($error); ?></p>
<?php } ?>
  <div class="stat-cards">
    <div class="stat-card"><p class="stat-number"><?php echo count($courses); ?></p><p>courses</p></div>
    <div class="stat-card"><p class="stat-number"><?php echo $lessonTotal; ?></p><p>lessons</p></div>
    <div class="stat-card"><p class="stat-number"><?php echo $studentTotal; ?></p><p>students</p></div>
    <div class="stat-card"><p class="stat-number"><?php echo $viewTotal; ?></p><p>lessons opened</p></div>
  </div>

  <div class="section-head">
    <h2 class="section-title" id="courses">Courses</h2>
    <a class="btn" href="admin_course.php">+ Add course</a>
  </div>
  <div class="table-wrap">
    <table class="admin-table" id="course-table">
      <thead><tr><th>Code</th><th>Title</th><th>Type</th><th>Year</th><th>Lessons</th><th>Learners</th><th>Actions</th></tr></thead>
      <tbody>
<?php foreach ($courses as $course) { ?>
        <tr>
          <td><strong><?php echo e($course['code']); ?></strong></td>
          <td><a href="course.php?code=<?php echo e($course['code']); ?>"><?php echo e($course['title']); ?></a><br /><span class="muted"><?php echo e($course['subject']); ?> &middot; <?php echo e($course['instructor']); ?></span></td>
          <td><?php echo e($course['course_type']); ?></td>
          <td><?php echo (int) $course['academic_year']; ?></td>
          <td><?php echo (int) $course['lesson_count']; ?></td>
          <td><a href="admin_course.php?id=<?php echo (int) $course['course_id']; ?>#learners"><?php echo (int) $course['learners']; ?></a></td>
          <td class="actions">
            <a class="btn btn-small btn-outline" href="admin_course.php?id=<?php echo (int) $course['course_id']; ?>">Edit</a>
            <form class="inline-form confirm-delete" action="admin.php" method="post">
              <div>
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="delete_course" />
                <input type="hidden" name="course_id" value="<?php echo (int) $course['course_id']; ?>" />
                <button type="submit" class="btn btn-small btn-danger">Delete</button>
              </div>
            </form>
          </td>
        </tr>
<?php } ?>
      </tbody>
    </table>
  </div>

  <div class="section-head">
    <h2 class="section-title" id="users">Users</h2>
    <a class="btn" href="admin_user.php">+ Add user</a>
  </div>
  <div class="table-wrap">
    <table class="admin-table" id="user-table">
      <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Study</th><th>Courses started</th><th>Lessons opened</th><th>Notes</th><th>Last active</th><th>Actions</th></tr></thead>
      <tbody>
<?php foreach ($users as $u) { ?>
        <tr>
          <td><?php echo e($u['full_name']); ?></td>
          <td><?php echo e($u['email']); ?></td>
          <td><span class="role-badge role-<?php echo e($u['role']); ?>"><?php echo $u['role'] === 'admin' ? 'Admin' : 'Student'; ?></span></td>
          <td><?php echo $u['role'] === 'admin' ? '&ndash;' : e($u['faculty']) . ', Year ' . (int) $u['academic_year']; ?></td>
          <td><?php echo (int) $u['courses_started']; ?></td>
          <td><?php echo (int) $u['lessons_viewed']; ?></td>
          <td><?php echo (int) $u['note_count']; ?></td>
          <td><?php echo $u['last_active'] ? e(date('j M Y, H:i', strtotime($u['last_active']))) : 'Never'; ?></td>
          <td class="actions"><a class="btn btn-small btn-outline" href="admin_user.php?id=<?php echo (int) $u['user_id']; ?>">Manage</a></td>
        </tr>
<?php } ?>
      </tbody>
    </table>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
