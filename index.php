<?php
require_once 'config.php';
$conn = get_db_connection();

// Get tables to show in form
$tables = [];
$result = $conn->query("SHOW TABLES");
if ($result) {
    while ($row = $result->fetch_row()) {
        $tables[] = $row[0];
    }
}

// Handle form submission
$message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_data'])) {
    $table_name = $_POST['table_name'];
    unset($_POST['table_name'], $_POST['submit_data']);

    $columns = implode(", ", array_keys($_POST));
    $values = "'" . implode("', '", array_map([$conn, 'real_escape_string'], array_values($_POST))) . "'";

    $sql = "INSERT INTO `$table_name` ($columns) VALUES ($values)";
    if ($conn->query($sql)) {
        $message = "Data inserted successfully!";
    } else {
        $message = "Error: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Manager - Home</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
</head>

<body>
    <header>
        <a href="index.php" class="logo">DB Lite Manager</a>
        <a href="admin_login.php" class="admin-btn">Admin Access</a>
    </header>

    <div class="container animate-fade">
        <div class="card">
            <h1>Welcome to Database Portal</h1>
            <p>Enter data into your database tables using the form below.</p>

            <?php if ($message): ?>
                <div class="status-msg <?php echo strpos($message, 'Error') === false ? 'status-success' : 'status-error'; ?>"
                    style="display: block;">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <?php if (empty($tables)): ?>
                <div class="status-msg status-error" style="display: block;">
                    No tables found. Please login as Admin to create tables.
                </div>
            <?php else: ?>
                <form action="index.php" method="POST">
                    <div class="form-group">
                        <label>Select Table</label>
                        <select name="table_name" id="table_select" onchange="loadFields(this.value)" required>
                            <option value="">Choose a table...</option>
                            <?php foreach ($tables as $table): ?>
                                <option value="<?php echo $table; ?>">
                                    <?php echo $table; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div id="dynamic_fields">
                        <!-- Fields will be loaded here via JS -->
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <script>
        async function loadFields(tableName) {
            if (!tableName) {
                document.getElementById('dynamic_fields').innerHTML = '';
                return;
            }

            try {
                const response = await fetch('get_fields.php?table=' + tableName);
                const data = await response.json();

                let html = '';
                data.forEach(field => {
                    if (field.Key !== 'PRI') { // Skip auto-increment ID
                        html += `
                        <div class="form-group">
                            <label>${field.Field}</label>
                            <input type="text" name="${field.Field}" required>
                        </div>
                    `;
                    }
                });

                html += `<button type="submit" name="submit_data" class="btn btn-primary">Submit Data</button>`;
                document.getElementById('dynamic_fields').innerHTML = html;
            } catch (error) {
                console.error('Error fetching fields:', error);
            }
        }
    </script>
</body>

</html>