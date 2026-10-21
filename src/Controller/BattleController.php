<?php

namespace App\Controller;

use App\Entity\Battle;
use App\Entity\BattleParticipant;
use App\Entity\Component;
use App\Entity\ComponentVersion;
use App\Entity\User;
use App\Enum\ComponentType;
use App\Enum\Contrainte;
use App\Enum\Style;
use App\Repository\BattleParticipantRepository;
use App\Repository\BattleRepository;
use App\Repository\ComponentRepository;
use App\Service\ContentModerationService;
use App\Utils\SlugConverter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/battle')]
final class BattleController extends AbstractController
{
    public function __construct(
        private readonly BattleRepository $battleRepository,
        private readonly BattleParticipantRepository $battleParticipantRepository,
        private readonly ComponentRepository $componentRepository,
        private readonly HubInterface $hub,
    ) {
    }

    /**
     * Page d'accueil battle — accessible à tous.
     * Affiche une page dédiée si non connecté, sinon le lobby.
     */
    #[Route('', name: 'app_battle_lobby')]
    public function lobby(Request $request): Response
    {
        if (!$this->getUser()) {
            return $this->render('battle/login_gate.html.twig');
        }

        // Nettoyage des éventuels flashs informatifs résiduels pour éviter les popups après coup
        if ($request->hasSession()) {
            $session = $request->getSession();
            if ($session instanceof \Symfony\Component\HttpFoundation\Session\Session) {
                $flashBag = $session->getFlashBag();
                $flashBag->get('success');
                $flashBag->get('info');
            }
        }

        /** @var User $user */
        $user = $this->getUser();

        // Récupère une éventuelle battle en cours pour l'utilisateur
        $activeBattle = $this->battleRepository->findActiveBattleForUser($user);

        // Liste des battles ouvertes et publiques
        $openBattles = $this->battleRepository->findOpen();

        return $this->render('battle/lobby.html.twig', [
            'openBattles'  => $openBattles,
            'activeBattle' => $activeBattle,
            'user'         => $user,
        ]);
    }

    /**
     * Crée une nouvelle battle et rejoint en tant qu'hôte.
     */
    #[Route('/create', name: 'app_battle_create', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function create(Request $request, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $token = (string) $request->request->get('_token', '');
        if (!$this->isCsrfTokenValid('battle_create', $token)) {
            $this->addFlash('danger', 'Session expirée ou jeton CSRF invalide.');
            return $this->redirectToRoute('app_battle_lobby');
        }

        // Un utilisateur ayant déjà une battle en cours ne peut pas en créer une nouvelle
        $activeBattle = $this->battleRepository->findActiveBattleForUser($user);
        if ($activeBattle !== null) {
            $this->addFlash('warning', sprintf(
                'Vous participez déjà à une battle en cours (Code : %s). Vous devez la terminer avant d\'en créer une nouvelle.',
                $activeBattle->getCode()
            ));
            return $this->redirectToRoute('app_battle_room', ['code' => $activeBattle->getCode()]);
        }

        $visibility = (string) $request->request->get('visibility', 'public');
        $isPublic = ($visibility === 'public');

        $battle = new Battle();
        $battle->setCode($this->generateCode())
               ->setStatus('waiting')
               ->setMaxPlayers(8)
               ->setIsPublic($isPublic)
               ->setCreatedAt(new \DateTimeImmutable());

        $participant = new BattleParticipant();
        $participant->setBattle($battle)
                    ->setUser($user)
                    ->setJoinedAt(new \DateTimeImmutable());

        $em->persist($battle);
        $em->persist($participant);
        $em->flush();

        return $this->redirectToRoute('app_battle_room', ['code' => $battle->getCode()]);
    }

    /**
     * Rejoint une battle existante via son code d'invitation.
     */
    #[Route('/join', name: 'app_battle_join', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function join(Request $request, EntityManagerInterface $em): Response
    {
        $token = (string) $request->request->get('_token', '');
        if (!$this->isCsrfTokenValid('battle_join', $token)) {
            $this->addFlash('danger', 'Session expirée ou jeton CSRF invalide.');
            return $this->redirectToRoute('app_battle_lobby');
        }

        $code = strtoupper(trim((string) $request->request->get('code', '')));

        if ($code === '' || strlen($code) !== 6) {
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

        // Si l'utilisateur participe déjà à cette battle précise, on l'y renvoie directement
        if ($this->battleParticipantRepository->isParticipating($battle, $user)) {
            return $this->redirectToRoute('app_battle_room', ['code' => $battle->getCode()]);
        }

        // Un utilisateur ayant une autre battle active ne peut pas en rejoindre une nouvelle
        $activeBattle = $this->battleRepository->findActiveBattleForUser($user);
        if ($activeBattle !== null) {
            $this->addFlash('warning', sprintf(
                'Vous participez déjà à une battle en cours (Code : %s). Vous devez la terminer avant d\'en rejoindre une autre.',
                $activeBattle->getCode()
            ));
            return $this->redirectToRoute('app_battle_room', ['code' => $activeBattle->getCode()]);
        }

        // Une fois qu'une battle n'est plus en attente, on ne peut plus la rejoindre
        if ($battle->getStatus() !== 'waiting') {
            $this->addFlash('danger', 'Cette battle a déjà commencé ou est terminée. Impossible de la rejoindre.');
            return $this->redirectToRoute('app_battle_lobby');
        }

        if ($battle->isFull()) {
            $this->addFlash('danger', 'Cette battle a atteint le nombre maximum de participants.');
            return $this->redirectToRoute('app_battle_lobby');
        }

        $participant = new BattleParticipant();
        $participant->setBattle($battle)
                    ->setUser($user)
                    ->setJoinedAt(new \DateTimeImmutable());

        $em->persist($participant);
        $em->flush();

        // Notification temps réel via Mercure : un nouveau joueur a rejoint
        $this->notifyBattle($battle->getCode(), [
            'type'         => 'player_joined',
            'player'       => [
                'name'  => $user->getUsername(),
                'ready' => true,
                'host'  => false,
            ],
            'playersCount' => $battle->getParticipants()->count(),
            'maxPlayers'   => $battle->getMaxPlayers(),
        ]);

        return $this->redirectToRoute('app_battle_room', ['code' => $battle->getCode()]);
    }

    /**
     * Salle d'attente d'une battle.
     */
    #[Route('/room/{code}', name: 'app_battle_room')]
    #[IsGranted('ROLE_USER')]
    public function room(string $code): Response
    {
        $battle = $this->getBattleOr404($code);
        $this->denyUnlessParticipating($battle);

        // Si la battle a déjà avancé, rediriger vers l'étape exacte
        return match ($battle->getStatus()) {
            'theme'    => $this->redirectToRoute('app_battle_theme', ['code' => $code]),
            'submit'   => $this->redirectToRoute('app_battle_submit', ['code' => $code]),
            'voting'   => $this->redirectToRoute('app_battle_vote', ['code' => $code]),
            'finished' => $this->redirectToRoute('app_battle_results', ['code' => $code]),
            default    => $this->renderRoomLobby($battle),
        };
    }

    /**
     * Endpoint JSON pour synchroniser la liste des participants et l'état du lobby.
     */
    #[Route('/room/{code}/participants', name: 'app_battle_room_participants', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function participants(string $code): Response
    {
        $battle = $this->getBattleOr404($code);
        $this->denyUnlessParticipating($battle);

        $participants = [];
        foreach ($battle->getParticipants() as $participant) {
            $user = $participant->getUser();
            $participants[] = [
                'name'  => $user?->getUsername() ?? 'Anonyme',
                'ready' => true,
                'host'  => $user !== null && $battle->isHost($user),
            ];
        }

        return $this->json([
            'success'      => true,
            'playersCount' => $battle->getParticipants()->count(),
            'maxPlayers'   => $battle->getMaxPlayers(),
            'status'       => $battle->getStatus(),
            'participants' => $participants,
        ]);
    }

    /**
     * Lancement de la battle par l'hôte (transition sécurisée Lobby -> Thème).
     */
    #[Route('/room/{code}/start-theme', name: 'app_battle_start_theme', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function startTheme(string $code, Request $request, EntityManagerInterface $em): Response
    {
        $battle = $this->getBattleOr404($code);
        $this->denyUnlessParticipating($battle);

        /** @var User $user */
        $user = $this->getUser();

        $token = (string) $request->request->get('_token', '');
        if (!$this->isCsrfTokenValid('battle_start_theme_' . $battle->getCode(), $token)) {
            $this->addFlash('danger', 'Session expirée ou jeton CSRF invalide.');
            return $this->redirectToRoute('app_battle_room', ['code' => $code]);
        }

        if (!$battle->isHost($user)) {
            $this->addFlash('danger', 'Seul l\'hôte peut lancer la battle.');
            return $this->redirectToRoute('app_battle_room', ['code' => $code]);
        }

        if ($battle->getStatus() === 'waiting') {
            $battle->setStatus('theme');
            $em->flush();

            // Notifie tous les participants du lobby pour les rediriger automatiquement vers le thème
            $this->notifyBattle($battle->getCode(), [
                'type'        => 'step_changed',
                'step'        => 'theme',
                'redirectUrl' => $this->generateUrl('app_battle_theme', ['code' => $code]),
            ]);
        }

        return $this->redirectToRoute('app_battle_theme', ['code' => $code]);
    }

    /**
     * Étape 2 : Tirage du thème (accessible une fois lancée).
     */
    #[Route('/room/{code}/theme', name: 'app_battle_theme')]
    #[IsGranted('ROLE_USER')]
    public function theme(string $code): Response
    {
        $battle = $this->getBattleOr404($code);
        $this->denyUnlessParticipating($battle);

        /** @var User $user */
        $user = $this->getUser();

        if ($battle->getStatus() === 'waiting') {
            return $this->redirectToRoute('app_battle_room', ['code' => $code]);
        }

        if ($battle->getStatus() === 'submit') {
            return $this->redirectToRoute('app_battle_submit', ['code' => $code]);
        }

        if ($battle->getStatus() === 'voting') {
            return $this->redirectToRoute('app_battle_vote', ['code' => $code]);
        }

        if ($battle->getStatus() === 'finished') {
            return $this->redirectToRoute('app_battle_results', ['code' => $code]);
        }

        return $this->render('battle/theme.html.twig', [
            'battle' => $battle,
            'isHost' => $battle->isHost($user),
        ]);
    }

    /**
     * Spin de la machine à sous par l'hôte (POST AJAX/form) — enregistre les 3 valeurs et notifie via Mercure.
     */
    #[Route('/room/{code}/spin', name: 'app_battle_spin', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function spin(string $code, Request $request, EntityManagerInterface $em): Response
    {
        $battle = $this->getBattleOr404($code);
        $this->denyUnlessParticipating($battle);

        /** @var User $user */
        $user = $this->getUser();

        $token = (string) $request->request->get('_token', '');
        if (!$this->isCsrfTokenValid('battle_spin_' . $battle->getCode(), $token)) {
            return $this->json(['error' => 'CSRF invalide'], 403);
        }

        if (!$battle->isHost($user)) {
            return $this->json(['error' => 'Seul l\'hôte peut lancer la machine.'], 403);
        }

        if ($battle->getStatus() !== 'theme') {
            return $this->json(['error' => 'La machine ne peut être lancée qu\'en phase de thème.'], 400);
        }

        // Tirage aléatoire depuis les enums
        $componentTypes = ComponentType::values();
        $styles         = Style::values();
        $contraintes    = Contrainte::values();

        $pickedType       = $componentTypes[array_rand($componentTypes)];
        $pickedStyle      = $styles[array_rand($styles)];
        $pickedContrainte = $contraintes[array_rand($contraintes)];

        $battle->setComponentType($pickedType)
               ->setStyle($pickedStyle)
               ->setContrainte($pickedContrainte);
        $em->flush();

        // Notifie tous les participants avec les 3 valeurs tirées
        $this->notifyBattle($battle->getCode(), [
            'type'        => 'slot_spun',
            'componentType' => $pickedType,
            'style'         => $pickedStyle,
            'contrainte'    => $pickedContrainte,
        ]);

        return $this->json([
            'componentType' => $pickedType,
            'style'         => $pickedStyle,
            'contrainte'    => $pickedContrainte,
        ]);
    }

    /**
     * Transition vers l'étape de codage (déclenchée par l'hôte après le spin).
     */
    #[Route('/room/{code}/start-submit', name: 'app_battle_start_submit', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function startSubmit(string $code, Request $request, EntityManagerInterface $em): Response
    {
        $battle = $this->getBattleOr404($code);
        $this->denyUnlessParticipating($battle);

        /** @var User $user */
        $user = $this->getUser();

        $token = (string) $request->request->get('_token', '');
        if (!$this->isCsrfTokenValid('battle_start_submit_' . $battle->getCode(), $token)) {
            $this->addFlash('danger', 'Session expirée ou jeton CSRF invalide.');
            return $this->redirectToRoute('app_battle_theme', ['code' => $code]);
        }

        if (!$battle->isHost($user)) {
            $this->addFlash('danger', 'Seul l\'hôte peut lancer la phase de code.');
            return $this->redirectToRoute('app_battle_theme', ['code' => $code]);
        }

        if ($battle->getStatus() === 'theme') {
            $battle->setStatus('submit')
                   ->setStartedAt(new \DateTimeImmutable());
            $em->flush();

            // Notifie tous les participants pour les basculer instantanément sur l'éditeur
            $this->notifyBattle($battle->getCode(), [
                'type'        => 'step_changed',
                'step'        => 'submit',
                'redirectUrl' => $this->generateUrl('app_battle_submit', ['code' => $code]),
            ]);
        }

        return $this->redirectToRoute('app_battle_submit', ['code' => $code]);
    }

    /**
     * Étape 3 : Éditeur de code.
     * - GET  : affiche l'éditeur (ou la salle d'attente si déjà soumis)
     * - POST : enregistre le composant, marque le participant comme soumis, et si tout le monde a soumis -> voting
     */
    #[Route('/room/{code}/submit', name: 'app_battle_submit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function submit(
        string $code,
        Request $request,
        EntityManagerInterface $em,
        SlugConverter $slugConverter,
        ContentModerationService $contentModeration
    ): Response
    {
        $battle = $this->getBattleOr404($code);
        $this->denyUnlessParticipating($battle);

        /** @var User $user */
        $user = $this->getUser();

        // Gardes de statut
        if ($battle->getStatus() === 'waiting') {
            return $this->redirectToRoute('app_battle_room', ['code' => $code]);
        }
        if ($battle->getStatus() === 'theme') {
            return $this->redirectToRoute('app_battle_theme', ['code' => $code]);
        }
        if ($battle->getStatus() === 'voting') {
            return $this->redirectToRoute('app_battle_vote', ['code' => $code]);
        }
        if ($battle->getStatus() === 'finished') {
            return $this->redirectToRoute('app_battle_results', ['code' => $code]);
        }

        // Trouver le participant courant
        $currentParticipant = $this->battleParticipantRepository->findOneForUserInBattle($battle, $user);

        // Calcul du temps restant (15 min = 900 s)
        $secondsElapsed = 0;
        if ($battle->getStartedAt() !== null) {
            $secondsElapsed = (new \DateTimeImmutable())->getTimestamp() - $battle->getStartedAt()->getTimestamp();
        }
        $secondsLeft = max(0, 900 - $secondsElapsed);

        // Vérifier si le timer est expiré et que la battle n'a pas encore basculé
        if ($secondsLeft <= 0 && $battle->getStatus() === 'submit') {
            if ($battle->getParticipants()->count() <= 2) {
                $this->transitionToFinished($battle, $em);
                return $this->redirectToRoute('app_battle_results', ['code' => $code]);
            }

            $this->transitionToVoting($battle, $em);
            return $this->redirectToRoute('app_battle_vote', ['code' => $code]);
        }

        $participants = $battle->getParticipants()->toArray();
        $totalCount   = count($participants);
        $submittedCount = array_reduce($participants, fn(int $c, BattleParticipant $p) => $c + ($p->getSubmittedAt() !== null ? 1 : 0), 0);

        if ($request->isMethod('POST')) {
            $token = (string) $request->request->get('_token', '');
            if (!$this->isCsrfTokenValid('battle_submit_' . $battle->getCode(), $token)) {
                $this->addFlash('danger', 'Session expirée ou jeton CSRF invalide.');
                return $this->redirectToRoute('app_battle_submit', ['code' => $code]);
            }

            // Si ce participant a déjà soumis, ne rien faire
            if ($currentParticipant !== null && $currentParticipant->getSubmittedAt() !== null) {
                return $this->redirectToRoute('app_battle_submit', ['code' => $code]);
            }

            // Récupérer le code des 3 zones
            $htmlCode = trim((string) $request->request->get('html', ''));
            $cssCode  = trim((string) $request->request->get('css', ''));
            $jsCode   = trim((string) $request->request->get('js', ''));

            // Vérification de contenu injurieux / inapproprié
            if ($contentModeration->containsInappropriateContent($htmlCode, $cssCode, $jsCode)) {
                $this->addFlash('danger', 'Votre composant contient des propos injurieux ou inappropriés interdits par les règles de la plateforme.');
                return $this->redirectToRoute('app_battle_submit', ['code' => $code]);
            }

            // Assembler en un seul document HTML complet
            if ($htmlCode === '' && $cssCode === '' && $jsCode === '') {
                $fullCode = 'vide';
            } else {
                $parts = [];
                if ($cssCode !== '') {
                    $parts[] = "<style>\n{$cssCode}\n</style>";
                }
                $parts[] = $htmlCode !== '' ? $htmlCode : '';
                if ($jsCode !== '') {
                    $parts[] = "<script>\n{$jsCode}\n</script>";
                }
                $fullCode = implode("\n", array_filter($parts, fn(string $p) => $p !== ''));
                if ($fullCode === '') {
                    $fullCode = 'vide';
                }
            }

            // Créer le Component et sa version
            $now  = new \DateTimeImmutable();
            $themeType = $battle->getComponentType();
            $name = $themeType ? sprintf('Battle %s — %s', $themeType, $user->getUsername()) : sprintf('Battle — %s', $user->getUsername());
            $baseSlug = $slugConverter->fromName($name);
            $slug = $baseSlug;
            $suffix = 1;
            while ($this->componentRepository->slugExists($slug)) {
                $slug = $baseSlug . '-' . $suffix;
                $suffix++;
            }

            $component = new Component();
            $component->setName($name)
                      ->setSlug($slug)
                      ->setStatus('draft')
                      ->setAuthor($user)
                      ->setDescription(sprintf(
                          'Composant soumis lors d\'une Battle. Thème : %s / %s / %s.',
                          $battle->getComponentType() ?? '?',
                          $battle->getStyle() ?? '?',
                          $battle->getContrainte() ?? '?'
                      ))
                      ->setCreatedAt($now)
                      ->setUpdatedAt($now);

            if ($battle->getComponentType()) {
                $component->setType(\App\Enum\ComponentType::tryFrom($battle->getComponentType()));
            }

            $version = new ComponentVersion();
            $version->setComponent($component)
                    ->setVersion('1.0.0')
                    ->setCode($fullCode)
                    ->setChangelog('Soumission Battle')
                    ->setCreatedBy($user)
                    ->setCreatedAt($now);

            $em->persist($component);
            $em->persist($version);

            if ($currentParticipant !== null) {
                $currentParticipant->setSubmittedAt($now)->setComponent($component);
            }

            $em->flush();

            $submittedCount++;

            // Si tout le monde a soumis -> passage au vote ou skip si <= 2 joueurs
            if ($submittedCount >= $totalCount) {
                if ($totalCount <= 2) {
                    $this->transitionToFinished($battle, $em);
                    return $this->redirectToRoute('app_battle_results', ['code' => $code]);
                }

                $this->transitionToVoting($battle, $em);
                return $this->redirectToRoute('app_battle_vote', ['code' => $code]);
            }

            // Sinon, notifier le compteur et afficher l'attente
            $this->notifyBattle($battle->getCode(), [
                'type'           => 'player_submitted',
                'submittedCount' => $submittedCount,
                'totalCount'     => $totalCount,
            ]);

            // Afficher la page d'attente (le participant est en attente des autres)
            return $this->render('battle/submit.html.twig', [
                'battle'         => $battle,
                'hasSubmitted'   => true,
                'submittedCount' => $submittedCount,
                'totalCount'     => $totalCount,
                'secondsLeft'    => $secondsLeft,
                'isHost'         => $battle->isHost($user),
            ]);
        }

        // GET : ce participant a-t-il déjà soumis ?
        $hasSubmitted = $currentParticipant !== null && $currentParticipant->getSubmittedAt() !== null;

        return $this->render('battle/submit.html.twig', [
            'battle'         => $battle,
            'hasSubmitted'   => $hasSubmitted,
            'submittedCount' => $submittedCount,
            'totalCount'     => $totalCount,
            'secondsLeft'    => $secondsLeft,
            'isHost'         => $battle->isHost($user),
        ]);
    }

    /**
     * Étape 4 : Phase de vote.
     * - GET  : affiche les soumissions des autres (ou salle d'attente si déjà voté)
     * - POST : enregistre le vote et si tout le monde a voté -> results
     */
    #[Route('/room/{code}/vote', name: 'app_battle_vote', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function vote(string $code, Request $request, EntityManagerInterface $em): Response
    {
        $battle = $this->getBattleOr404($code);
        $this->denyUnlessParticipating($battle);

        /** @var User $user */
        $user = $this->getUser();

        // Gardes de statut
        if (in_array($battle->getStatus(), ['waiting', 'theme', 'submit'], true)) {
            return $this->redirectToRoute('app_battle_room', ['code' => $code]);
        }
        if ($battle->getStatus() === 'finished') {
            return $this->redirectToRoute('app_battle_results', ['code' => $code]);
        }

        // Timer 2 min
        $secondsLeft = 120;
        if ($battle->getVotingStartedAt() !== null) {
            $elapsed     = (new \DateTimeImmutable())->getTimestamp() - $battle->getVotingStartedAt()->getTimestamp();
            $secondsLeft = max(0, 120 - $elapsed);
        }

        // Timer expiré -> résultats
        if ($secondsLeft <= 0 && $battle->getStatus() === 'voting') {
            $this->transitionToFinished($battle, $em);
            return $this->redirectToRoute('app_battle_results', ['code' => $code]);
        }

        $participants = $battle->getParticipants()->toArray();
        $totalCount   = count($participants);

        // Si 2 participants ou moins : on passe/annule la partie vote et on va directement aux résultats
        if ($totalCount <= 2) {
            $this->transitionToFinished($battle, $em);
            return $this->redirectToRoute('app_battle_results', ['code' => $code]);
        }

        $votedCount   = array_reduce($participants, fn(int $c, BattleParticipant $p) => $c + ($p->hasVoted() ? 1 : 0), 0);

        $currentParticipant = $this->battleParticipantRepository->findOneForUserInBattle($battle, $user);

        if ($request->isMethod('POST')) {
            $token = (string) $request->request->get('_token', '');
            if (!$this->isCsrfTokenValid('battle_vote_' . $battle->getCode(), $token)) {
                $this->addFlash('danger', 'Session expirée ou jeton CSRF invalide.');
                return $this->redirectToRoute('app_battle_vote', ['code' => $code]);
            }

            // Si déjà voté, ignorer
            if ($currentParticipant !== null && $currentParticipant->hasVoted()) {
                return $this->redirectToRoute('app_battle_vote', ['code' => $code]);
            }

            $votedParticipantId = (int) $request->request->get('vote', 0);

            // Sécurité : interdiction formelle de voter pour son propre composant
            if ($currentParticipant !== null && $votedParticipantId === $currentParticipant->getId()) {
                $this->addFlash('danger', 'Vous ne pouvez pas voter pour votre propre composant.');
                return $this->redirectToRoute('app_battle_vote', ['code' => $code]);
            }

            // Marquer le participant courant comme ayant voté
            if ($currentParticipant !== null) {
                $currentParticipant->setHasVoted(true);
            }

            // Incrémenter le score du participant voté
            foreach ($participants as $p) {
                if ($p->getId() === $votedParticipantId) {
                    $p->setScore(($p->getScore() ?? 0) + 1);
                    break;
                }
            }

            $em->flush();
            $votedCount++;

            // Si tout le monde a voté -> résultats
            if ($votedCount >= $totalCount) {
                $this->transitionToFinished($battle, $em);
                return $this->redirectToRoute('app_battle_results', ['code' => $code]);
            }

            // Sinon, notifier et afficher l'attente
            $this->notifyBattle($battle->getCode(), [
                'type'       => 'player_voted',
                'votedCount' => $votedCount,
                'totalCount' => $totalCount,
            ]);

            return $this->render('battle/vote.html.twig', [
                'battle'      => $battle,
                'submissions' => [],
                'hasVoted'    => true,
                'votedCount'  => $votedCount,
                'totalCount'  => $totalCount,
                'secondsLeft' => $secondsLeft,
                'isHost'      => $battle->isHost($user),
            ]);
        }

        $hasVoted = $currentParticipant !== null && $currentParticipant->hasVoted();

        // Construire les soumissions en excluant le composant du joueur courant
        $submissions = [];
        foreach ($participants as $p) {
            if ($p->getUser() !== null && $p->getUser()->getId() === $user->getId()) {
                continue; // On n'affiche pas son propre composant
            }
            if ($p->getComponent() === null) {
                continue; // Pas encore soumis
            }

            $version = $p->getComponent()->getVersions()->first();
            $submissions[] = [
                'id'     => $p->getId(),
                'author' => $p->getUser()?->getUsername() ?? 'Anonyme',
                'html'   => ($version instanceof ComponentVersion && $version->getCode() !== null) ? $version->getCode() : 'vide',
            ];
        }

        return $this->render('battle/vote.html.twig', [
            'battle'      => $battle,
            'submissions' => $submissions,
            'hasVoted'    => $hasVoted,
            'votedCount'  => $votedCount,
            'totalCount'  => $totalCount,
            'secondsLeft' => $secondsLeft,
            'isHost'      => $battle->isHost($user),
        ]);
    }

    /**
     * Étape 5 : Résultats et classement final.
     * Si le joueur est solo, pas de classement ni de résultats affichés.
     */
    #[Route('/room/{code}/results', name: 'app_battle_results')]
    #[IsGranted('ROLE_USER')]
    public function results(string $code, EntityManagerInterface $em): Response
    {
        $battle = $this->getBattleOr404($code);
        $this->denyUnlessParticipating($battle);

        // Gardes de statut
        if ($battle->getStatus() === 'waiting') {
            return $this->redirectToRoute('app_battle_room', ['code' => $code]);
        }
        if ($battle->getStatus() === 'theme') {
            return $this->redirectToRoute('app_battle_theme', ['code' => $code]);
        }
        if ($battle->getStatus() === 'submit') {
            return $this->redirectToRoute('app_battle_submit', ['code' => $code]);
        }
        if ($battle->getStatus() === 'voting') {
            // Si le timer de 2 min est expiré, clôturer la battle
            if ($battle->getVotingStartedAt() !== null) {
                $elapsed = (new \DateTimeImmutable())->getTimestamp() - $battle->getVotingStartedAt()->getTimestamp();
                if ($elapsed >= 120) {
                    $battle->setStatus('finished');
                    $em->flush();
                } else {
                    return $this->redirectToRoute('app_battle_vote', ['code' => $code]);
                }
            } else {
                return $this->redirectToRoute('app_battle_vote', ['code' => $code]);
            }
        }

        $participants = $battle->getParticipants()->toArray();
        $isSolo = count($participants) <= 1;

        $results = [];
        if (!$isSolo) {
            usort(
                $participants,
                fn(BattleParticipant $a, BattleParticipant $b) => ($b->getScore() ?? 0) <=> ($a->getScore() ?? 0)
            );

            $results = array_map(
                fn(int $i, BattleParticipant $p) => [
                    'rank'   => $i + 1,
                    'author' => $p->getUser()->getUsername(),
                    'votes'  => $p->getScore() ?? 0,
                ],
                array_keys($participants),
                $participants
            );
        }

        return $this->render('battle/results.html.twig', [
            'battle'  => $battle,
            'results' => $results,
            'isSolo'  => $isSolo,
        ]);
    }

    /**
     * Quitter la battle (participant ou hôte).
     * Si l'hôte quitte ou qu'il ne reste plus de joueurs -> battle terminée.
     */
    #[Route('/room/{code}/leave', name: 'app_battle_leave', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function leave(string $code, Request $request, EntityManagerInterface $em): Response
    {
        $battle = $this->getBattleOr404($code);
        $this->denyUnlessParticipating($battle);

        /** @var User $user */
        $user = $this->getUser();

        $token = (string) $request->request->get('_token', '');
        if (!$this->isCsrfTokenValid('battle_leave_' . $battle->getCode(), $token)) {
            $this->addFlash('danger', 'Session expirée ou jeton CSRF invalide.');
            return $this->redirectToRoute('app_battle_room', ['code' => $code]);
        }

        $isHost = $battle->isHost($user);
        $currentParticipant = $this->battleParticipantRepository->findOneForUserInBattle($battle, $user);

        if ($currentParticipant !== null) {
            $battle->removeParticipant($currentParticipant);
            $em->remove($currentParticipant);
            $em->flush();
        }

        $remainingCount = $battle->getParticipants()->count();

        if ($remainingCount === 0) {
            // Plus aucun joueur restant -> fermeture de la battle
            $battle->setStatus('finished');
            $em->flush();

            $this->notifyBattle($battle->getCode(), [
                'type'        => 'battle_stopped',
                'redirectUrl' => $this->generateUrl('app_battle_lobby'),
            ]);
        } else {
            // Si la battle était en phase de vote et qu'il ne reste que 2 joueurs ou moins, on annule le vote et on passe direct aux résultats
            if ($battle->getStatus() === 'voting' && $remainingCount <= 2) {
                $this->transitionToFinished($battle, $em);
            } else {
                // Il reste des joueurs : on diffuse le départ et le passage éventuel en mode solo
                $this->notifyBattle($battle->getCode(), [
                    'type'         => 'player_left',
                    'player'       => $user->getUsername(),
                    'playersCount' => $remainingCount,
                    'maxPlayers'   => $battle->getMaxPlayers(),
                    'isSolo'       => ($remainingCount === 1),
                ]);
            }
        }

        return $this->redirectToRoute('app_battle_lobby');
    }

    /**
     * Arrêter la battle (hôte uniquement) — passe directement à finished.
     */
    #[Route('/room/{code}/stop', name: 'app_battle_stop', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function stop(string $code, Request $request, EntityManagerInterface $em): Response
    {
        $battle = $this->getBattleOr404($code);
        $this->denyUnlessParticipating($battle);

        /** @var User $user */
        $user = $this->getUser();

        $token = (string) $request->request->get('_token', '');
        if (!$this->isCsrfTokenValid('battle_stop_' . $battle->getCode(), $token)) {
            $this->addFlash('danger', 'Session expirée ou jeton CSRF invalide.');
            return $this->redirectToRoute('app_battle_room', ['code' => $code]);
        }

        if (!$battle->isHost($user)) {
            $this->addFlash('danger', 'Seul l\'hôte peut arrêter la battle.');
            return $this->redirectToRoute('app_battle_room', ['code' => $code]);
        }

        $battle->setStatus('finished');
        $em->flush();

        $this->notifyBattle($battle->getCode(), [
            'type'        => 'battle_stopped',
            'redirectUrl' => $this->generateUrl('app_battle_results', ['code' => $code]),
        ]);

        return $this->redirectToRoute('app_battle_results', ['code' => $code]);
    }

    // -------------------------------------------------------------------------
    // Helpers internes
    // -------------------------------------------------------------------------

    /** Transition vers l'étape voting (stocke l'heure de début du vote et notifie). */
    private function transitionToVoting(Battle $battle, EntityManagerInterface $em): void
    {
        if ($battle->getParticipants()->count() <= 2) {
            $this->transitionToFinished($battle, $em);
            return;
        }

        $battle->setStatus('voting')->setVotingStartedAt(new \DateTimeImmutable());
        $em->flush();

        $this->notifyBattle($battle->getCode(), [
            'type'        => 'step_changed',
            'step'        => 'voting',
            'redirectUrl' => $this->generateUrl('app_battle_vote', ['code' => $battle->getCode()]),
        ]);
    }

    /** Transition vers finished et notification. */
    private function transitionToFinished(Battle $battle, EntityManagerInterface $em): void
    {
        $battle->setStatus('finished');
        $em->flush();

        $this->notifyBattle($battle->getCode(), [
            'type'        => 'step_changed',
            'step'        => 'finished',
            'redirectUrl' => $this->generateUrl('app_battle_results', ['code' => $battle->getCode()]),
        ]);
    }

    private function notifyBattle(string $code, array $data): void
    {
        try {
            $update = new Update(
                'battle_' . $code,
                json_encode($data, JSON_THROW_ON_ERROR)
            );
            $this->hub->publish($update);
        } catch (\Throwable) {
            // Ne bloque pas le déroulement HTTP si le hub est temporairement indisponible
        }
    }

    private function getBattleOr404(string $code): Battle
    {
        $battle = $this->battleRepository->findByCode($code);
        if (!$battle) {
            throw $this->createNotFoundException('Battle introuvable.');
        }

        return $battle;
    }

    private function denyUnlessParticipating(Battle $battle): void
    {
        /** @var User $user */
        $user = $this->getUser();
        if (!$this->battleParticipantRepository->isParticipating($battle, $user)) {
            throw $this->createAccessDeniedException('Vous ne participez pas à cette battle.');
        }
    }

    private function renderRoomLobby(Battle $battle): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $players = $battle->getParticipants()->map(
            fn(BattleParticipant $p) => [
                'name'  => $p->getUser()->getUsername(),
                'ready' => true,
                'host'  => $battle->isHost($p->getUser()),
            ]
        )->toArray();

        return $this->render('battle/lobby.html.twig', [
            'battle'      => $battle,
            'players'     => $players,
            'openBattles' => [],
            'user'        => $user,
            'isHost'      => $battle->isHost($user),
        ]);
    }

    /**
     * Génère un code d'invitation alphanumérique unique de 6 caractères.
     */
    private function generateCode(): string
    {
        do {
            $code = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        } while ($this->battleRepository->findByCode($code) !== null);

        return $code;
    }
}