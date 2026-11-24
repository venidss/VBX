<?php
session_start();
include __DIR__ . '/../../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

$sessionToken = $_SESSION['admin_csrf_token'] ?? '';
$requestToken = $_POST['csrf_token'] ?? '';
if ($sessionToken === '' || !hash_equals($sessionToken, $requestToken)) {
    echo json_encode(['success' => false, 'message' => 'Your session expired. Refresh the page and try again.']);
    exit();
}

$sectionId = (int) ($_POST['id'] ?? ($_POST['section_id'] ?? 0));
$name = trim($_POST['name'] ?? '');
$gradeLevel = trim($_POST['grade_level'] ?? '');

if ($sectionId <= 0 && $name === '') {
    echo json_encode(['success' => false, 'message' => 'Section identification is required.']);
    exit();
}

// Strip any "Grade X - " prefix to get pure section name
$cleanName = preg_replace('/^Grade\s+\d+\s*-\s*/i', '', $name);

// Look up section if ID is provided, otherwise by name
$section = null;
if ($sectionId > 0) {
    $find = $conn->prepare("SELECT id, name, IFNULL(grade_level, '') AS grade_level FROM sections WHERE id = ? LIMIT 1");
    if ($find) {
        $find->bind_param("i", $sectionId);
        $find->execute();
        $section = $find->get_result()->fetch_assoc();
        $find->close();
    }
}

if (!$section && $name !== '') {
    $find = $conn->prepare("SELECT id, name, IFNULL(grade_level, '') AS grade_level FROM sections WHERE name = ? OR name = ? LIMIT 1");
    if ($find) {
        $find->bind_param("ss", $name, $cleanName);
        $find->execute();
        $section = $find->get_result()->fetch_assoc();
        $find->close();
    }
}

$section_id = $section ? (int) $section['id'] : $sectionId;
if ($section) {
    if ($name === '') $name = $section['name'];
    if ($gradeLevel === '' && !empty($section['grade_level'])) $gradeLevel = $section['grade_level'];
    $cleanName = preg_replace('/^Grade\s+\d+\s*-\s*/i', '', $name);
}

$conn->begin_transaction();
try {
    // 1. Remove section from students belonging to this section, preserving their grade level (e.g., "Grade 10 - Maasahan" becomes "Grade 10")
    $fullGradeSection = ($gradeLevel !== '') ? "$gradeLevel - $cleanName" : $name;
    $st = $conn->prepare("
        UPDATE users 
        SET grade_section = CASE 
            WHEN grade_section REGEXP '^Grade[[:space:]]+[0-9]+' THEN TRIM(SUBSTRING_INDEX(grade_section, ' - ', 1))
            ELSE NULL 
        END 
        WHERE role = 'student' AND (
            grade_section = ? 
            OR grade_section = ? 
            OR grade_section = ?
            OR TRIM(SUBSTRING_INDEX(grade_section, ' - ', -1)) = ?
            OR TRIM(SUBSTRING_INDEX(grade_section, '-', -1)) = ?
            OR grade_section LIKE CONCAT('%', ?)
        )
    ");
    if ($st) {
        $st->bind_param("ssssss", $name, $cleanName, $fullGradeSection, $cleanName, $cleanName, $cleanName);
        if (!$st->execute()) throw new RuntimeException($st->error);
        $st->close();
    }

    // 2. Keep course content intact while removing its link to the deleted section
    if ($section_id > 0) {
        $courseStmt = $conn->prepare("UPDATE courses SET section_id = NULL WHERE section_id = ?");
        if ($courseStmt) {
            $courseStmt->bind_param("i", $section_id);
            if (!$courseStmt->execute()) throw new RuntimeException($courseStmt->error);
            $courseStmt->close();
        }
    }
    if ($name !== '' || $cleanName !== '') {
        $cStmt2 = $conn->prepare("UPDATE courses SET section_id = NULL WHERE section_id IN (SELECT id FROM sections WHERE name = ? OR name = ?)");
        if ($cStmt2) {
            $cStmt2->bind_param("ss", $name, $cleanName);
            $cStmt2->execute();
            $cStmt2->close();
        }
    }

    // 3. Delete from sections table
    if ($section_id > 0) {
        $st2 = $conn->prepare("DELETE FROM sections WHERE id = ?");
        if ($st2) {
            $st2->bind_param("i", $section_id);
            if (!$st2->execute()) throw new RuntimeException($st2->error);
            $st2->close();
        }
    }
    if ($name !== '' || $cleanName !== '') {
        $st3 = $conn->prepare("DELETE FROM sections WHERE name = ? OR name = ?");
        if ($st3) {
            $st3->bind_param("ss", $name, $cleanName);
            $st3->execute();
            $st3->close();
        }
    }

    // 4. Global orphan cleanup: ensure NO student retains a section that no longer exists in sections table, while preserving grade level
    $conn->query("
        UPDATE users 
        SET grade_section = CASE 
            WHEN grade_section REGEXP '^Grade[[:space:]]+[0-9]+' THEN TRIM(SUBSTRING_INDEX(grade_section, ' - ', 1))
            ELSE NULL 
        END 
        WHERE role = 'student' 
          AND grade_section IS NOT NULL 
          AND grade_section != ''
          AND grade_section NOT REGEXP '^Grade[[:space:]]+[0-9]+$'
          AND TRIM(SUBSTRING_INDEX(grade_section, ' - ', -1)) NOT IN (SELECT name FROM sections)
          AND TRIM(grade_section) NOT IN (SELECT name FROM sections)
    ");

    $conn->commit();
    $displayName = $name ?: $cleanName;
    echo json_encode(['success' => true, 'message' => "Section \"$displayName\" has been removed. Student grade levels have been preserved, and courses using it are now unassigned from a section."]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Failed to delete section: ' . $e->getMessage()]);
}
exit();
