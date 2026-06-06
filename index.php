<?php
// Bring in the database connection
require_once 'config/database.php';

// Fetch Live System Analytics Counts using Aggregate Queries
$total_assets = $conn->query("SELECT COUNT(*) FROM assets")->fetchColumn();
$available_assets = $conn->query("SELECT COUNT(*) FROM assets WHERE status = 'Available'")->fetchColumn();
$checked_out_assets = $conn->query("SELECT COUNT(*) FROM assets WHERE status = 'Checked Out'")->fetchColumn();

// Include the standard page header
include_once 'includes/header.php';
?>

<div class="dashboard-header">
    <h2>System Dashboard</h2>
    <p>Welcome to your Asset and Inventory Management system. Here is a quick snapshot of your resources.</p>
</div>

<div class="stats-grid">
    <div class="card" style="border-top: 4px solid #2563eb;">
        <h3><?php echo $total_assets; ?></h3>
        <p>Total Assets Registered</p>
    </div>
    <div class="card" style="border-top: 4px solid #16a34a;">
        <h3><?php echo $available_assets; ?></h3>
        <p>Items Available</p>
    </div>
    <div class="card" style="border-top: 4px solid #ea580c;">
        <h3><?php echo $checked_out_assets; ?></h3>
        <p>Items Checked Out</p>
    </div>
</div>

<?php
// Include the standard page footer
include_once 'includes/footer.php';
?>