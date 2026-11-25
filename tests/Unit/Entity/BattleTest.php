<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Battle;
use App\Entity\BattleParticipant;
use App\Entity\User;
use App\Enum\BattleStatus;
use PHPUnit\Framework\TestCase;

class BattleTest extends TestCase
{
    public function testInitialValues(): void
    {
        $battle = new Battle();

        $this->assertSame('waiting', $battle->getStatus());
        $this->assertSame(8, $battle->getMaxPlayers());
        $this->assertTrue($battle->isPublic());
        $this->assertCount(0, $battle->getParticipants());
        $this->assertFalse($battle->isFull());
    }

    public function testStatusTransitions(): void
    {
        $battle = new Battle();
        $statuses = ['waiting', 'theme', 'submit', 'voting', 'finished'];

        foreach ($statuses as $status) {
            $battle->setStatus($status);
            $this->assertSame($status, $battle->getStatus());
        }
    }

    public function testIsFullWhenMaxPlayersReached(): void
    {
        $battle = new Battle();
        $battle->setMaxPlayers(2);

        $p1 = new BattleParticipant();
        $p2 = new BattleParticipant();

        $battle->addParticipant($p1);
        $this->assertFalse($battle->isFull());

        $battle->addParticipant($p2);
        $this->assertTrue($battle->isFull());
    }

    public function testAddAndRemoveParticipant(): void
    {
        $battle = new Battle();
        $participant = new BattleParticipant();

        $battle->addParticipant($participant);
        $this->assertCount(1, $battle->getParticipants());
        $this->assertSame($battle, $participant->getBattle());

        $battle->removeParticipant($participant);
        $this->assertCount(0, $battle->getParticipants());
        $this->assertNull($participant->getBattle());
    }

    public function testCodeAndThemeAttributes(): void
    {
        $battle = new Battle();
        $now = new \DateTimeImmutable();

        $battle->setCode('ABC123')
               ->setComponentType('Bouton')
               ->setStyle('Cyberpunk')
               ->setContrainte('Sans JS')
               ->setCreatedAt($now);

        $this->assertSame('ABC123', $battle->getCode());
        $this->assertSame('Bouton', $battle->getComponentType());
        $this->assertSame('Cyberpunk', $battle->getStyle());
        $this->assertSame('Sans JS', $battle->getContrainte());
        $this->assertSame($now, $battle->getCreatedAt());
    }

    public function testStatusEnumAndRouteMapping(): void
    {
        $battle = new Battle();
        $this->assertSame(BattleStatus::WAITING, $battle->getStatusEnum());
        $this->assertSame('app_battle_room', $battle->getStatusEnum()->route());

        $battle->setStatus(BattleStatus::SUBMIT);
        $this->assertSame('submit', $battle->getStatus());
        $this->assertSame(BattleStatus::SUBMIT, $battle->getStatusEnum());
        $this->assertSame('app_battle_submit', $battle->getStatusEnum()->route());
    }

    public function testExpirationAndRemainingTimers(): void
    {
        $now = new \DateTimeImmutable('2026-11-18 12:00:00');
        $battle = (new Battle())->setCreatedAt($now->modify('-1 hour'));

        $this->assertFalse($battle->isExpired($now));

        $battle->setCreatedAt($now->modify('-3 hours'));
        $this->assertTrue($battle->isExpired($now));

        $battle->setStartedAt($now->modify('-10 minutes'));
        $this->assertFalse($battle->isExpired($now));
        $this->assertSame(300, $battle->getSubmitSecondsLeft($now));

        $battle->setVotingStartedAt($now->modify('-50 seconds'));
        $this->assertSame(70, $battle->getVotingSecondsLeft($now));
    }
}
