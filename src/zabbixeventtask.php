<?php

declare(strict_types=1);

/**
 * This file is part of the MultiFlexi package
 *
 * https://multiflexi.eu/
 *
 * (c) Vítězslav Dvořák <http://vitexsoftware.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace MultiFlexi;

use Ease\Anonym;
use Ease\Shared;
use MultiFlexi\Zabbix\Lld\EventTasks;

\define('APP_NAME', 'MultiFlexi Event Task Check');

require_once '../vendor/autoload.php';
Shared::init(['DB_CONNECTION', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'], '../.env');
$loggers = ['syslog', '\MultiFlexi\LogToSQL'];

if (Shared::cfg('ZABBIX_SERVER') && Shared::cfg('ZABBIX_HOST') && class_exists('\MultiFlexi\LogToZabbix')) {
    $loggers[] = '\MultiFlexi\LogToZabbix';
}

\define('EASE_LOGGER', implode('|', $loggers));
Shared::user(new Anonym());

$taskId = (int) ($argv[1] ?? 0);

if ($taskId <= 0) {
    echo json_encode(['id' => 0, 'error' => 'missing task id']);

    exit(1);
}

$row = (new \MultiFlexi\Task())->listingQuery()->where('id', $taskId)->fetch();

if (!$row) {
    echo json_encode(['id' => $taskId, 'error' => 'task not found']);

    exit(0);
}

echo json_encode(EventTasks::statusPayload($row));
