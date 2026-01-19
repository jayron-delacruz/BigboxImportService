<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Include your database connection
require_once '../database/conn.php';

$error_msg = "";
$success_msg = isset($_GET['success']) ? "Account created! Please sign in." : "";

// Redirect if already logged in based on their role
if (isset($_SESSION['user_id']) && isset($_SESSION['user_role'])) {
    if ($_SESSION['user_role'] === 'Admin') {
        header("Location: ../admin/dashboard.php");
    } elseif ($_SESSION['user_role'] === 'Staff') {
        header("Location: ../staff/dashboard.php");
    } else {
        header("Location: ../customer/dashboard.php");
    }
    exit();
}

// Handle Login Process
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = isset($_POST['email']) ? trim($_POST['email']) : "";
    $password = isset($_POST['password']) ? $_POST['password'] : "";

    if (empty($email) || empty($password)) {
        $error_msg = "Please enter both email and password.";
    } else {
        try {
            // Check if user exists in the client table and fetch the Role
            $stmt = $pdo->prepare("SELECT ClientID, FullName, Password, Role FROM client WHERE Email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['Password'])) {
                // Password is correct, start the session
                $_SESSION['user_id'] = $user['ClientID'];
                $_SESSION['user_name'] = $user['FullName'];
                $_SESSION['user_email'] = $email;
                $_SESSION['user_role'] = $user['Role']; // Store role in session

                // Role-based Redirection Logic
                switch ($user['Role']) {
                    case 'Admin':
                        header("Location: ../admin/dashboard.php");
                        break;
                    case 'Staff':
                        header("Location: ../staff/dashboard.php");
                        break;
                    case 'Customer':
                    default:
                        header("Location: ../customer/dashboard.php");
                        break;
                }
                exit();
            } else {
                $error_msg = "Invalid email or password.";
            }
        } catch (PDOException $e) {
            $error_msg = "System error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Big Box Import Service</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .glass {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .bg-gradient-animate {
            background: linear-gradient(-45deg, #0f172a, #1e1b4b, #1e40af, #0f172a);
            background-size: 400% 400%;
            animation: gradient 15s ease infinite;
        }
        @keyframes gradient {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        .animate-blob { animation: blob 7s infinite; }
        @keyframes blob {
            0% { transform: translate(0px, 0px) scale(1); }
            33% { transform: translate(30px, -50px) scale(1.1); }
            66% { transform: translate(-20px, 20px) scale(0.9); }
            100% { transform: translate(0px, 0px) scale(1); }
        }
    </style>
</head>
<body class="bg-gradient-animate min-h-screen flex items-center justify-center p-6 relative overflow-x-hidden">

    <!-- Animated background elements -->
    <div class="absolute top-0 -left-4 w-72 h-72 bg-blue-500 rounded-full mix-blend-multiply filter blur-3xl opacity-20 animate-blob"></div>
    <div class="absolute bottom-0 -right-4 w-72 h-72 bg-indigo-500 rounded-full mix-blend-multiply filter blur-3xl opacity-20 animate-blob" style="animation-delay: 2s;"></div>

    <div class="w-full max-w-md z-10">
        <div class="glass rounded-3xl shadow-2xl overflow-hidden p-8 md:p-10">
            
            <div class="text-center mb-10">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-blue-600 text-white rounded-2xl mb-4 shadow-lg shadow-blue-500/30">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                    </svg>
                </div>
                <h1 class="text-3xl font-bold text-slate-900 tracking-tight">Welcome Back</h1>
                <p class="text-slate-500 mt-2">Sign in to manage your shipments</p>
            </div>

            <!-- Alerts -->
            <?php if ($error_msg): ?>
                <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 text-red-700 text-sm flex items-center rounded-r-lg">
                    <svg class="w-5 h-5 mr-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>
                    <?php echo htmlspecialchars($error_msg); ?>
                </div>
            <?php endif; ?>

            <?php if ($success_msg): ?>
                <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-500 text-green-700 text-sm flex items-center rounded-r-lg">
                    <svg class="w-5 h-5 mr-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                    <?php echo htmlspecialchars($success_msg); ?>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST" class="space-y-6">
                <div class="space-y-1.5">
                    <label class="text-sm font-semibold text-slate-700 ml-1">Email Address</label>
                    <div class="relative">
                        <input type="email" name="email" required
                            class="w-full pl-4 pr-4 py-3.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 placeholder-slate-400 focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-all"
                            placeholder="name@example.com">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <div class="flex justify-between items-center ml-1">
                        <label class="text-sm font-semibold text-slate-700">Password</label>
                        <a href="#" class="text-xs text-blue-600 hover:underline">Forgot password?</a>
                    </div>
                    <input type="password" name="password" required
                        class="w-full px-4 py-3.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 placeholder-slate-400 focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-all"
                        placeholder="••••••••">
                </div>

                <button type="submit" 
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-4 rounded-xl shadow-lg shadow-blue-600/20 transform transition-all duration-200 hover:-translate-y-0.5 active:scale-[0.98]">
                    Sign In
                </button>
                
                <div class="flex items-center justify-center space-x-2 text-sm text-slate-500 pt-2">
                    <span>Don't have an account?</span>
                    <a href="register.php" class="text-blue-600 font-bold hover:underline underline-offset-4">Register Now</a>
                </div>
            </form>
        </div>
        
        <p class="text-center text-slate-400 text-xs mt-8">
            Big Box Import Service System &bull; Secured Access
        </p>
    </div>
</body>
</html>