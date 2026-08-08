<?php
class ControllerStartupLanguagePrefixSeo extends Controller {
	private $prefixes = array();

	public function index() {
		if (!$this->config->get('module_language_prefix_seo_status')) {
			return;
		}

		$prefixes = $this->config->get('module_language_prefix_seo_prefixes');

		if (!is_array($prefixes)) {
			return;
		}

		$this->prefixes = $prefixes;
		$this->url->addRewrite($this);

		if ($this->shouldRedirectLanguageQuery()) {
			$url_data = $this->request->get;
			$route = isset($url_data['route']) ? $url_data['route'] : 'common/home';

			unset($url_data['_route_'], $url_data['route']);

			if ($route == 'product/product') {
				unset($url_data['path'], $url_data['manufacturer_id']);
			}

			$this->response->redirect($this->url->link($route, $url_data, $this->request->server['HTTPS']), 301);
		}
	}

	public function rewrite($link) {
		$url_info = parse_url(str_replace('&amp;', '&', $link));
		$data = array();

		if (isset($url_info['query'])) {
			parse_str($url_info['query'], $data);
		}

		if (!isset($data['language']) || !is_string($data['language']) || !isset($this->prefixes[$data['language']]) || $this->prefixes[$data['language']] === '') {
			return $link;
		}

		$prefix = $this->prefixes[$data['language']];

		if (!is_string($prefix) || !preg_match('/^[a-z0-9][a-z0-9-]*$/', $prefix)) {
			return $link;
		}

		unset($data['language']);

		$store_path = parse_url($this->config->get('config_url'), PHP_URL_PATH);
		$store_path = '/' . trim((string)$store_path, '/');

		if ($store_path == '/') {
			$store_path = '';
		}

		$path = isset($url_info['path']) ? $url_info['path'] : '/';

		if ($store_path && strpos($path, $store_path . '/') === 0) {
			$relative_path = substr($path, strlen($store_path));
		} else {
			$relative_path = $path;
		}

		$path = $store_path . '/' . $prefix . '/' . ltrim($relative_path, '/');

		$url = $url_info['scheme'] . '://' . $url_info['host'];

		if (isset($url_info['port'])) {
			$url .= ':' . $url_info['port'];
		}

		$url .= $path;

		if ($data) {
			$url .= '?' . str_replace('&', '&amp;', http_build_query($data));
		}

		if (isset($url_info['fragment'])) {
			$url .= '#' . $url_info['fragment'];
		}

		return $url;
	}

	private function shouldRedirectLanguageQuery() {
		if ($this->config->get('module_language_prefix_seo_detected') || !isset($this->request->get['language'])) {
			return false;
		}

		$is_ajax = isset($this->request->server['HTTP_X_REQUESTED_WITH']) && strtolower($this->request->server['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
		$accepts_html = !isset($this->request->server['HTTP_ACCEPT']) || strpos($this->request->server['HTTP_ACCEPT'], 'text/html') !== false;

		return $this->request->server['REQUEST_METHOD'] == 'GET' && !$is_ajax && $accepts_html;
	}
}
