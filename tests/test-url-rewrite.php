<?php
class Controller {
	public $config;
}

class TestConfig {
	private $values;

	public function __construct($values) {
		$this->values = $values;
	}

	public function get($key) {
		return isset($this->values[$key]) ? $this->values[$key] : null;
	}
}

require dirname(__DIR__) . '/upload/catalog/controller/startup/language_prefix_seo.php';

function createController($store_url) {
	$controller = new ControllerStartupLanguagePrefixSeo();
	$controller->config = new TestConfig(array('config_url' => $store_url));

	$property = new ReflectionProperty($controller, 'prefixes');
	$property->setAccessible(true);
	$property->setValue($controller, array(
		'lv-lv' => '',
		'en-gb' => 'en',
		'ru-ru' => 'ru'
	));

	return $controller;
}

$root = createController('https://shop.test/');
$subdirectory = createController('https://shop.test/store/');

$cases = array(
	'root product' => array($root, 'https://shop.test/product?language=ru-ru', 'https://shop.test/ru/product'),
	'root home' => array($root, 'https://shop.test/?language=en-gb', 'https://shop.test/en/'),
	'query preserved' => array($root, 'https://shop.test/category?page=2&language=ru-ru', 'https://shop.test/ru/category?page=2'),
	'fragment preserved' => array($root, 'https://shop.test/brands?language=en-gb#K', 'https://shop.test/en/brands#K'),
	'default unchanged' => array($root, 'https://shop.test/product', 'https://shop.test/product'),
	'subdirectory product' => array($subdirectory, 'https://shop.test/store/product?language=ru-ru', 'https://shop.test/store/ru/product'),
	'subdirectory home' => array($subdirectory, 'https://shop.test/store/?language=en-gb', 'https://shop.test/store/en/')
);

foreach ($cases as $name => $case) {
	$actual = str_replace('&amp;', '&', $case[0]->rewrite($case[1]));

	if ($actual !== $case[2]) {
		fwrite(STDERR, $name . " failed\nExpected: " . $case[2] . "\nActual:   " . $actual . "\n");
		exit(1);
	}
}

echo "Language prefix URL cases passed\n";
