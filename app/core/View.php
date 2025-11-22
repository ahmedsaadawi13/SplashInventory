<?php
// FILE: /app/core/View.php

/**
 * SplashInventory - View Helper Class
 * Provides utility functions for views
 */

class View {

    /**
     * Escape HTML output
     */
    public static function escape($value) {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Format currency
     */
    public static function currency($amount, $currency = null) {
        if ($currency === null) {
            $currency = $_SESSION['tenant_currency'] ?? 'USD';
        }

        $symbols = [
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'JPY' => '¥'
        ];

        $symbol = $symbols[$currency] ?? $currency . ' ';

        return $symbol . number_format($amount, 2);
    }

    /**
     * Format date
     */
    public static function date($date, $format = 'Y-m-d') {
        if (empty($date)) {
            return '';
        }

        $timestamp = is_numeric($date) ? $date : strtotime($date);
        return date($format, $timestamp);
    }

    /**
     * Format datetime
     */
    public static function datetime($datetime, $format = 'Y-m-d H:i:s') {
        if (empty($datetime)) {
            return '';
        }

        $timestamp = is_numeric($datetime) ? $datetime : strtotime($datetime);
        return date($format, $timestamp);
    }

    /**
     * Format number
     */
    public static function number($number, $decimals = 2) {
        return number_format($number, $decimals);
    }

    /**
     * Get asset URL
     */
    public static function asset($path) {
        return APP_URL . '/assets/' . ltrim($path, '/');
    }

    /**
     * Get URL
     */
    public static function url($path = '') {
        return APP_URL . '/' . ltrim($path, '/');
    }

    /**
     * Check if current URL matches
     */
    public static function isCurrentUrl($path) {
        $currentPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $checkPath = parse_url(APP_URL . '/' . ltrim($path, '/'), PHP_URL_PATH);

        return $currentPath === $checkPath;
    }

    /**
     * Render pagination
     */
    public static function pagination($currentPage, $totalPages, $url) {
        if ($totalPages <= 1) {
            return '';
        }

        $html = '<nav class="pagination">';
        $html .= '<ul class="pagination-list">';

        // Previous button
        if ($currentPage > 1) {
            $html .= '<li><a href="' . $url . '?page=' . ($currentPage - 1) . '">Previous</a></li>';
        }

        // Page numbers
        for ($i = 1; $i <= $totalPages; $i++) {
            if ($i == $currentPage) {
                $html .= '<li class="active"><span>' . $i . '</span></li>';
            } else {
                $html .= '<li><a href="' . $url . '?page=' . $i . '">' . $i . '</a></li>';
            }
        }

        // Next button
        if ($currentPage < $totalPages) {
            $html .= '<li><a href="' . $url . '?page=' . ($currentPage + 1) . '">Next</a></li>';
        }

        $html .= '</ul>';
        $html .= '</nav>';

        return $html;
    }

    /**
     * Render flash messages
     */
    public static function flash() {
        $html = '';

        $types = ['success', 'error', 'warning', 'info'];

        foreach ($types as $type) {
            if (isset($_SESSION['flash'][$type])) {
                $message = $_SESSION['flash'][$type];
                $html .= '<div class="alert alert-' . $type . '">' . self::escape($message) . '</div>';
                unset($_SESSION['flash'][$type]);
            }
        }

        return $html;
    }

    /**
     * Generate CSRF field
     */
    public static function csrfField() {
        $token = $_SESSION[CSRF_TOKEN_NAME] ?? '';
        return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . $token . '">';
    }

    /**
     * Truncate text
     */
    public static function truncate($text, $length = 100, $suffix = '...') {
        if (strlen($text) <= $length) {
            return $text;
        }

        return substr($text, 0, $length) . $suffix;
    }

    /**
     * Get status badge HTML
     */
    public static function statusBadge($status) {
        $badges = [
            'active' => 'success',
            'inactive' => 'secondary',
            'draft' => 'secondary',
            'sent' => 'info',
            'approved' => 'success',
            'rejected' => 'danger',
            'completed' => 'success',
            'canceled' => 'danger',
            'paid' => 'success',
            'unpaid' => 'warning',
            'partial' => 'info',
            'overdue' => 'danger'
        ];

        $class = $badges[$status] ?? 'secondary';

        return '<span class="badge badge-' . $class . '">' . ucfirst($status) . '</span>';
    }
}
