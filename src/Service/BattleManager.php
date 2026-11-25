<?php

namespace App\Service;

use App\Entity\Battle;
use App\Entity\BattleParticipant;
use App\Entity\Component;
use App\Entity\ComponentVersion;
use App\Entity\User;
use App\Enum\BattleStatus;
use App\Enum\ComponentType;
use App\Enum\Contrainte;
use App\Enum\Style;
use App\Repository\BattleParticipantRepository;
use App\Repository\BattleRepository;
use App\Repository\ComponentRepository;
use App\Utils\SlugConverter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class BattleManager
{
    public function __construct(
        private BattleRepository $battleRepository,
        private BattleParticipantRepository $participantRepository,
        private ComponentRepository $componentRepository,
        private SlugConverter $slugConverter,
        private EntityManagerInterface $em,
        private HubInterface $hub,
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    /**
     * Récupère la battle active de l'utilisateur et la clôture automatiquement si elle a expiré.
     */
    public function findActiveNonExpiredBattleForUser(User $user): ?Battle
    {
        $activeBattle = $this->battleRepository->findActiveBattleForUser($user);
        if ($activeBattle === null) {
            return null;
        }

        if ($activeBattle->isExpired()) {
            $activeBattle->setStatus(BattleStatus::FINISHED);
            $this->em->flush();

            return null;
        }

        return $activeBattle;
    }

    public function createBattle(User $host, bool $isPublic): Battle
    {
        $now = new \DateTimeImmutable();

        $battle = (new Battle())
            ->setCode($this->generateUniqueCode())
            ->setStatus(BattleStatus::WAITING)
            ->setMaxPlayers(8)
            ->setIsPublic($isPublic)
            ->setCreatedAt($now);

        $participant = (new BattleParticipant())
            ->setBattle($battle)
            ->setUser($host)
            ->setJoinedAt($now);

        $this->em->persist($battle);
        $this->em->persist($participant);
        $this->em->flush();

        return $battle;
    }

    public function addParticipant(Battle $battle, User $user): void
    {
        $participant = (new BattleParticipant())
            ->setBattle($battle)
            ->setUser($user)
            ->setJoinedAt(new \DateTimeImmutable());

        $this->em->persist($participant);
        $this->em->flush();

        $this->publish($battle->getCode(), [
            'type'         => 'player_joined',
            'player'       => [
                'name'  => $user->getUsername(),
                'ready' => true,
                'host'  => false,
            ],
            'playersCount' => $battle->getParticipants()->count(),
            'maxPlayers'   => $battle->getMaxPlayers(),
        ]);
    }

    public function startTheme(Battle $battle): void
    {
        if ($battle->getStatusEnum() !== BattleStatus::WAITING) {
            return;
        }

        $battle->setStatus(BattleStatus::THEME);
        $this->em->flush();

        $this->publish($battle->getCode(), [
            'type'        => 'step_changed',
            'step'        => BattleStatus::THEME->value,
            'redirectUrl' => $this->urlGenerator->generate('app_battle_theme', ['code' => $battle->getCode()]),
        ]);
    }

    /**
     * @return array{componentType: string, style: string, contrainte: string}
     */
    public function spinTheme(Battle $battle): array
    {
        $componentTypes = ComponentType::values();
        $styles         = Style::values();
        $contraintes    = Contrainte::values();

        $picked = [
            'componentType' => $componentTypes[array_rand($componentTypes)],
            'style'         => $styles[array_rand($styles)],
            'contrainte'    => $contraintes[array_rand($contraintes)],
        ];

        $battle
            ->setComponentType($picked['componentType'])
            ->setStyle($picked['style'])
            ->setContrainte($picked['contrainte']);

        $this->em->flush();

        $this->publish($battle->getCode(), ['type' => 'slot_spun'] + $picked);

        return $picked;
    }

    public function startSubmit(Battle $battle): void
    {
        if ($battle->getStatusEnum() !== BattleStatus::THEME) {
            return;
        }

        $battle
            ->setStatus(BattleStatus::SUBMIT)
            ->setStartedAt(new \DateTimeImmutable());

        $this->em->flush();

        $this->publish($battle->getCode(), [
            'type'        => 'step_changed',
            'step'        => BattleStatus::SUBMIT->value,
            'redirectUrl' => $this->urlGenerator->generate('app_battle_submit', ['code' => $battle->getCode()]),
        ]);
    }

    /**
     * Enregistre la soumission d'un participant et retourne true si tous les joueurs ont soumis.
     */
    public function recordSubmission(
        Battle $battle,
        ?BattleParticipant $participant,
        User $user,
        string $htmlCode,
        string $cssCode,
        string $jsCode
    ): bool {
        $now = new \DateTimeImmutable();
        $fullCode = $this->assembleCode($htmlCode, $cssCode, $jsCode);

        $themeType = $battle->getComponentType();
        $name = $themeType
            ? sprintf('Battle %s — %s', $themeType, $user->getUsername())
            : sprintf('Battle — %s', $user->getUsername());

        $component = (new Component())
            ->setName($name)
            ->setSlug($this->generateUniqueComponentSlug($name))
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

        if ($themeType !== null) {
            $component->setType(ComponentType::tryFrom($themeType));
        }

        $version = (new ComponentVersion())
            ->setComponent($component)
            ->setVersion('1.0.0')
            ->setCode($fullCode)
            ->setChangelog('Soumission Battle')
            ->setCreatedBy($user)
            ->setCreatedAt($now);

        $this->em->persist($component);
        $this->em->persist($version);

        if ($participant !== null) {
            $participant->setSubmittedAt($now)->setComponent($component);
        }

        $this->em->flush();

        $totalCount     = $battle->getParticipants()->count();
        $submittedCount = $battle->countSubmittedParticipants();

        if ($submittedCount >= $totalCount) {
            $this->transitionToVotingOrFinished($battle);

            return true;
        }

        $this->publish($battle->getCode(), [
            'type'           => 'player_submitted',
            'submittedCount' => $submittedCount,
            'totalCount'     => $totalCount,
        ]);

        return false;
    }

    /**
     * Enregistre le vote d'un participant et retourne true si tous les joueurs ont voté.
     */
    public function recordVote(
        Battle $battle,
        ?BattleParticipant $voter,
        int $votedParticipantId
    ): bool {
        if ($voter !== null) {
            $voter->setHasVoted(true);
        }

        foreach ($battle->getParticipants() as $participant) {
            if ($participant->getId() === $votedParticipantId) {
                $participant->setScore(($participant->getScore() ?? 0) + 1);
                break;
            }
        }

        $this->em->flush();

        $totalCount = $battle->getParticipants()->count();
        $votedCount = $battle->countVotedParticipants();

        if ($votedCount >= $totalCount) {
            $this->transitionToFinished($battle);

            return true;
        }

        $this->publish($battle->getCode(), [
            'type'       => 'player_voted',
            'votedCount' => $votedCount,
            'totalCount' => $totalCount,
        ]);

        return false;
    }

    public function leaveBattle(Battle $battle, User $user): void
    {
        $participant = $this->participantRepository->findOneForUserInBattle($battle, $user);

        if ($participant !== null) {
            $battle->removeParticipant($participant);
            $this->em->remove($participant);
            $this->em->flush();
        }

        $remainingCount = $battle->getParticipants()->count();

        if ($remainingCount === 0) {
            $battle->setStatus(BattleStatus::FINISHED);
            $this->em->flush();

            $this->publish($battle->getCode(), [
                'type'        => 'battle_stopped',
                'redirectUrl' => $this->urlGenerator->generate('app_battle_lobby'),
            ]);

            return;
        }

        if ($battle->getStatusEnum() === BattleStatus::VOTING && $remainingCount <= 2) {
            $this->transitionToFinished($battle);

            return;
        }

        $this->publish($battle->getCode(), [
            'type'         => 'player_left',
            'player'       => $user->getUsername(),
            'playersCount' => $remainingCount,
            'maxPlayers'   => $battle->getMaxPlayers(),
            'isSolo'       => $remainingCount === 1,
        ]);
    }

    public function stopBattle(Battle $battle): void
    {
        $battle->setStatus(BattleStatus::FINISHED);
        $this->em->flush();

        $this->publish($battle->getCode(), [
            'type'        => 'battle_stopped',
            'redirectUrl' => $this->urlGenerator->generate('app_battle_results', ['code' => $battle->getCode()]),
        ]);
    }

    public function transitionToVotingOrFinished(Battle $battle): void
    {
        if ($battle->getParticipants()->count() <= 2) {
            $this->transitionToFinished($battle);

            return;
        }

        $battle
            ->setStatus(BattleStatus::VOTING)
            ->setVotingStartedAt(new \DateTimeImmutable());

        $this->em->flush();

        $this->publish($battle->getCode(), [
            'type'        => 'step_changed',
            'step'        => BattleStatus::VOTING->value,
            'redirectUrl' => $this->urlGenerator->generate('app_battle_vote', ['code' => $battle->getCode()]),
        ]);
    }

    public function transitionToFinished(Battle $battle): void
    {
        $battle->setStatus(BattleStatus::FINISHED);
        $this->em->flush();

        $this->publish($battle->getCode(), [
            'type'        => 'step_changed',
            'step'        => BattleStatus::FINISHED->value,
            'redirectUrl' => $this->urlGenerator->generate('app_battle_results', ['code' => $battle->getCode()]),
        ]);
    }

    /**
     * @return list<array{name: string, ready: bool, host: bool}>
     */
    public function buildLobbyPlayers(Battle $battle): array
    {
        $players = [];
        foreach ($battle->getParticipants() as $participant) {
            $participantUser = $participant->getUser();
            $players[] = [
                'name'  => $participantUser?->getUsername() ?? 'Anonyme',
                'ready' => true,
                'host'  => $participantUser !== null && $battle->isHost($participantUser),
            ];
        }

        return $players;
    }

    /**
     * @return list<array{id: ?int, author: string, html: string}>
     */
    public function buildOtherSubmissions(Battle $battle, User $currentUser): array
    {
        $submissions = [];
        foreach ($battle->getParticipants() as $participant) {
            if ($participant->getUser()?->getId() === $currentUser->getId()) {
                continue;
            }
            $component = $participant->getComponent();
            if ($component === null) {
                continue;
            }

            $version = $component->getVersions()->first();
            $submissions[] = [
                'id'     => $participant->getId(),
                'author' => $participant->getUser()?->getUsername() ?? 'Anonyme',
                'html'   => ($version instanceof ComponentVersion && $version->getCode() !== null)
                    ? $version->getCode()
                    : 'vide',
            ];
        }

        return $submissions;
    }

    /**
     * @return list<array{rank: int, author: string, votes: int}>
     */
    public function buildRankings(Battle $battle): array
    {
        $participants = $battle->getParticipants()->toArray();
        if (count($participants) <= 1) {
            return [];
        }

        usort(
            $participants,
            static fn(BattleParticipant $a, BattleParticipant $b) => ($b->getScore() ?? 0) <=> ($a->getScore() ?? 0)
        );

        return array_map(
            static fn(int $i, BattleParticipant $p) => [
                'rank'   => $i + 1,
                'author' => $p->getUser()?->getUsername() ?? 'Anonyme',
                'votes'  => $p->getScore() ?? 0,
            ],
            array_keys($participants),
            $participants
        );
    }

    private function assembleCode(string $htmlCode, string $cssCode, string $jsCode): string
    {
        $parts = array_filter([
            $cssCode !== '' ? "<style>\n{$cssCode}\n</style>" : '',
            $htmlCode,
            $jsCode !== '' ? "<script>\n{$jsCode}\n</script>" : '',
        ], static fn(string $part) => $part !== '');

        return $parts === [] ? 'vide' : implode("\n", $parts);
    }

    private function generateUniqueComponentSlug(string $name): string
    {
        $baseSlug = $this->slugConverter->fromName($name);
        $slug     = $baseSlug;
        $suffix   = 1;

        while ($this->componentRepository->slugExists($slug)) {
            $slug = $baseSlug . '-' . $suffix;
            $suffix++;
        }

        return $slug;
    }

    private function generateUniqueCode(): string
    {
        do {
            $code = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        } while ($this->battleRepository->findByCode($code) !== null);

        return $code;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function publish(?string $code, array $payload): void
    {
        if ($code === null || $code === '') {
            return;
        }

        try {
            $this->hub->publish(new Update(
                'battle_' . $code,
                json_encode($payload, JSON_THROW_ON_ERROR)
            ));
        } catch (\Throwable) {
            // Ne bloque pas le déroulement HTTP si le hub Mercure est indisponible
        }
    }
}
