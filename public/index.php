<?php
require_once dirname(__DIR__) . '/config/config.php';
redirect(isLoggedIn() ? 'dashboard.php' : 'login.php');
