<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\WebsiteProject;
use App\Services\WebsiteProjectInput;

require __DIR__ . '/../app/Core/Database.php';
require __DIR__ . '/../app/Core/Model.php';
require __DIR__ . '/../app/Models/WebsiteProject.php';
require __DIR__ . '/../app/Services/WebsiteProjectInput.php';

function assertWebsite(bool $result, string $message): void
{
    if (!$result) {
        throw new RuntimeException($message);
    }
}

$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$db->exec('PRAGMA foreign_keys = ON');
$db->exec("CREATE TABLE website_projects (id INTEGER PRIMARY KEY AUTOINCREMENT, reference TEXT UNIQUE, site_type TEXT, city TEXT, municipality TEXT, progress TEXT, domains TEXT, description TEXT, contact_name TEXT, company TEXT, phone TEXT, email TEXT, preferred_contact TEXT, source TEXT, attachment_name TEXT, attachment_path TEXT, attachment_mime TEXT, status TEXT DEFAULT 'nouvelle', created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
$db->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, full_name TEXT)');
$db->exec('CREATE TABLE website_project_history (id INTEGER PRIMARY KEY AUTOINCREMENT, project_id INTEGER REFERENCES website_projects(id), user_id INTEGER REFERENCES users(id), status TEXT, created_at TEXT DEFAULT CURRENT_TIMESTAMP)');
$db->exec("INSERT INTO users VALUES (1, 'Administrateur')");
$property = new ReflectionProperty(Database::class, 'connection');
$property->setValue(null, $db);

$input = [
    'site_type' => 'immeuble', 'city' => 'Kinshasa', 'municipality' => 'Gombe',
    'progress' => 'premiers plans', 'domains' => ['informatique', 'energie'],
    'description' => 'Câblage et alimentation', 'contact_name' => 'Test',
    'phone' => '+243 810 000 000', 'email' => '', 'preferred_contact' => 'telephone',
    'source' => 'informatique',
];
$data = WebsiteProjectInput::validate($input);
$data += ['attachment_name' => null, 'attachment_path' => null, 'attachment_mime' => null];
$model = new WebsiteProject();
$reference = $model->create($data);
$project = $model->all()[0];
assertWebsite(str_starts_with($reference, 'PROJ-') && $project['reference'] === $reference, 'Reference must be stored');
$saved = $model->find((int) $project['id']);
assertWebsite(json_decode($saved['domains'], true) === ['informatique', 'energie'], 'Domains must be stored');
assertWebsite($saved['city'] === 'Kinshasa' && $saved['phone'] === '+243 810 000 000', 'Contact data must be stored');
$model->setStatus((int) $project['id'], 'visite', 1);
assertWebsite($model->find((int) $project['id'])['status'] === 'visite', 'Status must update');
assertWebsite($model->history((int) $project['id'])[0]['status'] === 'visite', 'Status history must be stored');
try {
    $model->setStatus((int) $project['id'], 'devis', 999);
    throw new RuntimeException('Invalid user unexpectedly accepted');
} catch (PDOException) {
    assertWebsite($model->find((int) $project['id'])['status'] === 'visite', 'Failed history must roll back status');
}
foreach ([
    ['domains' => ['invalid']],
    ['site_type' => ['maison']],
    ['email' => 'not-an-email'],
    ['phone' => '', 'email' => '', 'preferred_contact' => 'telephone'],
    ['phone' => 'abc', 'preferred_contact' => 'telephone'],
] as $invalid) {
    try {
        WebsiteProjectInput::validate(array_replace($input, $invalid));
        throw new RuntimeException('Invalid request unexpectedly accepted');
    } catch (InvalidArgumentException) {
    }
}
echo "Website project tests passed.\n";
