<?php

namespace App\Utils;

use Symfony\Component\String\Slugger\SluggerInterface;

final readonly class SlugConverter
{
    public function __construct(
        private SluggerInterface $slugger
    ) {
    }

    public function fromName(string $name): string
    {
        return $this->slugger->slug($name)->lower()->toString();
    }
}
