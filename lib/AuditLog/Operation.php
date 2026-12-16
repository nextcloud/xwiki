<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Xwiki\AuditLog;

use OCP\Log\Audit\CriticalActionPerformedEvent;

/**
 * Admin audit log operations of the app.
 */
final class Operation {
	public const ACCOUNT_CONNECTED = 'xwiki.account.connected';
	public const TOKEN_CREATED = 'xwiki.token.created';
	public const TOKEN_DELETED = 'xwiki.token.deleted';
	public const INSTANCE_CREATED = 'xwiki.instance.created';
	public const INSTANCE_UPDATED = 'xwiki.instance.updated';
	public const INSTANCE_DELETED = 'xwiki.instance.deleted';

	/**
	 * Builds the audit event; the operation is attached on servers whose event supports it (Nextcloud 36+).
	 * Null parameters are logged as empty strings, as admin_audit drops entries with null parameters.
	 *
	 * @param self::* $operation
	 * @param array<string, string|int|null> $parameters named scalar parameters
	 */
	public static function event(string $operation, string $message, array $parameters = []): CriticalActionPerformedEvent {
		$parameters = array_map(static fn (string|int|null $value): string|int => $value ?? '', $parameters);
		$arguments = [$message, $parameters, false];
		if (method_exists(CriticalActionPerformedEvent::class, 'getOperation')) {
			$arguments[] = $operation;
		}
		return new CriticalActionPerformedEvent(...$arguments);
	}
}
