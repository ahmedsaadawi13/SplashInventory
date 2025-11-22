<?php
// FILE: /public/index.php

/**
 * SplashInventory - Application Entry Point
 * All requests are routed through this file
 */

// Start session
session_start();

// Load configuration
require_once '../config/config.php';

// Load core classes
require_once APP_PATH . '/core/Database.php';
require_once APP_PATH . '/core/Model.php';
require_once APP_PATH . '/core/Controller.php';
require_once APP_PATH . '/core/Router.php';
require_once APP_PATH . '/core/View.php';

// Load helper functions
require_once APP_PATH . '/helpers/functions.php';

// Initialize router
$router = new Router();
