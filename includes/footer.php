</div>
<div id="footer">
  <div class="container">
    <div class="footer-columns">
      <div class="footer-about">
        <img src="images/3allemny-logo.png" alt="3allemny" width="140" height="48" class="footer-logo" />
        <p>3allemny helps university students learn their courses online, one short lesson at a time.</p>
      </div>
      <div>
        <h4>Learn</h4>
        <ul>
          <li><a href="courses.php">All courses</a></li>
          <li><a href="courses.php?faculty=Computer+Science">Computer Science</a></li>
          <li><a href="courses.php?faculty=Humanities">Humanities</a></li>
        </ul>
      </div>
      <div>
        <h4>Account</h4>
        <ul>
<?php if (current_user()) { ?>
<?php if (is_admin()) { ?>
          <li><a href="admin.php">Dashboard</a></li>
<?php } else { ?>
          <li><a href="home.php">My learning</a></li>
<?php } ?>
          <li><a href="profile.php">Profile</a></li>
<?php } else { ?>
          <li><a href="login.php">Log In</a></li>
          <li><a href="register.php">Join for Free</a></li>
<?php } ?>
        </ul>
      </div>
      <div>
        <h4>Project</h4>
        <ul>
          <li>CNC111 Network and Web Programming</li>
        </ul>
      </div>
    </div>
    <p class="copyright">&copy; 2026 3allemny &middot; University learning platform</p>
  </div>
</div>
</body>
</html>
