<?php
// "My learning" home page for signed-in users.
require_once 'includes/functions.php';
require_login();

// Admins manage the website; their start page is the admin dashboard.
if (is_admin()) {
    redirect('admin.php');
}

$user    = current_user();
$courses = all_courses();
$flash   = take_flash();

// Lessons where this user saved notes, newest first ("continue learning").
$stmt = get_db()->prepare(
    'SELECT c.code, c.title AS course_title, c.image, l.lesson_number, l.title AS lesson_title, n.updated_at
     FROM lesson_notes n
     JOIN lessons l ON l.lesson_id = n.lesson_id
     JOIN courses c ON c.course_id = l.course_id
     WHERE n.user_id = ?
     ORDER BY n.updated_at DESC LIMIT 3'
);
$stmt->execute(array($user['user_id']));
$recent = $stmt->fetchAll();

// Courses for the user's academic year.
$forYear = array();
foreach ($courses as $course) {
    if ((int) $course['academic_year'] === (int) $user['academic_year']) {
        $forYear[] = $course;
    }
}

$pageTitle  = 'My learning';
$activePage = 'home';
$scripts    = array('home.js');
require 'includes/header.php';
?>
<div class="welcome-band">
  <div class="container welcome-inner">
    <div>
<?php if ($flash !== '') { ?>
      <p class="notice"><?php echo e($flash); ?></p>
<?php } ?>
      <h1>Welcome back, <?php echo e(strtok($user['full_name'], ' ')); ?>!</h1>
      <p class="lead"><?php echo e($user['faculty']); ?> &middot; Year <?php echo (int) $user['academic_year']; ?>. What do you want to learn today?</p>
      <form id="home-search-form" class="hero-search" action="courses.php" method="get">
        <div>
          <label class="visually-hidden" for="home-search">What do you want to learn?</label>
          <div class="search-row">
            <input id="home-search" name="q" type="text" maxlength="50" />
            <button class="btn" type="submit">Search</button>
          </div>
          <p class="field-error" id="home-search-error"></p>
        </div>
      </form>
    </div>
    <img class="welcome-art" src="images/hero.svg" alt="" width="300" height="246" />
  </div>
</div>

<div class="container">
<?php if (count($recent) > 0) { ?>
  <h2 class="section-title">Continue learning</h2>
  <div class="continue-grid">
<?php foreach ($recent as $item) { ?>
    <a class="continue-card" href="lesson.php?code=<?php echo e($item['code']); ?>&amp;n=<?php echo (int) $item['lesson_number']; ?>">
      <img src="<?php echo e(cover_path($item['image'])); ?>" alt="" width="120" height="68" />
      <span class="continue-text">
        <span class="continue-course"><?php echo e($item['course_title']); ?></span>
        <span class="continue-lesson">Lesson <?php echo (int) $item['lesson_number']; ?>: <?php echo e($item['lesson_title']); ?></span>
        <span class="continue-link">Resume &rarr;</span>
      </span>
    </a>
<?php } ?>
  </div>
<?php } else { ?>
  <div class="panel tip">
    <h2>Start your first lesson</h2>
    <p>Open any course and write a note under a lesson. Your recent lessons will appear here.</p>
  </div>
<?php } ?>

<?php if (count($forYear) > 0) { ?>
  <div class="section-head">
    <h2 class="section-title">Recommended for Year <?php echo (int) $user['academic_year']; ?></h2>
    <a href="courses.php?year=<?php echo (int) $user['academic_year']; ?>">See all &rarr;</a>
  </div>
  <div class="course-grid">
<?php foreach ($forYear as $course) { course_card($course, 'course.php?code=' . $course['code']); } ?>
  </div>
<?php } ?>

  <div class="section-head">
    <h2 class="section-title">All courses</h2>
    <a href="courses.php">Open the catalog &rarr;</a>
  </div>
  <div class="course-grid">
<?php foreach ($courses as $course) { course_card($course, 'course.php?code=' . $course['code']); } ?>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
