<?php namespace App\Service\Sfb;

/**
 * Languages / work types / book types / categories come from MyLibNomenclatures.ini.
 * Labels come from the live Chitanka texts.json, with the ini list as fallback.
 */
class NomenclatureLoader {

	const LABELS_CACHE_TTL = 3600;

	private $iniPath;
	private $chitankaUrl;
	private $labelsCacheFile;
	private $cache;

	public function __construct(string $sfbNomenclaturesIni, string $chitankaUrl, string $labelsCacheFile) {
		$this->iniPath = $sfbNomenclaturesIni;
		$this->chitankaUrl = $chitankaUrl;
		$this->labelsCacheFile = $labelsCacheFile;
	}

	public function all(): array {
		if ($this->cache !== null) {
			return $this->cache;
		}
		$sections = $this->parseIni();
		$this->cache = [
			'languages' => $this->pairs($sections['Languages'] ?? []),
			'workTypes' => $this->pairs($sections['WorkTypes'] ?? []),
			'bookTypes' => $this->pairs($sections['BookTypes'] ?? []),
			'categories' => $this->items($sections['Categories'] ?? []),
			'labels' => $this->labels($sections['Labels'] ?? []),
		];
		return $this->cache;
	}

	private function labels(array $iniLabels): array {
		$cached = $this->readLabelCache();
		if ($cached !== null) {
			return $cached;
		}
		$live = $this->fetchLiveLabels();
		if ($live !== null) {
			$this->writeLabelCache($live);
			return $live;
		}
		return $this->items($iniLabels);
	}

	private function fetchLiveLabels() {
		$url = rtrim($this->chitankaUrl, '/') . '/texts.json';
		$raw = $this->download($url);
		if ($raw === null) {
			return null;
		}
		$data = json_decode($raw, true);
		if (!is_array($data) || empty($data['labels']) || !is_array($data['labels'])) {
			return null;
		}
		$map = [];
		$this->flattenLabels($data['labels'], $map);
		if (!$map) {
			return null;
		}
		return $this->items($map);
	}

	private function download(string $url) {
		$context = stream_context_create([
			'http' => [
				'timeout' => 8,
				'header' => "Accept: application/json\r\n",
			],
			'ssl' => [
				'verify_peer' => true,
				'verify_peer_name' => true,
			],
		]);
		$raw = @file_get_contents($url, false, $context);
		if (!is_string($raw) || $raw === '') {
			return null;
		}
		return $raw;
	}

	private function flattenLabels($node, array &$out) {
		if (!is_array($node)) {
			return;
		}
		$isList = array_keys($node) === range(0, count($node) - 1);
		if ($isList) {
			foreach ($node as $child) {
				$this->flattenLabels($child, $out);
			}
			return;
		}
		if (isset($node['slug'], $node['name'])) {
			$code = trim((string) $node['slug']);
			$label = trim((string) $node['name']);
			if ($label !== '' && $label[0] === '@') {
				$label = substr($label, 1);
			}
			if ($code !== '' && $label !== '') {
				$out[$code] = $label;
			}
		}
		if (!empty($node['children']) && is_array($node['children'])) {
			$this->flattenLabels($node['children'], $out);
		}
		foreach ($node as $key => $child) {
			if ($key === 'children' || $key === 'slug' || $key === 'name') {
				continue;
			}
			if (is_array($child)) {
				$this->flattenLabels($child, $out);
			}
		}
	}

	private function readLabelCache() {
		if (!is_file($this->labelsCacheFile)) {
			return null;
		}
		$raw = @file_get_contents($this->labelsCacheFile);
		if (!is_string($raw) || $raw === '') {
			return null;
		}
		$data = json_decode($raw, true);
		if (!is_array($data) || empty($data['labels']) || !is_array($data['labels'])) {
			return null;
		}
		$fetchedAt = isset($data['fetchedAt']) ? (int) $data['fetchedAt'] : 0;
		if ($fetchedAt <= 0 || (time() - $fetchedAt) > self::LABELS_CACHE_TTL) {
			return null;
		}
		return $data['labels'];
	}

	private function writeLabelCache(array $labels) {
		$dir = dirname($this->labelsCacheFile);
		if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
			return;
		}
		$payload = json_encode([
			'fetchedAt' => time(),
			'labels' => $labels,
		], JSON_UNESCAPED_UNICODE);
		if ($payload !== false) {
			@file_put_contents($this->labelsCacheFile, $payload, LOCK_EX);
		}
	}

	private function pairs(array $map): array {
		$out = [];
		foreach ($map as $code => $label) {
			$out[] = [$code, $label];
		}
		return $out;
	}

	private function items(array $map): array {
		$out = [];
		foreach ($map as $code => $label) {
			$out[] = ['code' => $code, 'label' => $label];
		}
		return $out;
	}

	private function parseIni(): array {
		if (!is_file($this->iniPath)) {
			return [];
		}
		$raw = file_get_contents($this->iniPath);
		if ($raw === false) {
			return [];
		}
		if (strncmp($raw, "\xEF\xBB\xBF", 3) === 0) {
			$raw = substr($raw, 3);
		}
		$sections = [];
		$current = null;
		foreach (preg_split("/\r\n|\n|\r/", $raw) as $line) {
			$line = trim($line);
			if ($line === '' || $line[0] === ';' || $line[0] === '#') {
				continue;
			}
			if (preg_match('/^\[(.+)\]$/', $line, $m)) {
				$current = $m[1];
				$sections[$current] = [];
				continue;
			}
			if ($current === null) {
				continue;
			}
			$pos = strpos($line, '=');
			if ($pos === false) {
				continue;
			}
			$code = trim(substr($line, 0, $pos));
			$label = trim(substr($line, $pos + 1));
			if ($label !== '' && $label[0] === '@') {
				$label = substr($label, 1);
			}
			if ($code !== '') {
				$sections[$current][$code] = $label;
			}
		}
		return $sections;
	}
}
