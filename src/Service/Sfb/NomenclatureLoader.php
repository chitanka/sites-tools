<?php namespace App\Service\Sfb;

/**
 * Languages / work types / book types / categories / labels
 * from MyLibNomenclatures.ini. No Chitanka database.
 */
class NomenclatureLoader {

	private $iniPath;
	private $cache;

	public function __construct(string $sfbNomenclaturesIni) {
		$this->iniPath = $sfbNomenclaturesIni;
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
			'labels' => $this->items($sections['Labels'] ?? []),
		];
		return $this->cache;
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
