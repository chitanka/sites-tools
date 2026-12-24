<?php namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

class HomeController extends AbstractController {

	public function indexAction(): Response {
		return $this->render('Home/index.html.twig', [
			'title' => 'Помощни инструменти',
		]);
	}

}
