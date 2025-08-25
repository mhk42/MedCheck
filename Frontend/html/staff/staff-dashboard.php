<?php
session_start();
require 'db.php';

// Fetch all check-ins
$sql = "SELECT checkins.id, Users.name, Users.phone_number, checkins.hospital_name, checkins.body_location, 
        checkins.issue_type, checkins.priority_level, checkins.severity, checkins.duration, checkins.status 
        FROM checkins 
        JOIN Users ON checkins.user_id = Users.id 
        ORDER BY checkins.check_in_time DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
    <h2>Staff Dashboard - Patient Check-Ins</h2>
    <table border="1">
        <tr>
            <th>Patient Name</th>
            <th>Phone</th>
            <th>Hospital</th>
            <th>Body Location</th>
            <th>Issue</th>
            <th>Priority</th>
            <th>Severity</th>
            <th>Duration</th>
            <th>Status</th>
            <th>Update</th>
        </tr>
        
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td><?= htmlspecialchars($row['phone_number']) ?></td>
                <td><?= htmlspecialchars($row['hospital_name']) ?></td>
                <td><?= htmlspecialchars($row['body_location']) ?></td>
                <td><?= htmlspecialchars($row['issue_type']) ?></td>
                <td><?= htmlspecialchars($row['priority_level']) ?></td>
                <td><?= htmlspecialchars($row['severity']) ?></td>
                <td><?= htmlspecialchars($row['duration']) ?></td>
                <td>
                    <select class="status-dropdown" data-id="<?= $row['id'] ?>">
                        <option value="waiting" <?= $row['status'] == 'waiting' ? 'selected' : '' ?>>Waiting</option>
                        <option value="in_progress" <?= $row['status'] == 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                        <option value="completed" <?= $row['status'] == 'completed' ? 'selected' : '' ?>>Completed</option>
                    </select>
                </td>
                <td>
                    <button class="update-btn" data-id="<?= $row['id'] ?>">Update</button>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>

    <script>
        $(document).ready(function () {
            $(".update-btn").click(function () {
                var checkinId = $(this).data("id");
                var newStatus = $(this).closest("tr").find(".status-dropdown").val();

                $.post("update-status.php", { checkin_id: checkinId, status: newStatus }, function (response) {
                    alert(response.success ? "Status updated successfully" : "Error updating status");
                }, "json");
            });
        });
    </script>
</body>
</html>

