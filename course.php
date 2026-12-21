<?php
// Course details page (public), e.g. course.php?code=WEB
// Visitors can read the details; opening a lesson needs an account.
require_once 'includes/functions.php';

$code   = isset($_GET['code']) ? (string) $_GET['code'] : '';
$course = find_course($code);

if (!$course) {
    http_response_code(404);
}

$lessons    = $course ? course_lessons($course['course_id']) : array();
$loggedIn   = (bool) current_user();
$pageTitle  = $course ? $course['title'] : 'Course not found';
$activePage = 'courses';
require 'includes/header.php';

if (!$course) {
?>
<div class="container">
  <div class="panel empty-state">
    <h1>Course not found</h1>
    <p>This course does not exist. Please choose a course from the catalog.</p>
    <p><a class="btn" href="courses.php">Back to courses</a></p>
  </div>
</div>
<?php
} else {
    $code = e($course['code']);
?>
<div class="course-band">
  <div class="container course-band-inner">
    <div class="course-band-text">
      <p class="breadcrumb"><a href="courses.php">Courses</a> <span>&rsaquo;</span> <a href="courses.php?faculty=<?php echo urlencode($course['subject']); ?>"><?php echo e($course['subject']); ?></a> <span>&rsaquo;</span> <?php echo $code; ?></p>
      <h1><?php echo e($course['title']); ?></h1>
      <p class="lead"><?php echo e($course['description']); ?></p>
      <p class="instructor-line">Instructor: <strong><?php echo e($course['instructor']); ?></strong></p>
      <p>
<?php if (count($lessons) === 0) { ?>
        <span class="muted">Lessons are coming soon.</span>
<?php } elseif ($loggedIn) { ?>
        <a class="btn btn-large" href="lesson.php?code=<?php echo $code; ?>&amp;n=<?php echo (int) $lessons[0]['lesson_number']; ?>">Start learning</a>
<?php } else { ?>
        <a class="btn btn-large" href="register.php">Join for Free to start</a>
        <span class="muted small-gap">Already have an account? <a href="login.php">Log in</a></span>
<?php } ?>
      </p>
    </div>
    <img class="course-band-image" src="<?php echo e(cover_path($course['image'])); ?>" alt="" width="400" height="225" />
  </div>
</div>

<div class="container">
  <div class="info-strip">
    <div><strong><?php echo count($lessons); ?> lessons</strong><span>with practice tasks</span></div>
    <div><strong><?php echo e($course['course_type']); ?></strong><span>course type</span></div>
    <div><strong>Year <?php echo (int) $course['academic_year']; ?></strong><span>recommended year</span></div>
    <div><strong><?php echo e($course['subject']); ?></strong><span>subject</span></div>
  </div>

  <div class="course-columns">
    <div class="course-main">
      <div class="panel">
        <h2>What you'll learn</h2>
        <ul class="learn-list">
<?php foreach ($lessons as $lesson) { ?>
          <li><?php echo e($lesson['title']); ?></li>
<?php } ?>
        </ul>
      </div>

      <div class="panel">
        <h2>Course content</h2>
<?php if (count($lessons) === 0) { ?>
        <p>No lessons have been added to this course yet.</p>
<?php } else { ?>
        <ol class="module-list">
<?php foreach ($lessons as $lesson) { ?>
          <li>
<?php if ($loggedIn) { ?>
            <a href="lesson.php?code=<?php echo $code; ?>&amp;n=<?php echo (int) $lesson['lesson_number']; ?>"><span class="module-number"><?php echo (int) $lesson['lesson_number']; ?></span> <?php echo e($lesson['title']); ?></a>
<?php } else { ?>
            <span class="locked"><span class="module-number"><?php echo (int) $lesson['lesson_number']; ?></span> <?php echo e($lesson['title']); ?> <span class="lock-note">Log in to open</span></span>
<?php } ?>
          </li>
<?php } ?>
        </ol>
<?php } ?>
      </div>
    </div>

    <div class="course-side">
      <div class="panel">
        <h2>Skills you'll gain</h2>
        <ul class="chips">
<?php foreach (skill_list($course['skills']) as $skill) { ?>
          <li><?php echo e($skill); ?></li>
<?php } ?>
        </ul>
      </div>
      <div class="panel">
        <h2>About this course</h2>
        <p><?php echo e($course['summary']); ?></p>
      </div>
    </div>
  </div>
</div>
<?php
}
require 'includes/footer.php';
