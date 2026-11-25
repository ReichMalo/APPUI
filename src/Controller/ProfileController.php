<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\BattleParticipantRepository;
use App\Repository\ComponentRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/me/profile')]
#[IsGranted('ROLE_USER')]
final class ProfileController extends AbstractController
{
    #[Route('', name: 'app_profile')]
    public function index(
        ComponentRepository $componentRepository,
        BattleParticipantRepository $participantRepository
    ): Response {
        $user = $this->getUser();
        if (!$user instanceof User || $user->getId() === null) {
            throw $this->createAccessDeniedException();
        }

        $componentCount = $componentRepository->countComponentsByUser($user->getId());
        $recentComponents = $componentRepository->getComponentPaginatedByUser(1, 6, $user->getId());
        $battlesCount = $participantRepository->count(['user' => $user]);

        return $this->render('profile/index.html.twig', [
            'user' => $user,
            'componentCount' => $componentCount,
            'recentComponents' => $recentComponents,
            'battlesCount' => $battlesCount,
        ]);
    }
}
