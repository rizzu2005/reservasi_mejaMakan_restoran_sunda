<?php
require_once 'includes/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$role = ($_GET['role'] ?? 'user') === 'admin' ? 'admin' : 'user';

if($_SERVER['REQUEST_METHOD']==='POST'){
  $username = trim($_POST['username'] ?? '');
  $password = $_POST['password'] ?? '';

  $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username=? AND role=? LIMIT 1");
  $stmt->bind_param("ss", $username, $role);
  $stmt->execute();
  $res = $stmt->get_result();
  $user = $res->fetch_assoc();

  if($user && password_verify($password, $user['password'])){
    $_SESSION['id'] = (int)$user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];
    header("Location: ".($role==='admin'?'admin_dashboard.php':'user_dashboard.php'));
    exit;
  }else{
    $error = "Login gagal. Periksa username/password atau peran (role).";
  }
}

require_once 'includes/header.php';
?>
<h1 style="text-align:center;">Login sebagai <?= htmlspecialchars(ucfirst($role)) ?></h1>
<?php if(!empty($error)): ?><p class="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
<form method="post">
  <label>Username</label>
  <input name="username" required>
  <label>Password</label>
  <input name="password" type="password" required>
  <p class="mt-sm">Belum punya akun? <a class='regis' href="register.php" style="color: #993519ff;">Register di sini</a>.</p>
  <button class="btn masuk" type="submit">Masuk</button>
  <a class="regis" href="index.php"> <---  Kembali ke index</a>
</form>
