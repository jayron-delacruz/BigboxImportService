<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../database/conn.php';

// Load PHPMailer classes
require '../PHPMailer/src/Exception.php';
require '../PHPMailer/src/PHPMailer.php';
require '../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendVerificationEmail($targetEmail, $userName, $otpCode) {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'jaironnwaaaaa@gmail.com';
        $mail->Password   = 'lheg gxfr guau ovoc';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('no-reply@bigbox.com', 'Big Box Import Service');
        $mail->addAddress($targetEmail, $userName);

        $mail->isHTML(true);
        $mail->Subject = 'Verify Your Account - Big Box Import';
        
        $mail->Body = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px;'>
                <h2 style='color: #1e40af;'>Welcome to Big Box!</h2>
                <p>Hello $userName,</p>
                <p>Thank you for registering. Please use the verification code below to complete your account setup:</p>
                <div style='background: #f1f5f9; padding: 20px; text-align: center; border-radius: 8px; margin: 20px 0;'>
                    <span style='font-size: 32px; font-weight: bold; letter-spacing: 5px; color: #1e1b4b;'>$otpCode</span>
                </div>
                <p style='color: #64748b; font-size: 14px;'>This code will expire in 10 minutes. If you did not request this, please ignore this email.</p>
                <hr style='border: 0; border-top: 1px solid #e2e8f0; margin: 20px 0;'>
                <p style='font-size: 12px; color: #94a3b8;'>&copy; " . date('Y') . " Big Box Import Service</p>
            </div>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

$conn_error = "";
$success_msg = "";
$show_verification = false;

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

// STEP 2: Handle OTP Verification
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['verify_otp'])) {
    $enteredOtp = trim($_POST['otp']);
    
    if ($enteredOtp == $_SESSION['temp_reg']['otp']) {
        try {
            $data = $_SESSION['temp_reg'];
            $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);

            // Added Role to the INSERT statement
            $sql = "INSERT INTO Client (FullName, Contact, Email, Address, Password, Role) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            
            if ($stmt->execute([$data['fullname'], $data['contact'], $data['email'], $data['address'], $hashedPassword, $data['role']])) {
                unset($_SESSION['temp_reg']); 
                $success_msg = "Account verified and created! Redirecting...";
                header("refresh:2;url=login.php");
            } else {
                $conn_error = "Database error. Please try again.";
            }
        } catch (PDOException $e) {
            $conn_error = "System Error: " . $e->getMessage();
        }
    } else {
        $conn_error = "Invalid verification code. Please try again.";
        $show_verification = true; 
    }
}

// STEP 1: Handle Initial Registration Form
if ($_SERVER["REQUEST_METHOD"] == "POST" && !isset($_POST['verify_otp'])) {
    try {
        $fullName = trim($_POST['fullname']);
        $email = trim($_POST['email']);
        $contact = trim($_POST['contact']);
        $address = trim($_POST['address']);
        $pass = $_POST['password'];
        $role = $_POST['role'] ?? 'Customer'; // Capture Role

        if (empty($fullName) || empty($email) || empty($pass)) {
            $conn_error = "Required fields are missing.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $conn_error = "Invalid email address.";
        } else {
            $stmt = $pdo->prepare("SELECT ClientID FROM Client WHERE Email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->rowCount() > 0) {
                $conn_error = "Email already registered.";
            } else {
                $otp = rand(100000, 999999);
                $_SESSION['temp_reg'] = [
                    'fullname' => $fullName,
                    'email' => $email,
                    'contact' => $contact,
                    'address' => $address,
                    'password' => $pass,
                    'role' => $role,
                    'otp' => $otp
                ];

                if (sendVerificationEmail($email, $fullName, $otp)) {
                    $success_msg = "Verification code sent to your email!";
                    $show_verification = true;
                } else {
                    $conn_error = "Failed to send email. Check SMTP settings.";
                }
            }
        }
    } catch (PDOException $e) {
        $conn_error = "System Error: " . $e->getMessage();
    }
}
?>
<?php
require_once "../database/conn.php";

$error_msg = "";
$success_msg = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = 'Customer'; // default role

    // 1. Basic validation
    if (empty($fullname) || empty($email) || empty($password)) {
        $error_msg = "All fields are required.";
    }
    // 2. Email format validation
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_msg = "Invalid email format.";
    } else {
        // 3. Check if email already exists
        $check = $pdo->prepare("SELECT ClientID FROM client WHERE Email = ?");
        $check->execute([$email]);

        if ($check->rowCount() > 0) {
            $error_msg = "Email is already registered.";
        } else {
            // 4. Hash the password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            // 5. Insert new user
            $stmt = $pdo->prepare("
                INSERT INTO client (FullName, Email, Password, Role)
                VALUES (?, ?, ?, ?)
            ");

            if ($stmt->execute([$fullname, $email, $hashedPassword, $role])) {
                $success_msg = "Registration successful! You may now login.";
            } else {
                $error_msg = "Registration failed. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Big Box Import Service</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .glass { 
            background: rgba(255, 255, 255, 0.85); 
            backdrop-filter: blur(20px); 
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.4); 
        }
        .bg-gradient-animate {
            background: linear-gradient(-45deg, #0f172a, #1e1b4b, #1e40af, #2563eb);
            background-size: 400% 400%;
            animation: gradient 15s ease infinite;
        }
        @keyframes gradient { 0% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } 100% { background-position: 0% 50%; } }
        
        .input-focus { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
        .input-focus:focus { 
            border-color: #3b82f6; 
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1); 
            background: white; 
        }
        select { appearance: none; }
    </style>
</head>
<body class="bg-gradient-animate min-h-screen flex items-center justify-center p-4 md:p-8">

    <div class="w-full max-w-2xl relative">
        <!-- Decorative Orbs -->
        <div class="absolute -top-12 -left-12 w-48 h-48 bg-blue-400 rounded-full mix-blend-screen filter blur-3xl opacity-20 animate-pulse"></div>
        <div class="absolute -bottom-12 -right-12 w-48 h-48 bg-indigo-400 rounded-full mix-blend-screen filter blur-3xl opacity-20 animate-pulse"></div>

        <div class="glass rounded-[2.5rem] shadow-2xl overflow-hidden relative border border-white/50">
            <div class="p-8 md:p-12">
                
                <div class="flex flex-col items-center mb-10 text-center">
                    <div class="inline-flex items-center justify-center w-16 h-16 bg-blue-600 text-white rounded-2xl mb-6 shadow-xl transform rotate-3 hover:rotate-0 transition-transform duration-500">
                        <i data-lucide="user-plus" class="w-8 h-8"></i>
                    </div>
                    <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">
                        <?php echo $show_verification ? 'Verify Identity' : 'Create Account'; ?>
                    </h1>
                    <p class="text-slate-500 mt-2 max-w-sm">
                        <?php echo $show_verification ? 'We sent a 6-digit code to your inbox.' : 'Select your role and fill in your details to get started.'; ?>
                    </p>
                </div>

                <!-- Status Messages -->
                <?php if ($conn_error): ?>
                    <div class="mb-6 p-4 bg-red-50/80 border border-red-100 flex items-center gap-3 text-red-700 text-sm rounded-2xl">
                        <i data-lucide="alert-circle" class="w-5 h-5 flex-shrink-0"></i>
                        <p><?php echo $conn_error; ?></p>
                    </div>
                <?php endif; ?>

                <?php if ($success_msg): ?>
                    <div class="mb-6 p-4 bg-emerald-50/80 border border-emerald-100 flex items-center gap-3 text-emerald-700 text-sm rounded-2xl">
                        <i data-lucide="check-circle" class="w-5 h-5 flex-shrink-0"></i>
                        
                    </div>
                <?php endif; ?>

                <?php if (!$show_verification): ?>
                    
                <form action="register.php" method="POST" class="space-y-6">
                    <!-- Row 1: Role & Name -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="text-xs font-bold text-slate-500 uppercase tracking-widest ml-1">Assign Role</label>
                            <div class="relative group">
                                <i data-lucide="shield-check" class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 group-focus-within:text-blue-500"></i>
                                <select name="role" required class="w-full pl-11 pr-10 py-3.5 bg-slate-50/50 border border-slate-200 rounded-2xl outline-none input-focus text-slate-800 cursor-pointer">
                                    <option value="Customer">Customer (Default)</option>
                                    <option value="Staff">Staff / Employee</option>
                                    <option value="Admin">Administrator</option>
                                </select>
                                <i data-lucide="chevron-down" class="absolute right-4 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                            </div>
                        </div>
                        <div class="space-y-2">
                            <label class="text-xs font-bold text-slate-500 uppercase tracking-widest ml-1">Full Name</label>
                            <div class="relative group">
                                <i data-lucide="user" class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 group-focus-within:text-blue-500"></i>
                                  
                                <input type="text" name="fullname" required class="w-full pl-11 pr-4 py-3.5 bg-slate-50/50 border border-slate-200 rounded-2xl outline-none input-focus text-slate-800" placeholder="e.g. John Smith">
                            </div>
                        </div>
                    </div>

                    <!-- Row 2: Email & Contact -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="text-xs font-bold text-slate-500 uppercase tracking-widest ml-1">Email Address</label>
                            <div class="relative group">
                                <i data-lucide="mail" class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 group-focus-within:text-blue-500"></i>
                                <input type="email" name="email" required class="w-full pl-11 pr-4 py-3.5 bg-slate-50/50 border border-slate-200 rounded-2xl outline-none input-focus text-slate-800" placeholder="name@company.com">
                            </div>
                        </div>
                        <div class="space-y-2">
                            <label class="text-xs font-bold text-slate-500 uppercase tracking-widest ml-1">Contact Number</label>
                            <div class="relative group">
                                <i data-lucide="phone" class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 group-focus-within:text-blue-500"></i> 
                                <?php if (!empty($error_msg)): ?>
                                <div style="color: red; margin-bottom: 10px;">
                                <?= htmlspecialchars($error_msg) ?>
                                </div>
                                <?php endif; ?>

                                 <?php if (!empty($success_msg)): ?>
                               <div style="color: green; margin-bottom: 10px;">
                               <?= htmlspecialchars($success_msg) ?>
                                </div>
                                <?php endif; ?>

                                <input type="text" name="contact" class="w-full pl-11 pr-4 py-3.5 bg-slate-50/50 border border-slate-200 rounded-2xl outline-none input-focus text-slate-800" placeholder="+1 (555) 000-0000">
                            </div>
                        </div>
                    </div>

                    <!-- Row 3: Password & Address -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="text-xs font-bold text-slate-500 uppercase tracking-widest ml-1">Secure Password</label>
                            <div class="relative group">
                                <i data-lucide="lock" class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 group-focus-within:text-blue-500"></i>
                                <input type="password" name="password" required class="w-full pl-11 pr-4 py-3.5 bg-slate-50/50 border border-slate-200 rounded-2xl outline-none input-focus text-slate-800" placeholder="••••••••">
                            </div>
                        </div>
                        <div class="space-y-2">
                            <label class="text-xs font-bold text-slate-500 uppercase tracking-widest ml-1">Primary Address</label>
                            <div class="relative group">
                                <i data-lucide="map-pin" class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 group-focus-within:text-blue-500"></i>
                                <input type="text" name="address" class="w-full pl-11 pr-4 py-3.5 bg-slate-50/50 border border-slate-200 rounded-2xl outline-none input-focus text-slate-800" placeholder="City, Country">
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-4 rounded-2xl shadow-xl hover:shadow-blue-500/20 transition-all active:scale-[0.98] flex items-center justify-center gap-3 group">
                        <span>Send Verification Code</span>
                        <i data-lucide="send" class="w-4 h-4 group-hover:translate-x-1 group-hover:-translate-y-1 transition-transform"></i>
                    </button>
                </form>
                <?php else: ?>
                <!-- OTP FORM -->
                <form action="register.php" method="POST" class="space-y-10">
                    <div class="flex flex-col items-center gap-8">
                        <div class="relative group">
                            <input type="text" name="otp" maxlength="6" required autofocus
                                class="w-72 text-center text-5xl tracking-[0.5em] font-black py-6 bg-white border-2 border-slate-200 rounded-[2rem] outline-none input-focus text-blue-600 shadow-inner"
                                placeholder="000000">
                            <div class="absolute -bottom-8 left-1/2 -translate-x-1/2 whitespace-nowrap">
                                <span class="text-xs text-slate-400 italic">Code expires in 10 minutes</span>
                            </div>
                        </div>
                    </div>

                    <input type="hidden" name="verify_otp" value="1">
                    
                    <div class="space-y-4">
                        <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-4 rounded-2xl shadow-xl transition-all active:scale-[0.98]">
                            Confirm Verification
                        </button>
                        <div class="text-center">
                            <a href="register.php" class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-blue-600 font-medium transition-colors group">
                                <i data-lucide="undo-2" class="w-4 h-4 group-hover:-translate-x-1 transition-transform"></i>
                                Use a different email address
                            </a>
                        </div>
                    </div>
                </form>
                <?php endif; ?>

                <div class="mt-10 pt-8 border-t border-slate-200/60 text-center">
                    <p class="text-slate-500 text-sm font-medium">
                        Already have an account? 
                        <a href="login.php" class="text-blue-600 font-bold hover:underline decoration-blue-600/30 decoration-2 underline-offset-4 ml-1">Sign In</a>
                    </p>
                </div>
            </div>
        </div>

        <p class="mt-8 text-center text-white/40 text-xs tracking-widest uppercase font-bold">
            &copy; <?php echo date('Y'); ?> Big Box Import Service
        </p>
    </div>

    <script>lucide.createIcons();</script>
</body>
</html>