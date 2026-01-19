<?php
session_start();
require_once '../database/conn.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$message = "";
$messageType = "";

// --- HANDLE STATUS UPDATE ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'update_status') {
    $shipment_id = $_POST['shipment_id'];
    $new_status = $_POST['status_id'];
    
    try {
        $stmt = $pdo->prepare("UPDATE shipment SET StatusID = ? WHERE ShipmentID = ?");
        if ($stmt->execute([$new_status, $shipment_id])) {
            $message = "Shipment #BB-$shipment_id status updated successfully.";
            $messageType = "success";
        }
    } catch (PDOException $e) {
        $message = "Update Error: " . $e->getMessage();
        $messageType = "error";
    }
}

// --- TAB SELECTION ---
$activeTab = isset($_GET['tab']) ? $_GET['tab'] : 'queue';

// --- DATA FETCHING ---
try {
    // 1. Fetch Global Queue
    $stmt = $pdo->query("
        SELECT 
            s.*, 
            FullName as ClientName, 
            sup.SupplierName,
            ss.StatusName 
        FROM shipment s
        LEFT JOIN client c ON s.ClientID = c.ClientID
        LEFT JOIN supplier sup ON s.SupplierID = sup.SupplierID
        LEFT JOIN shipmentstatus ss ON s.StatusID = ss.StatusID
        ORDER BY s.ShipmentID DESC
    ");
    $all_bookings = $stmt->fetchAll();

    // 2. Fetch Report Data (if on report tab)
    $startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
    $endDate = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

    $report_stmt = $pdo->prepare("
        SELECT 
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
        ORDER BY s.ExpectedArrival DESC
    ");
    $report_stmt->execute([$startDate, $endDate]);
    $report_rows = $report_stmt->fetchAll();

    // Handle CSV Export
    if (isset($_GET['export']) && $_GET['export'] == 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=shipment_report_' . date('Ymd') . '.csv');
        $output = fopen('php://output', 'w');
        fputcsv($output, array('ID', 'Client', 'Item', 'Type', 'Arrival', 'Status', 'Due', 'Paid'));
        foreach ($report_rows as $row) { fputcsv($output, $row); }
        fclose($output);
        exit;
    }

    // Fetch status options
    $status_options = $pdo->query("SELECT * FROM shipmentstatus")->fetchAll();
    
    // Summary Stats
    $stats = $pdo->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN StatusID = 1 THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN StatusID = 3 THEN 1 ELSE 0 END) as in_transit
    FROM shipment")->fetch();

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Panel | Big Box Logistics</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f1f5f9; }
        @media print { .no-print { display: none !important; } .print-only { display: block !important; } }
        .print-only { display: none; }
    </style>
</head>
<body class="min-h-screen flex flex-col">

    <nav class="bg-slate-900 text-white p-4 sticky top-0 z-50 shadow-md no-print">
        <div class="container mx-auto flex justify-between items-center">
            <div class="flex items-center space-x-2">
                <div class="bg-orange-500 p-2 rounded-lg text-white">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </div>
                <span class="text-xl font-bold tracking-tight uppercase">Big Box Staff Portal</span>
            </div>
            <div class="flex items-center space-x-6">
                <div class="hidden md:block text-right">
                    <p class="text-[10px] text-slate-400 uppercase font-bold tracking-widest leading-none">Logged in as</p>
                    <p class="text-sm font-semibold">Administrator</p>
                </div>
                <a href="../auth/logout.php" class="bg-rose-600 hover:bg-rose-700 text-white px-4 py-2 rounded-lg text-xs font-bold transition-all shadow-lg shadow-rose-900/20">Sign Out</a>
            </div>
        </div>
    </nav>

    <main class="container mx-auto p-6 md:p-10 flex-1">
        
        <?php if ($message): ?>
            <div id="toast" class="no-print mb-6 p-4 rounded-xl text-white font-medium shadow-lg flex items-center justify-between <?php echo $messageType == 'success' ? 'bg-emerald-500' : 'bg-rose-500'; ?>">
                <div class="flex items-center space-x-3">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span><?php echo $message; ?></span>
                </div>
                <button onclick="this.parentElement.remove()" class="text-white/50 hover:text-white">✕</button>
            </div>
        <?php endif; ?>

        <!-- Tab Navigation -->
        <div class="flex items-center space-x-1 mb-8 no-print bg-slate-200/50 p-1 rounded-xl w-fit">
            <a href="?tab=queue" class="px-6 py-2.5 rounded-lg text-xs font-bold uppercase tracking-widest transition-all <?php echo $activeTab == 'queue' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-700'; ?>">
                Shipment Queue
            </a>
            <a href="?tab=report" class="px-6 py-2.5 rounded-lg text-xs font-bold uppercase tracking-widest transition-all <?php echo $activeTab == 'report' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-700'; ?>">
                Revenue & Analytics
            </a>
        </div>

        <?php if ($activeTab == 'queue'): ?>
            <!-- Quick Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-10 no-print">
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                    <h3 class="text-slate-400 text-[10px] font-bold uppercase tracking-widest">Total Cargo Items</h3>
                    <p class="text-3xl font-extrabold text-slate-800 mt-1"><?php echo $stats['total']; ?></p>
                </div>
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-amber-500">
                    <h3 class="text-slate-400 text-[10px] font-bold uppercase tracking-widest">Awaiting Verification</h3>
                    <p class="text-3xl font-extrabold text-amber-600 mt-1"><?php echo $stats['pending']; ?></p>
                </div>
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-blue-500">
                    <h3 class="text-slate-400 text-[10px] font-bold uppercase tracking-widest">In Transit</h3>
                    <p class="text-3xl font-extrabold text-blue-600 mt-1"><?php echo $stats['in_transit']; ?></p>
                </div>
                <div class="bg-slate-900 p-6 rounded-2xl shadow-xl shadow-slate-900/20 flex flex-col justify-center">
                    <p class="text-white text-xs font-medium opacity-80 italic leading-relaxed">System syncing with MySQL Database: bigbox_db</p>
                </div>
            </div>

            <!-- Bookings Management -->
            <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between bg-white">
                    <div>
                        <h2 class="text-xl font-bold text-slate-800">Global Shipment Queue</h2>
                        <p class="text-xs text-slate-400 mt-1">Manage and track all customer importation requests</p>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="bg-slate-50/80 text-slate-500 text-[11px] font-bold uppercase tracking-wider border-b border-slate-100">
                            <tr>
                                <th class="px-8 py-5">Consignee (Client)</th>
                                <th class="px-8 py-5">Shipment Details</th>
                                <th class="px-8 py-5">Logistics Info</th>
                                <th class="px-8 py-5">Status</th>
                                <th class="px-8 py-5 text-center">Admin Controls</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <?php foreach ($all_bookings as $b): ?>
                            <tr class="hover:bg-slate-50/50 transition-colors group">
                                <td class="px-8 py-6">
                                    <div class="font-bold text-slate-800"><?php echo htmlspecialchars($b['ClientName']); ?></div>
                                    <div class="text-[10px] text-slate-400 mt-0.5">Account ID: <span class="text-slate-500 font-mono">#CLI-<?php echo $b['ClientID']; ?></span></div>
                                </td>
                                <td class="px-8 py-6">
                                    <div class="text-sm font-extrabold text-blue-600 uppercase">#BB-<?php echo $b['ShipmentID']; ?></div>
                                    <div class="text-[13px] font-semibold text-slate-700 mt-1"><?php echo htmlspecialchars($b['ItemName']); ?></div>
                                    <div class="flex items-center space-x-2 mt-2">
                                        <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-600 text-[9px] font-black uppercase tracking-widest border border-blue-100">
                                            <?php echo $b['ShipmentType']; ?>
                                        </span>
                                    </div>
                                </td>
                                <td class="px-8 py-6">
                                    <div class="text-xs text-slate-700 font-semibold"><?php echo number_format($b['Weight'], 2); ?> KG | <?php echo number_format($b['VolumeCBM'], 2); ?> CBM</div>
                                    <div class="text-[11px] text-slate-600 mt-1 line-clamp-1 italic"><?php echo htmlspecialchars($b['PickupAddress']); ?></div>
                                </td>
                                <td class="px-8 py-6">
                                    <span class="inline-flex px-3 py-1.5 rounded-lg text-[10px] font-black uppercase tracking-widest <?php 
                                        echo match((int)$b['StatusID']) { 
                                            1 => 'bg-amber-50 text-amber-600 border border-amber-100', 
                                            3 => 'bg-sky-50 text-sky-600 border border-sky-100', 
                                            5 => 'bg-emerald-50 text-emerald-600 border border-emerald-100', 
                                            default => 'bg-slate-100 text-slate-500 border border-slate-200' 
                                        }; ?>">
                                        <?php echo $b['StatusName']; ?>
                                    </span>
                                </td>
                                <td class="px-8 py-6">
                                    <form action="" method="POST" class="flex flex-col space-y-2">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="shipment_id" value="<?php echo $b['ShipmentID']; ?>">
                                        <select name="status_id" class="text-[11px] font-bold border border-slate-200 rounded-xl bg-slate-50 px-3 py-2.5 outline-none focus:ring-2 focus:ring-blue-500 transition-all cursor-pointer">
                                            <?php foreach ($status_options as $opt): ?>
                                                <option value="<?php echo $opt['StatusID']; ?>" <?php echo $opt['StatusID'] == $b['StatusID'] ? 'selected' : ''; ?>>
                                                    Move to: <?php echo strtoupper($opt['StatusName']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="w-full bg-slate-800 text-white py-2 rounded-xl text-[10px] font-bold uppercase tracking-widest hover:bg-blue-600 transition-all flex items-center justify-center space-x-2">
                                            <span>Update status</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($activeTab == 'report'): ?>
            <!-- Report Content -->
            <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-8">
                <div class="flex justify-between items-center mb-8">
                    <div>
                        <h2 class="text-2xl font-extrabold text-slate-800">Shipment Revenue Report</h2>
                        <p class="text-xs text-slate-400 mt-1">Detailed financial breakdown for selected date range</p>
                    </div>
                    <div class="no-print flex space-x-2">
                        <button onclick="window.print()" class="bg-slate-100 text-slate-700 px-5 py-2.5 rounded-xl text-xs font-bold uppercase tracking-widest hover:bg-slate-200 transition-all">Print PDF</button>
                        <a href="?tab=report&export=csv&start_date=<?= $startDate ?>&end_date=<?= $endDate ?>" class="bg-emerald-600 text-white px-5 py-2.5 rounded-xl text-xs font-bold uppercase tracking-widest hover:bg-emerald-700 transition-all">Export CSV</a>
                    </div>
                </div>

                <!-- Filters -->
                <form method="GET" class="no-print grid grid-cols-1 md:grid-cols-3 gap-4 mb-8 bg-slate-50 p-6 rounded-2xl border border-slate-100">
                    <input type="hidden" name="tab" value="report">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2">From Date</label>
                        <input type="date" name="start_date" value="<?= $startDate ?>" class="w-full border-slate-200 border rounded-xl p-3 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2">To Date</label>
                        <input type="date" name="end_date" value="<?= $endDate ?>" class="w-full border-slate-200 border rounded-xl p-3 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="w-full bg-slate-900 text-white font-bold py-3 rounded-xl text-xs uppercase tracking-widest hover:bg-blue-600 transition-all shadow-lg shadow-slate-900/10">Update Report</button>
                    </div>
                </form>

                <!-- Report Summary Stats -->
                <?php
                $totalPaid = array_sum(array_column($report_rows, 'TotalPaid'));
                $totalDue = array_sum(array_column($report_rows, 'AmountDue'));
                ?>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                    <div class="bg-blue-50/50 rounded-2xl p-6 border border-blue-100">
                        <p class="text-[10px] text-blue-500 font-bold uppercase tracking-widest">Selected Period Shipments</p>
                        <p class="text-3xl font-extrabold text-blue-900 mt-1"><?= count($report_rows) ?></p>
                    </div>
                    <div class="bg-emerald-50/50 rounded-2xl p-6 border border-emerald-100">
                        <p class="text-[10px] text-emerald-500 font-bold uppercase tracking-widest">Total Revenue (Paid)</p>
                        <p class="text-3xl font-extrabold text-emerald-900 mt-1">$<?= number_format($totalPaid, 2) ?></p>
                    </div>
                    <div class="bg-amber-50/50 rounded-2xl p-6 border border-amber-100">
                        <p class="text-[10px] text-amber-500 font-bold uppercase tracking-widest">Outstanding (Unpaid)</p>
                        <p class="text-3xl font-extrabold text-amber-900 mt-1">$<?= number_format($totalDue - $totalPaid, 2) ?></p>
                    </div>
                </div>

                <!-- Report Table -->
                <div class="overflow-x-auto border rounded-2xl border-slate-100">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-100 text-slate-500 text-[10px] font-bold uppercase tracking-widest">
                                <th class="py-4 px-6">Shipment</th>
                                <th class="py-4 px-6">Client</th>
                                <th class="py-4 px-6">Arrival</th>
                                <th class="py-4 px-6">Status</th>
                                <th class="py-4 px-6 text-right">Payment Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <?php foreach ($report_rows as $row): ?>
                                <tr class="hover:bg-slate-50/50 transition-colors">
                                    <td class="py-5 px-6">
                                        <div class="font-bold text-slate-800"><?= htmlspecialchars($row['ItemName']) ?></div>
                                        <div class="text-[10px] text-blue-600 font-mono mt-0.5">#BB-<?= $row['ShipmentID'] ?></div>
                                    </td>
                                    <td class="py-5 px-6 text-sm font-medium text-slate-600"><?= htmlspecialchars($row['ClientName']) ?></td>
                                    <td class="py-5 px-6 text-sm text-slate-500"><?= date('M d, Y', strtotime($row['ExpectedArrival'])) ?></td>
                                    <td class="py-5 px-6">
                                        <span class="px-2.5 py-1 rounded text-[9px] font-black uppercase tracking-widest <?= $row['StatusName'] == 'Delivered' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                                            <?= $row['StatusName'] ?>
                                        </span>
                                    </td>
                                    <td class="py-5 px-6 text-right">
                                        <div class="text-xs font-bold text-slate-800">$<?= number_format($row['TotalPaid'], 2) ?></div>
                                        <div class="text-[10px] text-slate-400 mt-0.5">of $<?= number_format($row['AmountDue'], 2) ?></div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

    </main>

    <footer class="bg-white border-t border-slate-200 py-8 px-10 flex flex-col md:flex-row justify-between items-center text-[10px] text-slate-400 font-bold uppercase tracking-[0.2em] no-print">
        <p>&copy; 2026 Big Box Import Service Management</p>
    </footer>

</body>
</html>