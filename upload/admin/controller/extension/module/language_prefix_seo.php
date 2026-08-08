<?php
class ControllerExtensionModuleLanguagePrefixSeo extends Controller {
	private $error = array();

	public function index() {
		$this->load->language('extension/module/language_prefix_seo');
		$this->document->setTitle($this->language->get('heading_title'));
		$this->load->model('setting/setting');
		$this->load->model('localisation/language');

		if ($this->request->server['REQUEST_METHOD'] == 'POST') {
			$this->normalizePrefixes();

			if ($this->validate()) {
				$this->model_setting_setting->editSetting('module_language_prefix_seo', $this->request->post);
				$this->session->data['success'] = $this->language->get('text_success');
				$this->response->redirect($this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true));
			}
		}

		$data['error_warning'] = isset($this->error['warning']) ? $this->error['warning'] : '';
		$data['error_prefixes'] = isset($this->error['prefixes']) ? $this->error['prefixes'] : array();
		$data['dependency_warning'] = is_file(DIR_CATALOG . 'controller/startup/language_url.php') ? '' : $this->language->get('error_dependency');

		$data['breadcrumbs'] = array(
			array('text' => $this->language->get('text_home'), 'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)),
			array('text' => $this->language->get('text_extension'), 'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true)),
			array('text' => $this->language->get('heading_title'), 'href' => $this->url->link('extension/module/language_prefix_seo', 'user_token=' . $this->session->data['user_token'], true))
		);

		$data['action'] = $this->url->link('extension/module/language_prefix_seo', 'user_token=' . $this->session->data['user_token'], true);
		$data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true);

		if (isset($this->request->post['module_language_prefix_seo_status'])) {
			$data['module_language_prefix_seo_status'] = $this->request->post['module_language_prefix_seo_status'];
		} else {
			$data['module_language_prefix_seo_status'] = $this->config->get('module_language_prefix_seo_status');
		}

		if (isset($this->request->post['module_language_prefix_seo_prefixes'])) {
			$data['module_language_prefix_seo_prefixes'] = $this->request->post['module_language_prefix_seo_prefixes'];
		} else {
			$data['module_language_prefix_seo_prefixes'] = $this->config->get('module_language_prefix_seo_prefixes');
		}

		if (!is_array($data['module_language_prefix_seo_prefixes'])) {
			$data['module_language_prefix_seo_prefixes'] = array();
		}

		$data['languages'] = $this->model_localisation_language->getLanguages();
		$data['default_language'] = $this->config->get('config_language');
		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/module/language_prefix_seo', $data));
	}

	public function install() {
		$this->load->model('setting/setting');
		$this->load->model('localisation/language');

		$prefixes = array();

		foreach ($this->model_localisation_language->getLanguages() as $language) {
			if ($language['code'] == $this->config->get('config_language')) {
				$prefixes[$language['code']] = '';
			} else {
				$code_parts = explode('-', strtolower(str_replace('_', '-', $language['code'])));
				$prefixes[$language['code']] = preg_replace('/[^a-z0-9-]/', '', $code_parts[0]);
			}
		}

		$this->model_setting_setting->editSetting('module_language_prefix_seo', array(
			'module_language_prefix_seo_status'   => 0,
			'module_language_prefix_seo_prefixes' => $prefixes
		));
	}

	public function uninstall() {
		$this->load->model('setting/setting');
		$this->model_setting_setting->deleteSetting('module_language_prefix_seo');
	}

	protected function validate() {
		if (!$this->user->hasPermission('modify', 'extension/module/language_prefix_seo')) {
			$this->error['warning'] = $this->language->get('error_permission');
		}

		if (!empty($this->request->post['module_language_prefix_seo_status']) && !is_file(DIR_CATALOG . 'controller/startup/language_url.php')) {
			$this->error['warning'] = $this->language->get('error_dependency');
		}

		$prefixes = isset($this->request->post['module_language_prefix_seo_prefixes']) ? $this->request->post['module_language_prefix_seo_prefixes'] : array();
		$languages = $this->model_localisation_language->getLanguages();
		$used = array();

		foreach ($languages as $language) {
			$code = $language['code'];
			$prefix = isset($prefixes[$code]) ? $prefixes[$code] : '';

			if ($code == $this->config->get('config_language')) {
				continue;
			}

			if (!$language['status'] && $prefix === '') {
				continue;
			}

			if (!preg_match('/^[a-z0-9][a-z0-9-]*$/', $prefix)) {
				$this->error['prefixes'][$code] = $this->language->get('error_prefix');
				continue;
			}

			if (isset($used[$prefix])) {
				$this->error['prefixes'][$code] = $this->language->get('error_duplicate');
				continue;
			}

			$query = $this->db->query("SELECT seo_url_id FROM " . DB_PREFIX . "seo_url WHERE store_id = '0' AND keyword = '" . $this->db->escape($prefix) . "' LIMIT 1");

			if ($query->num_rows) {
				$this->error['prefixes'][$code] = $this->language->get('error_collision');
			}

			$used[$prefix] = $code;
		}

		return !$this->error;
	}

	private function normalizePrefixes() {
		if (!isset($this->request->post['module_language_prefix_seo_prefixes']) || !is_array($this->request->post['module_language_prefix_seo_prefixes'])) {
			$this->request->post['module_language_prefix_seo_prefixes'] = array();
		}

		foreach ($this->request->post['module_language_prefix_seo_prefixes'] as $code => $prefix) {
			$this->request->post['module_language_prefix_seo_prefixes'][$code] = is_string($prefix) ? strtolower(trim($prefix)) : '';
		}

		$this->request->post['module_language_prefix_seo_prefixes'][$this->config->get('config_language')] = '';
	}
}
