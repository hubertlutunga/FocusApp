<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

final class WebsiteController extends Controller
{
    private const SERVICES = [
        'securite' => [
            'number' => '01',
            'title' => 'Sécurité électronique',
            'intro' => 'Protéger les personnes, les accès et les espaces avec des solutions pensées pour votre bâtiment.',
            'details' => ['Vidéosurveillance', 'Contrôle d’accès et pointage', 'Alarmes anti-intrusion', 'Détection et alarme incendie', 'Barrières automatiques et accès industriels'],
        ],
        'informatique' => [
            'number' => '02',
            'title' => 'Informatique & réseaux',
            'intro' => 'Connecter vos espaces et accompagner vos usages, du câblage à la mise en service.',
            'details' => ['Assistance informatique', 'Câblage et configuration réseau', 'Réseaux Wi-Fi', 'Installation et mise en service Starlink'],
        ],
        'energie' => [
            'number' => '03',
            'title' => 'Électricité & énergie',
            'intro' => 'Préparer une alimentation adaptée à votre activité, aujourd’hui et pour la suite.',
            'details' => ['Installations électriques', 'Tableaux de distribution', 'Solutions solaires', 'Batteries et onduleurs', 'Groupes électrogènes'],
        ],
        'materiel' => [
            'number' => '04',
            'title' => 'Fourniture de matériel',
            'intro' => 'Identifier le matériel adapté à vos besoins et à votre environnement technique.',
            'details' => ['Matériel électronique', 'Équipements informatiques et réseau', 'Matériel électrique', 'Équipements solaires'],
        ],
    ];

    public function home(): void
    {
        $this->page('home', 'Des solutions pensées pour vos espaces');
    }

    public function services(): void
    {
        $key = is_string($_GET['domaine'] ?? null) ? $_GET['domaine'] : '';
        if ($key !== '' && !isset(self::SERVICES[$key])) {
            http_response_code(404);
            $this->page('not-found', 'Page introuvable');
            return;
        }
        $this->page('services', $key !== '' ? self::SERVICES[$key]['title'] : 'Nos services', ['serviceKey' => $key]);
    }

    public function projects(): void
    {
        $this->page('projects', 'Nos réalisations');
    }

    public function products(): void
    {
        $this->page('products', 'Nos produits');
    }

    public function about(): void
    {
        $this->page('about', 'À propos');
    }

    public function contact(): void
    {
        $this->page('contact', 'Contact');
    }

    private function page(string $page, string $title, array $data = []): void
    {
        $this->render('website.' . $page, array_merge([
            'pageTitle' => $title,
            'services' => self::SERVICES,
        ], $data), 'website');
    }
}
