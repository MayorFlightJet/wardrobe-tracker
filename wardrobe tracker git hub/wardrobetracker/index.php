<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'config/session.php';
require_once 'config/functions.php';

redirect(isLoggedIn() ? 'pages/dashboard.php' : 'auth/login.php');