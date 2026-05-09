<?php

namespace Vvveb\System;

class EditorMode {
	protected static $recordsBySite = [];

	protected static $postIdLookup = [];

	protected static $generatedSite = false;

	public static function config($key = null, $default = null) {
		$config = \Vvveb\config('editor-mode', []);

		if ($key === null) {
			return $config;
		}

		return $config[$key] ?? $default;
	}

	public static function enabled() {
		return (bool)static::config('enabled', false);
	}

	public static function curatedPages() {
		$pages = static::config('curated_pages', []);

		$sort = 0;
		foreach ($pages as $key => &$page) {
			$page['key']            = $key;
			$page['slug']           = trim($page['slug'] ?? '', '/');
			$page['title']          = $page['title'] ?? ucfirst($key);
			$page['template']       = $page['template'] ?? 'index.html';
			$page['visible_in_hub'] = $page['visible_in_hub'] ?? true;
			$page['visible_in_nav'] = $page['visible_in_nav'] ?? true;
			$page['sort_order']     = $page['sort_order'] ?? $sort++;
		}

		return $pages;
	}

	public static function curatedSlugs() {
		$slugs = [];

		foreach (static::curatedPages() as $page) {
			if ($page['slug'] !== '') {
				$slugs[] = $page['slug'];
			}
		}

		return $slugs;
	}

	public static function pageByKeyOrSlug($keyOrSlug) {
		$keyOrSlug = trim((string)$keyOrSlug, '/');

		foreach (static::curatedPages() as $page) {
			if ($page['key'] === $keyOrSlug || $page['slug'] === $keyOrSlug) {
				return $page;
			}
		}

		return null;
	}

	public static function isCuratedSlug($slug) {
		if ($slug === null) {
			return false;
		}

		$slug = trim((string)$slug, '/');

		if ($slug === '') {
			return false;
		}

		foreach (static::curatedPages() as $page) {
			if ($page['slug'] === $slug) {
				return true;
			}
		}

		return false;
	}

	public static function pagePath($keyOrSlug, $language = null) {
		$page = is_array($keyOrSlug) ? $keyOrSlug : static::pageByKeyOrSlug($keyOrSlug);

		if (! $page) {
			$slug = trim((string)$keyOrSlug, '/');
		} else {
			$slug = $page['slug'];
		}

		$path = $slug ? '/' . $slug : '/';

		if ($language) {
			$path = '/' . trim($language, '/') . ($slug ? '/' . $slug : '/');
		}

		return preg_replace('#//+#', '/', $path);
	}

	public static function adminUrl($params = []) {
		$adminPath = \Vvveb\adminPath();

		if (strpos($adminPath, 'index.php') === false) {
			$adminPath .= 'index.php';
		}

		if (! $params) {
			return $adminPath;
		}

		return $adminPath . '?' . urldecode(http_build_query($params));
	}

	public static function dashboardUrl() {
		return static::adminUrl();
	}

	public static function mediaUrl() {
		return static::adminUrl(['module' => 'media/media']);
	}

	public static function siteSettingsUrl() {
		return static::adminUrl(['module' => 'settings/site']);
	}

	public static function pagesUrl() {
		return static::adminUrl(['module' => 'content/posts', 'type' => 'page']);
	}

	public static function profileUrl() {
		return static::adminUrl(['module' => 'user/user']);
	}

	public static function pageEditUrl($slug, $postId = null) {
		$params = ['module' => 'content/post', 'type' => 'page'];

		if ($postId) {
			$params['post_id'] = (int)$postId;
		} else {
			$params['slug'] = $slug;
		}

		return static::adminUrl($params);
	}

	public static function pageDesignUrl($slug, $template = null, $title = null) {
		$page = static::pageByKeyOrSlug($slug);
		$template = $template ?: ($page['template'] ?? 'index.html');
		$title = $title ?: ($page['title'] ?? ucfirst($slug));

		return static::adminUrl([
			'module'   => 'editor/editor',
			'name'     => urlencode($title),
			'url'      => static::pagePath($slug),
			'template' => $template,
		]);
	}

	public static function currentGeneratedSite() {
		if (static::$generatedSite !== false) {
			return static::$generatedSite;
		}

		if (! defined('DIR_STORAGE')) {
			return static::$generatedSite = null;
		}

		$file = DIR_STORAGE . 'current-generated-site.json';
		if (! is_file($file) || ! is_readable($file)) {
			return static::$generatedSite = null;
		}

		$data = json_decode((string)file_get_contents($file), true);
		if (! is_array($data) || empty($data['slug']) || empty($data['editorUrl'])) {
			return static::$generatedSite = null;
		}

		$data['name']           = $data['name'] ?? $data['slug'];
		$data['theme']          = $data['theme'] ?? $data['slug'];
		$data['cmsUrl']         = $data['cmsUrl'] ?? '/';
		$data['nodePreviewUrl'] = $data['nodePreviewUrl'] ?? '';

		return static::$generatedSite = $data;
	}

	public static function generatedDesignUrl() {
		$site = static::currentGeneratedSite();

		return $site['editorUrl'] ?? null;
	}

	public static function generatedLiveUrl() {
		$site = static::currentGeneratedSite();

		return $site['cmsUrl'] ?? '/';
	}

	public static function minimalAdminMenu() {
		$editUrl = static::generatedDesignUrl() ?: static::pageDesignUrl('home', 'index.html', 'Home');

		return [
			'dashboard' => [
				'name'   => 'Dashboard',
				'url'    => static::dashboardUrl(),
				'module' => 'index',
				'action' => 'index',
				'icon'   => 'icon-grid-outline',
			],
			'edit' => [
				'name'   => 'Edit website',
				'url'    => $editUrl,
				'module' => 'editor/editor',
				'action' => 'index',
				'icon'   => 'icon-color-wand-outline',
			],
			'pages' => [
				'name'   => 'Pages',
				'url'    => static::pagesUrl(),
				'module' => 'content/posts',
				'action' => 'index',
				'icon'   => 'icon-document-outline',
			],
			'medialibrary' => [
				'name'   => 'Media library',
				'url'    => static::mediaUrl(),
				'module' => 'media/media',
				'action' => 'index',
				'icon'   => 'icon-image-outline',
			],
			'settings' => [
				'name'   => 'Site settings',
				'url'    => static::siteSettingsUrl(),
				'module' => 'settings/site',
				'action' => 'index',
				'icon'   => 'icon-settings-outline',
			],
		];
	}

	public static function dashboardData($global = []) {
		$siteId  = $global['site_id'] ?? SITE_ID;
		$generated = static::currentGeneratedSite();
		$theme   = $generated['theme'] ?? Sites::getTheme($siteId);
		$records = static::curatedPageRecords($siteId);
		$pages   = [];

		if ($generated) {
			$pages[] = [
				'key'         => 'generated-home',
				'title'       => $generated['name'],
				'slug'        => '',
				'path'        => '/',
				'status'      => 'ready',
				'template'    => 'index.html',
				'updated_at'  => $generated['generatedAt'] ?? null,
				'post_id'     => null,
				'view_url'    => $generated['cmsUrl'],
				'edit_url'    => static::siteSettingsUrl(),
				'design_url'  => $generated['editorUrl'],
			];
		} else {
			foreach (static::curatedPages() as $page) {
				if (! $page['visible_in_hub']) {
					continue;
				}

				$record = $page['slug'] ? ($records[$page['slug']] ?? null) : null;
				$pages[] = [
					'key'         => $page['key'],
					'title'       => $page['title'],
					'slug'        => $page['slug'],
					'path'        => static::pagePath($page),
					'status'      => $record['status'] ?? ($page['slug'] ? 'missing' : 'ready'),
					'template'    => $record['template'] ?? $page['template'],
					'updated_at'  => $record['updated_at'] ?? null,
					'post_id'     => $record['post_id'] ?? null,
					'view_url'    => static::pagePath($page),
					'edit_url'    => $page['slug'] ? static::pageEditUrl($page['slug'], $record['post_id'] ?? null) : static::siteSettingsUrl(),
					'design_url'  => static::pageDesignUrl($page['slug'] ?: 'home', $record['template'] ?? $page['template'], $record['name'] ?? $page['title']),
				];
			}
		}

		$homepageUrl = $generated['editorUrl'] ?? static::pageDesignUrl('home', 'index.html', 'Home');

		return [
			'homepage_url'       => $homepageUrl,
			'live_site_url'      => $generated['cmsUrl'] ?? '/',
			'pages'              => $pages,
			'pages_url'          => static::pagesUrl(),
			'media_url'          => static::mediaUrl(),
			'settings_url'       => static::siteSettingsUrl(),
			'profile_url'        => static::profileUrl(),
			'theme'              => $theme,
			'active_site'        => $siteId,
			'last_backup'        => static::lastBackupTimestamp($siteId),
			'cache_clear_needed' => false,
		];
	}

	public static function curatedPageRecords($siteId) {
		if (isset(static::$recordsBySite[$siteId])) {
			return static::$recordsBySite[$siteId];
		}

		$records = [];
		$slugs   = static::curatedSlugs();

		if (! $slugs) {
			return static::$recordsBySite[$siteId] = [];
		}

		$db     = Db::getInstance();
		$sql    = 'SELECT p.post_id, p.status, p.template, p.updated_at, pc.name, pc.slug
			FROM ' . static::table('post') . ' p
			INNER JOIN ' . static::table('post_content') . ' pc ON (pc.post_id = p.post_id)
			INNER JOIN ' . static::table('post_to_site') . ' pts ON (pts.post_id = p.post_id)
			WHERE p.type = \'page\'
				AND pts.site_id = ' . (int)$siteId . '
				AND pc.slug IN (' . static::quoteList($slugs) . ')
			ORDER BY p.post_id ASC';
		$result = $db->query($sql);

		if ($result) {
			while ($row = $result->fetch_assoc()) {
				$records[$row['slug']] = $row;
				static::$postIdLookup[(int)$row['post_id']] = $row['slug'];
			}

			$result->close();
		}

		return static::$recordsBySite[$siteId] = $records;
	}

	public static function normalizePagePosts($posts, $global = []) {
		$filtered = [];
		$order    = array_flip(static::curatedSlugs());

		foreach ($posts as $post) {
			$slug = trim((string)($post['slug'] ?? ''), '/');

			if (! static::isCuratedSlug($slug)) {
				continue;
			}

			$page = static::pageByKeyOrSlug($slug);
			$post['name']          = $page['title'];
			$post['template']      = $post['template'] ?: $page['template'];
			$post['url']           = static::pageEditUrl($slug, $post['post_id'] ?? null);
			$post['edit-url']      = $post['url'];
			$post['view-url']      = static::pagePath($slug);
			$post['design-url']    = static::pageDesignUrl($slug, $post['template'], $page['title']);
			$post['duplicate-url'] = null;
			$post['delete-url']    = null;
			$post['_sort_order']   = $order[$slug] ?? 999;
			$filtered[]            = $post;
		}

		usort($filtered, function ($a, $b) {
			return ($a['_sort_order'] ?? 999) <=> ($b['_sort_order'] ?? 999);
		});

		foreach ($filtered as &$post) {
			unset($post['_sort_order']);
		}

		return $filtered;
	}

	public static function normalizePageRecord($post) {
		if (! $post) {
			return $post;
		}

		$slug = static::postSlug($post);

		if (! $slug || ! static::isCuratedSlug($slug)) {
			return $post;
		}

		$page               = static::pageByKeyOrSlug($slug);
		$post['template']   = $post['template'] ?: $page['template'];
		$post['url']        = static::pagePath($slug);
		$post['relative-url'] = static::pagePath($slug);
		$post['design_url'] = static::pageDesignUrl($slug, $post['template'], $page['title']);

		if (isset($post['post_content']) && is_array($post['post_content'])) {
			foreach ($post['post_content'] as &$content) {
				$content['url'] = static::pagePath($slug);
			}
		}

		return $post;
	}

	public static function isAllowedAdminRequest($request) {
		if (! static::enabled() || defined('CLI')) {
			return true;
		}

		$module = trim((string)($request->get['module'] ?? $request->post['module'] ?? 'index'), '/');
		$action = trim((string)($request->get['action'] ?? $request->post['action'] ?? 'index'), '/');
		$type   = trim((string)($request->get['type'] ?? $request->post['type'] ?? ''), '/');

		foreach (static::config('allowed_admin', []) as $rule) {
			if (! static::matchRule($rule['module'] ?? '', $module)) {
				continue;
			}

			if (isset($rule['actions']) && ! static::matchAny($action, $rule['actions'])) {
				continue;
			}

			if (isset($rule['types']) && $rule['types'] && ! in_array($type, $rule['types'])) {
				continue;
			}

			return static::allowModuleSpecificRequest($module, $action, $request);
		}

		return false;
	}

	protected static function allowModuleSpecificRequest($module, $action, $request) {
		if ($module === 'content/post') {
			if ($action === 'urlAutocomplete') {
				return true;
			}

			$type = $request->get['type'] ?? $request->post['type'] ?? '';
			if ($type !== 'page') {
				return false;
			}

			return static::referencesCuratedPage($request);
		}

		if ($module === 'content/revisions') {
			return static::referencesCuratedPage($request);
		}

		return true;
	}

	public static function referencesCuratedPage($request) {
		$slug = static::requestedPageSlug($request);

		if ($slug) {
			return static::isCuratedSlug($slug);
		}

		$postId = (int)($request->get['post_id'] ?? $request->post['post_id'] ?? $request->get['object_id'] ?? $request->post['object_id'] ?? 0);

		if ($postId) {
			return static::isCuratedPostId($postId);
		}

		return false;
	}

	public static function requestedPageSlug($request) {
		foreach (['slug'] as $key) {
			$slug = trim((string)($request->get[$key] ?? $request->post[$key] ?? ''), '/');
			if ($slug !== '') {
				return $slug;
			}
		}

		$content = $request->post['post_content'] ?? null;

		if (is_array($content)) {
			foreach ($content as $row) {
				$slug = trim((string)($row['slug'] ?? ''), '/');
				if ($slug !== '') {
					return $slug;
				}
			}
		}

		return null;
	}

	public static function isCuratedPostId($postId, $siteId = SITE_ID) {
		$postId = (int)$postId;

		if (! $postId) {
			return false;
		}

		if (isset(static::$postIdLookup[$postId])) {
			return true;
		}

		$db     = Db::getInstance();
		$sql    = 'SELECT pc.slug
			FROM ' . static::table('post_content') . ' pc
			INNER JOIN ' . static::table('post') . ' p ON (p.post_id = pc.post_id)
			WHERE p.post_id = ' . $postId . ' AND p.type = \'page\'
			ORDER BY pc.language_id ASC';
		$result = $db->query($sql);

		if ($result) {
			while ($row = $result->fetch_assoc()) {
				if (static::isCuratedSlug($row['slug'])) {
					static::$postIdLookup[$postId] = $row['slug'];
					$result->close();

					return true;
				}
			}

			$result->close();
		}

		return false;
	}

	public static function shouldRedirectBlockedAdminRequest($request) {
		return ($request->getMethod() === 'get') && ! $request->isAjax();
	}

	public static function lastBackupTimestamp($siteId) {
		$theme = Sites::getTheme($siteId);

		if (! $theme) {
			return null;
		}

		$backupDir = DIR_THEMES . $theme . DS . 'backup' . DS;
		$files     = glob($backupDir . '*.html') ?: [];

		if (! $files) {
			return null;
		}

		usort($files, function ($a, $b) {
			return filemtime($b) <=> filemtime($a);
		});

		return date('Y-m-d H:i:s', filemtime($files[0]));
	}

	public static function runCleanup($siteId, $mode = 'existing', $apply = false) {
		$siteId = (int)$siteId;
		$report = [
			'mode'                        => $mode,
			'site_id'                     => $siteId,
			'deleted_demo_posts'          => [],
			'deleted_demo_pages'          => [],
			'deleted_demo_products'       => [],
			'deleted_demo_menu_items'     => [],
			'preserved_non_registry_pages'=> [],
			'missing_curated_pages'       => [],
			'normalized_templates'        => [],
			'blocked_template_references' => static::scanThemeForBlockedReferences($siteId),
		];

		$pages    = static::fetchPostsByType($siteId, 'page');
		$posts    = static::fetchPostsByType($siteId, 'post');
		$products = static::fetchProducts($siteId);
		$menus    = static::fetchMenuItems();

		$curated = static::curatedPages();
		$curatedSlugs = static::curatedSlugs();

		foreach ($curated as $page) {
			if (! $page['slug']) {
				continue;
			}

			if (! isset($pages[$page['slug']])) {
				$report['missing_curated_pages'][] = $page['slug'];
			}
		}

		$removablePageSlugs = ['pricing', 'shipping-delivery', 'terms-conditions', 'marketplace'];

		foreach ($pages as $slug => $page) {
			if (in_array($slug, $curatedSlugs)) {
				$curatedPage = static::pageByKeyOrSlug($slug);

				if (($page['template'] ?? '') !== ($curatedPage['template'] ?? '')) {
					$report['normalized_templates'][] = [
						'post_id'      => $page['post_id'],
						'slug'         => $slug,
						'from'         => $page['template'],
						'to'           => $curatedPage['template'] ?? '',
					];

					if ($apply) {
						static::updatePostTemplate($page['post_id'], $curatedPage['template'] ?? '');
					}
				}

				continue;
			}

			if (in_array($slug, $removablePageSlugs)) {
				$report['deleted_demo_pages'][] = ['post_id' => $page['post_id'], 'slug' => $slug];
			} else {
				$report['preserved_non_registry_pages'][] = ['post_id' => $page['post_id'], 'slug' => $slug, 'name' => $page['name']];
			}
		}

		foreach ($posts as $slug => $post) {
			if (strpos((string)($post['image'] ?? ''), 'demo/posts/') === 0) {
				$report['deleted_demo_posts'][] = ['post_id' => $post['post_id'], 'slug' => $slug];
			}
		}

		foreach ($products as $product) {
			$slug  = $product['slug'] ?? '';
			$image = $product['image'] ?? '';

			if (($mode === 'fresh') || strpos($slug, 'product-') === 0 || strpos($image, 'demo/') === 0) {
				$report['deleted_demo_products'][] = ['product_id' => $product['product_id'], 'slug' => $slug];
			}
		}

		$blockedMenuUrls = [
			'/shop', '/blog', '/brand', '/vendor', '/user', '/user/order-tracking', '/user/wishlist',
			'/user/orders', '/user/return-form', '/cart/compare', '/page/pricing',
			'/page/shipping-delivery', '/page/terms-conditions', '/page/marketplace',
		];

		foreach ($menus as $menuItem) {
			if (in_array($menuItem['url'], $blockedMenuUrls) || in_array($menuItem['type'], ['shop', 'blog'])) {
				$report['deleted_demo_menu_items'][] = [
					'menu_item_id' => $menuItem['menu_item_id'],
					'url'          => $menuItem['url'],
					'type'         => $menuItem['type'],
				];
			}
		}

		if ($apply) {
			static::deletePosts(array_column($report['deleted_demo_pages'], 'post_id'));
			static::deletePosts(array_column($report['deleted_demo_posts'], 'post_id'));
			static::deleteProducts(array_column($report['deleted_demo_products'], 'product_id'));
			static::deleteMenuItems(array_column($report['deleted_demo_menu_items'], 'menu_item_id'));
			static::clearCaches();
		}

		return $report;
	}

	protected static function fetchPostsByType($siteId, $type) {
		$db     = Db::getInstance();
		$rows   = [];
		$sql    = 'SELECT p.post_id, p.type, p.template, p.status, p.image, p.updated_at, pc.slug, pc.name
			FROM ' . static::table('post') . ' p
			INNER JOIN ' . static::table('post_content') . ' pc ON (pc.post_id = p.post_id)
			INNER JOIN ' . static::table('post_to_site') . ' pts ON (pts.post_id = p.post_id)
			WHERE p.type = ' . static::quote($type) . ' AND pts.site_id = ' . (int)$siteId . '
			ORDER BY p.post_id ASC';
		$result = $db->query($sql);

		if ($result) {
			while ($row = $result->fetch_assoc()) {
				$rows[$row['slug']] = $row;
			}

			$result->close();
		}

		return $rows;
	}

	protected static function fetchProducts($siteId) {
		$db     = Db::getInstance();
		$rows   = [];
		$sql    = 'SELECT p.product_id, p.image, pc.slug, pc.name
			FROM ' . static::table('product') . ' p
			INNER JOIN ' . static::table('product_content') . ' pc ON (pc.product_id = p.product_id)
			INNER JOIN ' . static::table('product_to_site') . ' pts ON (pts.product_id = p.product_id)
			WHERE pts.site_id = ' . (int)$siteId . '
			ORDER BY p.product_id ASC';
		$result = $db->query($sql);

		if ($result) {
			while ($row = $result->fetch_assoc()) {
				$rows[] = $row;
			}

			$result->close();
		}

		return $rows;
	}

	protected static function fetchMenuItems() {
		$db     = Db::getInstance();
		$rows   = [];
		$sql    = 'SELECT menu_item_id, parent_id, type, url
			FROM ' . static::table('menu_item') . '
			ORDER BY menu_item_id ASC';
		$result = $db->query($sql);

		if ($result) {
			while ($row = $result->fetch_assoc()) {
				$rows[] = $row;
			}

			$result->close();
		}

		return $rows;
	}

	protected static function updatePostTemplate($postId, $template) {
		$db = Db::getInstance();

		return $db->query('UPDATE ' . static::table('post') . ' SET template = ' . static::quote($template) . ' WHERE post_id = ' . (int)$postId);
	}

	protected static function deletePosts($postIds) {
		$postIds = static::intList($postIds);

		if (! $postIds) {
			return;
		}

		$db = Db::getInstance();
		$in = implode(',', $postIds);

		foreach ([
			'post_content_revision', 'post_content_meta', 'post_content', 'post_meta',
			'post_field_value', 'post_to_taxonomy_item', 'post_to_menu', 'post_to_site', 'comment',
		] as $table) {
			$db->query('DELETE FROM ' . static::table($table) . ' WHERE post_id IN (' . $in . ')');
		}

		$db->query('DELETE FROM ' . static::table('post') . ' WHERE post_id IN (' . $in . ')');
	}

	protected static function deleteProducts($productIds) {
		$productIds = static::intList($productIds);

		if (! $productIds) {
			return;
		}

		$db = Db::getInstance();
		$in = implode(',', $productIds);

		foreach ([
			'product_content_revision', 'product_content_meta', 'product_content', 'product_meta',
			'product_image', 'product_discount', 'product_points', 'product_promotion',
			'product_question', 'product_related', 'product_review_media', 'product_review',
			'product_reward', 'product_to_site', 'product_to_taxonomy_item', 'product_variant',
			'product_to_digital_asset',
		] as $table) {
			if (static::tableExists($table)) {
				$db->query('DELETE FROM ' . static::table($table) . ' WHERE product_id IN (' . $in . ')');
			}
		}

		$db->query('DELETE FROM ' . static::table('product') . ' WHERE product_id IN (' . $in . ')');
	}

	protected static function deleteMenuItems($menuItemIds) {
		$menuItemIds = static::intList($menuItemIds);

		if (! $menuItemIds) {
			return;
		}

		$allItems = static::fetchMenuItems();
		$queue    = $menuItemIds;
		$delete   = array_fill_keys($menuItemIds, true);

		while ($queue) {
			$current = array_shift($queue);

			foreach ($allItems as $item) {
				if ((int)$item['parent_id'] === (int)$current && ! isset($delete[$item['menu_item_id']])) {
					$delete[$item['menu_item_id']] = true;
					$queue[] = $item['menu_item_id'];
				}
			}
		}

		$db = Db::getInstance();
		$in = implode(',', array_keys($delete));

		foreach (['menu_item_content', 'menu_item_meta'] as $table) {
			if (static::tableExists($table)) {
				$db->query('DELETE FROM ' . static::table($table) . ' WHERE menu_item_id IN (' . $in . ')');
			}
		}

		$db->query('DELETE FROM ' . static::table('menu_item') . ' WHERE menu_item_id IN (' . $in . ')');
	}

	protected static function scanThemeForBlockedReferences($siteId) {
		$theme = Sites::getTheme($siteId);

		if (! $theme) {
			return [];
		}

		$files    = glob(DIR_THEMES . $theme . DS . '*.html') ?: [];
		$findings = [];
		$tokens   = ['/shop', '/blog', '/cart', '/checkout', 'data-v-menu', 'data-v-component-products'];

		foreach ($files as $file) {
			$content = @file_get_contents($file);
			$matched = [];

			if (! is_string($content)) {
				continue;
			}

			foreach ($tokens as $token) {
				if (strpos($content, $token) !== false) {
					$matched[] = $token;
				}
			}

			if ($matched) {
				$findings[] = [
					'file'   => basename($file),
					'tokens' => $matched,
				];
			}
		}

		return $findings;
	}

	public static function clearCaches() {
		CacheManager::clearObjectCache('admin-menu');
		CacheManager::clearObjectCache('routes');
		CacheManager::clearObjectCache('component', 'notifications');
		CacheManager::clearCompiledFiles('admin');
		CacheManager::clearCompiledFiles('app');
		CacheManager::clearPageCache();
		static::$recordsBySite = [];
		static::$postIdLookup  = [];
		static::$generatedSite = false;
	}

	protected static function postSlug($post) {
		if (isset($post['slug']) && $post['slug']) {
			return trim((string)$post['slug'], '/');
		}

		if (isset($post['post_content']) && is_array($post['post_content'])) {
			foreach ($post['post_content'] as $content) {
				$slug = trim((string)($content['slug'] ?? ''), '/');
				if ($slug !== '') {
					return $slug;
				}
			}
		}

		return null;
	}

	protected static function matchRule($pattern, $value) {
		if ($pattern === $value) {
			return true;
		}

		if (substr($pattern, -2) === '/*') {
			return strpos($value, substr($pattern, 0, -1)) === 0;
		}

		return false;
	}

	protected static function matchAny($value, $patterns) {
		foreach ($patterns as $pattern) {
			if (static::matchRule($pattern, $value) || $pattern === $value) {
				return true;
			}
		}

		return false;
	}

	protected static function table($name) {
		$db = Db::getInstance();

		return ($db->prefix ?? '') . $name;
	}

	protected static function tableExists($name) {
		static $tables = null;

		if ($tables === null) {
			$db = Db::getInstance();
			$tables = array_flip($db->getTableNames() ?: []);
		}

		return isset($tables[static::table($name)]);
	}

	protected static function quote($value) {
		$db = Db::getInstance();

		if ($value === null) {
			return 'NULL';
		}

		if (method_exists($db, 'connect')) {
			$db->connect();
		}

		return '\'' . $db->escape($value) . '\'';
	}

	protected static function quoteList($values) {
		return implode(',', array_map([__CLASS__, 'quote'], $values));
	}

	protected static function intList($values) {
		$values = array_map('intval', (array)$values);
		$values = array_values(array_filter($values));

		return array_values(array_unique($values));
	}
}
