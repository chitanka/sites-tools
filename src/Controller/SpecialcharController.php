<?php namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class SpecialcharController extends AbstractController {

	public function indexAction(Request $request): Response {
		$marks = [
			'titlo' => ["\u{0483}", 'Титло (и҃)'],
			'acute-accent' => [$this->unichr(769), 'Акут (остро или меко ударение)'],
			'grave-accent' => [$this->unichr(768), 'Гравис (тежко или твърдо ударение)'],
			'macron' => [$this->unichr(772), 'Макрон (черта отгоре)'],
			'dot-above' => [$this->unichr(775), 'Точка отгоре'],
			'dot-below' => [$this->unichr(803), 'Точка отдолу'],
		];

		$diacritics = [];
		$titles = [];
		foreach ($marks as $name => $row) {
			$diacritics[$name] = $row[0];
			$titles[$name] = $row[1];
		}

		$char = (string) $request->query->get('char', '');
		$mark = (string) $request->query->get('mark', '');
		if ($mark !== '' && !isset($diacritics[$mark])) {
			$mark = '';
		}

		return $this->render('Specialchar/index.html.twig', [
			'title' => 'Генератор на специални знаци',
			'char' => $char,
			'mark' => $mark,
			'diacritics' => $diacritics,
			'titles' => $titles,
		]);
	}

	private function unichr(int $code): string {
		return mb_chr($code, 'UTF-8');
	}

}
