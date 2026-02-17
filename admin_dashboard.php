<?php
require_once 'config.php';
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit;
}

$conn = get_db_connection();
$message = "";
$error = "";

// --- ACTIONS ---

// Create Table
if (isset($_POST['create_table'])) {
    $table_name = $conn->real_escape_string($_POST['table_name']);
    $sql = "CREATE TABLE `$table_name` (id INT AUTO_INCREMENT PRIMARY KEY)";
    if ($conn->query($sql)) {
        $message = "Table '$table_name' created!";
    } else {
        $error = "Error: " . $conn->error;
    }
}

// Delete Table
if (isset($_GET['delete_table'])) {
    $table_name = $conn->real_escape_string($_GET['delete_table']);
    if ($conn->query("DROP TABLE `$table_name`")) {
        $message = "Table deleted!";
    }
}

// Add Field
if (isset($_POST['add_field'])) {
    $table = $conn->real_escape_string($_POST['table_name']);
    $field = $conn->real_escape_string($_POST['field_name']);
    $type = $conn->real_escape_string($_POST['field_type']);
    if ($conn->query("ALTER TABLE `$table` ADD `$field` $type")) {
        $message = "Field added!";
    } else {
        $error = "Error: " . $conn->error;
    }
}

// Delete Field
if (isset($_GET['delete_field']) && isset($_GET['table'])) {
    $table = $conn->real_escape_string($_GET['table']);
    $field = $conn->real_escape_string($_GET['delete_field']);
    if ($conn->query("ALTER TABLE `$table` DROP COLUMN `$field`")) {
        $message = "Field deleted!";
    }
}

// Delete Row
if (isset($_GET['delete_row']) && isset($_GET['table'])) {
    $table = $conn->real_escape_string($_GET['table']);
    $id = intval($_GET['delete_row']);
    if ($conn->query("DELETE FROM `$table` WHERE id = $id")) {
        $message = "Row deleted!";
    }
}

// --- DATA FETCHING ---
$view = $_GET['view'] ?? 'tables';
$current_table = $_GET['table'] ?? '';

$tables = [];
$res = $conn->query("SHOW TABLES");
while ($r = $res->fetch_row())
    $tables[] = $r[0];

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - DB Manager</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .sidebar {
            width: 250px;
            background: white;
            height: calc(100vh - 70px);
            position: fixed;
            border-right: 1px solid #eee;
            padding: 1rem;
        }

        .main-content {
            margin-left: 270px;
            padding: 1rem;
        }

        .table-list {
            list-style: none;
        }

        .table-list li {
            margin-bottom: 0.5rem;
        }

        .table-list a {
            text-decoration: none;
            color: #444;
            display: block;
            padding: 0.5rem;
            border-radius: 5px;
        }

        .table-list a:hover,
        .table-list a.active {
            background: var(--primary-color);
            color: white;
        }

        .action-links a {
            margin-right: 10px;
            font-size: 0.85rem;
            text-decoration: none;
        }
    </style>
</head>

<body>
    <header>
        <span class="logo">Admin Dashboard</span>
        <div>
            <a href="index.php" class="admin-btn" style="background:#777; margin-right:10px;">View Site</a>
            <a href="logout.php" class="admin-btn" style="background:var(--danger-color);">Logout</a>
        </div>
    </header>

    <div class="sidebar">
        <h3>Tables</h3>
        <hr style="margin: 1rem 0;">
        <ul class="table-list">
            <?php foreach ($tables as $t): ?>
                <li><a href="?view=data&table=<?php echo $t; ?>"
                        class="<?php echo $current_table == $t ? 'active' : ''; ?>">
                        <?php echo $t; ?>
                    </a></li>
            <?php endforeach; ?>
        </ul>
        <hr style="margin: 1rem 0;">
        <form method="POST">
            <input type="text" name="table_name" placeholder="New Table Name" required style="margin-bottom: 0.5rem;">
            <button type="submit" name="create_table" class="btn btn-primary" style="width:100%; padding:0.5rem;">+
                Create Table</button>
        </form>
    </div>

    <div class="main-content container">
        <?php if ($message): ?>
            <div class="status-msg status-success" style="display:block">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="status-msg status-error" style="display:block">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if ($view == 'data' && $current_table): ?>
            <div class="card">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <h2>Table:
                        <?php echo $current_table; ?>
                    </h2>
                    <div class="action-links">
                        <a href="?view=add_row&table=<?php echo $current_table; ?>"
                            style="color:var(--success-color); font-weight:bold;">+ Add Row</a>
                        <a href="?view=fields&table=<?php echo $current_table; ?>" style="color:var(--primary-color)">Manage
                            Fields</a>
                        <a href="?delete_table=<?php echo $current_table; ?>"
                            onclick="return confirm('Delete whole table?')" style="color:var(--danger-color)">Delete
                            Table</a>
                    </div>
                </div>

                <table>
                    <thead>
                        <tr>
                            <?php
                            $fields_res = $conn->query("DESCRIBE `$current_table` ");
                            $fields = [];
                            while ($f = $fields_res->fetch_assoc()) {
                                $fields[] = $f['Field'];
                                echo "<th>" . $f['Field'] . "</th>";
                            }
                            ?>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $data_res = $conn->query("SELECT * FROM `$current_table` ");
                        while ($row = $data_res->fetch_assoc()):
                            ?>
                            <tr>
                                <?php foreach ($fields as $field): ?>
                                    <td>
                                        <?php echo $row[$field]; ?>
                                    </td>
                                <?php endforeach; ?>
                                <td>
                                    <a href="?view=edit_row&table=<?php echo $current_table; ?>&id=<?php echo $row['id']; ?>"
                                        style="color:blue">Edit</a> |
                                    <a href="?delete_row=<?php echo $row['id']; ?>&table=<?php echo $current_table; ?>&view=data"
                                        style="color:red" onclick="return confirm('Delete row?')">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($view == 'fields' && $current_table): ?>
            <div class="card">
                <h2>Manage Fields:
                    <?php echo $current_table; ?>
                </h2>
                <table>
                    <thead>
                        <tr>
                            <th>Field</th>
                            <th>Type</th>
                            <th>Key</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $fields_res = $conn->query("DESCRIBE `$current_table` ");
                        while ($f = $fields_res->fetch_assoc()):
                            ?>
                            <tr>
                                <td>
                                    <?php echo $f['Field']; ?>
                                </td>
                                <td>
                                    <?php echo $f['Type']; ?>
                                </td>
                                <td>
                                    <?php echo $f['Key']; ?>
                                </td>
                                <td>
                                    <?php if ($f['Field'] != 'id'): ?>
                                        <a href="?delete_field=<?php echo $f['Field']; ?>&table=<?php echo $current_table; ?>&view=fields"
                                            style="color:red" onclick="return confirm('Delete field?')">Drop</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <hr style="margin:1rem 0;">
                <h3>Add New Field</h3>
                <form method="POST" style="display:flex; gap:10px; margin-top:1rem;">
                    <input type="hidden" name="table_name" value="<?php echo $current_table; ?>">
                    <input type="text" name="field_name" placeholder="Field Name" required>
                    <select name="field_type">
                        <option value="VARCHAR(255)">VARCHAR(255)</option>
                        <option value="TEXT">TEXT</option>
                        <option value="INT">INT</option>
                        <option value="DATETIME">DATETIME</option>
                    </select>
                    <button type="submit" name="add_field" class="btn btn-primary">Add Field</button>
                </form>
            </div>

        <?php elseif ($view == 'add_row' && $current_table): ?>
            <?php
            if (isset($_POST['insert_row'])) {
                unset($_POST['insert_row']);
                $cols = implode("`, `", array_keys($_POST));
                $vals = "'" . implode("', '", array_map([$conn, 'real_escape_string'], array_values($_POST))) . "'";
                $sql = "INSERT INTO `$current_table` (`$cols`) VALUES ($vals)";
                if ($conn->query($sql)) {
                    header("Location: ?view=data&table=$current_table&msg=inserted");
                    exit;
                }
            }
            ?>
            <div class="card">
                <h2>Add Row to <?php echo $current_table; ?></h2>
                <form method="POST">
                    <?php
                    $fields_res = $conn->query("DESCRIBE `$current_table` ");
                    while ($f = $fields_res->fetch_assoc()):
                        if ($f['Field'] == 'id')
                            continue;
                        ?>
                        <div class="form-group">
                            <label><?php echo $f['Field']; ?></label>
                            <input type="text" name="<?php echo $f['Field']; ?>" placeholder="Enter value">
                        </div>
                    <?php endwhile; ?>
                    <button type="submit" name="insert_row" class="btn btn-primary">Insert Row</button>
                    <a href="?view=data&table=<?php echo $current_table; ?>" class="btn"
                        style="background:#ccc; text-decoration:none; color:black;">Cancel</a>
                </form>
            </div>

        <?php elseif ($view == 'edit_row' && isset($_GET['id'])): ?>
            <?php
            $id = intval($_GET['id']);
            $row_res = $conn->query("SELECT * FROM `$current_table` WHERE id = $id");
            $row_data = $row_res->fetch_assoc();

            if (isset($_POST['update_row'])) {
                unset($_POST['update_row']);
                $updates = [];
                foreach ($_POST as $key => $val) {
                    $updates[] = "`$key` = '" . $conn->real_escape_string($val) . "'";
                }
                $sql = "UPDATE `$current_table` SET " . implode(", ", $updates) . " WHERE id = $id";
                if ($conn->query($sql)) {
                    header("Location: ?view=data&table=$current_table&msg=updated");
                    exit;
                }
            }
            ?>
            <div class="card">
                <h2>Edit Row in
                    <?php echo $current_table; ?>
                </h2>
                <form method="POST">
                    <?php
                    $fields_res = $conn->query("DESCRIBE `$current_table` ");
                    while ($f = $fields_res->fetch_assoc()):
                        if ($f['Field'] == 'id')
                            continue;
                        ?>
                        <div class="form-group">
                            <label>
                                <?php echo $f['Field']; ?>
                            </label>
                            <input type="text" name="<?php echo $f['Field']; ?>" value="<?php echo $row_data[$f['Field']]; ?>">
                        </div>
                    <?php endwhile; ?>
                    <button type="submit" name="update_row" class="btn btn-primary">Update Row</button>
                    <a href="?view=data&table=<?php echo $current_table; ?>" class="btn"
                        style="background:#ccc; text-decoration:none; color:black;">Cancel</a>
                </form>
            </div>

        <?php else: ?>
            <div class="card">
                <h1>Admin Panel</h1>
                <p>Select a table from the sidebar to manage data, fields, or delete the table.</p>
                <p>Use the form in the sidebar to create new tables.</p>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>