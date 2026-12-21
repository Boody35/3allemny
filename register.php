<?php
// Join for Free: create a new student account.
// New accounts always get the 'student' role; only an admin can promote a user.
require_once 'includes/functions.php';

if (is_logged_in() && current_user()) {
    redirect('home.php');
}

$form    = array('full_name' => '', 'email' => '', 'faculty' => 'Computer Science', 'academic_year' => '1');
$errors  = array();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['full_name']     = post_text('full_name');
    $form['email']         = post_text('email');
    $form['faculty']       = post_text('faculty');
    $form['academic_year'] = post_text('academic_year');
    $password = isset($_POST['password']) ? (string) $_POST['password'] : '';
    $confirm  = isset($_POST['confirm_password']) ? (string) $_POST['confirm_password'] : '';

    // Server-side validation (matches js/register.js).
    if (!is_valid_csrf()) {
        $message = 'Your session expired. Please try again.';
    } else {
        if (!is_valid_name($form['full_name'])) {
            $errors['full_name'] = 'Name must be 2-60 letters (spaces, dots, hyphens and apostrophes allowed).';
        }
        if (!is_valid_email($form['email'])) {
            $errors['email'] = 'Use an email like name@example.com.';
        }
        if (!in_array($form['faculty'], $FACULTIES, true)) {
            $errors['faculty'] = 'Please choose a faculty from the list.';
        }
        if (preg_match('/^[1-5]$/', $form['academic_year']) !== 1) {
            $errors['academic_year'] = 'Please choose an academic year from 1 to 5.';
        }
        if (!is_strong_password($password)) {
            $errors['password'] = 'Use 8-72 characters with at least one letter and one number.';
        }
        if ($confirm !== $password) {
            $errors['confirm_password'] = 'The two passwords do not match.';
        }

        // The email must not belong to another account.
        if (!isset($errors['email'])) {
            $stmt = get_db()->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
            $stmt->execute(array($form['email']));
            if ((int) $stmt->fetchColumn() > 0) {
                $errors['email'] = 'An account with this email already exists. Try logging in.';
            }
        }

        if (count($errors) === 0) {
            $stmt = get_db()->prepare(
                'INSERT INTO users (full_name, email, password_hash, role, faculty, academic_year)
                 VALUES (?, ?, ?, \'student\', ?, ?)'
            );
            $stmt->execute(array(
                $form['full_name'], $form['email'], password_hash($password, PASSWORD_DEFAULT),
                $form['faculty'], (int) $form['academic_year']
            ));
            log_in_user(get_db()->lastInsertId());
            $_SESSION['flash'] = 'Welcome to 3allemny! Your account was created.';
            redirect('home.php');
        }
    }
}

// Print a field's server error (or an empty paragraph for JavaScript to fill).
function field_error($errors, $name, $id)
{
    echo '<p class="field-error" id="' . $id . '">' . (isset($errors[$name]) ? e($errors[$name]) : '') . "</p>\n";
}

$pageTitle = 'Join for Free';
$scripts   = array('register.js');
require 'includes/auth_top.php';
?>
      <h1>Join 3allemny</h1>
      <p class="introduction">Create your free student account.</p>
<?php if ($message !== '') { ?>
      <p class="alert"><?php echo e($message); ?></p>
<?php } ?>
      <form id="register-form" action="register.php" method="post">
        <div>
          <?php echo csrf_field(); ?>
          <label for="full-name">Full name</label>
          <input id="full-name" name="full_name" type="text" maxlength="60" value="<?php echo e($form['full_name']); ?>" />
          <?php field_error($errors, 'full_name', 'full-name-error'); ?>

          <label for="reg-email">Email</label>
          <input id="reg-email" name="email" type="text" maxlength="100" value="<?php echo e($form['email']); ?>" />
          <?php field_error($errors, 'email', 'reg-email-error'); ?>

          <div class="two-columns">
            <div>
              <label for="reg-faculty">Faculty</label>
              <select id="reg-faculty" name="faculty">
<?php foreach ($FACULTIES as $f) { ?>
                <option value="<?php echo e($f); ?>"<?php if ($f === $form['faculty']) { echo ' selected="selected"'; } ?>><?php echo e($f); ?></option>
<?php } ?>
              </select>
              <?php field_error($errors, 'faculty', 'reg-faculty-error'); ?>
            </div>
            <div>
              <label for="reg-year">Academic year</label>
              <select id="reg-year" name="academic_year">
<?php for ($y = 1; $y <= 5; $y++) { ?>
                <option value="<?php echo $y; ?>"<?php if ((string) $y === $form['academic_year']) { echo ' selected="selected"'; } ?>>Year <?php echo $y; ?></option>
<?php } ?>
              </select>
              <?php field_error($errors, 'academic_year', 'reg-year-error'); ?>
            </div>
          </div>

          <label for="reg-password">Password</label>
          <div class="input-frame password-frame" id="reg-password-frame">
            <input id="reg-password" name="password" type="password" maxlength="72" />
            <button class="show-password" id="reg-show-password" type="button">Show</button>
          </div>
          <p class="hint" id="password-strength">At least 8 characters, with a letter and a number.</p>
          <?php field_error($errors, 'password', 'reg-password-error'); ?>

          <label for="confirm-password">Confirm password</label>
          <input id="confirm-password" name="confirm_password" type="password" maxlength="72" />
          <?php field_error($errors, 'confirm_password', 'confirm-password-error'); ?>

          <button class="btn btn-block btn-large" type="submit">Create account</button>
        </div>
      </form>
      <p class="auth-switch">Already on 3allemny? <a href="login.php">Log in</a></p>
<?php require 'includes/auth_bottom.php'; ?>
