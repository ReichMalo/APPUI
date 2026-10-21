<?php

namespace App\Service;

class ContentModerationService
{
    /**
     * Liste des termes, insultes et propos injurieux ou haineux (français et anglais).
     * @var list<string>
     */
    private const BANNED_PATTERNS = [
        // Français
        'connard', 'connasse', 'salope', 'salop', 'pute', 'putain', 'encule', 'enculer', 'enculee',
        'batard', 'batarde', 'fdp', 'fils de pute', 'nique', 'niquer', 'ta mere', 'nique ta mere',
        'chienne', 'merde', 'petasse', 'trouduc', 'trou du cul', 'abruti', 'abrutie', 'conne',
        'bordel', 'bougnoul', 'negre', 'negresse', 'sale arabe', 'sale juif', 'sale noir', 'pd',
        'pedale', 'tapette', 'gouine', 'mongol', 'triso', 'retarde',

        // Anglais
        'fuck', 'fucking', 'motherfucker', 'bitch', 'asshole', 'bastard', 'cunt', 'dick', 'pussy',
        'whore', 'slut', 'nigger', 'nigga', 'faggot', 'retard', 'cock', 'shit'
    ];

    /**
     * Vérifie si l'un des textes fournis contient des propos injurieux ou inappropriés.
     */
    public function containsInappropriateContent(?string ...$texts): bool
    {
        return !empty($this->findInappropriateWords(...$texts));
    }

    /**
     * Retourne la liste des mots injurieux détectés dans les textes analysés.
     *
     * @return list<string>
     */
    public function findInappropriateWords(?string ...$texts): array
    {
        $detected = [];

        foreach ($texts as $text) {
            if ($text === null || trim($text) === '') {
                continue;
            }

            // Normalisation : minuscules, suppression des accents simples
            $normalized = $this->normalizeText($text);

            foreach (self::BANNED_PATTERNS as $banned) {
                $pattern = '/\b' . preg_quote($banned, '/') . '\b/iu';
                if (preg_match($pattern, $normalized)) {
                    $detected[] = $banned;
                }
            }
        }

        return array_values(array_unique($detected));
    }

    /**
     * Nettoie et normalise le texte pour faciliter l'analyse (retire accents).
     */
    private function normalizeText(string $text): string
    {
        $transliterator = \Transliterator::create('NFD; [:Nonspacing Mark:] Remove; NFC;');
        if ($transliterator) {
            $text = $transliterator->transliterate($text) ?: $text;
        }

        return mb_strtolower($text, 'UTF-8');
    }
}
