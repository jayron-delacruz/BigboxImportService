<?php
/**
 * Shipment & Revenue Report for BigBox DB
 * Features: Date Filtering, CSV Export, and Print Optimization
 */

// Database Configuration
$host = "localhost";
$username = "root";
$password = "";
$dbname = "bigbox_db";

$conn = new mysqli($host, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle Date Filters
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// SQL Query joining Shipment, Client, Status, and Payment info
$sql = "SELECT 
            s.ShipmentID, 
            c.FullName as ClientName, 
            s.ItemName, 
            s.ShipmentType, 
            s.ExpectedArrival, 
            ss.StatusName,
            COALESCE(i.AmountDue, 0) as AmountDue,
            COALESCE(SUM(p.Amount), 0) as TotalPaid
        FROM shipment s
        LEFT JOIN client c ON s.ClientID = c.ClientID
        LEFT JOIN shipmentstatus ss ON s.StatusID = ss.StatusID
        LEFT JOIN invoice i ON s.ShipmentID = i.ShipmentID
        LEFT JOIN payment p ON i.InvoiceID = p.InvoiceID
        WHERE s.ExpectedArrival BETWEEN ? AND ?
        GROUP BY s.ShipmentID
        ORDER BY s.ExpectedArrival DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $startDate, $endDate);
$stmt->execute();
$result = $stmt->get_result();
$rows = $result->fetch_all(MYSQLI_ASSOC);

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=shipment_report_' . date('Ymd') . '.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, array('Shipment ID', 'Client', 'Item', 'Type', 'Arrival Date', 'Status', 'Amount Due', 'Paid'));
    foreach ($rows as $row) {
        fputcsv($output, $row);
    }
    fclose($output);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BigBox Essential Report</title>
    <!-- Tailwind CSS for styling -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white; padding: 0; }
            .print-header { display: block !important; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid #ddd; padding: 8px; font-size: 12px; }
        }
    </style>
</head>
<body class="bg-gray-100 p-6">

    <div class="max-w-6xl mx-auto bg-white p-8 rounded-lg shadow-md">
        
        <!-- Header -->
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-800 uppercase tracking-wide">Shipment Summary Report</h1>
                <p class="text-sm text-gray-500">BigBox Logistics Management System</p>
            </div>
            <div class="text-right no-print">
                <button onclick="window.print()" class="bg-blue-600 text-white px-4 py-2 rounded shadow hover:bg-blue-700">Print Report</button>
                <a href="?export=csv&start_date=<?= $startDate ?>&end_date=<?= $endDate ?>" class="bg-green-600 text-white px-4 py-2 rounded shadow hover:bg-green-700 ml-2">Export CSV</a>
            </div>
        </div>

        <!-- Filters -->
        <form method="GET" class="no-print grid grid-cols-1 md:grid-cols-3 gap-4 mb-8 bg-gray-50 p-4 rounded-lg border">
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">From Date</label>
                <input type="date" name="start_date" value="<?= $startDate ?>" class="w-full border rounded p-2 focus:ring focus:ring-blue-200 outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">To Date</label>
                <input type="date" name="end_date" value="<?= $endDate ?>" class="w-full border rounded p-2 focus:ring focus:ring-blue-200 outline-none">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full bg-gray-800 text-white font-bold py-2 rounded hover:bg-gray-900 transition">Generate Filtered Report</button>
            </div>
        </form>

        <!-- Stats Overview -->
        <?php
        $totalRev = array_sum(array_column($rows, 'TotalPaid'));
        $totalDue = array_sum(array_column($rows, 'AmountDue'));
        ?>
        <div class="grid grid-cols-3 gap-4 mb-8">
            <div class="bg-blue-50 border-l-4 border-blue-500 p-4">
                <p class="text-sm text-blue-600 uppercase font-bold">Total Shipments</p>
                <p class="text-2xl font-bold"><?= count($rows) ?></p>
            </div>
            <div class="bg-green-50 border-l-4 border-green-500 p-4">
                <p class="text-sm text-green-600 uppercase font-bold">Total Collected</p>
                <p class="text-2xl font-bold">$<?= number_format($totalRev, 2) ?></p>
            </div>
            <div class="bg-yellow-50 border-l-4 border-yellow-500 p-4">
                <p class="text-sm text-yellow-600 uppercase font-bold">Pending Revenue</p>
                <p class="text-2xl font-bold">$<?= number_format($totalDue - $totalRev, 2) ?></p>
            </div>
        </div>

        <!-- Data Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-100 border-b">
                        <th class="py-3 px-4 text-sm font-semibold text-gray-700">ID</th>
                        <th class="py-3 px-4 text-sm font-semibold text-gray-700">Client</th>
                        <th class="py-3 px-4 text-sm font-semibold text-gray-700">Item</th>
                        <th class="py-3 px-4 text-sm font-semibold text-gray-700">Arrival</th>
                        <th class="py-3 px-4 text-sm font-semibold text-gray-700">Status</th>
                        <th class="py-3 px-4 text-sm font-semibold text-gray-700 text-right">Paid / Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($rows) > 0): ?>
                        <?php foreach ($rows as $row): ?>
                            <tr class="border-b hover:bg-gray-50 transition">
                                <td class="py-3 px-4 text-sm">#<?= $row['ShipmentID'] ?></td>
                                <td class="py-3 px-4 text-sm font-medium"><?= htmlspecialchars($row['ClientName']) ?></td>
                                <td class="py-3 px-4 text-sm"><?= htmlspecialchars($row['ItemName']) ?> <span class="text-xs text-gray-400">(<?= $row['ShipmentType'] ?>)</span></td>
                                <td class="py-3 px-4 text-sm"><?= date('M d, Y', strtotime($row['ExpectedArrival'])) ?></td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-1 text-xs font-bold rounded <?= $row['StatusName'] == 'Delivered' ? 'bg-green-100 text-green-700' : 'bg-orange-100 text-orange-700' ?>">
                                        <?= strtoupper($row['StatusName']) ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-sm text-right font-mono">
                                    <span class="text-green-600">$<?= number_format($row['TotalPaid'], 2) ?></span>
                                    <span class="text-gray-400"> / $<?= number_format($row['AmountDue'], 2) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="py-10 text-center text-gray-500 italic">No shipments found for this date range.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Footer for Print -->
        <div class="mt-12 text-center text-xs text-gray-400">
            Report generated on <?= date('Y-m-d H:i:s') ?>
        </div>
    </div>

</body>
</html>
<?php $conn->close(); ?>