<?php
require_once 'functions.php';

if (is_logged_in()) {
    redirect('index.php');
}

$student_id = '';
$full_name  = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $student_id = trim($_POST['student_id'] ?? '');
    $full_name  = trim($_POST['full_name'] ?? '');
    $password   = $_POST['password'] ?? '';
    $confirm    = $_POST['confirm_password'] ?? '';
    $errors     = [];

    if (!preg_match('/^\d{7}$/', $student_id)) {
        $errors[] = 'Student ID must be exactly 7 digits.';
    }
    if (strlen($full_name) < 2 || strlen($full_name) > 100) {
        $errors[] = 'Please enter your full name (2 to 100 characters).';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        $check = $conn->prepare("SELECT 1 FROM users WHERE student_id = ?");
        $check->bind_param("s", $student_id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'This Student ID is already registered.';
        }
        $check->close();
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (student_id, full_name, password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $student_id, $full_name, $hash);
        if ($stmt->execute()) {
            flash('success', 'Registration successful. You can now log in.');
            redirect('login.php');
        }
        $errors[] = 'Something went wrong while saving your account. Please try again.';
        $stmt->close();
    }

    foreach ($errors as $err) {
        flash('error', $err);
    }
}

$page_title = 'Register';
$body_class = 'auth-page';
include 'header.php';
?>
        <section class="auth-card card">
            <h1>Create your account</h1>
            <p class="muted">Register with your student ID to start booking study rooms.</p>

            <form action="register.php" method="post">
                <div class="field">
                    <label for="student_id">Student ID</label>
                    <input type="text" id="student_id" name="student_id" value="<?php echo e($student_id); ?>" placeholder="e.g. 0393718" pattern="\d{7}" inputmode="numeric" maxlength="7" required autofocus>
                    <small class="hint">7 digits</small>
                </div>
                <div class="field">
                    <label for="full_name">Full name</label>
                    <input type="text" id="full_name" name="full_name" value="<?php echo e($full_name); ?>" placeholder="e.g. Anderson Chung" maxlength="100" required>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" minlength="8" placeholder="At least 8 characters" required>
                </div>
                <div class="field">
                    <label for="confirm_password">Confirm password</label>
                    <input type="password" id="confirm_password" name="confirm_password" minlength="8" placeholder="Re-enter your password" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Register</button>
            </form>
            <p class="auth-footer">Already registered? <a href="login.php">Log in</a></p>
        </section>
<?php include 'footer.php'; ?>
