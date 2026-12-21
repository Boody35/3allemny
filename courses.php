<?php
// Course catalog (public). The page shows the search form; the course list
// is loaded with AJAX from api/courses.php (JSON) by js/catalog.js.
require_once 'includes/functions.php';

$subjects = get_db()->query('SELECT DISTINCT subject FROM courses ORDER BY subject')->fetchAll();

// Pre-fill the form from the URL, e.g. courses.php?q=web&faculty=Humanities
$q       = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$faculty = isset($_GET['faculty']) ? (string) $_GET['faculty'] : 'All';
$type    = isset($_GET['type']) ? (string) $_GET['type'] : 'All';
$year    = isset($_GET['year']) ? (string) $_GET['year'] : 'All';

// Print selected="selected" when an option matches the current value.
function selected_if($value, $current)
{
    return $value === $current ? ' selected="selected"' : '';
}

$pageTitle  = 'Courses';
$activePage = 'courses';
$scripts    = array('catalog.js');
require 'includes/header.php';
?>
<div class="page-band">
  <div class="container">
    <h1>Explore courses</h1>
    <p class="lead">Search by course name, code, instructor or skill, and combine the filters.</p>
  </div>
</div>

<div class="container catalog-layout">
  <form id="filter-form" class="panel filter-panel" action="courses.php" method="get">
    <div>
      <h2 class="panel-title">Search and filter</h2>
      <label for="search">Keyword</label>
      <input id="search" name="q" type="text" maxlength="50" value="<?php echo e($q); ?>" />
      <p class="field-error" id="search-error"></p>

      <label for="faculty">Subject</label>
      <select id="faculty" name="faculty">
        <option value="All">All</option>
<?php foreach ($subjects as $row) { ?>
        <option value="<?php echo e($row['subject']); ?>"<?php echo selected_if($row['subject'], $faculty); ?>><?php echo e($row['subject']); ?></option>
<?php } ?>
      </select>

      <label for="type">Course Type</label>
      <select id="type" name="type">
        <option value="All">All</option>
<?php foreach ($COURSE_TYPES as $t) { ?>
        <option value="<?php echo e($t); ?>"<?php echo selected_if($t, $type); ?>><?php echo e($t); ?></option>
<?php } ?>
      </select>

      <label for="year">Academic Year</label>
      <select id="year" name="year">
        <option value="All">All</option>
<?php foreach ($COURSE_YEARS as $y) { ?>
        <option value="<?php echo $y; ?>"<?php echo selected_if((string) $y, $year); ?>>Year <?php echo $y; ?></option>
<?php } ?>
      </select>

      <div class="button-row">
        <button class="btn" type="submit">Apply filters</button>
        <button class="btn btn-outline" type="button" id="clear-filters">Clear filters</button>
      </div>
    </div>
  </form>

  <div class="catalog-results">
    <p id="results-count" class="results-count loading">Loading courses...</p>
    <div id="course-results" class="course-grid"></div>
    <noscript><p class="alert">JavaScript is needed to load the course list. Please enable it.</p></noscript>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
