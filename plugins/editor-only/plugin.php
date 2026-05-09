<?php

/*
Name: Editor Only
Slug: editor-only
Category: tools
Url: https://www.vvveb.com
Description: Restrict VvvebCMS to a curated editor-only workflow.
Author: OpenAI
Version: 0.1
Thumb: editor-only.svg
Author url: https://www.vvveb.com
*/

use Vvveb\System\EditorMode;
use Vvveb\System\Event;

if (! defined('V_VERSION')) {
	die('Invalid request!');
}

class EditorOnlyPlugin {
	public function __construct() {
		if (! EditorMode::enabled()) {
			return;
		}

		if (APP === 'admin') {
			$this->admin();
		} elseif (APP === 'app') {
			$this->app();
		}

		Event::on('Vvveb\System\Extensions\Plugins', 'setup', __CLASS__, function ($pluginName, $siteId) {
			if ($pluginName === 'editor-only') {
				EditorMode::clearCaches();
			}

			return [$pluginName, $siteId];
		});
	}

	protected function admin() {
		Event::on('Vvveb\Controller\Base', 'init-menu', __CLASS__, function ($menu) {
			return [EditorMode::minimalAdminMenu()];
		});

		Event::on('Vvveb\Component\Notifications', 'results', __CLASS__, function ($results) {
			$results['menu'] = [];
			$results['notifications'] = [];

			return [$results];
		});
	}

	protected function app() {
		Event::on('Vvveb\System\Routes', 'init', __CLASS__, function ($routes) {
			foreach (EditorMode::config('denied_public_routes', []) as $route) {
				unset($routes[$route]);
			}

			foreach (EditorMode::curatedPages() as $page) {
				if (! $page['slug']) {
					continue;
				}

				$route = '/' . $page['slug'];
				$routes[$route] = [
					'module' => 'content/page/index',
					'slug'   => $page['slug'],
					'edit'   => '?module=content/post&slug=' . $page['slug'] . '&type=page',
				];

				$routes['/{language{2,3}}' . $route] = [
					'module'   => 'content/page/index',
					'slug'     => $page['slug'],
					'language' => '{language}',
					'edit'     => '?module=content/post&slug=' . $page['slug'] . '&type=page',
				];
			}

			return [$routes];
		});
	}
}

new EditorOnlyPlugin();
