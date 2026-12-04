<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use Throwable;

final class WebsiteProject extends Model
{
    public function create(array $data): string
    {
        $reference = 'PROJ-' . strtoupper(bin2hex(random_bytes(6)));
        $data['reference'] = $reference;
        $sql = 'INSERT INTO website_projects (reference, site_type, city, municipality, progress, domains, description, contact_name, company, phone, email, preferred_contact, source, attachment_name, attachment_path, attachment_mime)
                VALUES (:reference, :site_type, :city, :municipality, :progress, :domains, :description, :contact_name, :company, :phone, :email, :preferred_contact, :source, :attachment_name, :attachment_path, :attachment_mime)';
        $this->db->prepare($sql)->execute($data);
        return $reference;
    }

    public function all(): array
    {
        return $this->db->query('SELECT id, reference, contact_name, city, status, created_at FROM website_projects ORDER BY id DESC')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT * FROM website_projects WHERE id = :id');
        $statement->execute(['id' => $id]);
        $project = $statement->fetch();
        return $project ?: null;
    }

    public function history(int $id): array
    {
        $statement = $this->db->prepare('SELECT h.status, h.created_at, u.full_name FROM website_project_history h JOIN users u ON u.id = h.user_id WHERE h.project_id = :id ORDER BY h.id DESC');
        $statement->execute(['id' => $id]);
        return $statement->fetchAll();
    }

    public function setStatus(int $id, string $status, int $userId): void
    {
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare('UPDATE website_projects SET status = :status WHERE id = :id');
            $statement->execute(['status' => $status, 'id' => $id]);
            $statement = $this->db->prepare('INSERT INTO website_project_history (project_id, user_id, status) VALUES (:id, :user, :status)');
            $statement->execute(['id' => $id, 'user' => $userId, 'status' => $status]);
            $this->db->commit();
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }
}
