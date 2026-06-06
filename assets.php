<?php
// 1. Core configurations and database setup
require_once 'config/database.php';

$message = "";

// 2. Handle Form Submission (Adding an asset)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_asset'])) {
    $asset_tag = trim($_POST['asset_tag']);
    $name = trim($_POST['name']);
    $category_id = intval($_POST['category_id']);

    if (!empty($asset_tag) && !empty($name) && !empty($category_id)) {
        try {
            // Using parameterized SQL to prevent injection vulnerabilities
            $stmt = $conn->prepare("INSERT INTO assets (asset_tag, name, category_id, status) VALUES (:tag, :name, :cat_id, 'Available')");
            $stmt->execute([
                ':tag' => $asset_tag,
                ':name' => $name,
                ':cat_id' => $category_id
            ]);
            $message = "<div class='alert success'>Asset registered successfully!</div>";
        } catch (PDOException $e) {
            // Error handling for duplicated Asset Tags
            if ($e->getCode() == 23000) {
                $message = "<div class='alert danger'>Error: Asset Tag already exists!</div>";
            } else {
                $message = "<div class='alert danger'>Error: " . $e->getMessage() . "</div>";
            }
        }
    } else {
        $message = "<div class='alert danger'>Please fill in all fields.</div>";
    }
}

// 3. Fetch Categories for the selection dropdown list
$categories = $conn->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

// 4. Fetch Existing Assets for our table display
$query = "SELECT a.*, c.name AS category_name 
          FROM assets a 
          LEFT JOIN categories c ON a.category_id = c.id 
          ORDER BY a.id DESC";
$assets = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);

// 5. Build our view structure using the shared header
include_once 'includes/header.php';
?>

<div class="page-title">
    <h2>Asset Management</h2>
    <p>Register new equipment or monitor current campus stock infrastructure.</p>
</div>

<?php echo $message; ?>

<div class="row">
    <div class="col-form">
        <div class="form-container">
            <h3>Add New Asset</h3>
            <form action="assets.php" method="post">
                <div class="form-group">
                    <label for="asset_tag">Asset Tag / Serial ID:</label>
                    <input type="text" id="asset_tag" name="asset_tag" placeholder="e.g., MU-LAP-001" required="required" />
                </div>
                
                <div class="form-group">
                    <label for="name">Asset Name Description:</label>
                    <input type="text" id="name" name="name" placeholder="e.g., HP EliteBook 840" required="required" />
                </div>
                
                <div class="form-group">
                    <label for="category_id">Classification Category:</label>
                    <select id="category_id" name="category_id" required="required">
                        <option value="">-- Choose Category --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" name="add_asset" class="btn">Save Asset to Registry</button>
            </form>
        </div>
    </div>

    <div class="col-table">
        <div class="table-container">
            <h3>Registered Asset Stock</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Asset Tag</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Current Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($assets) > 0): ?>
                        <?php foreach ($assets as $asset): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($asset['asset_tag']); ?></strong></td>
                                <td><?php echo htmlspecialchars($asset['name']); ?></td>
                                <td><?php echo htmlspecialchars($asset['category_name'] ?? 'Unassigned'); ?></td>
                                <td>
                                    <span class="status-badge <?php echo strtolower(str_replace(' ', '-', $asset['status'])); ?>">
                                        <?php echo htmlspecialchars($asset['status']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; padding: 20px; color: #64748b;">No assets registered yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php 
// Close structural frames with layout footer
include_once 'includes/footer.php'; 
?>