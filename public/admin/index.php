<?php

/**
 * Vvveb
 *
 * Copyright (C) 2022  Ziadin Givan
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 *
 */

$PUBLIC_PATH       = '/';
$PUBLIC_THEME_PATH = '/admin/';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && empty($_GET)) {
	$manifestPath = __DIR__ . '/../../storage/current-generated-site.json';

	if (is_readable($manifestPath)) {
		$manifest = json_decode((string)file_get_contents($manifestPath), true);

		if (is_array($manifest) && ! empty($manifest['slug'])) {
			$origin = getenv('GENERATOR_ORIGIN') ?: null;

			if (! $origin && ! empty($manifest['nodePreviewUrl'])) {
				$parts = parse_url($manifest['nodePreviewUrl']);
				if (! empty($parts['scheme']) && ! empty($parts['host'])) {
					$origin = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
				}
			}

			$origin = rtrim($origin ?: 'http://localhost:3001', '/');
			header('Location: ' . $origin . '/dashboard/?slug=' . rawurlencode($manifest['slug']), true, 302);
			exit;
		}
	}
}

include __DIR__ . '/../../admin/index.php';
