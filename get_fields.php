<?php
require_once 'config.php';
$conn = get_db_connection();

if (isset($_GET['table'])) {
    $table = $conn->real_escape_string($_GET['table']);
    $result = $conn->query("DESCRIBE `$table` ");
    $fields = [];
    while ($row = $result->fetch_assoc()) {
        $fields[] = $row;
    }
    echo json_encode($fields);
}
?>