<?php namespace App\Controller;

use Sfblib\SfbToHtmlConverter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class SandboxController extends AbstractController {

	public function indexAction(Request $request): Response {
		$imageDir = $request->get('image_dir');
		$content = $request->get('content');
		$isGamebook = (bool) $request->get('is_gamebook');

		$htmlContent = null;
		if ($content) {
			$converter = new SfbToHtmlConverter($content, $imageDir);
			if ($isGamebook) {
				$converter->addRegExpPattern('/#(\d+)/', '<a href="#l-$1" class="ep" title="Към епизод $1">$1</a>');
			}
			$htmlContent = $converter->convert()->getContent();
		}

		return $this->render('Sandbox/index.html.twig', [
			'title' => 'Пясъчник',
			'image_dir' => $imageDir,
			'content' => $content,
			'html_content' => $htmlContent,
			'is_gamebook' => $isGamebook,
		]);
	}

}
