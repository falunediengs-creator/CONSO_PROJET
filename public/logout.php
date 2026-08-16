<?php
require_once dirname(__DIR__) . '/config/config.php';
logoutUser();
redirect('login.php');
