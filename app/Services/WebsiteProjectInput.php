<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;

final class WebsiteProjectInput
{
    public const TYPES = ['maison', 'immeuble', 'bureau', 'commerce', 'usine', 'entrepôt', 'autre'];
    public const PROGRESS = ['premiers plans', 'gros œuvre', 'préparation des installations', 'finitions', 'bâtiment occupé', 'rénovation'];
    public const DOMAINS = ['securite' => 'Sécurité électronique', 'informatique' => 'Informatique et réseaux', 'energie' => 'Électricité et énergie', 'materiel' => 'Fourniture de matériel', 'conseil' => 'J’ai besoin de conseils'];

    public static function validate(array $input): array
    {
        $text = static function (string $key, int $max) use ($input): string {
            $value = $input[$key] ?? '';
            if (!is_string($value)) {
                throw new InvalidArgumentException('Les champs du formulaire sont invalides.');
            }
            $value = trim($value);
            if (mb_strlen($value) > $max) {
                throw new InvalidArgumentException('Un champ dépasse la longueur autorisée.');
            }
            return $value;
        };
        $data = [
            'site_type' => $text('site_type', 30), 'city' => $text('city', 120),
            'municipality' => $text('municipality', 120), 'progress' => $text('progress', 40),
            'description' => $text('description', 10000), 'contact_name' => $text('contact_name', 150),
            'company' => $text('company', 150), 'phone' => $text('phone', 50),
            'email' => $text('email', 150), 'preferred_contact' => $text('preferred_contact', 20),
            'source' => $text('source', 100),
        ];
        $domains = $input['domains'] ?? [];
        if (!is_array($domains) || $domains === [] || count($domains) > count(self::DOMAINS)) {
            throw new InvalidArgumentException('Choisissez au moins un domaine ou demandez conseil.');
        }
        foreach ($domains as $domain) {
            if (!is_string($domain) || !isset(self::DOMAINS[$domain])) {
                throw new InvalidArgumentException('Domaine de projet invalide.');
            }
        }
        if (!in_array($data['site_type'], self::TYPES, true) || !in_array($data['progress'], self::PROGRESS, true)
            || $data['city'] === '' || $data['municipality'] === '' || $data['description'] === '' || $data['contact_name'] === '') {
            throw new InvalidArgumentException('Veuillez compléter les informations obligatoires du projet.');
        }
        if (($data['phone'] !== '' && !preg_match('/^\+?[0-9 ()-]{7,30}$/', $data['phone']))
            || ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL))) {
            throw new InvalidArgumentException('Veuillez saisir un téléphone et une adresse email valides.');
        }
        if (!in_array($data['preferred_contact'], ['telephone', 'email'], true)
            || ($data['preferred_contact'] === 'telephone' && $data['phone'] === '')
            || ($data['preferred_contact'] === 'email' && $data['email'] === '')) {
            throw new InvalidArgumentException('Renseignez le moyen de contact préféré sélectionné.');
        }
        $data['domains'] = json_encode(array_values(array_unique($domains)), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        return $data;
    }
}
