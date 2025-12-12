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

// Get class code from query string
if (!isset($_GET['code'])) {
    header("Location: dashboard_lecture.php");
    exit();
}

$class_code = $_GET['code'];

// Fetch class details to confirm lecturer owns it
$stmt = $conn->prepare("SELECT * FROM classes WHERE class_code = ? AND lecturer_id = ?");
$stmt->bind_param("si", $class_code, $lecturer_id);
$stmt->execute();
$class_result = $stmt->get_result();

if ($class_result->num_rows !== 1) {
    die("Class not found or you do not have permission.");
}

$class = $class_result->fetch_assoc();
$stmt->close();

// Handle grade assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_grade'])) {
    $student_id = $_POST['student_id'];
    $grade = $_POST['grade'];

    $stmt = $conn->prepare("UPDATE enrollments SET grade = ? WHERE student_id = ? AND class_code = ?");
    $stmt->bind_param("sis", $grade, $student_id, $class_code);
    if ($stmt->execute()) {
        $message = "Grade assigned successfully!";
    } else {
        $message = "Error: " . $stmt->error;
    }
    $stmt->close();
}

// Fetch enrolled students
$students = [];
$stmt = $conn->prepare("SELECT e.student_id, e.grade, u.full_name, u.username, u.email 
                        FROM enrollments e 
                        JOIN users u ON e.student_id = u.id 
                        WHERE e.class_code = ?");
$stmt->bind_param("s", $class_code);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $students[] = $row;
}
$stmt->close();

$page_title = "Class: " . htmlspecialchars($class['name']);
include 'header.php';
?>

<div class="dashboard">
    <h2><?= htmlspecialchars($class['name']) ?> (<?= htmlspecialchars($class['class_code']) ?>)</h2>
    <p><?= htmlspecialchars($class['description']) ?></p>

    <?php if ($message) echo "<p style='color:#00BBC9;'>$message</p>"; ?>

    <?php if (empty($students)): ?>
        <p>No students enrolled yet.</p>
    <?php else: ?>
        <table border="1" cellpadding="10" style="width:100%; color:#CACACA; border-collapse: collapse;">
            <tr style="background-color:#00747C; color:#CACACA;">
                <th>Username</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Grade</th>
                <th>Assign Grade</th>
            </tr>
            <?php foreach ($students as $student): ?>
                <tr>
                    <td><?= htmlspecialchars($student['username']) ?></td>
                    <td><?= htmlspecialchars($student['full_name']) ?></td>
                    <td><?= htmlspecialchars($student['email']) ?></td>
                    <td><?= htmlspecialchars($student['grade']) ?></td>
                    <td>
                        <form method="POST" style="display:flex; gap:5px;">
                            <input type="hidden" name="student_id" value="<?= $student['student_id'] ?>">
                            <input type="text" name="grade" placeholder="Grade" required style="width:60px;">
                            <button type="submit" name="assign_grade">Assign</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

</body>
</html>
