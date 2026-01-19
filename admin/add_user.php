<?php
session_start();

// Security: admin only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

include '../config/db.php'; // $conn ay PDO object

// Check if form submitted
if (isset($_POST['add'])) {
    $fullname = $_POST['fullname'];
    $username = $_POST['username'];
    $password = md5($_POST['password']); // ok for school project
    $role = $_POST['role'];

    try {
        $stmt = $conn->prepare("INSERT INTO users (fullname, username, password, role) VALUES (:fullname, :username, :password, :role)");
        $stmt->execute([
            ':fullname' => $fullname,
            ':username' => $username,
            ':password' => $password,
            ':role' => $role
        ]);

        header("Location: users.php");
        exit();

    } catch (PDOException $e) {
        die("Error adding user: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add User</title>
</head>
<body>

<h2>Add User</h2>

<form method="POST">
    <label>Fullname:</label><br>
    <input type="text" name="fullname" required><br><br>

    <label>Username:</label><br>
    <input type="text" name="username" required><br><br>

    <label>Password:</label><br>
    <input type="password" name="password" required><br><br>

    <label>Role:</label><br>
    <select name="role">
        <option value="staff">Staff</option>
        <option value="admin">Admin</option>
    </select><br><br>

    <button type="submit" name="add">Add User</button>
</form>

<br>
<a href="users.php">⬅ Back to User List</a>
<a href="dashboard.php">⬅ Back to Dashboard</a>

</body>
</html>
