<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Component;
use App\Entity\Tag;
use PHPUnit\Framework\TestCase;

class TagTest extends TestCase
{
    public function testTagInstantiationAndDefaults(): void
    {
        $tag = new Tag();

        $this->assertNull($tag->getId());
        $this->assertNull($tag->getName());
        $this->assertNull($tag->getSlug());
        $this->assertInstanceOf(\DateTimeImmutable::class, $tag->getCreatedAt());
        $this->assertInstanceOf(\DateTimeImmutable::class, $tag->getUpdatedAt());
        $this->assertCount(0, $tag->getComponents());
        $this->assertSame('', (string) $tag);
    }

    public function testTagToString(): void
    {
        $tag = new Tag();
        $tag->setName('Dark Mode');

        $this->assertSame('Dark Mode', (string) $tag);
        $this->assertSame('Dark Mode', $tag->getName());
    }

    public function testOnPrePersistGeneratesSlug(): void
    {
        $tag = new Tag();
        $tag->setName('Design Systèmes');

        $tag->onPrePersist();

        $this->assertSame('design-systemes', $tag->getSlug());
    }

    public function testAddAndRemoveComponent(): void
    {
        $tag = new Tag();
        $component = new Component();

        $tag->addComponent($component);
        $this->assertCount(1, $tag->getComponents());

        $tag->removeComponent($component);
        $this->assertCount(0, $tag->getComponents());
    }
}
