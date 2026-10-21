<?php

namespace App\Controller;

use App\Entity\Component;
use App\Repository\ComponentRepository;
use App\Repository\ComponentVersionRepository;
use App\Entity\ComponentVersion;
use App\Entity\User;
use App\Form\ComponentType;
use App\Form\ComponentVersionType;
use App\Form\ComponentDeleteType;
use App\Service\ContentModerationService;
use App\Utils\SlugConverter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Form\FormError;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/me/publication')]
#[IsGranted('ROLE_USER')]
final class PublicationController extends AbstractController
{
    public function __construct(
        private readonly ComponentRepository $componentRepository,
        private readonly ComponentVersionRepository $componentVersionRepository
    ) {
    }

    #[Route('', name: 'app_publication')]
    public function index(Request $request): Response
    {
        $user = $this->getUser();

        if (!$user instanceof User || $user->getId() === null) {
            throw $this->createAccessDeniedException();
        }

        if ($request->query->has('page')) {
            $rawPage = $request->query->get('page');
            if (!is_string($rawPage) || !ctype_digit($rawPage) || (int) $rawPage < 1) {
                $queryParams = $request->query->all();
                $queryParams['page'] = 1;

                return $this->redirectToRoute('app_publication', $queryParams);
            }
            $page = (int) $rawPage;
        } else {
            $page = 1;
        }

        $limit = 9;
        $total = $this->componentRepository->countComponentsByUser($user->getId());
        $maxPages = max(1, (int) ceil($total / $limit));

        if ($page > $maxPages) {
            $queryParams = $request->query->all();
            $queryParams['page'] = $maxPages;

            return $this->redirectToRoute('app_publication', $queryParams);
        }

        $components = $this->componentRepository->getComponentPaginatedByUser(
            $page,
            $limit,
            $user->getId()
        );

        return $this->render('publication/index.html.twig', [
            'components' => $components,
            'currentPage' => $page,
            'maxPages' => $maxPages,
            'totalItems' => $total,
        ]);
    }

    #[Route('/create', name: 'app_publication_create')]
    public function create(
        Request $request,
        EntityManagerInterface $entityManager,
        SlugConverter $slugConverter,
        ContentModerationService $contentModeration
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
            if ($contentModeration->containsInappropriateContent(
                $component->getName(),
                $component->getDescription(),
                $version->getCode()
            )) {
                $this->addFlash('danger', 'Le contenu soumis contient des termes inappropriés ou injurieux interdits par les règles de la plateforme.');
                return $this->render('publication/publicationCreate.html.twig', [
                    'componentForm' => $componentForm,
                    'versionForm' => $versionForm,
                ]);
            }

            $user = $this->getUser();

            if (!$user instanceof User) {
                throw $this->createAccessDeniedException();
            }

            $now = new \DateTimeImmutable();

            $component
                ->setAuthor($user)
                ->setStatus('published')
                ->setCreatedAt($now)
                ->setUpdatedAt($now)
                ->setSlug($slugConverter->fromName($component->getName()));

            $version
                ->setComponent($component)
                ->setCreatedBy($user)
                ->setCreatedAt($now);

            if (
                $component->getSlug() !== null
                && $this->componentRepository->slugExists($component->getSlug())
            ) {
                $componentForm->get('name')->addError(
                    new FormError('Un composant utilise déjà ce nom.')
                );
            }

            if (
                $componentForm->getErrors(true)->count() === 0
                && $versionForm->getErrors(true)->count() === 0
            ) {
                $entityManager->persist($component);
                $entityManager->persist($version);
                $entityManager->flush();

                $this->addFlash(
                    'success',
                    'Le composant a été créé.'
                );

                return $this->redirectToRoute('app_publication');
            }
        }

        return $this->render('publication/publicationCreate.html.twig', [
            'componentForm' => $componentForm,
            'versionForm' => $versionForm,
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
            'deleteForm' => $this->createForm(
                ComponentDeleteType::class,
                null,
                [
                    'action' => $this->generateUrl(
                        'app_publication_delete',
                        ['slug' => $component->getSlug()]
                    ),
                    'method' => 'POST',
                ]
            )->createView(),
        ]);
    }

    #[Route('/{slug}/edit', name: 'app_publication_edit')]
    public function edit(
        string $slug,
        Request $request,
        EntityManagerInterface $entityManager,
        SlugConverter $slugConverter,
        ContentModerationService $contentModeration
    ): Response
    {
        $user = $this->getUser();

        if (false === $user instanceof User || $user->getId() === null) {
            throw $this->createAccessDeniedException();
        }

        $component = $this->componentRepository->findBySlugForUser(
            $slug,
            $user->getId()
        );

        if (!$component) {
            throw $this->createNotFoundException('Publication introuvable.');
        }

        $componentForm = $this->createForm(ComponentType::class, $component);
        $componentForm->handleRequest($request);

        if ($componentForm->isSubmitted() && $componentForm->isValid()) {
            if ($contentModeration->containsInappropriateContent(
                $component->getName(),
                $component->getDescription()
            )) {
                $this->addFlash('danger', 'Le contenu soumis contient des termes inappropriés ou injurieux interdits par les règles de la plateforme.');
                return $this->render('publication/edit.html.twig', [
                    'componentForm' => $componentForm,
                    'component' => $component,
                ]);
            }

            $now = new \DateTimeImmutable();

            $component
                ->setUpdatedAt($now)
                ->setSlug($slugConverter->fromName($component->getName()));

            if (
                $component->getSlug() !== null
                && $this->componentRepository->slugExists(
                    $component->getSlug(),
                    $component->getId()
                )
            ) {
                $componentForm->get('name')->addError(
                    new FormError('Un composant utilise déjà ce nom.')
                );
            } else {
                $entityManager->flush();

                $this->addFlash(
                    'success',
                    'Le composant a été modifié.'
                );

                return $this->redirectToRoute('app_publication_detail', ['slug' => $component->getSlug()]);
            }
        }

        return $this->render('publication/edit.html.twig', [
            'componentForm' => $componentForm,
            'component' => $component,
        ]);
    }


    #[Route('/{slug}/delete', name: 'app_publication_delete')]
    public function delete(
        string $slug,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $this->getUser();

        if (!$user instanceof User || $user->getId() === null) {
            throw $this->createAccessDeniedException();
        }

        $component = $this->componentRepository->findBySlugForUser(
            $slug,
            $user->getId()
        );

        if (!$component) {
            throw $this->createNotFoundException('Composant introuvable.');
        }

        $deleteForm = $this->createForm(
            ComponentDeleteType::class,
            null,
            [
                'action' => $this->generateUrl(
                    'app_publication_delete',
                    ['slug' => $component->getSlug()]
                ),
                'method' => 'POST',
            ]
        );
        $deleteForm->handleRequest($request);

        if ($deleteForm->isSubmitted()) {
            if (!$deleteForm->isValid()) {
                throw $this->createAccessDeniedException(
                    'La suppression doit être confirmée par le formulaire.'
                );
            }

            $component->setDeletedAt(new \DateTime());
            $entityManager->flush();

            $this->addFlash(
                'success',
                'Le composant a été supprimé.'
            );

            return $this->redirectToRoute('app_publication');
        }

        return $this->render('publication/delete.html.twig', [
            'component' => $component,
            'deleteForm' => $deleteForm->createView(),
        ]);
    }
    
    #[Route('/{slug}/version/add', name: 'app_publication_version_add')]
    #[Route('/{slug}/version/new', name: 'app_publication_version_new')]
    public function versionNew(
        string $slug,
        Request $request,
        EntityManagerInterface $entityManager,
        ContentModerationService $contentModeration
    ): Response {
        $user = $this->getUser();

        if (!$user instanceof User || $user->getId() === null) {
            throw $this->createAccessDeniedException();
        }

        $component = $this->componentRepository->findBySlugForUser(
            $slug,
            $user->getId()
        );

        if (!$component) {
            throw $this->createNotFoundException('Composant introuvable.');
        }

        $latestVersion = $component->getLatestVersion();

        // Détermination de la version suggérée (ex: 1.0.0 -> 1.1.0)
        $suggestedVersion = '1.0.0';
        if ($latestVersion && $latestVersion->getVersion()) {
            if (preg_match('/^v?(\d+)\.(\d+)(?:\.(\d+))?.*$/', $latestVersion->getVersion(), $matches)) {
                $major = (int) $matches[1];
                $minor = (int) $matches[2] + 1;
                $suggestedVersion = sprintf('%d.%d.0', $major, $minor);
            } else {
                $suggestedVersion = '1.1.0';
            }
        }

        $version = new ComponentVersion();
        $versionForm = $this->createForm(ComponentVersionType::class, $version);
        $versionForm->handleRequest($request);

        if ($versionForm->isSubmitted() && $versionForm->isValid()) {
            if ($contentModeration->containsInappropriateContent(
                $version->getCode(),
                $version->getChangelog()
            )) {
                $this->addFlash('danger', 'Le contenu soumis contient des termes inappropriés ou injurieux interdits par les règles de la plateforme.');
                return $this->render('publication/version_new.html.twig', [
                    'component' => $component,
                    'versionForm' => $versionForm,
                    'latestVersion' => $component->getLatestVersion(),
                ]);
            }

            $version
                ->setComponent($component)
                ->setCreatedBy($user)
                ->setCreatedAt(new \DateTimeImmutable());

            if ($this->componentVersionRepository->versionExistsForComponent($version)) {
                $versionForm->get('version')->addError(
                    new FormError('Cette version existe déjà pour ce composant.')
                );
            } else {
                $component->setUpdatedAt(new \DateTimeImmutable());
                $entityManager->persist($version);
                $entityManager->flush();

                $this->addFlash('success', 'La version a été ajoutée.');

                return $this->redirectToRoute('app_publication_detail', [
                    'slug' => $component->getSlug(),
                ]);
            }
        }

        return $this->render('publication/version_new.html.twig', [
            'component' => $component,
            'versionForm' => $versionForm,
            'latestVersion' => $latestVersion,
            'suggestedVersion' => $suggestedVersion,
        ]);
    }
}