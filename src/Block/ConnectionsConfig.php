<?php

declare(strict_types=1);

namespace Yard\QueryBlock\Block;

/**
 * Single reader for `yard-query-block.connections`, so the editor's settings
 * endpoint and the query cannot disagree about the configured shape.
 */
final class ConnectionsConfig
{
	/**
	 * @return list<array{
	 *	 from: string,
	 *	 to: string,
	 *	 meta_key: string,
	 * }>
	 */
	public static function all(): array
	{
		$config = config('yard-query-block.connections', []);

		if (! is_array($config)) {
			return [];
		}

		$connections = [];

		foreach ($config as $connection) {
			if (! is_array($connection)) {
				continue;
			}

			$from = $connection['from'] ?? null;
			$to = $connection['to'] ?? null;
			$metaKey = $connection['meta_key'] ?? null;

			if (! is_string($from) || ! is_string($to) || ! is_string($metaKey)) {
				continue;
			}

			$connections[] = ['from' => $from, 'to' => $to, 'meta_key' => $metaKey];
		}

		return $connections;
	}
}
