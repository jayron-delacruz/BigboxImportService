<?php
session_start();
// Database Connection
$conn = new mysqli("localhost", "root", "", "bigbox_db");
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

// Halimbawa ng Role (Dapat galing ito sa Login process mo)
// $user_role = $_SESSION['role']; 
$user_role = 'Sales Admin'; // For testing purposes, palitan ito para makita ang ibang view
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Big Box | Staff Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/all.min.css">
    <style>
        :root { --primary-blue: #0d6efd; --dark-sidebar: #1e2125; }
        body { background-color: #f4f7f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .sidebar { height: 100vh; background: var(--dark-sidebar); color: white; position: fixed; width: 240px; }
        .main-content { margin-left: 240px; padding: 30px; }
        .sidebar-link { color: #aeb7c2; padding: 15px 25px; display: block; text-decoration: none; transition: 0.3s; }
        .sidebar-link:hover, .sidebar-link.active { background: #343a40; color: white; border-left: 4px solid var(--primary-blue); }
        .stat-card { border: none; border-radius: 12px; transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="p-4 text-center">
        <h4>BIG BOX</h4>
        <small class="text-muted">Import Service</small>
    </div>
    <nav class="mt-3">
        <a href="#" class="sidebar-link active"><i class="fas fa-home me-2"></i> Dashboard</a>
        
        <?php if($user_role == 'Sales Admin' || $user_role == 'Admin'): ?>
            <a href="#" class="sidebar-link"><i class="fas fa-user-plus me-2"></i> Inquiries</a>
            <a href="#" class="sidebar-link"><i class="fas fa-box me-2"></i> Bookings</a>
        <?php endif; ?>

        <?php if($user_role == 'Warehouse' || $user_role == 'Admin'): ?>
            <a href="#" class="sidebar-link"><i class="fas fa-ship me-2"></i> Shipments</a>
            <a href="#" class="sidebar-link"><i class="fas fa-warehouse me-2"></i> Inventory</a>
        <?php endif; ?>

        <?php if($user_role == 'Billing' || $user_role == 'Admin'): ?>
            <a href="#" class="sidebar-link"><i class="fas fa-file-invoice-dollar me-2"></i> Invoices</a>
            <a href="#" class="sidebar-link"><i class="fas fa-receipt me-2"></i> Payments</a>
        <?php endif; ?>

        <a href="#" class="sidebar-link text-danger mt-5"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
    </nav>
</div>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold">Welcome, <?php echo $user_role; ?>!</h2>
            <p class="text-muted">Narito ang mga task mo para sa araw na ito.</p>
        </div>
        <div class="text-end">
            <span class="badge bg-primary p-2">System Date: <?php echo date('M d, Y'); ?></span>
        </div>
    </div>

    <div class="row g-4 mb-5">
        <?php if($user_role == 'Sales Admin'): ?>
            <div class="col-md-4">
                <div class="card stat-card bg-white shadow-sm p-3">
                    <div class="d-flex justify-content-between">
                        <div><p class="text-muted mb-1">New Inquiries</p><h3>12</h3></div>
                        <div class="text-primary fs-1"><i class="fas fa-envelope-open-text"></i></div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if($user_role == 'Warehouse'): ?>
            <div class="col-md-4">
                <div class="card stat-card bg-white shadow-sm p-3">
                    <div class="d-flex justify-content-between">
                        <div><p class="text-muted mb-1">Containers to Unload</p><h3>2</h3></div>
                        <div class="text-success fs-1"><i class="fas fa-truck-loading"></i></div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if($user_role == 'Billing'): ?>
            <div class="col-md-4">
                <div class="card stat-card bg-white shadow-sm p-3">
                    <div class="d-flex justify-content-between">
                        <div><p class="text-muted mb-1">Pending Payments</p><h3>₱45,000</h3></div>
                        <div class="text-warning fs-1"><i class="fas fa-clock"></i></div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0 fw-bold">Recent Updates</h5>
        </div>
        <div class="card-body p-0">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4">Transaction ID</th>
                        <th>Client</th>
                        <th>Details</th>
                        <th>Status</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="ps-4 fw-bold">#BB-2024-001</td>
                        <td>Juan Dela Cruz</td>
                        <td>Crate from Guangzhou, China</td>
                        <td><span class="badge bg-info">In Transit</span></td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-outline-primary">View Details</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>