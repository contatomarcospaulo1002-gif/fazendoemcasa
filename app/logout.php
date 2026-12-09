<?php
declare(strict_types=1);

/** Sai do app e volta à tela de acesso. */

require_once __DIR__ . '/lib/bootstrap.php';

App28Auth::logout();
header('Location: login.php');
exit;
