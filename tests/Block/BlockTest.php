<?php

declare(strict_types=1);

use Yard\QueryBlock\Block\Block;

it('returns the configured connections for the editor', function () {
	config(['yard-query-block.connections' => [
		['from' => 'suggestion', 'meta_key' => 'suggestion_project', 'to' => 'project'],
		['from' => 'map_suggestion', 'meta_key' => 'map_suggestion_project', 'to' => 'project'],
	]]);

	expect((new Block(app()))->connections())->toBe([
		['from' => 'suggestion', 'to' => 'project', 'meta_key' => 'suggestion_project'],
		['from' => 'map_suggestion', 'to' => 'project', 'meta_key' => 'map_suggestion_project'],
	]);
});

it('skips malformed connection entries', function () {
	config(['yard-query-block.connections' => [
		['from' => 'suggestion', 'meta_key' => 'suggestion_project', 'to' => 'project'],
		['from' => 'incomplete', 'to' => 'project'],
		'nonsense',
	]]);

	expect((new Block(app()))->connections())->toBe([
		['from' => 'suggestion', 'to' => 'project', 'meta_key' => 'suggestion_project'],
	]);
});

it('returns an empty array when no connections are configured', function () {
	config(['yard-query-block.connections' => []]);

	expect((new Block(app()))->connections())->toBe([]);
});
