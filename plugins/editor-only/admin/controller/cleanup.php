<?php

namespace Vvveb\Plugins\EditorOnly\Controller;

use Vvveb\Controller\Base;
use Vvveb\System\EditorMode;

class Cleanup extends Base {
	protected function output($data) {
		$this->response->setType('json');
		$this->response->output($data);
	}

	public function index() {
		return $this->report();
	}

	public function report() {
		$siteId = (int)($this->request->get['site_id'] ?? $this->request->post['site_id'] ?? $this->global['site_id'] ?? SITE_ID);

		return $this->output(EditorMode::runCleanup($siteId, 'existing', false));
	}

	public function apply() {
		$siteId = (int)($this->request->get['site_id'] ?? $this->request->post['site_id'] ?? $this->global['site_id'] ?? SITE_ID);
		$mode   = $this->request->get['mode'] ?? $this->request->post['mode'] ?? 'existing';

		return $this->output(EditorMode::runCleanup($siteId, $mode, true));
	}
}
