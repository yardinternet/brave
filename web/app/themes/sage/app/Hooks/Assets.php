<?php

declare(strict_types=1);

namespace App\Hooks;

use Illuminate\Support\Facades\Vite;
use Yard\Hook\Action;
use Yard\Hook\Filter;

class Assets
{
	#[Action('wp_head', 99)]
	public function registerFrontendAssets(): void
	{
		Vite::useHotFile(get_parent_theme_file_path('public/hot'));

		echo Vite::withEntryPoints([
			'web/app/themes/' . get_stylesheet() . '/resources/styles/frontend.css',
			'web/app/themes/' . get_stylesheet() . '/resources/scripts/frontend/frontend.js',
		])->toHtml();
	}

	#[Action('enqueue_block_editor_assets')]
	public function registerBlockEditorDependencies(): void
	{
		$dependencies = json_decode(Vite::content('editor.deps.json'));

		foreach ($dependencies as $dependency) {
			if (! wp_script_is($dependency)) {
				wp_enqueue_script($dependency);
			}
		}
	}

	/**
	 * After core's import map (priority 9): browsers that don't merge import maps,
	 * like Safari, ignore one printed after a module or modulepreload.
	 */
	#[Action('admin_print_footer_scripts', 20)]
	public function registerBlockEditorAssets(): void
	{
		if (! get_current_screen()?->is_block_editor()) {
			return;
		}

		Vite::useHotFile(get_parent_theme_file_path('public/hot'));

		echo Vite::withEntryPoints([
			'web/app/themes/'. get_stylesheet() . '/resources/scripts/editor/editor.js',
			'web/app/themes/'. get_stylesheet() . '/resources/styles/editor-ui.css',
		])->toHtml();
	}

	/**
	 * Inject editor.css into the block editor canvas iframe.
	 */
	#[Filter('block_editor_settings_all')]
	public function injectEditorStyles($settings)
	{
		Vite::useHotFile(get_parent_theme_file_path('public/hot'));

		$style = Vite::asset('web/app/themes/'. get_stylesheet() . '/resources/styles/editor.css');

		$settings['styles'][] = [
			'css' => "@import url('{$style}')",
		];

		return $settings;
	}

	/**
	 * This hook fires both in the editor and on the front end of your site.
	 */
	#[Action('enqueue_block_assets')]
	public function registerBlockAssets(): void
	{
		wp_enqueue_script('fontawesome', config('app.fontawesome.url'), [], null, true);
	}

	/**
	 * Load Google Fonts.
	 */
	#[Action('admin_head')]
	#[Action('wp_head')]
	public function registerGoogleFontsFrontend(): void
	{
		echo app(\Spatie\GoogleFonts\GoogleFonts::class)->load(['nonce' => csp_nonce()])->toHtml();
	}

	/**
	 * @see https://make.wordpress.org/core/2021/07/01/block-styles-loading-enhancements-in-wordpress-5-8/
	 */
	#[Action('should_load_separate_core_block_assets')]
	public function loadSeparateCoreBlockAssets(): bool
	{
		return true;
	}

	#[Action('admin_head')]
	public function addGlobalsToEditorWindowObject(): void
	{
		if (! get_current_screen()?->is_block_editor()) {
			return;
		}

		wp_print_inline_script_tag(
			'window.theme = Object.assign({}, window.theme || {}, ' . wp_json_encode([
				'currentPostType' => get_post_type(),
				'gutenbergConfig' => config('gutenberg', []),
			], JSON_UNESCAPED_UNICODE) . ');'
		);
	}
}
