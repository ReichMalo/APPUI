<?php

namespace App\Controller;

use App\Repository\ComponentRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(ComponentRepository $componentRepository): Response
    {
        $components = $componentRepository->getComponentPaginated(1, 3);

        return $this->render('home/index.html.twig', [
            'components' => $components,
        ]);
    }
}
