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

namespace MultiFlexi\Zabbix\Lld;

/**
 * Formatting of event Task discovery and of the per-task availability check.
 *
 * Kept out of the entry scripts so the macros and the state mapping can be
 * tested without a database or a Zabbix agent.
 */
final class EventTasks
{
    public const STATE_CODE_OPEN = 0;
    public const STATE_CODE_RUNNING = 1;
    public const STATE_CODE_FAILED = 2;
    public const STATE_CODE_DEAD = 3;
    public const STATE_CODE_UNKNOWN = 9;

    /**
     * States a Task can be in while it is still worth watching.
     */
    private const WATCHED_STATES = ['open', 'running', 'failed', 'dead'];

    /**
     * Should this Task be discovered?
     *
     * Only event obligations that are not fulfilled: a Task with no attempt
     * yet has nothing to alert about, a terminal one is interesting even when
     * its attempt counter is zero.
     *
     * @param array<string, mixed> $row Task row with joined RunTemplate data
     */
    public static function isDiscoverable(array $row): bool
    {
        if ((string) ($row['origin'] ?? '') !== 'event') {
            return false;
        }

        $state = (string) ($row['state'] ?? '');

        if (!\in_array($state, self::WATCHED_STATES, true)) {
            return false;
        }

        return (int) ($row['attempts'] ?? 0) > 0 || \in_array($state, ['failed', 'dead'], true);
    }

    /**
     * LLD macros of one Task.
     *
     * @param array<string, mixed> $row Task row with joined RunTemplate data
     *
     * @return array<string, string>
     */
    public static function macros(array $row): array
    {
        $context = self::context($row);

        return [
            '{#TASK_ID}' => (string) ($row['id'] ?? ''),
            '{#TASK_STATE}' => (string) ($row['state'] ?? ''),
            '{#TASK_ATTEMPTS}' => (string) (int) ($row['attempts'] ?? 0),
            '{#TASK_NEXT_ATTEMPT}' => (string) ($row['next_attempt_at'] ?? ''),
            '{#RUNTEMPLATE_ID}' => (string) ($row['runtemplate_id'] ?? ''),
            '{#RUNTEMPLATE_NAME}' => (string) ($row['runtemplate_name'] ?? ''),
            '{#COMPANY_NAME}' => (string) ($row['company_name'] ?? ''),
            '{#COMPANY_CODE}' => (string) ($row['company_code'] ?? ''),
            '{#APP_NAME}' => (string) ($row['app_name'] ?? ''),
            '{#APP_CODE}' => (string) ($row['app_code'] ?? ''),
            '{#INVOICE_ID}' => (string) ($context['INVOICE_ID'] ?? $context['EVENT_RECORD_ID'] ?? ''),
            '{#ABRAFLEXI_CUSTOMER}' => (string) ($context['ABRAFLEXI_CUSTOMER'] ?? ''),
        ];
    }

    /**
     * JSON payload of the per-task check (one agent call, dependent items).
     *
     * @param array<string, mixed> $row Task row
     *
     * @return array<string, mixed>
     */
    public static function statusPayload(array $row): array
    {
        $created = strtotime((string) ($row['created_at'] ?? ''));

        return [
            'id' => (int) ($row['id'] ?? 0),
            'state' => (string) ($row['state'] ?? ''),
            'state_code' => self::stateCode((string) ($row['state'] ?? '')),
            'attempts' => (int) ($row['attempts'] ?? 0),
            'last_error' => (string) ($row['last_error'] ?? ''),
            'runtemplate_id' => (int) ($row['runtemplate_id'] ?? 0),
            'next_attempt_at' => (string) ($row['next_attempt_at'] ?? ''),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'age_seconds' => $created === false ? 0 : max(0, time() - $created),
        ];
    }

    /**
     * Numeric state used by the Zabbix value map.
     */
    public static function stateCode(string $state): int
    {
        return match ($state) {
            'open' => self::STATE_CODE_OPEN,
            'running' => self::STATE_CODE_RUNNING,
            'failed' => self::STATE_CODE_FAILED,
            'dead' => self::STATE_CODE_DEAD,
            default => self::STATE_CODE_UNKNOWN,
        };
    }

    /**
     * Decoded event context of the Task.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private static function context(array $row): array
    {
        $context = json_decode((string) ($row['context'] ?? ''), true);

        return \is_array($context) ? $context : [];
    }
}
