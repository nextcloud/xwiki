<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Xwiki\Tests\Unit\Controller;

use OCA\Xwiki\AuditLog\Operation;
use OCA\Xwiki\Controller\SettingsController;
use OCA\Xwiki\Instance;
use OCA\Xwiki\SettingsManager;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\Http\Client\IClient;
use OCP\Http\Client\IClientService;
use OCP\Http\Client\IResponse;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\IUserManager;
use OCP\Log\Audit\CriticalActionPerformedEvent;
use OCP\Notification\IManager;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class SettingsControllerTest extends TestCase {
	/** @var IRequest&MockObject */
	private IRequest $request;
	/** @var IClientService&MockObject */
	private IClientService $clientService;
	/** @var SettingsManager&MockObject */
	private SettingsManager $settings;
	/** @var IEventDispatcher&MockObject */
	private IEventDispatcher $eventDispatcher;
	private SettingsController $controller;
	/** @var list<CriticalActionPerformedEvent> */
	private array $events = [];

	protected function setUp(): void {
		$this->request = $this->createMock(IRequest::class);
		$this->clientService = $this->createMock(IClientService::class);
		$this->settings = $this->createMock(SettingsManager::class);
		$this->eventDispatcher = $this->createMock(IEventDispatcher::class);
		$this->eventDispatcher->method('dispatchTyped')
			->willReturnCallback(function (CriticalActionPerformedEvent $event): void {
				$this->events[] = $event;
			});
		$this->controller = new SettingsController(
			'xwiki',
			'alice',
			$this->clientService,
			$this->createMock(IL10N::class),
			$this->createMock(IManager::class),
			$this->request,
			$this->createMock(IURLGenerator::class),
			$this->createMock(IUserManager::class),
			$this->settings,
			$this->eventDispatcher,
		);
	}

	public function testAddTokenLogsTokenCreated(): void {
		$this->mockParams(['i' => 'https://wiki.example.com', 'token' => 'secret']);

		$this->controller->addToken();

		$this->assertEvents([[Operation::TOKEN_CREATED, 'XWiki token was added for instance %s', ['instanceUrl' => 'https://wiki.example.com']]]);
	}

	public function testAddTokenWithoutTokenLogsNothing(): void {
		$this->mockParams(['i' => 'https://wiki.example.com', 'token' => '']);

		$this->controller->addToken();

		$this->assertEvents([]);
	}

	public function testDeleteTokenLogsTokenDeleted(): void {
		$this->mockParams(['i' => 'https://wiki.example.com']);

		$this->controller->deleteToken();

		$this->assertEvents([[Operation::TOKEN_DELETED, 'XWiki token was removed for instance %s', ['instanceUrl' => 'https://wiki.example.com']]]);
	}

	public function testOidcRedirectLogsAccountConnected(): void {
		$this->mockParams(['state' => 'abc', 'code' => 'code']);
		$this->settings->method('getFromAppJSON')
			->willReturn(['abc' => ['instance' => 'https://wiki.example.com', 'user' => 'alice']]);
		$this->settings->method('getInstance')->willReturn(new Instance('https://wiki.example.com'));
		$response = $this->createMock(IResponse::class);
		$response->method('getBody')->willReturn('{"access_token":"secret"}');
		$client = $this->createMock(IClient::class);
		$client->method('post')->willReturn($response);
		$this->clientService->method('newClient')->willReturn($client);

		$this->controller->oidcRedirect();

		$this->assertEvents([[Operation::ACCOUNT_CONNECTED, 'XWiki account was connected for instance %s', ['instanceUrl' => 'https://wiki.example.com']]]);
	}

	public function testAddInstanceLogsInstanceCreated(): void {
		$this->mockParams(['url' => 'https://wiki.example.com']);
		$this->settings->method('getFromAppJSON')->willReturn([]);

		$this->controller->addInstance();

		$this->assertEvents([[Operation::INSTANCE_CREATED, 'XWiki instance %s was added', ['instanceUrl' => 'https://wiki.example.com']]]);
	}

	public function testAddExistingInstanceLogsNothing(): void {
		$this->mockParams(['url' => 'https://wiki.example.com']);
		$this->settings->method('getFromAppJSON')->willReturn([['url' => 'https://wiki.example.com']]);

		$this->controller->addInstance();

		$this->assertEvents([]);
	}

	public function testReplaceInstanceLogsInstanceUpdated(): void {
		$this->mockParams(['oldUrl' => 'https://old.example.com', 'newUrl' => 'new.example.com']);
		$this->settings->method('getFromAppJSON')->willReturn([['url' => 'https://old.example.com']]);

		$this->controller->replaceInstance();

		$this->assertEvents([[Operation::INSTANCE_UPDATED, 'XWiki instance %s was replaced by %s', ['oldUrl' => 'https://old.example.com', 'newUrl' => 'https://new.example.com']]]);
	}

	public function testDeleteInstanceLogsInstanceDeleted(): void {
		$this->mockParams(['url' => 'https://wiki.example.com']);
		$this->settings->method('getFromAppJSON')->willReturn([['url' => 'https://wiki.example.com']]);

		$this->controller->deleteInstance();

		$this->assertEvents([[Operation::INSTANCE_DELETED, 'XWiki instance %s was removed', ['instanceUrl' => 'https://wiki.example.com']]]);
	}

	/**
	 * @param array<string, string> $params
	 */
	private function mockParams(array $params): void {
		$this->request->method('getParam')
			->willReturnCallback(static fn (string $key) => $params[$key] ?? null);
	}

	/**
	 * @param list<array{string, string, array<string, string>}> $expected
	 */
	private function assertEvents(array $expected): void {
		$this->assertCount(count($expected), $this->events);
		foreach ($expected as $i => [$operation, $message, $parameters]) {
			$event = $this->events[$i];
			$this->assertSame($message, $event->getLogMessage());
			$this->assertSame($parameters, $event->getParameters());
			if (method_exists($event, 'getOperation')) {
				$this->assertSame($operation, $event->getOperation());
			}
		}
	}
}
