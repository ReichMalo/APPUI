<?php

namespace App\Controller;

use App\Repository\ComponentRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ComponentController extends AbstractController
{
    public function __construct(
        private readonly ComponentRepository $componentRepository
    ) {
    }

    #[Route('/component', name: 'app_componentPage')]
    public function index(): Response
    {
        $components = $this->componentRepository->getComponentPaginated(1, 10);
        return $this->render('componentPage/index.html.twig', [
            'components' => $components,
        ]);
    }

    #[Route('/component/{slug}/detail', name: 'app_component_detail')]
    public function detail(string $slug): Response
    {
        $component = $this->componentRepository->findBySlug($slug);

        if (!$component) {
            throw $this->createNotFoundException('Composant introuvable.');
        }

        return $this->render('componentPage/detail.html.twig', [
            'component' => $component,
        ]);
    }
}
