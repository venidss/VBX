<?php
include __DIR__ . '/../config/db.php';

// 1. Find all sections grouped by name
$r = $conn->query('SELECT id, name FROM sections ORDER BY name ASC, id ASC');
$sectionsByName = [];
while ($row = $r->fetch_assoc()) {
    $sectionsByName[$row['name']][] = (int) $row['id'];
}

echo "Section groupings:\n";
print_r($sectionsByName);

foreach ($sectionsByName as $name => $ids) {
    if (count($ids) > 1) {
        $keepId = $ids[0];
        $removeIds = array_slice($ids, 1);
        $removeIdsStr = implode(',', $removeIds);

        echo "\nHandling duplicate section '$name': Keep ID $keepId, Remove IDs [$removeIdsStr]\n";

        // Update courses pointing to duplicate section IDs
        $conn->query("UPDATE courses SET section_id = $keepId WHERE section_id IN ($removeIdsStr)");
        echo "Updated courses.\n";

        // Update users (if any section_id column exists)
        $colCheck = $conn->query("SHOW COLUMNS FROM users LIKE 'section_id'");
        if ($colCheck && $colCheck->num_rows > 0) {
            $conn->query("UPDATE users SET section_id = $keepId WHERE section_id IN ($removeIdsStr)");
            echo "Updated users.\n";
        }

        // Delete duplicate section rows
        $conn->query("DELETE FROM sections WHERE id IN ($removeIdsStr)");
        echo "Deleted duplicate sections.\n";
    }
}

echo "\nCleaned up sections table successfully!\n";
