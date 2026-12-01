<?php

declare(strict_types=1);

namespace Yard\QueryBlock\Traits;

/**
 * Resolved before the global function, so the tests can set the home URL
 * without a WordPress runtime.
 */
function home_url(): string
{
	return $GLOBALS['test_home_url'];
}

namespace Yard\QueryBlock\Tests\Traits;

use Yard\QueryBlock\Traits\Helpers;

beforeEach(function () {
	$this->class = new class() {
		use Helpers;
	};
});

it('can create a url', function () {
	$path = '/test/path';

	$GLOBALS['test_home_url'] = 'https://example.com';

	$url = $this->class->appendToBaseUrl($path);

	expect($url)->toBe('https://example.com/test/path');
});

it('uses the host of the current site', function () {
	$path = '/test/path';

	$GLOBALS['test_home_url'] = 'https://subsite.example.com';

	$url = $this->class->appendToBaseUrl($path);

	expect($url)->toBe('https://subsite.example.com/test/path');
});

it('removes path from the home url', function () {
	$path = '/test/path';

	$GLOBALS['test_home_url'] = 'https://example.com/subsite-1/';

	$url = $this->class->appendToBaseUrl($path);

	expect($url)->toBe('https://example.com/test/path');
});

it('keeps the port if provided', function () {
	$path = '/test/path';

	$GLOBALS['test_home_url'] = 'https://example.com:8080';

	$url = $this->class->appendToBaseUrl($path);

	expect($url)->toBe('https://example.com:8080/test/path');
});

it('it does not fail when url is invalid', function () {
	$path = '/test/path';

	$GLOBALS['test_home_url'] = 'not-a-url';

	expect($this->class->appendToBaseUrl($path))->toBe('not-a-url/test/path');
});
