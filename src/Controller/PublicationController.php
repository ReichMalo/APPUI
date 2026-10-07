<?php

namespace App\Controller;

use App\Entity\Component;
use App\Repository\ComponentRepository;
use App\Entity\ComponentVersion;
use App\Entity\User;
use App\Form\ComponentType;
use App\Form\ComponentVersionType;
use App\Utils\SlugConverter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/me/publication')]
final class PublicationController extends AbstractController
{
    public function __construct(
        private readonly ComponentRepository $componentRepository
    ) {
    }

    #[Route('', name: 'app_publication')]
    public function index(): Response
    {
        $user = $this->getUser();

        if (!$user instanceof User || $user->getId() === null) {
            throw $this->createAccessDeniedException();
        }

        $components = $this->componentRepository->getComponentPaginatedByUser(
            1,
            10,
            $user->getId()
        );
        return $this->render('publication/index.html.twig', [
            'components' => $components,
        ]);
    }

    #[Route('/{slug}/detail', name: 'app_publication_detail')]
    public function detail(string $slug): Response
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $component = $this->componentRepository->findBySlugForUser(
            $slug,
            $user->getId()
        );

        if (!$component) {
            throw $this->createNotFoundException('Publication introuvable.');
        }

        return $this->render('publication/detail.html.twig', [
            'component' => $component,
        ]);
    }

    #[Route('/create', name: 'app_publication_create')]
    public function create(
        Request $request,
        EntityManagerInterface $entityManager,
        SlugConverter $slugConverter
    ): Response {
        $component = new Component();
        $version = new ComponentVersion();

        $version->setVersion('1.0.0');

        $componentForm = $this->createForm(
            ComponentType::class,
            $component
        );

        $versionForm = $this->createForm(
            ComponentVersionType::class,
            $version
        );

        $componentForm->handleRequest($request);
        $versionForm->handleRequest($request);

        if (
            $componentForm->isSubmitted()
            && $componentForm->isValid()
            && $versionForm->isSubmitted()
            && $versionForm->isValid()
        ) {
            $user = $this->getUser();

            if (!$user instanceof User) {
                throw $this->createAccessDeniedException();
            }

            $now = new \DateTimeImmutable();

            $component
                ->setAuthor($user)
                ->setCreatedAt($now)
                ->setUpdatedAt($now)
                ->setSlug($slugConverter->fromName($component->getName()));

            $version
                ->setComponent($component)
                ->setCreatedBy($user)
                ->setCreatedAt($now);

            $entityManager->persist($component);
            $entityManager->persist($version);

            $entityManager->flush();

            $this->addFlash(
                'success',
                'Le composant a été créé.'
            );

            return $this->redirectToRoute('app_publication');
        }

        return $this->render('publication/publicationCreate.html.twig', [
            'componentForm' => $componentForm,
            'versionForm' => $versionForm,
        ]);
    }
}