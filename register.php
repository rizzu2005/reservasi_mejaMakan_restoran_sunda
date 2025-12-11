<?php
require_once 'includes/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if($_SERVER['REQUEST_METHOD']==='POST'){
  $username = trim($_POST['username'] ?? '');
  $passRaw  = $_POST['password'] ?? '';
  if(strlen($username)<3 || strlen($passRaw)<4){
    $error = "Minimal username 3 karakter & password 4 karakter.";
  }else{
    $hash = password_hash($passRaw, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users(username, password, role) VALUES(?, ?, 'user')");
    $stmt->bind_param("ss", $username, $hash);
    if($stmt->execute()){
      header("Location: login.php?role=user");
      exit;
    }else{
      $error = "Username sudah dipakai.";
    }
  }
}
require_once 'includes/header.php';
?>
<h2>Register User</h2>
<?php if(!empty($error)): ?><p class="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
<form method="post">
  <label>Username</label>
  <input name="username" required>
  <label>Password</label>
  <input name="password" type="password" required>
  <p class="mt-sm">Sudah punya akun? <a class='regis' href="login.php" style="color: #993519ff;">login di sini</a>.</p>
  <button class="btn masuk" type="submit">Daftar</button>
</form>
