<?php

namespace App\Controller;

use App\Entity\Battle;
use App\Entity\User;
use App\Enum\BattleStatus;
use App\Repository\BattleParticipantRepository;
use App\Repository\BattleRepository;
use App\Service\BattleManager;
use App\Service\ContentModerationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/battle')]
final class BattleController extends AbstractController
{
    public function __construct(
        private readonly BattleRepository $battleRepository,
        private readonly BattleParticipantRepository $battleParticipantRepository,
        private readonly BattleManager $battleManager,
    ) {
    }

    /**
     * Page d'accueil battle — accessible à tous.
     * Affiche une page dédiée si non connecté, sinon le lobby.
     */
    #[Route('', name: 'app_battle_lobby')]
    public function lobby(): Response
    {
        /** @var User|null $user */
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->render('battle/login_gate.html.twig');
        }

        return $this->render('battle/lobby.html.twig', [
            'openBattles'  => $this->battleRepository->findOpen(),
            'activeBattle' => $this->battleManager->findActiveNonExpiredBattleForUser($user),
            'user'         => $user,
        ]);
    }

    /**
     * Crée une nouvelle battle et rejoint en tant qu'hôte.
     */
    #[Route('/create', name: 'app_battle_create', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function create(Request $request): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        if (!$this->isCsrfTokenValid('battle_create', (string) $request->request->get('_token', ''))) {
            $this->addFlash('danger', 'Session expirée ou jeton CSRF invalide.');

            return $this->redirectToRoute('app_battle_lobby');
        }

        $activeBattle = $this->battleManager->findActiveNonExpiredBattleForUser($user);
        if ($activeBattle !== null) {
            $this->addFlash('warning', sprintf(
                'Vous participez déjà à une battle en cours (Code : %s). Vous devez la terminer ou la quitter avant d\'en créer une nouvelle.',
                $activeBattle->getCode()
            ));

            return $this->redirectToRoute('app_battle_room', ['code' => $activeBattle->getCode()]);
        }

        $isPublic = (string) $request->request->get('visibility', 'public') === 'public';
        $battle   = $this->battleManager->createBattle($user, $isPublic);

        return $this->redirectToRoute('app_battle_room', ['code' => $battle->getCode()]);
    }

    /**
     * Rejoint une battle existante via son code d'invitation.
     */
    #[Route('/join', name: 'app_battle_join', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function join(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('battle_join', (string) $request->request->get('_token', ''))) {
            $this->addFlash('danger', 'Session expirée ou jeton CSRF invalide.');

            return $this->redirectToRoute('app_battle_lobby');
        }

        $code = strtoupper(trim((string) $request->request->get('code', '')));
        if (strlen($code) !== 6) {
            $this->addFlash('danger', 'Veuillez saisir un code d\'invitation valide à 6 caractères.');

            return $this->redirectToRoute('app_battle_lobby');
        }

        $battle = $this->battleRepository->findByCode($code);
        if (!$battle) {
            $this->addFlash('danger', 'Aucune battle trouvée pour ce code.');

            return $this->redirectToRoute('app_battle_lobby');
        }

        /** @var User $user */
        $user = $this->getUser();

        if ($this->battleParticipantRepository->isParticipating($battle, $user)) {
            return $this->redirectToRoute('app_battle_room', ['code' => $battle->getCode()]);
        }

        $activeBattle = $this->battleManager->findActiveNonExpiredBattleForUser($user);
        if ($activeBattle !== null) {
            $this->addFlash('warning', sprintf(
                'Vous participez déjà à une battle en cours (Code : %s). Vous devez la terminer avant d\'en rejoindre une autre.',
                $activeBattle->getCode()
            ));

            return $this->redirectToRoute('app_battle_room', ['code' => $activeBattle->getCode()]);
        }

        if ($battle->getStatusEnum() !== BattleStatus::WAITING) {
            $this->addFlash('danger', 'Cette battle a déjà commencé ou est terminée. Impossible de la rejoindre.');

            return $this->redirectToRoute('app_battle_lobby');
        }

        if ($battle->isFull()) {
            $this->addFlash('danger', 'Cette battle a atteint le nombre maximum de participants.');

            return $this->redirectToRoute('app_battle_lobby');
        }

        $this->battleManager->addParticipant($battle, $user);

        return $this->redirectToRoute('app_battle_room', ['code' => $battle->getCode()]);
    }

    /**
     * Salle d'attente d'une battle.
     */
    #[Route('/room/{code}', name: 'app_battle_room')]
    #[IsGranted('ROLE_USER')]
    public function room(string $code): Response
    {
        $battle = $this->getParticipatingBattle($code);
        if ($redirect = $this->redirectIfStepMismatch($battle, BattleStatus::WAITING)) {
            return $redirect;
        }

        /** @var User $user */
        $user = $this->getUser();

        return $this->render('battle/room.html.twig', [
            'battle'  => $battle,
            'players' => $this->battleManager->buildLobbyPlayers($battle),
            'user'    => $user,
            'isHost'  => $battle->isHost($user),
        ]);
    }

    /**
     * Endpoint JSON pour synchroniser la liste des participants et l'état du lobby.
     */
    #[Route('/room/{code}/participants', name: 'app_battle_room_participants', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function participants(string $code): Response
    {
        $battle = $this->getParticipatingBattle($code);

        return $this->json([
            'success'      => true,
            'playersCount' => $battle->getParticipants()->count(),
            'maxPlayers'   => $battle->getMaxPlayers(),
            'status'       => $battle->getStatus(),
            'participants' => $this->battleManager->buildLobbyPlayers($battle),
        ]);
    }

    /**
     * Lancement de la battle par l'hôte (transition sécurisée Lobby -> Thème).
     */
    #[Route('/room/{code}/start-theme', name: 'app_battle_start_theme', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function startTheme(string $code, Request $request): Response
    {
        $battle = $this->getParticipatingBattle($code);
        /** @var User $user */
        $user = $this->getUser();

        if (!$this->isCsrfTokenValid('battle_start_theme_' . $battle->getCode(), (string) $request->request->get('_token', ''))) {
            $this->addFlash('danger', 'Session expirée ou jeton CSRF invalide.');

            return $this->redirectToRoute('app_battle_room', ['code' => $code]);
        }

        if (!$battle->isHost($user)) {
            $this->addFlash('danger', 'Seul l\'hôte peut lancer la battle.');

            return $this->redirectToRoute('app_battle_room', ['code' => $code]);
        }

        $this->battleManager->startTheme($battle);

        return $this->redirectToRoute('app_battle_theme', ['code' => $code]);
    }

    /**
     * Étape 2 : Tirage du thème (accessible une fois lancée).
     */
    #[Route('/room/{code}/theme', name: 'app_battle_theme')]
    #[IsGranted('ROLE_USER')]
    public function theme(string $code): Response
    {
        $battle = $this->getParticipatingBattle($code);
        if ($redirect = $this->redirectIfStepMismatch($battle, BattleStatus::THEME)) {
            return $redirect;
        }

        /** @var User $user */
        $user = $this->getUser();

        return $this->render('battle/theme.html.twig', [
            'battle' => $battle,
            'isHost' => $battle->isHost($user),
        ]);
    }

    /**
     * Spin de la machine à sous par l'hôte — enregistre les 3 valeurs et notifie via Mercure.
     */
    #[Route('/room/{code}/spin', name: 'app_battle_spin', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function spin(string $code, Request $request): Response
    {
        $battle = $this->getParticipatingBattle($code);
        /** @var User $user */
        $user = $this->getUser();

        if (!$this->isCsrfTokenValid('battle_spin_' . $battle->getCode(), (string) $request->request->get('_token', ''))) {
            return $this->json(['error' => 'CSRF invalide'], Response::HTTP_FORBIDDEN);
        }

        if (!$battle->isHost($user)) {
            return $this->json(['error' => 'Seul l\'hôte peut lancer la machine.'], Response::HTTP_FORBIDDEN);
        }

        if ($battle->getStatusEnum() !== BattleStatus::THEME) {
            return $this->json(['error' => 'La machine ne peut être lancée qu\'en phase de thème.'], Response::HTTP_BAD_REQUEST);
        }

        return $this->json($this->battleManager->spinTheme($battle));
    }

    /**
     * Transition vers l'étape de codage (déclenchée par l'hôte après le spin).
     */
    #[Route('/room/{code}/start-submit', name: 'app_battle_start_submit', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function startSubmit(string $code, Request $request): Response
    {
        $battle = $this->getParticipatingBattle($code);
        /** @var User $user */
        $user = $this->getUser();

        if (!$this->isCsrfTokenValid('battle_start_submit_' . $battle->getCode(), (string) $request->request->get('_token', ''))) {
            $this->addFlash('danger', 'Session expirée ou jeton CSRF invalide.');

            return $this->redirectToRoute('app_battle_theme', ['code' => $code]);
        }

        if (!$battle->isHost($user)) {
            $this->addFlash('danger', 'Seul l\'hôte peut lancer la phase de code.');

            return $this->redirectToRoute('app_battle_theme', ['code' => $code]);
        }

        $this->battleManager->startSubmit($battle);

        return $this->redirectToRoute('app_battle_submit', ['code' => $code]);
    }

    /**
     * Étape 3 : Éditeur de code.
     */
    #[Route('/room/{code}/submit', name: 'app_battle_submit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function submit(
        string $code,
        Request $request,
        ContentModerationService $contentModeration
    ): Response {
        $battle = $this->getParticipatingBattle($code);
        if ($redirect = $this->redirectIfStepMismatch($battle, BattleStatus::SUBMIT)) {
            return $redirect;
        }

        /** @var User $user */
        $user        = $this->getUser();
        $secondsLeft = $battle->getSubmitSecondsLeft();

        if ($secondsLeft <= 0) {
            $this->battleManager->transitionToVotingOrFinished($battle);

            return $this->redirectToRoute($battle->getStatusEnum()->route(), ['code' => $code]);
        }

        $currentParticipant = $this->battleParticipantRepository->findOneForUserInBattle($battle, $user);

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('battle_submit_' . $battle->getCode(), (string) $request->request->get('_token', ''))) {
                $this->addFlash('danger', 'Session expirée ou jeton CSRF invalide.');

                return $this->redirectToRoute('app_battle_submit', ['code' => $code]);
            }

            if ($currentParticipant !== null && $currentParticipant->getSubmittedAt() !== null) {
                return $this->redirectToRoute('app_battle_submit', ['code' => $code]);
            }

            $htmlCode = trim((string) $request->request->get('html', ''));
            $cssCode  = trim((string) $request->request->get('css', ''));
            $jsCode   = trim((string) $request->request->get('js', ''));

            if ($contentModeration->containsInappropriateContent($htmlCode, $cssCode, $jsCode)) {
                $this->addFlash('danger', 'Votre composant contient des propos injurieux ou inappropriés interdits par les règles de la plateforme.');

                return $this->redirectToRoute('app_battle_submit', ['code' => $code]);
            }

            $allSubmitted = $this->battleManager->recordSubmission(
                $battle,
                $currentParticipant,
                $user,
                $htmlCode,
                $cssCode,
                $jsCode
            );

            if ($allSubmitted) {
                return $this->redirectToRoute($battle->getStatusEnum()->route(), ['code' => $code]);
            }
        }

        return $this->render('battle/submit.html.twig', [
            'battle'         => $battle,
            'hasSubmitted'   => $currentParticipant?->getSubmittedAt() !== null,
            'submittedCount' => $battle->countSubmittedParticipants(),
            'totalCount'     => $battle->getParticipants()->count(),
            'secondsLeft'    => $secondsLeft,
            'isHost'         => $battle->isHost($user),
        ]);
    }

    /**
     * Étape 4 : Phase de vote.
     */
    #[Route('/room/{code}/vote', name: 'app_battle_vote', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function vote(string $code, Request $request): Response
    {
        $battle = $this->getParticipatingBattle($code);
        if ($redirect = $this->redirectIfStepMismatch($battle, BattleStatus::VOTING)) {
            return $redirect;
        }

        /** @var User $user */
        $user        = $this->getUser();
        $secondsLeft = $battle->getVotingSecondsLeft();
        $totalCount  = $battle->getParticipants()->count();

        if ($secondsLeft <= 0 || $totalCount <= 2) {
            $this->battleManager->transitionToFinished($battle);

            return $this->redirectToRoute('app_battle_results', ['code' => $code]);
        }

        $currentParticipant = $this->battleParticipantRepository->findOneForUserInBattle($battle, $user);

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('battle_vote_' . $battle->getCode(), (string) $request->request->get('_token', ''))) {
                $this->addFlash('danger', 'Session expirée ou jeton CSRF invalide.');

                return $this->redirectToRoute('app_battle_vote', ['code' => $code]);
            }

            if ($currentParticipant !== null && $currentParticipant->hasVoted()) {
                return $this->redirectToRoute('app_battle_vote', ['code' => $code]);
            }

            $votedParticipantId = (int) $request->request->get('vote', 0);

            if ($currentParticipant !== null && $votedParticipantId === $currentParticipant->getId()) {
                $this->addFlash('danger', 'Vous ne pouvez pas voter pour votre propre composant.');

                return $this->redirectToRoute('app_battle_vote', ['code' => $code]);
            }

            if ($this->battleManager->recordVote($battle, $currentParticipant, $votedParticipantId)) {
                return $this->redirectToRoute('app_battle_results', ['code' => $code]);
            }
        }

        $hasVoted = $currentParticipant?->hasVoted() ?? false;

        return $this->render('battle/vote.html.twig', [
            'battle'      => $battle,
            'submissions' => $hasVoted ? [] : $this->battleManager->buildOtherSubmissions($battle, $user),
            'hasVoted'    => $hasVoted,
            'votedCount'  => $battle->countVotedParticipants(),
            'totalCount'  => $totalCount,
            'secondsLeft' => $secondsLeft,
            'isHost'      => $battle->isHost($user),
        ]);
    }

    /**
     * Étape 5 : Résultats et classement final.
     */
    #[Route('/room/{code}/results', name: 'app_battle_results')]
    #[IsGranted('ROLE_USER')]
    public function results(string $code): Response
    {
        $battle = $this->getParticipatingBattle($code);

        if ($battle->getStatusEnum() === BattleStatus::VOTING && $battle->getVotingSecondsLeft() <= 0) {
            $this->battleManager->transitionToFinished($battle);
        }

        if ($redirect = $this->redirectIfStepMismatch($battle, BattleStatus::FINISHED)) {
            return $redirect;
        }

        $rankings = $this->battleManager->buildRankings($battle);

        return $this->render('battle/results.html.twig', [
            'battle'  => $battle,
            'results' => $rankings,
            'isSolo'  => $battle->getParticipants()->count() <= 1,
        ]);
    }

    /**
     * Quitter la battle (participant ou hôte).
     */
    #[Route('/room/{code}/leave', name: 'app_battle_leave', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function leave(string $code, Request $request): Response
    {
        $battle = $this->getParticipatingBattle($code);
        /** @var User $user */
        $user = $this->getUser();

        if (!$this->isCsrfTokenValid('battle_leave_' . $battle->getCode(), (string) $request->request->get('_token', ''))) {
            $this->addFlash('danger', 'Session expirée ou jeton CSRF invalide.');

            return $this->redirectToRoute('app_battle_room', ['code' => $code]);
        }

        $this->battleManager->leaveBattle($battle, $user);

        return $this->redirectToRoute('app_battle_lobby');
    }

    /**
     * Arrêter la battle (hôte uniquement) — passe directement à finished.
     */
    #[Route('/room/{code}/stop', name: 'app_battle_stop', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function stop(string $code, Request $request): Response
    {
        $battle = $this->getParticipatingBattle($code);
        /** @var User $user */
        $user = $this->getUser();

        if (!$this->isCsrfTokenValid('battle_stop_' . $battle->getCode(), (string) $request->request->get('_token', ''))) {
            $this->addFlash('danger', 'Session expirée ou jeton CSRF invalide.');

            return $this->redirectToRoute('app_battle_room', ['code' => $code]);
        }

        if (!$battle->isHost($user)) {
            $this->addFlash('danger', 'Seul l\'hôte peut arrêter la battle.');

            return $this->redirectToRoute('app_battle_room', ['code' => $code]);
        }

        $this->battleManager->stopBattle($battle);

        return $this->redirectToRoute('app_battle_results', ['code' => $code]);
    }

    private function getParticipatingBattle(string $code): Battle
    {
        $battle = $this->battleRepository->findByCode($code);
        if (!$battle) {
            throw $this->createNotFoundException('Battle introuvable.');
        }

        /** @var User $user */
        $user = $this->getUser();
        if (!$this->battleParticipantRepository->isParticipating($battle, $user)) {
            throw $this->createAccessDeniedException('Vous ne participez pas à cette battle.');
        }

        return $battle;
    }

    private function redirectIfStepMismatch(Battle $battle, BattleStatus $expected): ?Response
    {
        $actual = $battle->getStatusEnum();
        if ($actual !== $expected) {
            return $this->redirectToRoute($actual->route(), ['code' => $battle->getCode()]);
        }

        return null;
    }
}
