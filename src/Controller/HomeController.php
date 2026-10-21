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

    #[Route('/cgu', name: 'app_cgu')]
    public function cgu(): Response
    {
        return $this->render('home/cgu.html.twig');
    }

    #[Route('/404', name: 'app_404')]
    public function notFound(): Response
    {
        return new Response(
            $this->renderView('bundles/TwigBundle/Exception/error404.html.twig'),
            Response::HTTP_NOT_FOUND
        );
    }
}
