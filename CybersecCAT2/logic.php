<?php 
session_start();
//db configuration
$host = 'localhost';
$db   = 'cybersec_cat_uaer_auth';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     throw new \PDOException($e->getMessage(), (int)$e->getCode());
}

require "config.php";

//register logic
if(isset($_POST["register"])){
  if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $pass = $_POST['password'];
    $confirm_pass = $_POST['confirm-password'];

    //password and confirm password check
    if($pass != $confirm_pass){
        redirect("register.php", "Password and confirm password are not same","danger");
    }
    // 1. Length Check
    if (strlen($pass) < 8) {
        redirect("register.php", "Password must be at least 8 characters long.","danger");
    }
    // 2. Uppercase ChecDk
    if (!preg_match('/[A-Z]/', $pass)) {
        redirect("register.php", "Password must include at least one uppercase letter.","danger");
    }
    // 3. Lowercase Check
    if (!preg_match('/[a-z]/', $pass)) {
        redirect("register.php", "Password must include at least one lowercase letter.","danger");
    }
    // 4. Number Check
    if (!preg_match('/[0-9]/', $pass)) {
        redirect("register.php", "Password must include at least one number.","danger");
    }

    $hashed_password = password_hash($pass, PASSWORD_DEFAULT);

    //Insert into Database using Prepared Statements
     try {
        // 2. Prepare the SQL statement
        $sql = "INSERT INTO users (username, password_hash) VALUES (:username, :password)";
        $stmt = $pdo->prepare($sql);

        // 3. Execute with the data
        $stmt->execute([
            'username' => $username,
            'password' => $hashed_password
        ]);

        redirect("login.php", "Registration successfull.","success");

    } catch (PDOException $e) {
        // Check if the error is due to a duplicate username
        if ($e->getCode() == 23000) {
            redirect("register.php", "Username is already taken.","danger");
        } else {
            redirect("register.php", "An error occurred: " . $e->getMessage(),"danger");
        }
    }

  }
}

//login logic 
if(isset($_POST["login"])){
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // 1. Fetch user data
    $stmt = $pdo->prepare("SELECT id, password_hash, failed_attempts FROM users WHERE username = :username");
    $stmt->execute(['username' => $username]);
    $user = $stmt->fetch();

    if ($user) {
        // 2. Check if the account is locked
        if ($user['failed_attempts'] >= 3) {
            redirect("login.php", "Account locked. Too many failed attempts.","danger");
        }

        // 3. Verify password
        if (password_verify($password, $user['password_hash'])) {
            // SUCCESS: Reset failed attempts to 0
            $reset = $pdo->prepare("UPDATE users SET failed_attempts = 0 WHERE id = :id");
            $reset->execute(['id' => $user['id']]);

            $_SESSION['user_id'] = $user['id'];
            echo "Login successful! Welcome.";
        } else {
            // FAILURE: Increment failed attempts
            $new_attempts = $user['failed_attempts'] + 1;
            $update = $pdo->prepare("UPDATE users SET failed_attempts = :attempts WHERE id = :id");
            $update->execute(['attempts' => $new_attempts, 'id' => $user['id']]);

            $remaining = 3 - $new_attempts;
            echo "Invalid username or password. Attempts remaining: " . ($remaining > 0 ? $remaining : 0);
            redirect("login.php", "Invalid password. Attempts remaining: " . ($remaining > 0 ? $remaining : 0),"danger");
        }
    } else {
        redirect("login.php", "Invalid username ","danger");
    }
}
}