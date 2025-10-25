<?php
require_once __DIR__ . '/config/database.php';

$conn = getDBConnection();

echo "=== Current Report Statuses ===\n\n";

$query = "SELECT r.report_id, r.description, s.status_name, r.severity, it.issue_type_name
          FROM Reports r 
          JOIN Statuses s ON r.status_id = s.status_id 
          JOIN IssueTypes it ON r.issue_type_id = it.issue_type_id
          ORDER BY r.report_id";

$result = $conn->query($query);

while ($row = $result->fetch_assoc()) {
    echo "Report #{$row['report_id']}: {$row['issue_type_name']}\n";
    echo "  Status: {$row['status_name']}\n";
    echo "  Severity: {$row['severity']}/10\n";
    echo "  Description: " . substr($row['description'], 0, 50) . "...\n\n";
}

echo "\n=== Available Statuses ===\n\n";

$status_query = "SELECT status_id, status_name FROM Statuses ORDER BY status_id";
$status_result = $conn->query($status_query);

while ($status = $status_result->fetch_assoc()) {
    echo "{$status['status_id']}: {$status['status_name']}\n";
}

$conn->close();
?>
