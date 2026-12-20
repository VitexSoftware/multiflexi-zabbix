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

namespace Test\MultiFlexi\Zabbix\Lld;

use MultiFlexi\Zabbix\Lld\EventTasks;
use PHPUnit\Framework\TestCase;

/**
 * Tests for the event Task LLD formatting (no DB required).
 */
class EventTasksTest extends TestCase
{
    public function testOnlyUnfulfilledEventTasksWithSomethingToAlertAboutAreDiscovered(): void
    {
        $this->assertTrue(EventTasks::isDiscoverable(self::row()));

        $this->assertFalse(EventTasks::isDiscoverable(self::row(['origin' => 'schedule'])));
        $this->assertFalse(EventTasks::isDiscoverable(self::row(['state' => 'fulfilled'])));
        $this->assertFalse(EventTasks::isDiscoverable(self::row(['attempts' => 0])));

        // A terminal Task is interesting even with a zero attempt counter.
        $this->assertTrue(EventTasks::isDiscoverable(self::row(['state' => 'failed', 'attempts' => 0])));
        $this->assertTrue(EventTasks::isDiscoverable(self::row(['state' => 'dead', 'attempts' => 0])));
    }

    public function testMacrosCarryTheTaskAndTheInvoice(): void
    {
        $macros = EventTasks::macros(self::row());

        $this->assertSame('27955', $macros['{#TASK_ID}']);
        $this->assertSame('open', $macros['{#TASK_STATE}']);
        $this->assertSame('3', $macros['{#TASK_ATTEMPTS}']);
        $this->assertSame('219', $macros['{#RUNTEMPLATE_ID}']);
        $this->assertSame('Semaphore: MCPRack provision', $macros['{#RUNTEMPLATE_NAME}']);
        $this->assertSame('VitexSoftware', $macros['{#COMPANY_NAME}']);
        $this->assertSame('2262', $macros['{#INVOICE_ID}']);
        $this->assertSame('code:AHANKA', $macros['{#ABRAFLEXI_CUSTOMER}']);
    }

    public function testMacrosSurviveBrokenContext(): void
    {
        $macros = EventTasks::macros(self::row(['context' => 'not-json']));

        $this->assertSame('', $macros['{#INVOICE_ID}']);
        $this->assertSame('', $macros['{#ABRAFLEXI_CUSTOMER}']);
    }

    public function testStatusPayloadExposesAttemptsAndState(): void
    {
        $payload = EventTasks::statusPayload(self::row([
            'state' => 'failed',
            'attempts' => 6,
            'last_error' => 'Semaphore server returned HTTP 503',
        ]));

        $this->assertSame(27955, $payload['id']);
        $this->assertSame('failed', $payload['state']);
        $this->assertSame(EventTasks::STATE_CODE_FAILED, $payload['state_code']);
        $this->assertSame(6, $payload['attempts']);
        $this->assertSame('Semaphore server returned HTTP 503', $payload['last_error']);
        $this->assertGreaterThan(0, $payload['age_seconds']);
    }

    public function testStateCodes(): void
    {
        $this->assertSame(EventTasks::STATE_CODE_OPEN, EventTasks::stateCode('open'));
        $this->assertSame(EventTasks::STATE_CODE_RUNNING, EventTasks::stateCode('running'));
        $this->assertSame(EventTasks::STATE_CODE_FAILED, EventTasks::stateCode('failed'));
        $this->assertSame(EventTasks::STATE_CODE_DEAD, EventTasks::stateCode('dead'));
        $this->assertSame(EventTasks::STATE_CODE_UNKNOWN, EventTasks::stateCode('whatever'));
    }
    /**
     * @return array<string, mixed>
     */
    private static function row(array $overrides = []): array
    {
        return array_merge([
            'id' => 27955,
            'origin' => 'event',
            'state' => 'open',
            'attempts' => 3,
            'last_error' => null,
            'next_attempt_at' => '2026-12-20 12:00:00',
            'created_at' => '2026-12-16 21:07:34',
            'context' => json_encode(['INVOICE_ID' => '2262', 'ABRAFLEXI_CUSTOMER' => 'code:AHANKA']),
            'runtemplate_id' => 219,
            'runtemplate_name' => 'Semaphore: MCPRack provision',
            'company_name' => 'VitexSoftware',
            'company_code' => 'VITEX',
            'app_name' => 'Semaphore Run',
            'app_code' => 'SEMAPHORE_RUN',
        ], $overrides);
    }
}
