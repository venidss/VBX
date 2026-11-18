<?php

function ensureActivityDeadlineColumn(mysqli $conn): void
{
    $column = $conn->query("SHOW COLUMNS FROM activities LIKE 'due_date'");
    if ($column && $column->num_rows === 0) {
        $conn->query('ALTER TABLE activities ADD COLUMN due_date DATE NULL DEFAULT NULL AFTER instructions');
    }
}

function ensureActivityAttachmentColumn(mysqli $conn): void
{
    $column = $conn->query("SHOW COLUMNS FROM activities LIKE 'attachment_path'");
    if ($column && $column->num_rows === 0) {
        $conn->query('ALTER TABLE activities ADD COLUMN attachment_path VARCHAR(255) NULL DEFAULT NULL AFTER instructions');
    }
}

function activityTimingLabel(?string $dueDate, ?string $submissionDate): string
{
    if (!$submissionDate) {
        return 'Not submitted';
    }
    if (!$dueDate) {
        return 'Submitted';
    }

    $submittedDay = substr($submissionDate, 0, 10);
    if ($submittedDay <= $dueDate) {
        return 'On time';
    }

    $daysLate = (new DateTimeImmutable($dueDate))->diff(new DateTimeImmutable($submittedDay))->days;
    return 'Late by ' . $daysLate . ' ' . ($daysLate === 1 ? 'day' : 'days');
}
