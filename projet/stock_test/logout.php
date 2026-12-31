<?php
declare(strict_types=1);
require_once __DIR__.'/auth.php';
allow('POST');
check_csrf();
close_session();
go('login.php');