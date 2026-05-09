<?php

return [
	'default'     => getenv('DB_ENGINE') ?: 'mysqli',
	'connections' => [
		'mysqli' => [
			'engine'   => 'mysqli',
			'host'     => getenv('DB_HOST') ?: 'db',
			'database' => getenv('DB_DATABASE') ?: 'vvveb',
			'user'     => getenv('DB_USER') ?: 'vvveb',
			'password' => getenv('DB_PASSWORD') ?: 'vvveb',
			'port'     => getenv('DB_PORT') ?: null,
			'prefix'   => '',
		],
	],
];
