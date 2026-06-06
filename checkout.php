<?php
// 1. Core configurations and database setup
require_once 'config/database.php';

$message = "";

// 2. Handle Asset Allocation (Check-Out)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout_asset'])) {
    $asset_id = intval($_POST['asset_id']);
    $assigned_to = trim($_POST['assigned_to']);
    $issue_date = date('Y-m-d'); // Uses current system date

    if (!empty($asset_id) && !empty($assigned_to)) {
        try {
            // Start a database transaction to ensure data integrity
            $conn->beginTransaction();

            // Step A: Insert log entry into assignments
            $stmt1 = $conn->prepare("INSERT INTO assignments (asset_id, assigned_to, issue_date) VALUES (:asset_id, :assigned_to, :issue_date)");
            $stmt1->execute([
                ':asset_id' => $asset_id,
                ':assigned_to' => $assigned_to,
                ':issue_date' => $issue_date
            ]);

            // Step B: Update asset status to 'Checked Out'
            $stmt2 = $conn->prepare("UPDATE assets SET status = 'Checked Out' WHERE id = :asset_id");
            $stmt2->execute([':asset_id' => $asset_id]);

            $conn->commit();
            $message = "<div class='alert success'>Asset successfully checked out!</div>";
        } catch (PDOException $e) {
            $conn->rollBack();
            $message = "<div class='alert danger'>Transaction Error: " . $e->getMessage() . "</div>";
        }
    } else {
        $message = "<div class='alert danger'>Please select an asset and specify the recipient.</div>";
    }
}

// 3. Handle Asset Return (Check-In)
if (isset($_GET['action']) && $_GET['action'] === 'return' && isset($_GET['id']) && isset($_GET['asset_id'])) {
    $assignment_id = intval($_GET['id']);
    $asset_id = intval($_GET['asset_id']);
    $return_date = date('Y-m-d');

    try {
        $conn->beginTransaction();

        // Step A: Update assignment log with return date
        $stmt1 = $conn->prepare("UPDATE assignments SET return_date = :return_date WHERE id = :id");
        $stmt1->execute([
            ':return_date' => $return_date,
            ':id' => $assignment_id
        ]);

        // Step B: Revert asset status back to 'Available'
        $stmt2 = $conn->prepare("UPDATE assets SET status = 'Available' WHERE id = :asset_id");
        $stmt2->execute([':asset_id' => $asset_id]);

        $conn->commit();
        header("Location: checkout.php?status=returned");
        exit();
    } catch (PDOException $e) {
        $conn->rollBack();
        $message = "<div class='alert danger'>Return Process Error: " . $e->getMessage() . "</div>";
    }
}

if (isset($_GET['status']) && $_GET['status'] === 'returned') {
    $message = "<div class='alert success'>Asset successfully returned to inventory!</div>";
}

// 4. Fetch only 'Available' assets to show in the dropdown list
$available_assets = $conn->query("SELECT * FROM assets WHERE status = 'Available' ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

// 5. Fetch all assignments logs to build history tracking table view
$query = "SELECT log.*, a.asset_tag, a.name AS asset_name 
          FROM assignments log 
          JOIN assets a ON log.asset_id = a.id 
          ORDER BY log.return_date ASC, log.id DESC";
$logs = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);

// 6. Build out view layout
include_once 'includes/header.php';
?>

<div class="page-title">
    <h2>Asset Assignment &amp; Tracking</h2>
    <p>Manage the check-out distribution and physical return of organizational items.</p>
</div>

<?php echo $message; ?>

<div class="row">
    <div class="col-form">
        <div class="form-container">
            <h3>Issue Asset</h3>
            <form action="checkout.php" method="post">
                <div class="form-group">
                    <label for="asset_id">Select Available Item:</label>
                    <select id="asset_id" name="asset_id" required="required">
                        <option value="">-- Select Available Asset --</option>
                        <?php foreach ($available_assets as $item): ?>
                            <option value="<?php echo $item['id']; ?>">
                                <?php echo htmlspecialchars($item['asset_tag'] . " - " . $item['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="assigned_to">Issued To (User Full Name):</label>
                    <input type="text" id="assigned_to" name="assigned_to" placeholder="e.g., John Doe" required="required" />
                </div>
                
                <button type="submit" name="checkout_asset" class="btn">Confirm Allocation</button>
            </form>
        </div>
    </div>

    <div class="col-table">
        <div class="table-container">
            <h3>Allocation History Logs</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Asset Details</th>
                        <th>Assigned To</th>
                        <th>Issue Date</th>
                        <th>Status / Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($logs) > 0): ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($log['asset_tag']); ?></strong><br />
                                    <small style="color: #64748b;"><?php echo htmlspecialchars($log['asset_name']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($log['assigned_to']); ?></td>
                                <td><?php echo htmlspecialchars($log['issue_date']); ?></td>
                                <td>
                                    <?php if ($log['return_date'] === null): ?>
                                        <a href="checkout.php?action=return&amp;id=<?php echo $log['id']; ?>&amp;asset_id=<?php echo $log['asset_id']; ?>" class="action-btn return-link" onclick="return confirm('Confirm item recovery?');">
                                            Return Item
                                        </a>
                                    <?php else: ?>
                                        <span style="color: #16a34a; font-weight: 600;">
                                            Returned (<?php echo htmlspecialchars($log['return_date']); ?>)
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; padding: 20px; color: #64748b;">No checkout logs registered yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php 
include_once 'includes/footer.php';
?>