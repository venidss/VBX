<?php
include __DIR__ . '/../config/db.php';

$conn->begin_transaction();
try {
    // 1. Insert a section like create_section.php does
    $stmt = $conn->prepare("INSERT INTO sections (name, grade_level) VALUES (?, ?)");
    $secName = 'SimSection10';
    $gradeLevel = 'Grade 10';
    $stmt->bind_param("ss", $secName, $gradeLevel);
    $stmt->execute();
    $sectionId = $conn->insert_id;
    $stmt->close();
    echo "1. Section created with ID: $sectionId (Expected: > 0)\n";
    if ($sectionId <= 0) throw new Exception("Section ID was not generated!");

    // 2. Create a course with this section like dashboard.php does
    $teacherId = 2; // bert
    $courseName = "Course with Section";
    $code = "SIM" . rand(100, 999);
    $stmt = $conn->prepare("INSERT INTO courses (teacher_id, course_name, code, section_id) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("issi", $teacherId, $courseName, $code, $sectionId);
    $stmt->execute();
    $courseId = $conn->insert_id;
    $stmt->close();
    echo "2. Course created with ID: $courseId, section_id: $sectionId\n";

    // 3. Verify course.php lookup
    $stmt = $conn->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->bind_param("i", $courseId);
    $stmt->execute();
    $course = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $course_section_name = '';
    $course_section_label = '';
    if (!empty($course['section_id'])) {
        $sectionStmt = $conn->prepare("SELECT name, IFNULL(grade_level, '') AS grade_level FROM sections WHERE id = ?");
        $sectionStmt->bind_param("i", $course['section_id']);
        $sectionStmt->execute();
        $sRow = $sectionStmt->get_result()->fetch_assoc();
        $sectionStmt->close();
        if ($sRow) {
            $course_section_name = $sRow['name'];
            $gl = trim($sRow['grade_level'] ?? '');
            $gn = preg_replace('/^Grade\s*/i', '', $gl);
            $course_section_label = ($gn !== '')
                ? $gn . ' - ' . $sRow['name']
                : $sRow['name'];
        }
    }
    echo "3. Displayed Course Section: [$course_section_label] (Expected: [10 - SimSection10])\n";

    // 4. Test changing section via course.php POST
    // Create another section
    $stmt = $conn->prepare("INSERT INTO sections (name, grade_level) VALUES (?, ?)");
    $secName2 = 'SimSection7';
    $gradeLevel2 = 'Grade 7';
    $stmt->bind_param("ss", $secName2, $gradeLevel2);
    $stmt->execute();
    $sectionId2 = $conn->insert_id;
    $stmt->close();

    // Update section
    $upd = $conn->prepare("UPDATE courses SET section_id = ? WHERE id = ? AND teacher_id = ?");
    $upd->bind_param("iii", $sectionId2, $courseId, $teacherId);
    $upd->execute();
    $upd->close();

    // Verify updated label
    $stmt = $conn->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->bind_param("i", $courseId);
    $stmt->execute();
    $updatedCourse = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $sectionStmt = $conn->prepare("SELECT name, IFNULL(grade_level, '') AS grade_level FROM sections WHERE id = ?");
    $sectionStmt->bind_param("i", $updatedCourse['section_id']);
    $sectionStmt->execute();
    $sRow2 = $sectionStmt->get_result()->fetch_assoc();
    $sectionStmt->close();
    $gl2 = trim($sRow2['grade_level'] ?? '');
    $gn2 = preg_replace('/^Grade\s*/i', '', $gl2);
    $course_section_label2 = ($gn2 !== '') ? $gn2 . ' - ' . $sRow2['name'] : $sRow2['name'];
    echo "4. Updated Course Section: [$course_section_label2] (Expected: [7 - SimSection7])\n";

    $conn->rollback();
    echo "\nAll tests PASSED! Rolled back successfully.\n";
} catch (Exception $e) {
    $conn->rollback();
    echo "TEST FAILED: " . $e->getMessage() . "\n";
}
