<?php
// Landing page for visitors (public). Signed-in users go to their home page.
require_once 'includes/functions.php';

if (is_logged_in() && current_user()) {
    redirect('home.php');
}

$courses  = all_courses();
$subjects = get_db()->query(
    'SELECT subject, COUNT(*) AS total FROM courses GROUP BY subject ORDER BY subject'
)->fetchAll();
$lessonTotal = (int) get_db()->query('SELECT COUNT(*) FROM lessons')->fetchColumn();
$userTotal   = (int) get_db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
$flash       = take_flash();

$pageTitle  = 'Learn your university courses online';
$activePage = 'landing';
$scripts    = array('landing.js');
require 'includes/header.php';
?>
<?php if ($flash !== '') { ?>
<div class="container"><p class="notice"><?php echo e($flash); ?></p></div>
<?php } ?>

<!-- Hero -->
<div class="landing-hero">
  <div class="container hero-grid">
    <div class="hero-text">
      <p class="eyebrow">Free for university students</p>
      <h1>Learn your university courses <span class="highlight">anytime, anywhere</span></h1>
      <p class="lead">Short lessons, real examples and practice tasks for <?php echo count($courses); ?> courses, from Web Programming to Japanese. Keep your own notes and pick up where you left off.</p>
      <p class="hero-actions">
        <a class="btn btn-large" href="register.php">Join for Free</a>
        <a class="btn btn-large btn-outline" href="courses.php">Explore courses</a>
      </p>
      <p class="hero-small">Already have an account? <a href="login.php">Log in</a></p>
    </div>
    <div class="hero-image">
      <img src="images/hero.svg" alt="A student learning online with a laptop" width="560" height="460" />
    </div>
  </div>
</div>

<!-- Numbers from the database -->
<div class="stats-band">
  <div class="container stats-grid">
    <div class="stat"><p class="stat-number"><?php echo count($courses); ?></p><p>courses</p></div>
    <div class="stat"><p class="stat-number"><?php echo $lessonTotal; ?></p><p>lessons with practice tasks</p></div>
    <div class="stat"><p class="stat-number"><?php echo count($subjects); ?></p><p>subjects</p></div>
    <div class="stat"><p class="stat-number"><?php echo $userTotal; ?></p><p>registered learners</p></div>
  </div>
</div>

<div class="container">
  <!-- Subjects -->
  <h2 class="section-title">Explore by subject</h2>
  <div class="subject-grid">
<?php foreach ($subjects as $row) { ?>
    <a class="subject-tile" href="courses.php?faculty=<?php echo urlencode($row['subject']); ?>">
      <img src="images/icons/<?php echo $row['subject'] === 'Humanities' ? 'humanities' : 'computer-science'; ?>.svg" alt="" width="56" height="56" />
      <span class="subject-name"><?php echo e($row['subject']); ?></span>
      <span class="subject-count"><?php echo (int) $row['total']; ?> courses</span>
    </a>
<?php } ?>
  </div>

  <!-- Courses -->
  <div class="section-head" id="courses">
    <h2 class="section-title">Featured courses</h2>
    <a href="courses.php">View all courses &rarr;</a>
  </div>
  <div class="course-grid">
<?php foreach (array_slice($courses, 0, 8) as $course) { course_card($course, 'course.php?code=' . $course['code']); } ?>
  </div>

  <!-- Why 3allemny -->
  <h2 class="section-title">Why learn with 3allemny?</h2>
  <div class="feature-grid">
    <div class="feature"><img src="images/icons/search.svg" alt="" width="56" height="56" /><h3>Find courses fast</h3><p>Search by name, code or instructor and combine subject, type and year filters.</p></div>
    <div class="feature"><img src="images/icons/lessons.svg" alt="" width="56" height="56" /><h3>Short, clear lessons</h3><p>Every lesson has an explanation, an example or picture, and a practice task.</p></div>
    <div class="feature"><img src="images/icons/notes.svg" alt="" width="56" height="56" /><h3>Your own notes</h3><p>Write notes under any lesson. They are saved to your account for next time.</p></div>
    <div class="feature"><img src="images/icons/secure.svg" alt="" width="56" height="56" /><h3>Private and secure</h3><p>Passwords are hashed and every form is protected. Only you can see your notes.</p></div>
  </div>

  <!-- FAQ -->
  <h2 class="section-title" id="faq">Frequently asked questions</h2>
  <div class="faq">
    <div class="faq-item">
      <button type="button" class="faq-question">Is 3allemny free?</button>
      <div class="faq-answer"><p>Yes. Create an account with your email and you can open every course and lesson.</p></div>
    </div>
    <div class="faq-item">
      <button type="button" class="faq-question">Which courses are available?</button>
      <div class="faq-answer"><p>There are <?php echo count($courses); ?> courses in Computer Science and Humanities, for years 1 to 4. Use the catalog filters to find the right one.</p></div>
    </div>
    <div class="faq-item">
      <button type="button" class="faq-question">Where are my notes saved?</button>
      <div class="faq-answer"><p>Your notes are saved in the database under your account. Other students cannot see them.</p></div>
    </div>
    <div class="faq-item">
      <button type="button" class="faq-question">Who adds new courses?</button>
      <div class="faq-answer"><p>Site administrators add and update courses and lessons from the admin panel.</p></div>
    </div>
  </div>
</div>

<!-- Call to action -->
<div class="cta-band">
  <div class="container cta-inner">
    <div>
      <h2>Start learning today</h2>
      <p>Join for free and open your first lesson in less than a minute.</p>
    </div>
    <a class="btn btn-large btn-white" href="register.php">Join for Free</a>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
