<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Models\WebsiteProject;
use App\Services\WebsiteProjectInput;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class WebsiteProjectController extends Controller
{
    private const STATUSES = [
        'nouvelle' => 'Nouvelle demande',
        'contacte' => 'Client contacté',
        'visite' => 'Visite prévue',
        'devis' => 'Devis envoyé',
        'cloturee' => 'Clôturée',
    ];

    public function form(): void
    {
        $this->render('website.project-form', [
            'pageTitle' => 'Présenter mon projet',
            'errors' => Session::consumeFlash('website_error', ''),
            'old' => Session::get('website_project_input', []),
            'success' => Session::consumeFlash('website_success', ''),
            'domains' => WebsiteProjectInput::DOMAINS,
            'types' => WebsiteProjectInput::TYPES,
            'progressOptions' => WebsiteProjectInput::PROGRESS,
        ], 'website');
    }

    public function store(): void
    {
        $token = $_POST['_token'] ?? '';
        if (!is_string($token) || !hash_equals((string) Session::get((string) config('app.csrf_key', '_csrf_token'), ''), $token) || $token === '') {
            http_response_code(403);
            exit('Votre session a expiré. Revenez au formulaire et réessayez.');
        }
        if (!empty($_POST['website'])) {
            http_response_code(400);
            exit('Demande invalide.');
        }
        Session::set('website_project_input', $_POST);
        $uploadedPath = null;
        try {
            $data = WebsiteProjectInput::validate($_POST);
            $data += ['attachment_name' => null, 'attachment_path' => null, 'attachment_mime' => null];
            $file = $_FILES['attachment'] ?? null;
            if (is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))
                    || (int) ($file['size'] ?? 0) <= 0 || (int) $file['size'] > 5 * 1024 * 1024) {
                    throw new InvalidArgumentException('Le fichier doit être valide et ne pas dépasser 5 Mo.');
                }
                $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
                $extensions = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
                if (!isset($extensions[$mime])) {
                    throw new InvalidArgumentException('Seuls les fichiers PDF, JPEG et PNG sont acceptés.');
                }
                $root = $this->privateDirectory();
                $name = bin2hex(random_bytes(24)) . '.' . $extensions[$mime];
                $uploadedPath = $root . DIRECTORY_SEPARATOR . $name;
                if (!move_uploaded_file($file['tmp_name'], $uploadedPath)) {
                    throw new RuntimeException('Impossible de conserver le document.');
                }
                $data['attachment_name'] = mb_substr(basename((string) $file['name']), 0, 255);
                $data['attachment_path'] = $name;
                $data['attachment_mime'] = $mime;
            }
            $reference = (new WebsiteProject())->create($data);
            Session::forget('website_project_input');
            Session::flash('website_success', $reference);
        } catch (InvalidArgumentException $exception) {
            if ($uploadedPath !== null && is_file($uploadedPath)) {
                unlink($uploadedPath);
            }
            Session::flash('website_error', $exception->getMessage());
        } catch (Throwable $exception) {
            if ($uploadedPath !== null && is_file($uploadedPath)) {
                unlink($uploadedPath);
            }
            error_log('Website project submission failed: ' . get_class($exception));
            Session::flash('website_error', 'La demande n’a pas pu être enregistrée. Veuillez réessayer ou nous contacter par téléphone.');
        }
        $this->redirect('/site/projet');
    }

    public function adminIndex(): void
    {
        $this->render('website-admin.projects', [
            'pageTitle' => 'Demandes du site web',
            'projects' => (new WebsiteProject())->all(),
            'statuses' => self::STATUSES,
        ]);
    }

    public function adminShow(): void
    {
        $model = new WebsiteProject();
        $project = $model->find((int) ($_GET['id'] ?? 0));
        if (!$project) {
            http_response_code(404);
            exit('Demande introuvable.');
        }
        $this->render('website-admin.project', [
            'pageTitle' => 'Demande ' . $project['reference'],
            'project' => $project,
            'history' => $model->history((int) $project['id']),
            'statuses' => self::STATUSES,
            'domains' => WebsiteProjectInput::DOMAINS,
        ]);
    }

    public function adminUpdate(): void
    {
        verify_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        $status = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';
        $model = new WebsiteProject();
        if (!isset(self::STATUSES[$status]) || !$model->find($id)) {
            Session::flash('alert', ['icon' => 'error', 'title' => 'Demande invalide', 'text' => 'La demande ou son statut est invalide.']);
            $this->redirect('/website-admin/projects');
        }
        $model->setStatus($id, $status, (int) Auth::id());
        Session::flash('alert', ['icon' => 'success', 'title' => 'Statut mis à jour', 'text' => 'Le suivi de la demande a été enregistré.']);
        $this->redirect('/website-admin/project?id=' . $id);
    }

    public function download(): void
    {
        $project = (new WebsiteProject())->find((int) ($_GET['id'] ?? 0));
        $name = $project['attachment_path'] ?? '';
        if (!is_string($name) || !preg_match('/^[a-f0-9]{48}\.(pdf|jpg|png)$/', $name)) {
            http_response_code(404);
            exit('Document introuvable.');
        }
        $path = $this->privateDirectory() . DIRECTORY_SEPARATOR . $name;
        if (!is_file($path) || is_link($path)) {
            http_response_code(404);
            exit('Document introuvable.');
        }
        header('Content-Type: ' . $project['attachment_mime']);
        header('Content-Disposition: attachment; filename="document-projet.' . pathinfo($name, PATHINFO_EXTENSION) . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($path);
    }

    private function privateDirectory(): string
    {
        $configured = getenv('FOCUS_PRIVATE_UPLOAD_DIR');
        $directory = $configured ? realpath($configured) : false;
        $documentRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
        if ($directory === false || $documentRoot === false || !is_dir($directory) || !is_writable($directory)
            || $directory === $documentRoot || str_starts_with($directory, $documentRoot . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Le stockage privé des documents n’est pas configuré.');
        }
        return $directory;
    }
}
