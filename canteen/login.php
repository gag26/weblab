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
        $error = 'Enter your name.';
    } elseif (!valid_login_id($loginId)) {
        $error = 'Enter a valid student ID or staff ID.';
    } else {
        $stmt = $conn->prepare('SELECT id, name, login_id, role FROM users WHERE login_id = ? LIMIT 1');
        $stmt->bind_param('s', $loginId);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user) {
            if (!names_match($name, $user['name'])) {
                $error = 'Name does not match this ID.';
            } else {
                start_user_session($user);
                set_flash('success', 'Welcome, ' . $user['name'] . '.');
                redirect_by_role();
            }
        } else {
            // First visit: create a student account and log in immediately.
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

$pageTitle = 'Login';
require_once __DIR__ . '/includes/header.php';
?>
  <div class="card form-card">
    <h1>Login</h1>
    <p class="muted">Enter your name and ID. Students are signed in on the first visit. Staff use the staff name and staff ID.</p>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error"><?php echo e($error); ?></div>
    <?php endif; ?>

    <form id="loginForm" method="post" action="login.php" novalidate>
      <?php echo csrf_field(); ?>
      <div class="alert alert-error js-error" hidden></div>

      <label for="name">Name</label>
      <input type="text" id="name" name="name" value="<?php echo e($name); ?>" required>

      <label for="login_id">Student ID or Staff ID</label>
      <input type="text" id="login_id" name="login_id" value="<?php echo e($loginId); ?>" required>

      <p><button class="btn" type="submit">Continue</button></p>
    </form>
  </div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
