<?php

declare(strict_types=1);

namespace Yard\QueryBlock\Traits;

use Webmozart\Assert\Assert;

trait Helpers
{
	public function appendToBaseUrl(string $path): string
	{
		return $this->baseUrl() . $path;
	}

	/**
	 * Only scheme, host and port: the asset routes live at the domain root,
	 * while a subdirectory multisite's home URL carries a path.
	 */
	private function baseUrl(): string
	{
		$url = home_url();

		$parsed = parse_url($url);

		Assert::isArray($parsed);

		if (! isset($parsed['scheme']) || ! isset($parsed['host'])) {
			return $url;
		}

		$baseUrl = $parsed['scheme'] . '://' . $parsed['host'];

		if (isset($parsed['port'])) {
			$baseUrl .= ':' . $parsed['port'];
		}

		return $baseUrl;
	}
}
