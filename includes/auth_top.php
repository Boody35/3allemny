<?php
// Page top for the Log In and Join pages (simpler layout, no menu).
// The page sets $pageTitle and $scripts before including this file.
header('Content-Type: text/html; charset=utf-8');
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
<?php foreach ($scripts as $script) { ?>
<script type="text/javascript" src="js/<?php echo e($script); ?>"></script>
<?php } ?>
</head>
<body class="auth-page">
<div class="auth-layout">
  <div class="auth-form-side">
    <a class="auth-logo" href="index.php"><img src="images/3allemny-logo.png" alt="3allemny home" width="180" height="62" /></a>
    <div class="auth-card">
