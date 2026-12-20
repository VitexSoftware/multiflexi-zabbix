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

\define('APP_NAME', 'MultiFlexi LLD Event Tasks');

require_once '../vendor/autoload.php';
Shared::init(['DB_CONNECTION', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'], '../.env');
$loggers = ['syslog', '\MultiFlexi\LogToSQL'];

if (Shared::cfg('ZABBIX_SERVER') && Shared::cfg('ZABBIX_HOST') && class_exists('\MultiFlexi\LogToZabbix')) {
    $loggers[] = '\MultiFlexi\LogToZabbix';
}

\define('EASE_LOGGER', implode('|', $loggers));
Shared::user(new Anonym());

$sql = <<<'SQL'
    SELECT t.id, t.origin, t.state, t.attempts, t.last_error, t.next_attempt_at, t.created_at, t.context,
           rt.id AS runtemplate_id, rt.name AS runtemplate_name,
           c.name AS company_name, c.slug AS company_code,
           a.name AS app_name, a.code AS app_code
      FROM task t
      JOIN runtemplate rt ON rt.id = t.runtemplate_id
      JOIN company c ON c.id = rt.company_id
      JOIN apps a ON a.id = rt.app_id
     WHERE t.origin = 'event'
       AND t.state IN ('open', 'running', 'failed', 'dead')
     ORDER BY t.id
    SQL;

$lldData = [];

foreach ((new \MultiFlexi\Task())->getPdo()->query($sql) as $row) {
    if (EventTasks::isDiscoverable($row)) {
        $lldData[] = EventTasks::macros($row);
    }
}

echo json_encode($lldData, \JSON_PRETTY_PRINT);
