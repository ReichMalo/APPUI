<?php

namespace App\Controller;

use App\Repository\ComponentRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ComponentController extends AbstractController
{
    public function __construct(
        private readonly ComponentRepository $componentRepository
    ) {
    }

    #[Route('/component', name: 'app_componentPage')]
    public function index(Request $request): Response
    {
        if ($request->query->has('page')) {
            $rawPage = $request->query->get('page');
            if (!is_string($rawPage) || !ctype_digit($rawPage) || (int) $rawPage < 1) {
                $queryParams = $request->query->all();
                $queryParams['page'] = 1;

                return $this->redirectToRoute('app_componentPage', $queryParams);
            }
            $page = (int) $rawPage;
        } else {
            $page = 1;
        }

        $type = $request->query->get('type');
        if ($type === '') {
            $type = null;
        }

        $search = $request->query->get('q');
        if ($search === '') {
            $search = null;
        }

        $limit = 9;
        $total = $this->componentRepository->countComponents($type, $search);
        $maxPages = max(1, (int) ceil($total / $limit));

        if ($page > $maxPages) {
            $queryParams = $request->query->all();
            $queryParams['page'] = $maxPages;

            return $this->redirectToRoute('app_componentPage', $queryParams);
        }

        $components = $this->componentRepository->getComponentPaginated($page, $limit, $type, $search);

        return $this->render('componentPage/index.html.twig', [
            'components' => $components,
            'currentPage' => $page,
            'maxPages' => $maxPages,
            'totalItems' => $total,
            'currentType' => $type,
            'search' => $search,
            'types' => \App\Enum\ComponentType::cases(),
        ]);
    }

    #[Route('/component/{slug}/detail', name: 'app_component_detail')]
    public function detail(string $slug): Response
    {
        $user = $this->getUser();
        $viewer = $user instanceof \App\Entity\User ? $user : null;
        $component = $this->componentRepository->findBySlug($slug, $viewer);

        if (!$component) {
            throw $this->createNotFoundException('Composant introuvable.');
        }

        if ($component->getAuthor() === $user) {
            return $this->redirectToRoute('app_publication_detail', ['slug' => $slug]);
        }

        return $this->render('componentPage/detail.html.twig', [
            'component' => $component,
        ]);
    }
    
}
