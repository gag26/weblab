<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    redirect_by_role();
}

$error = '';
$name = '';
$loginId = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $name = clean_name($_POST['name'] ?? '');
    $loginId = trim($_POST['login_id'] ?? '');

    if (strlen($name) < 2 || strlen($name) > 100) {
        $error = 'Name must be between 2 and 100 characters.';
    } elseif (!valid_login_id($loginId)) {
        $error = 'Student ID must be 2 to 30 letters, numbers, - or _.';
    } else {
        $check = $conn->prepare('SELECT id FROM users WHERE login_id = ? LIMIT 1');
        $check->bind_param('s', $loginId);
        $check->execute();
        $exists = $check->get_result()->fetch_assoc();
        $check->close();

        if ($exists) {
            $error = 'That ID is already registered. Use Login with the same name and ID.';
        } else {
            $role = 'student';
            $insert = $conn->prepare('INSERT INTO users (name, login_id, role) VALUES (?, ?, ?)');
            $insert->bind_param('sss', $name, $loginId, $role);
            $insert->execute();
            $user = [
                'id' => $insert->insert_id,
                'name' => $name,
                'login_id' => $loginId,
                'role' => $role,
            ];
            $insert->close();

            start_user_session($user);
            set_flash('success', 'Welcome, ' . $name . '.');
            redirect_by_role();
        }
    }
}

$pageTitle = 'Register';
require_once __DIR__ . '/includes/header.php';
?>
  <div class="card form-card">
    <h1>Student register</h1>
    <p class="muted">Enter your name and student ID. You will be logged in straight away.</p>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error"><?php echo e($error); ?></div>
    <?php endif; ?>

    <form id="registerForm" method="post" action="register.php" novalidate>
      <?php echo csrf_field(); ?>
      <div class="alert alert-error js-error" hidden></div>

      <label for="name">Full name</label>
      <input type="text" id="name" name="name" value="<?php echo e($name); ?>" required>

      <label for="login_id">Student ID</label>
      <input type="text" id="login_id" name="login_id" value="<?php echo e($loginId); ?>" required>

      <p><button class="btn" type="submit">Continue</button></p>
    </form>
    <p>Already registered? <a href="login.php">Login</a></p>
  </div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
