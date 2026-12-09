<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Component;
use App\Entity\ComponentVersion;
use App\Entity\Tag;
use App\Entity\User;
use App\Enum\ComponentType;
use App\Utils\SlugConverter;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly SlugConverter $slugConverter,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $now = new \DateTime();
        $immutableNow = new \DateTimeImmutable();

        // Utilisateurs de démonstration
        $users = $this->createUsers($manager, $now);

        // Catégories et tags
        $categories = $this->createCategories($manager);
        $tags = $this->createTags($manager);

        // Composants et versions associées
        $this->createComponents($manager, $users, $categories, $tags, $immutableNow);

        $manager->flush();
    }

    /**
     * @return list<User>
     */
    private function createUsers(ObjectManager $manager, \DateTime $now): array
    {
        $usersData = [
            ['email' => 'alice@appui.local', 'username' => 'AliceDev'],
            ['email' => 'bob@appui.local', 'username' => 'BobCSS'],
            ['email' => 'claire@appui.local', 'username' => 'ClaireUI'],
        ];

        $users = [];
        foreach ($usersData as $data) {
            $user = new User();
            $user
                ->setEmail($data['email'])
                ->setUsername($data['username'])
                ->setRoles(['ROLE_USER'])
                ->setPassword($this->passwordHasher->hashPassword($user, 'demo-password-not-used'))
                ->setCguValidatedAt($now)
                ->setCguUpdatedAt($now)
                ->setCreatedAt($now)
                ->setUpdatedAt($now);

            $manager->persist($user);
            $users[] = $user;
        }

        return $users;
    }

    /**
     * @return array<string, Category>
     */
    private function createCategories(ObjectManager $manager): array
    {
        $names = [
            'boutons' => 'Boutons & Actions',
            'cartes' => 'Cartes & Conteneurs',
            'formulaires' => 'Formulaires',
            'navigation' => 'Navigation',
            'loaders' => 'Animations & Loaders',
        ];

        $categories = [];
        foreach ($names as $key => $name) {
            $category = (new Category())->setName($name);
            $manager->persist($category);
            $categories[$key] = $category;
        }

        return $categories;
    }

    /**
     * @return array<string, Tag>
     */
    private function createTags(ObjectManager $manager): array
    {
        $names = [
            'css' => 'CSS pur',
            'animation' => 'Animation',
            'responsive' => 'Responsive',
            'accessible' => 'Accessible',
            'minimaliste' => 'Minimaliste',
        ];

        $tags = [];
        foreach ($names as $key => $name) {
            $tag = (new Tag())->setName($name);
            $manager->persist($tag);
            $tags[$key] = $tag;
        }

        return $tags;
    }

    /**
     * @param list<User> $users
     * @param array<string, Category> $categories
     * @param array<string, Tag> $tags
     */
    private function createComponents(
        ObjectManager $manager,
        array $users,
        array $categories,
        array $tags,
        \DateTimeImmutable $now,
    ): void {
        $definitions = [
            [
                'name' => 'Bouton Néon Pulse',
                'description' => 'Bouton d’action avec bordure lumineuse et effet de pulsation au survol.',
                'type' => ComponentType::BOUTON,
                'category' => $categories['boutons'],
                'author' => $users[0],
                'tags' => [$tags['css'], $tags['animation']],
                'versions' => [
                    [
                        'version' => '1.0.0',
                        'changelog' => 'Version initiale avec animation de survol en CSS pur.',
                        'code' => <<<'HTML'
<button class="neon-btn" type="button">Lancer l'action</button>
<style>
  .neon-btn {
    padding: 14px 28px;
    font: 600 15px/1 system-ui, sans-serif;
    color: #0f172a;
    background: #c8ff3d;
    border: 2px solid #0f172a;
    box-shadow: 4px 4px 0 #0f172a;
    cursor: pointer;
    transition: transform .15s ease, box-shadow .15s ease;
  }
  .neon-btn:hover {
    transform: translate(-2px, -2px);
    box-shadow: 6px 6px 0 #0f172a;
  }
  .neon-btn:active {
    transform: translate(2px, 2px);
    box-shadow: 1px 1px 0 #0f172a;
  }
</style>
HTML,
                    ],
                ],
            ],
            [
                'name' => 'Carte Produit Minimaliste',
                'description' => 'Carte e-commerce épurée avec badge, tarif et bouton d’ajout.',
                'type' => ComponentType::CARTE_PRODUIT,
                'category' => $categories['cartes'],
                'author' => $users[1],
                'tags' => [$tags['minimaliste'], $tags['responsive']],
                'versions' => [
                    [
                        'version' => '1.0.0',
                        'changelog' => 'Création de la carte produit de base.',
                        'code' => <<<'HTML'
<article class="product-card">
  <span class="badge">Nouveau</span>
  <h3>Clavier Mécanique 65%</h3>
  <p>Switchs tactiles silencieux, châssis aluminium brossé.</p>
  <div class="footer">
    <strong>129 €</strong>
    <button type="button">Ajouter</button>
  </div>
</article>
<style>
  .product-card {
    width: 260px;
    padding: 18px;
    background: #fff;
    border: 2px solid #111827;
    font-family: system-ui, sans-serif;
  }
  .badge {
    display: inline-block;
    padding: 3px 8px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    background: #ede9fe;
    color: #5b21b6;
  }
  .product-card h3 { margin: 10px 0 6px; font-size: 17px; color: #111827; }
  .product-card p { margin: 0 0 14px; font-size: 13px; color: #4b5563; line-height: 1.4; }
  .footer { display: flex; align-items: center; justify-content: space-between; }
  .footer strong { font-size: 18px; color: #111827; }
  .footer button {
    padding: 8px 14px;
    background: #111827;
    color: #fff;
    border: none;
    font-weight: 600;
    cursor: pointer;
  }
</style>
HTML,
                    ],
                    [
                        'version' => '1.1.0',
                        'changelog' => 'Ajout du retour visuel au clic sur le bouton Ajouter.',
                        'code' => <<<'HTML'
<article class="product-card">
  <span class="badge">Nouveau</span>
  <h3>Clavier Mécanique 65%</h3>
  <p>Switchs tactiles silencieux, châssis aluminium brossé.</p>
  <div class="footer">
    <strong>129 €</strong>
    <button type="button" onclick="this.textContent='Ajouté ✓'">Ajouter</button>
  </div>
</article>
<style>
  .product-card {
    width: 260px;
    padding: 18px;
    background: #fff;
    border: 2px solid #111827;
    font-family: system-ui, sans-serif;
  }
  .badge {
    display: inline-block;
    padding: 3px 8px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    background: #ede9fe;
    color: #5b21b6;
  }
  .product-card h3 { margin: 10px 0 6px; font-size: 17px; color: #111827; }
  .product-card p { margin: 0 0 14px; font-size: 13px; color: #4b5563; line-height: 1.4; }
  .footer { display: flex; align-items: center; justify-content: space-between; }
  .footer strong { font-size: 18px; color: #111827; }
  .footer button {
    padding: 8px 14px;
    background: #111827;
    color: #fff;
    border: none;
    font-weight: 600;
    cursor: pointer;
    transition: background .15s ease;
  }
  .footer button:hover { background: #374151; }
</style>
HTML,
                    ],
                ],
            ],
            [
                'name' => 'Formulaire Connexion Éditorial',
                'description' => 'Formulaire de connexion accessible avec états focus nets.',
                'type' => ComponentType::FORMULAIRE_CONNEXION,
                'category' => $categories['formulaires'],
                'author' => $users[2],
                'tags' => [$tags['accessible'], $tags['minimaliste']],
                'versions' => [
                    [
                        'version' => '1.0.0',
                        'changelog' => 'Structure HTML sémantique et styles de focus.',
                        'code' => <<<'HTML'
<form class="login-box" onsubmit="event.preventDefault()">
  <h2>Connexion</h2>
  <label>E-mail
    <input type="email" placeholder="vous@exemple.fr" required>
  </label>
  <label>Mot de passe
    <input type="password" placeholder="••••••••" required>
  </label>
  <button type="submit">Se connecter</button>
</form>
<style>
  .login-box {
    width: 280px;
    padding: 20px;
    background: #f9fafb;
    border: 2px solid #111827;
    font-family: system-ui, sans-serif;
    display: grid;
    gap: 12px;
  }
  .login-box h2 { margin: 0; font-size: 18px; color: #111827; }
  .login-box label { display: grid; gap: 4px; font-size: 12px; font-weight: 600; color: #374151; }
  .login-box input {
    padding: 8px 10px;
    border: 1.5px solid #9ca3af;
    background: #fff;
    font-size: 14px;
  }
  .login-box input:focus { outline: 2px solid #6366f1; border-color: #111827; }
  .login-box button {
    padding: 10px;
    background: #111827;
    color: #fff;
    border: none;
    font-weight: 600;
    cursor: pointer;
  }
</style>
HTML,
                    ],
                ],
            ],
            [
                'name' => 'Switch Toggle Interactif',
                'description' => 'Interrupteur accessible avec transition fluide et label dynamique.',
                'type' => ComponentType::TOGGLE,
                'category' => $categories['formulaires'],
                'author' => $users[0],
                'tags' => [$tags['accessible'], $tags['animation'], $tags['css']],
                'versions' => [
                    [
                        'version' => '1.0.0',
                        'changelog' => 'Première version du switch avec aria-checked.',
                        'code' => <<<'HTML'
<label class="switch-wrap">
  <input type="checkbox" class="switch-input" onchange="this.parentElement.querySelector('.state').textContent = this.checked ? 'Activé' : 'Désactivé'">
  <span class="switch-track"><span class="switch-thumb"></span></span>
  <span class="state">Désactivé</span>
</label>
<style>
  .switch-wrap {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    font: 600 14px/1 system-ui, sans-serif;
    cursor: pointer;
    user-select: none;
  }
  .switch-input { position: absolute; opacity: 0; width: 0; height: 0; }
  .switch-track {
    width: 48px;
    height: 26px;
    background: #d1d5db;
    border: 2px solid #111827;
    border-radius: 999px;
    position: relative;
    transition: background .2s ease;
  }
  .switch-thumb {
    position: absolute;
    top: 2px;
    left: 2px;
    width: 18px;
    height: 18px;
    background: #111827;
    border-radius: 50%;
    transition: transform .2s ease;
  }
  .switch-input:checked + .switch-track { background: #c8ff3d; }
  .switch-input:checked + .switch-track .switch-thumb { transform: translateX(22px); }
</style>
HTML,
                    ],
                ],
            ],
            [
                'name' => 'Loader Anneaux Orbitaux',
                'description' => 'Indicateur de chargement géométrique en CSS pur.',
                'type' => ComponentType::LOADER,
                'category' => $categories['loaders'],
                'author' => $users[2],
                'tags' => [$tags['css'], $tags['animation']],
                'versions' => [
                    [
                        'version' => '1.0.0',
                        'changelog' => 'Animation CSS infinie à double anneau.',
                        'code' => <<<'HTML'
<div class="orbit-loader" role="status" aria-label="Chargement en cours">
  <span></span>
  <span></span>
</div>
<style>
  .orbit-loader {
    position: relative;
    width: 52px;
    height: 52px;
  }
  .orbit-loader span {
    position: absolute;
    inset: 0;
    border-radius: 50%;
    border: 3px solid transparent;
    border-top-color: #111827;
    animation: spin 1s linear infinite;
  }
  .orbit-loader span:last-child {
    inset: 8px;
    border-top-color: #7c3aed;
    animation-duration: .7s;
    animation-direction: reverse;
  }
  @keyframes spin {
    to { transform: rotate(360deg); }
  }
</style>
HTML,
                    ],
                ],
            ],
        ];

        foreach ($definitions as $index => $def) {
            $component = (new Component())
                ->setName($def['name'])
                ->setDescription($def['description'])
                ->setSlug($this->slugConverter->fromName($def['name']))
                ->setStatus('published')
                ->setType($def['type'])
                ->setCategory($def['category'])
                ->setAuthor($def['author'])
                ->setCreatedAt($now->modify(sprintf('-%d days', 5 - $index)))
                ->setUpdatedAt($now);

            foreach ($def['tags'] as $tag) {
                $component->addTag($tag);
            }

            $manager->persist($component);

            foreach ($def['versions'] as $vIndex => $versionDef) {
                $version = (new ComponentVersion())
                    ->setComponent($component)
                    ->setCreatedBy($def['author'])
                    ->setVersion($versionDef['version'])
                    ->setChangelog($versionDef['changelog'])
                    ->setCode($versionDef['code'])
                    ->setCreatedAt($now->modify(sprintf('-%d hours', (count($def['versions']) - $vIndex) * 4)));

                $manager->persist($version);
            }
        }
    }
}
