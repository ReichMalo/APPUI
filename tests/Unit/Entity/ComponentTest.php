<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Component;
use App\Entity\ComponentVersion;
use App\Entity\User;
use App\Enum\ComponentType;
use PHPUnit\Framework\TestCase;

class ComponentTest extends TestCase
{
    public function testComponentInitialization(): void
    {
        $component = new Component();

        $this->assertNull($component->getId());
        $this->assertNull($component->getName());
        $this->assertNull($component->getSlug());
        $this->assertNull($component->getDescription());
        $this->assertNull($component->getType());
        $this->assertCount(0, $component->getVersions());
        $this->assertNull($component->getLatestVersion());
    }

    public function testGetLatestVersionReturnsMostRecent(): void
    {
        $component = new Component();

        $v1 = new ComponentVersion();
        $v1->setVersion('1.0.0')
           ->setCreatedAt(new \DateTimeImmutable('2026-01-01 10:00:00'));

        $v2 = new ComponentVersion();
        $v2->setVersion('1.1.0')
           ->setCreatedAt(new \DateTimeImmutable('2026-02-01 10:00:00'));

        $v3 = new ComponentVersion();
        $v3->setVersion('1.0.1')
           ->setCreatedAt(new \DateTimeImmutable('2026-01-15 10:00:00'));

        $component->addVersion($v1);
        $component->addVersion($v2);
        $component->addVersion($v3);

        $latest = $component->getLatestVersion();

        $this->assertNotNull($latest);
        $this->assertSame('1.1.0', $latest->getVersion());
    }

    public function testComponentProperties(): void
    {
        $component = new Component();
        $user = new User();
        $now = new \DateTimeImmutable();

        $component->setName('Navbar Éditoriale')
                  ->setSlug('navbar-editoriale')
                  ->setDescription('Une barre de navigation élégante')
                  ->setStatus('published')
                  ->setType(ComponentType::BARRE_NAVIGATION)
                  ->setAuthor($user)
                  ->setCreatedAt($now)
                  ->setUpdatedAt($now);

        $this->assertSame('Navbar Éditoriale', $component->getName());
        $this->assertSame('navbar-editoriale', $component->getSlug());
        $this->assertSame('Une barre de navigation élégante', $component->getDescription());
        $this->assertSame('published', $component->getStatus());
        $this->assertSame(ComponentType::BARRE_NAVIGATION, $component->getType());
        $this->assertSame($user, $component->getAuthor());
        $this->assertSame($now, $component->getCreatedAt());
        $this->assertSame($now, $component->getUpdatedAt());
    }
}
