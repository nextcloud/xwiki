<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Xwiki\Tests\Unit\AuditLog;

use OCA\Xwiki\AuditLog\Operation;
use OCP\Log\Audit\CriticalActionPerformedEvent;
use PHPUnit\Framework\TestCase;

class OperationTest extends TestCase {
	public function testOperationIdsMatchServerFormat(): void {
		foreach ((new \ReflectionClass(Operation::class))->getConstants() as $operation) {
			$this->assertMatchesRegularExpression('/^[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*$/', $operation);
		}
	}

	public function testEventCarriesMessageParametersAndOperation(): void {
		$event = Operation::event(Operation::INSTANCE_CREATED, 'Message %s', ['instanceUrl' => 'https://wiki.example.com']);

		$this->assertSame('Message %s', $event->getLogMessage());
		$this->assertSame(['instanceUrl' => 'https://wiki.example.com'], $event->getParameters());
		$this->assertFalse($event->getObfuscateParameters());
		$this->assertOperation(Operation::INSTANCE_CREATED, $event);
	}

	public function testNullParameterBecomesEmptyString(): void {
		$event = Operation::event(Operation::INSTANCE_DELETED, 'Message %s', ['instanceUrl' => null]);

		$this->assertSame(['instanceUrl' => ''], $event->getParameters());
	}

	private function assertOperation(string $operation, CriticalActionPerformedEvent $event): void {
		if (method_exists($event, 'getOperation')) {
			$this->assertSame($operation, $event->getOperation());
		}
	}
}
