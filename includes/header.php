<?php
// Common page top: XHTML 1.0 Strict doctype, stylesheet and top bar.
// Before including this file a page sets:
//   $pageTitle  - text for the <title>
//   $activePage - 'landing', 'home', 'courses', 'profile' or 'admin'
//   $scripts    - list of extra JavaScript files for this page
if (!isset($scripts)) {
    $scripts = array();
}
$user = current_user();   // false when nobody is signed in
header('Content-Type: text/html; charset=utf-8');

// Print class="active" for the current menu item.
function nav_class($page, $activePage)
{
    return $page === $activePage ? ' class="active"' : '';
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?php echo e($pageTitle); ?> | 3allemny</title>
<link rel="icon" type="image/png" href="images/favicon.png" />
<link rel="stylesheet" type="text/css" href="css/style.css" />
<script type="text/javascript" src="js/validation.js"></script>
<script type="text/javascript" src="js/main.js"></script>
<?php foreach ($scripts as $script) { ?>
<script type="text/javascript" src="js/<?php echo e($script); ?>"></script>
<?php } ?>
</head>
<body>
<div id="top-bar">
  <div class="container bar-inner">
    <a class="brand" href="<?php echo $user ? 'home.php' : 'index.php'; ?>"><img src="images/3allemny-logo.png" alt="3allemny home" width="140" height="48" /></a>
    <a class="explore-link" href="courses.php">Explore</a>
    <form class="bar-search" action="courses.php" method="get">
      <div>
        <label class="visually-hidden" for="bar-q">Search courses</label>
        <input type="text" id="bar-q" name="q" maxlength="50" value="" />
        <button type="submit" class="search-button"><img src="images/icons/search-white.svg" alt="Search" width="18" height="18" /></button>
      </div>
    </form>
    <button type="button" id="menu-button" class="menu-button">Menu</button>
    <div id="main-nav" class="main-nav">
<?php if ($user) { ?>
      <ul>
<?php if ($user['role'] === 'admin') { ?>
        <li><a href="admin.php"<?php echo nav_class('admin', $activePage); ?>>Dashboard</a></li>
        <li><a href="courses.php"<?php echo nav_class('courses', $activePage); ?>>Courses</a></li>
<?php } else { ?>
        <li><a href="home.php"<?php echo nav_class('home', $activePage); ?>>Home</a></li>
        <li><a href="courses.php"<?php echo nav_class('courses', $activePage); ?>>Courses</a></li>
<?php } ?>
        <li><a href="profile.php" class="avatar-link<?php if ($activePage === 'profile') { echo ' active'; } ?>"><span class="avatar-small"><?php echo e(strtoupper(substr($user['full_name'], 0, 1))); ?></span> <span class="avatar-name"><?php echo e(strtok($user['full_name'], ' ')); ?></span></a></li>
      </ul>
      <form class="logout-form" action="logout.php" method="post">
        <div>
          <?php echo csrf_field(); ?>
          <button type="submit" class="btn btn-outline btn-small">Log Out</button>
        </div>
      </form>
<?php } else { ?>
      <ul>
        <li><a href="courses.php"<?php echo nav_class('courses', $activePage); ?>>Courses</a></li>
        <li><a href="index.php#faq">FAQ</a></li>
        <li><a href="login.php"<?php echo nav_class('login', $activePage); ?>>Log In</a></li>
      </ul>
      <a class="btn btn-small" href="register.php">Join for Free</a>
<?php } ?>
    </div>
  </div>
</div>
<div id="content">
