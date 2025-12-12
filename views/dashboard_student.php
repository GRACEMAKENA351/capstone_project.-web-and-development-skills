<?php
session_start();
require_once '../config/config.php';

// Only allow students
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$message = '';

// ----------------- Handle enrollment -----------------
if (isset($_POST['enroll'])) {
    $class_code = $_POST['class_code'];

    // Check if already enrolled
    $stmt = $conn->prepare("SELECT * FROM enrollments WHERE student_id = ? AND class_code = ?");
    $stmt->bind_param("is", $student_id, $class_code);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $message = "You are already enrolled in this class.";
    } else {
        // Check class capacity
        $stmt2 = $conn->prepare("SELECT capacity, (SELECT COUNT(*) FROM enrollments e WHERE e.class_code = c.class_code) as enrolled_count FROM classes c WHERE class_code = ?");
        $stmt2->bind_param("s", $class_code);
        $stmt2->execute();
        $class_info = $stmt2->get_result()->fetch_assoc();
        $stmt2->close();

        if ($class_info['enrolled_count'] >= $class_info['capacity']) {
            $message = "Class is full. Cannot enroll.";
        } else {
            $stmt3 = $conn->prepare("INSERT INTO enrollments (student_id, class_code, status) VALUES (?, ?, 'enrolled')");
            $stmt3->bind_param("is", $student_id, $class_code);
            if ($stmt3->execute()) {
                $message = "Enrolled successfully!";
            } else {
                $message = "Error: " . $stmt3->error;
            }
            $stmt3->close();
        }
    }
    $stmt->close();
}

// ----------------- Handle drop class -----------------
if (isset($_POST['drop'])) {
    $class_code = $_POST['class_code'];
    $stmt = $conn->prepare("DELETE FROM enrollments WHERE student_id = ? AND class_code = ?");
    $stmt->bind_param("is", $student_id, $class_code);
    if ($stmt->execute()) {
        $message = "Dropped class successfully!";
    } else {
        $message = "Error dropping class: " . $stmt->error;
    }
    $stmt->close();
}

// ----------------- Get student's enrolled classes -----------------
$enrolled_classes = [];
$stmt = $conn->prepare("SELECT e.grade, e.status, c.*, u.full_name as lecturer_name 
                        FROM enrollments e 
                        JOIN classes c ON e.class_code = c.class_code 
                        JOIN users u ON c.lecturer_id = u.id
                        WHERE e.student_id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $enrolled_classes[] = $row;
}
$stmt->close();

// ----------------- Get available classes -----------------
$available_classes = [];
$stmt = $conn->prepare("
    SELECT c.*, u.full_name as lecturer_name, 
           (SELECT COUNT(*) FROM enrollments e WHERE e.class_code = c.class_code) as enrolled_count
    FROM classes c
    JOIN users u ON c.lecturer_id = u.id
    WHERE c.class_code NOT IN (SELECT class_code FROM enrollments WHERE student_id = ?)
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    if ($row['enrolled_count'] < $row['capacity']) {
        $available_classes[] = $row;
    }
}
$stmt->close();

$page_title = "Student Dashboard";
include 'header.php';
?>

<div class="dashboard">
    <h2>My Enrolled Classes</h2>
    <?php if ($message) echo "<p style='color:#00BBC9;'>$message</p>"; ?>

    <div class="classes-grid">
        <?php if (empty($enrolled_classes)) echo "<p>You are not enrolled in any classes yet.</p>"; ?>
        <?php foreach ($enrolled_classes as $class): ?>
            <div class="class-card">
                <h3><?= htmlspecialchars($class['class_code']) ?> - <?= htmlspecialchars($class['name']) ?></h3>
                <p><?= htmlspecialchars($class['description']) ?></p>
                <p>Lecturer: <?= htmlspecialchars($class['lecturer_name']) ?></p>
                <p>Schedule: <?= htmlspecialchars($class['schedule']) ?> | Room: <?= htmlspecialchars($class['room']) ?></p>
                <p>Grade: <?= htmlspecialchars($class['grade'] ?? 'N/A') ?></p>
                <form method="POST">
                    <input type="hidden" name="class_code" value="<?= htmlspecialchars($class['class_code']) ?>">
                    <button type="submit" name="drop" style="background-color:#FF5555; color:#CACACA;">Drop Class</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>

    <h2>Available Classes</h2>
    <div class="classes-grid">
        <?php if (empty($available_classes)) echo "<p>No classes available for enrollment.</p>"; ?>
        <?php foreach ($available_classes as $class): ?>
            <div class="class-card">
                <h3><?= htmlspecialchars($class['class_code']) ?> - <?= htmlspecialchars($class['name']) ?></h3>
                <p><?= htmlspecialchars($class['description']) ?></p>
                <p>Lecturer: <?= htmlspecialchars($class['lecturer_name']) ?></p>
                <p>Schedule: <?= htmlspecialchars($class['schedule']) ?> | Room: <?= htmlspecialchars($class['room']) ?></p>
                <p>Enrolled: <?= $class['enrolled_count'] ?>/<?= $class['capacity'] ?></p>
                <form method="POST">
                    <input type="hidden" name="class_code" value="<?= htmlspecialchars($class['class_code']) ?>">
                    <button type="submit" name="enroll" style="background-color:#00747C; color:#CACACA;">Enroll</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</div>

</body>
</html>
