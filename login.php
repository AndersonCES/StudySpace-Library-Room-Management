<?php
require_once 'functions.php';

if (is_logged_in()) {
    redirect('index.php');
}

$student_id = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $student_id = trim($_POST['student_id'] ?? '');
    $password   = $_POST['password'] ?? '';

    if ($student_id === '' || $password === '') {
        flash('error', 'Please enter both your ID and password.');
    } else {
        $stmt = $conn->prepare("SELECT student_id, full_name, password, is_admin FROM users WHERE student_id = ?");
        $stmt->bind_param("s", $student_id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['student_id'] = $user['student_id'];
            $_SESSION['full_name']  = $user['full_name'];
            $_SESSION['is_admin']   = (int) $user['is_admin'];
            redirect($user['is_admin'] ? 'admin_dashboard.php' : 'index.php');
        }
        flash('error', 'Invalid ID or password.');
    }
}

$page_title = 'Log in';
$body_class = 'auth-page';
include 'header.php';
?>
        <section class="auth-card card">
            <h1>Welcome back</h1>
            <p class="muted">Log in to book study rooms and manage your reservations.</p>

            <form action="login.php" method="post">
                <div class="field">
                    <label for="student_id">Student ID / Admin ID</label>
                    <input type="text" id="student_id" name="student_id" value="<?php echo e($student_id); ?>" placeholder="e.g. 0393718" required autofocus>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Log in</button>
            </form>
            <p class="auth-footer">New here? <a href="register.php">Create an account</a></p>
        </section>
<?php include 'footer.php'; ?>
