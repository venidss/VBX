<?php

const MAX_ACTIVITY_UPLOAD_BYTES = 50 * 1024 * 1024;
const ALLOWED_ACTIVITY_EXTENSIONS = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];

function validateActivityUpload(array $file): ?string
{
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        return 'The file exceeds the server upload limit. Maximum allowed size is 50 MB.';
    }
    if ($error !== UPLOAD_ERR_OK) {
        return 'The file could not be uploaded. Please try again.';
    }
    if (empty($file['size']) || $file['size'] > MAX_ACTIVITY_UPLOAD_BYTES) {
        return 'Choose a file no larger than 50 MB.';
    }

    $extension = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    if (!in_array($extension, ALLOWED_ACTIVITY_EXTENSIONS, true)) {
        return 'Only PDF, Word, PowerPoint, and image files are allowed.';
    }

    $path = $file['tmp_name'] ?? '';
    if (!is_uploaded_file($path)) {
        return 'The uploaded file is invalid.';
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
    if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'], true)) {
        $expected = [
            'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
            'gif' => 'image/gif', 'webp' => 'image/webp', 'bmp' => 'image/bmp',
        ];
        $image = @getimagesize($path);
        $allowedMimes = $extension === 'bmp' ? ['image/bmp', 'image/x-ms-bmp', 'image/x-bmp'] : [$expected[$extension]];
        if (!$image || !in_array($mime, $allowedMimes, true)) {
            return 'The image file format does not match its extension.';
        }
    } elseif ($extension === 'pdf') {
        if ($mime !== 'application/pdf') {
            return 'The PDF file is invalid.';
        }
    } elseif (in_array($extension, ['doc', 'ppt'], true)) {
        $handle = fopen($path, 'rb');
        $signature = $handle ? fread($handle, 8) : '';
        if ($handle) fclose($handle);
        if ($signature !== "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1") {
            return 'The Word or PowerPoint file is invalid.';
        }
    } else {
        if (!class_exists(ZipArchive::class)) {
            return 'The server cannot verify this Word or PowerPoint file.';
        }
        $zip = new ZipArchive();
        $documentPart = $extension === 'docx' ? 'word/document.xml' : 'ppt/presentation.xml';
        if ($zip->open($path) !== true) {
            return 'The Word or PowerPoint file is invalid.';
        }
        $valid = $zip->locateName($documentPart) !== false;
        $zip->close();
        if (!$valid) {
            return 'The Word or PowerPoint file is invalid.';
        }
    }

    return null;
}
