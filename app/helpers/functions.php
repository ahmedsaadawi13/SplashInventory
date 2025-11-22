<?php
// FILE: /app/helpers/functions.php

/**
 * SplashInventory - Global Helper Functions
 * Common utility functions used throughout the application
 */

/**
 * Dump and die - for debugging
 */
function dd($data) {
    echo '<pre>';
    var_dump($data);
    echo '</pre>';
    die();
}

/**
 * Generate random string
 */
function generateRandomString($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Generate SKU
 */
function generateSKU($prefix = 'SKU') {
    return $prefix . '-' . strtoupper(substr(uniqid(), -8));
}

/**
 * Generate barcode
 */
function generateBarcode() {
    return str_pad(mt_rand(1, 999999999999), 12, '0', STR_PAD_LEFT);
}

/**
 * Validate email
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone
 */
function isValidPhone($phone) {
    return preg_match('/^[0-9\+\-\(\)\s]{10,20}$/', $phone);
}

/**
 * Calculate tax amount
 */
function calculateTax($amount, $taxRate) {
    return $amount * ($taxRate / 100);
}

/**
 * Calculate gross amount (including tax)
 */
function calculateGross($netAmount, $taxRate) {
    return $netAmount + calculateTax($netAmount, $taxRate);
}

/**
 * Calculate net amount (excluding tax)
 */
function calculateNet($grossAmount, $taxRate) {
    return $grossAmount / (1 + ($taxRate / 100));
}

/**
 * Format file size
 */
function formatFileSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];

    for ($i = 0; $bytes > 1024; $i++) {
        $bytes /= 1024;
    }

    return round($bytes, 2) . ' ' . $units[$i];
}

/**
 * Validate file upload
 */
function validateFileUpload($file, $allowedTypes = null, $maxSize = null) {
    $errors = [];

    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        $errors[] = 'No file uploaded';
        return $errors;
    }

    // Check file size
    if ($maxSize === null) {
        $maxSize = MAX_UPLOAD_SIZE;
    }

    if ($file['size'] > $maxSize) {
        $errors[] = 'File size exceeds maximum allowed size of ' . formatFileSize($maxSize);
    }

    // Check file type
    if ($allowedTypes === null) {
        $allowedTypes = explode(',', ALLOWED_UPLOAD_TYPES);
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($extension, $allowedTypes)) {
        $errors[] = 'File type not allowed. Allowed types: ' . implode(', ', $allowedTypes);
    }

    return $errors;
}

/**
 * Upload file
 */
function uploadFile($file, $subfolder = '') {
    $errors = validateFileUpload($file);

    if (!empty($errors)) {
        return ['success' => false, 'errors' => $errors];
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = uniqid() . '_' . time() . '.' . $extension;

    $uploadPath = UPLOAD_PATH . ($subfolder ? $subfolder . '/' : '');

    if (!file_exists($uploadPath)) {
        mkdir($uploadPath, 0755, true);
    }

    $destination = $uploadPath . $filename;

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return [
            'success' => true,
            'filename' => $filename,
            'path' => ($subfolder ? $subfolder . '/' : '') . $filename
        ];
    }

    return ['success' => false, 'errors' => ['Failed to upload file']];
}

/**
 * Delete file
 */
function deleteFile($path) {
    $fullPath = UPLOAD_PATH . $path;

    if (file_exists($fullPath)) {
        return unlink($fullPath);
    }

    return false;
}

/**
 * Sanitize filename
 */
function sanitizeFilename($filename) {
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
    $filename = preg_replace('/_+/', '_', $filename);

    return $filename;
}

/**
 * Generate invoice number
 */
function generateInvoiceNumber($prefix = 'INV', $tenantId = null) {
    return $prefix . '-' . ($tenantId ? $tenantId . '-' : '') . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

/**
 * Generate document number
 */
function generateDocumentNumber($type, $tenantId = null) {
    $prefixes = [
        'purchase_order' => 'PO',
        'sales_order' => 'SO',
        'quotation' => 'QT',
        'grn' => 'GRN',
        'transfer' => 'TR',
        'adjustment' => 'ADJ'
    ];

    $prefix = $prefixes[$type] ?? 'DOC';

    return $prefix . '-' . ($tenantId ? $tenantId . '-' : '') . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

/**
 * Parse CSV file
 */
function parseCSV($filepath) {
    $rows = [];

    if (($handle = fopen($filepath, 'r')) !== false) {
        $header = fgetcsv($handle);

        while (($data = fgetcsv($handle)) !== false) {
            if (count($header) === count($data)) {
                $rows[] = array_combine($header, $data);
            }
        }

        fclose($handle);
    }

    return $rows;
}

/**
 * Export to CSV
 */
function exportToCSV($filename, $data, $headers = null) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');

    if ($headers) {
        fputcsv($output, $headers);
    } elseif (!empty($data)) {
        fputcsv($output, array_keys($data[0]));
    }

    foreach ($data as $row) {
        fputcsv($output, $row);
    }

    fclose($output);
    exit;
}

/**
 * Calculate moving average cost
 */
function calculateMovingAverageCost($currentQuantity, $currentAverageCost, $newQuantity, $newUnitCost) {
    if ($currentQuantity + $newQuantity == 0) {
        return 0;
    }

    return (($currentQuantity * $currentAverageCost) + ($newQuantity * $newUnitCost)) / ($currentQuantity + $newQuantity);
}

/**
 * Check if date is overdue
 */
function isOverdue($dueDate) {
    $due = strtotime($dueDate);
    $today = strtotime(date('Y-m-d'));

    return $due < $today;
}

/**
 * Get days overdue
 */
function getDaysOverdue($dueDate) {
    $due = strtotime($dueDate);
    $today = strtotime(date('Y-m-d'));

    $diff = $today - $due;

    return max(0, floor($diff / (60 * 60 * 24)));
}
