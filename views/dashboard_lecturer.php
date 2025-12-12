<?php
session_start();
require_once '../config/config.php';

// Only allow lecturers
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'lecturer') {
    header("Location: ../login.php");
    exit();
}

$lecturer_id = $_SESSION['user_id'];
$message = '';

// ----------------- Handle class creation -----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_class'])) {
    $class_code = trim($_POST['class_code']);
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $capacity = intval($_POST['capacity']);
    $schedule_day = trim($_POST['schedule_day']);
    $schedule_time = trim($_POST['schedule_time']);
    $room = trim($_POST['room']);

    if ($class_code && $name && $capacity && $schedule_day && $schedule_time && $room) {
        $schedule = $schedule_day . ' ' . $schedule_time;

        $stmt = $conn->prepare("INSERT INTO classes (class_code, name, description, lecturer_id, schedule, room, capacity) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssi", $class_code, $name, $description, $lecturer_id, $schedule, $room, $capacity);

        if ($stmt->execute()) {
            $message = "Class created successfully!";
        } else {
            $message = "Error: " . $stmt->error;
        }

        $stmt->close();
    } else {
        $message = "Please fill in all required fields.";
    }
}

// ----------------- Handle class deletion -----------------
if (isset($_GET['delete'])) {
    $delete_code = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM classes WHERE class_code = ? AND lecturer_id = ?");
    $stmt->bind_param("si", $delete_code, $lecturer_id);

    if ($stmt->execute()) {
        $message = "Class deleted successfully!";
    } else {
        $message = "Error deleting class: " . $stmt->error;
    }

    $stmt->close();
}

// ----------------- Get lecturer's classes -----------------
$classes = [];
$stmt = $conn->prepare("SELECT * FROM classes WHERE lecturer_id = ?");
$stmt->bind_param("i", $lecturer_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $classes[] = $row;
}
$stmt->close();

// ----------------- Include header -----------------
$page_title = "Lecturer Dashboard";
include 'header.php';
?>

<div class="dashboard">
    <h2>My Classes</h2>

    <?php if ($message) echo "<p style='color:#00BBC9;'>$message</p>"; ?>

    <button id="toggleForm">Create New Class</button>

    <form id="createClassForm" method="POST" style="display:none; margin-top:20px;">
        <input type="text" name="class_code" placeholder="Class Code" required><br>
        <input type="text" name="name" placeholder="Class Name" required><br>
        <textarea name="description" placeholder="Description"></textarea><br>
        <input type="number" name="capacity" placeholder="Max Students" required><br>
        <input type="text" name="schedule_day" placeholder="Day (e.g., Mon)" required><br>
        <input type="text" name="schedule_time" placeholder="Time (e.g., 10:00-12:00)" required><br>
        <input type="text" name="room" placeholder="Room" required><br>
        <button type="submit" name="create_class">Create Class</button>
    </form>

    <div class="classes-grid" style="margin-top:30px;">
        <?php if (empty($classes)) echo "<p>No classes found.</p>"; ?>
        <?php foreach ($classes as $class): ?>
            <div class="class-card" style="border:1px solid #00747C; padding:15px; margin-bottom:15px; border-radius:10px; background-color:#202022;">
                <h3 style="color:#00BBC9;"><?= htmlspecialchars($class['class_code']) ?> - <?= htmlspecialchars($class['name']) ?></h3>
                <p style="color:#CACACA;"><?= htmlspecialchars($class['description']) ?></p>
                <p style="color:#CACACA;">Schedule: <?= htmlspecialchars($class['schedule']) ?> | Room: <?= htmlspecialchars($class['room']) ?></p>
                <p style="color:#CACACA;">Capacity: <?= $class['capacity'] ?></p>
                <a href="class_view.php?code=<?= urlencode($class['class_code']) ?>" style="color:#00BBC9; margin-right:10px;">View Details</a>
                <a href="?delete=<?= urlencode($class['class_code']) ?>" style="color:#FF5555;" onclick="return confirm('Are you sure you want to delete this class?');">Delete</a>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
document.getElementById('toggleForm').addEventListener('click', function() {
    var form = document.getElementById('createClassForm');
    form.style.display = (form.style.display === 'none') ? 'block' : 'none';
});
</script>

</body>
</html>
