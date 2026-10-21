<?php

namespace App\Tests\Unit\Utils;

use App\Utils\SlugConverter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\String\Slugger\AsciiSlugger;

class SlugConverterTest extends TestCase
{
    private SlugConverter $converter;

    protected function setUp(): void
    {
        $this->converter = new SlugConverter(new AsciiSlugger());
    }

    public function testFromNameConvertsSpacesToDashesAndLowercases(): void
    {
        $result = $this->converter->fromName('Bouton Editorial Moderne');
        $this->assertSame('bouton-editorial-moderne', $result);
    }

    public function testFromNameHandlesAccentsAndSpecialCharacters(): void
    {
        $result = $this->converter->fromName('Carte de présentation élancée & stylisée !');
        $this->assertSame('carte-de-presentation-elancee-stylisee', $result);
    }

    public function testFromNameHandlesMultipleConsecutiveSpaces(): void
    {
        $result = $this->converter->fromName('Composant    avec   espaces');
        $this->assertSame('composant-avec-espaces', $result);
    }
}
