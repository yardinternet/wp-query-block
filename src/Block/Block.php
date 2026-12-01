<?php

declare(strict_types=1);

namespace Yard\QueryBlock\Block;

use Exception;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\View;
use WP_REST_Response;
use Yard\Data\PostData;
use Yard\QueryBlock\Query\PostQuery;

use function Yard\WordPressPackageInstaller\package_url;

class Block
{
	private const PACKAGE = 'yard/query-block';

	private const VERSION = 'v1.0.17';

	private const SCRIPT_HANDLE = 'yard-query-block-editor-script';
	private const STYLE_HANDLE = 'yard-query-block-editor-style';

	public function __construct(protected Application $app)
	{
	}

	public function register(): void
	{
		add_filter('block_categories_all', $this->addBlockCategory(...));
		add_action('rest_api_init', $this->registerSettingsRoute(...));
		add_action('admin_enqueue_scripts', $this->enqueueAssets(...));
		add_action('init', $this->registerBlock(...));
	}

	public function registerSettingsRoute(): void
	{
		register_rest_route('yard/query-block/v1', '/settings', [
			'methods' => 'GET',
			'callback' => $this->blockSettings(...),
			'permission_callback' => '__return_true',
		]);
	}

	/**
	 * Add a custom block category if it doesn't already exist.
	 *
	 * @param list<array{slug: string, title: string}> $categories
	 *
	 * @return list<array{slug: string, title: string}>
	 */
	public function addBlockCategory(array $categories): array
	{
		if (in_array('yard', array_column($categories, 'slug'))) {
			return $categories;
		}

		return array_merge($categories, [
			[
				'slug' => 'yard',
				'title' => 'Yard',
			],
		]);
	}

	/**
	 * `package_url()` returns null when the package sits outside the webroot, which
	 * means the project is missing `extra.wordpress-packages-install-dir`. Registering
	 * the handles anyway would only produce a 404 for every editor.
	 */
	public function enqueueAssets(): void
	{
		$script = package_url(self::PACKAGE, '/public/index.js');
		$style = package_url(self::PACKAGE, '/public/index.css');

		if (! $script || ! $style) {
			return;
		}

		$deps = require __DIR__.'/../../public/index.asset.php';

		wp_register_script(
			handle: self::SCRIPT_HANDLE,
			src: $script,
			deps: $deps['dependencies'],
			ver: self::VERSION,
		);

		wp_register_style(
			handle: self::STYLE_HANDLE,
			src: $style,
			ver: self::VERSION
		);
	}

	public function registerBlock(): void
	{
		register_block_type(__DIR__ . '/../../public/block.json', [
			'render_callback' => $this->renderBlock(...),
			'editor_script_handles' => [self::SCRIPT_HANDLE],
			'editor_style_handles' => [self::STYLE_HANDLE],
		]);
	}

	public function blockSettings(): WP_REST_Response
	{
		return new WP_REST_Response([
			'version' => self::VERSION,
			'templates' => $this->templates(),
			'connections' => $this->connections(),
		]);
	}

	/**
	 * @return array<array{label: string, value: string}>
	 */
	private function templates(): array
	{
		$path = resource_path('views/vendor/yard-query-block/templates');
		$files = scandir($path);
		$templates = [];

		if (false === $files) {
			return [];
		}

		foreach ($files as $file) {
			if (! str_ends_with($file, '.blade.php')) {
				continue;
			}

			$content = file_get_contents($path . '/' . $file);

			if (false === $content) {
				continue;
			}

			preg_match('/Template: (.*)\n/', $content, $matches);
			$templateName = $matches[1] ?? $file;

			$templates[] = [
				'label' => $templateName,
				'value' => str_replace('.blade.php', '', $file),
			];
		}

		return $templates;
	}

	/**
	 * @return array<string, string>
	 */
	public function connections(): array
	{
		$config = config('yard-query-block.connections', []);

		if (! is_array($config)) {
			return [];
		}

		$connections = [];

		foreach ($config as $name => $label) {
			if (is_string($name) && is_string($label)) {
				$connections[$name] = $label;
			}
		}

		return $connections;
	}

	/**
	 * @param array{} $attributes
	 */
	public function renderBlock(array $attributes): View
	{
		try {
			return $this->render($attributes);
		} catch (Exception) {
			return view('yard-query-block::error');
		}
	}

	/**
	 * @param array{} $attributes
	 */
	private function render(array $attributes): View
	{
		$attributes = BlockAttributes::from($attributes);
		$results = (new PostQuery($attributes))->get();
		$postDataCollection = PostData::collect($results);
		$view = 'yard-query-block::templates.' . $attributes->template();

		return view(view()->exists($view) ? $view : 'yard-query-block::templates.default', [
			'postDataCollection' => $postDataCollection,
			'attributes' => $attributes,
		]);
	}
}
