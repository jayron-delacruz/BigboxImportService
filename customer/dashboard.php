<?php
session_start();
// 1. Connection to your database
require_once '../database/conn.php';

// 2. Security Check - Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$client_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';

$message = "";
$messageType = "";

// 3. Handle Trucking Booking Submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'book_trucking') {
    $item_name = $_POST['item_name'];
    $truck_type = $_POST['truck_type']; 
    $pickup_loc = $_POST['pickup_location'];
    $dropoff_loc = $_POST['dropoff_location'];
    $schedule_date = $_POST['schedule_date'];
    
    try {
        // Insert query with English parameters
        $sql = "INSERT INTO shipment (ClientID, ItemName, ShipmentType, PickupAddress, DropoffAddress, ExpectedArrival, StatusID) 
                VALUES (?, ?, ?, ?, ?, ?, 1)";
        $stmt = $pdo->prepare($sql);
        if ($stmt->execute([$client_id, $item_name, $truck_type, $pickup_loc, $dropoff_loc, $schedule_date])) {
            $message = "Trucking request submitted successfully!";
            $messageType = "success";
        }
    } catch (PDOException $e) {
        $message = "Error: " . $e->getMessage();
        $messageType = "error";
    }
}

// 4. Fetch Shipment History
try {
    $stmt = $pdo->prepare("SELECT s.*, ss.StatusName FROM shipment s 
                           LEFT JOIN shipmentstatus ss ON s.StatusID = ss.StatusID 
                           WHERE s.ClientID = ? ORDER BY s.ShipmentID DESC");
    $stmt->execute([$client_id]);
    $jobs = $stmt->fetchAll();
} catch (PDOException $e) {
    $message = "Database Error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard | BigBox</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

    <body class="bg-light">
    <div class="container mt-5">
        <div class="d-flex justify-content-between align-items-center mb-4 p-3 bg-white shadow-sm rounded">
            <h2 class="mb-0">Welcome, <span class="text-primary"><?php echo htmlspecialchars($user_name); ?></span>!</h2>
            <a href="../auth/logout.php" class="btn btn-danger px-4">Logout</a>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo ($messageType == 'success') ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm mb-5">
            <div class="card-body p-4">
                <h4 class="card-title mb-4 border-bottom pb-2">Book a New Shipment</h4>
                <form method="POST" class="row g-3">
                    <input type="hidden" name="action" value="book_trucking">
                    
                    <div class="col-md-6">
                        <label class="form-label font-weight-bold">Item Description</label>
                        <input type="text" name="item_name" class="form-control" placeholder="What are you shipping?" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label font-weight-bold">Vehicle Type</label>
                        <select name="truck_type" class="form-select">
                            <option value="L300">L300 (Small)</option>
                            <option value="4-Wheeler">4-Wheeler (Medium)</option>
                            <option value="10-Wheeler">10-Wheeler (Large)</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label font-weight-bold">Pickup Address</label>
                        <input type="text" name="pickup_location" class="form-control" placeholder="Full pickup address" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label font-weight-bold">Drop-off Address</label>
                        <input type="text" name="dropoff_location" class="form-control" placeholder="Full delivery address" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label font-weight-bold">Target Date</label>
                        <input type="date" name="schedule_date" class="form-control" required>
                    </div>

                    <div class="col-12 mt-4">
                        <button type="submit" class="btn btn-primary w-100 py-2 shadow-sm font-weight-bold">Confirm Booking Request</button>
                    </div>
                </form>
            </div>
        </div>

        <h4 class="mb-3">Your Recent Shipment History</h4>
        <div class="table-responsive shadow-sm rounded">
            <table class="table table-hover bg-white mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Item</th>
                        <th>Pickup</th>
                        <th>Drop-off</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($jobs)): ?>
                        <?php foreach ($jobs as $job): ?>
                        <tr>
                            <td class="font-weight-bold">#<?php echo $job['ShipmentID']; ?></td>
                            <td><?php echo htmlspecialchars($job['ItemName']); ?></td>
                            <td><small><?php echo htmlspecialchars($job['PickupAddress']); ?></small></td>
                            <td><small><?php echo htmlspecialchars($job['DropoffAddress']); ?></small></td>
                            <td>
                                <span class="badge rounded-pill bg-info text-dark">
                                    <?php echo $job['StatusName'] ?? 'Processing'; ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center py-4 text-muted">No bookings found yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
    <h3>Recent Shipments</h3>
    <table border="1">
        <thead>
            <tr>
                <th>ID</th>
                <th>Item</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($jobs as $job): ?>
            <tr>
                <td>#<?php echo $job['ShipmentID']; ?></td>
                <td><?php echo htmlspecialchars($job['ItemName']); ?></td>
                <td><?php echo $job['StatusName']; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

</body>
</html>