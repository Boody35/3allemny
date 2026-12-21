<?php
// Log In page. GET shows the form. POST checks the email and password.
require_once 'includes/functions.php';

if (is_logged_in() && current_user()) {
    redirect('home.php');
}

$email   = '';
$errors  = array();          // field name => message
$message = take_flash();     // e.g. "You have logged out."

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = post_text('email');
    $password = isset($_POST['password']) ? (string) $_POST['password'] : '';

    // Server-side validation (matches js/login.js).
    if (!is_valid_csrf()) {
        $message = 'Your session expired. Please try again.';
    } else {
        if ($email === '') {
            $errors['email'] = 'Please enter your email address.';
        } elseif (!is_valid_email($email)) {
            $errors['email'] = 'Use an email like student@example.com.';
        }
        if ($password === '') {
            $errors['password'] = 'Please enter your password.';
        } elseif (!is_valid_password($password)) {
            $errors['password'] = 'Password must be 6 to 72 characters.';
        }

        if (count($errors) === 0) {
            $stmt = get_db()->prepare('SELECT user_id, password_hash FROM users WHERE email = ?');
            $stmt->execute(array($email));
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                log_in_user($user['user_id']);
                redirect('home.php');
            }
            // Same message for unknown email and wrong password.
            $message = 'Incorrect email or password.';
        }
    }
}

$pageTitle = 'Log In';
$scripts   = array('login.js');
require 'includes/auth_top.php';
?>
      <h1>Welcome back</h1>
      <p class="introduction">Log in to continue your learning journey.</p>
<?php if ($message !== '') { ?>
      <p class="alert" id="form-message"><?php echo e($message); ?></p>
<?php } ?>
      <form id="login-form" action="login.php" method="post">
        <div>
          <?php echo csrf_field(); ?>
        </div>
        <div class="field">
          <label for="email">Email</label>
          <div class="input-frame<?php if (isset($errors['email'])) { echo ' invalid'; } ?>" id="email-frame">
            <input id="email" name="email" type="text" maxlength="100" value="<?php echo e($email); ?>" />
          </div>
          <p class="field-error" id="email-error"><?php echo isset($errors['email']) ? e($errors['email']) : ''; ?></p>
        </div>
        <div class="field">
          <label for="password">Password</label>
          <div class="input-frame password-frame<?php if (isset($errors['password'])) { echo ' invalid'; } ?>" id="password-frame">
            <input id="password" name="password" type="password" maxlength="72" />
            <button class="show-password" id="show-password" type="button">Show</button>
          </div>
          <p class="field-error" id="password-error"><?php echo isset($errors['password']) ? e($errors['password']) : ''; ?></p>
        </div>
        <div>
          <button class="btn btn-block btn-large" type="submit">Log In</button>
        </div>
      </form>
      <p class="auth-switch">New to 3allemny? <a href="register.php">Join for Free</a></p>
<?php require 'includes/auth_bottom.php'; ?>
