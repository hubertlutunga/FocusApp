<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Services\HrMoney;
use DomainException;
use Throwable;

final class HumanResources extends Model
{
    public function employees(): array
    {
        return $this->db->query('SELECT * FROM hr_employees ORDER BY full_name, id')->fetchAll();
    }

    public function employee(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT * FROM hr_employees WHERE id = :id');
        $statement->execute(['id' => $id]);
        return $statement->fetch() ?: null;
    }

    public function saveEmployee(?int $id, array $data): void
    {
        if ($id === null) {
            $sql = 'INSERT INTO hr_employees (employee_number, full_name, phone, email, job_title, contract_type, start_date, end_date, base_salary, is_active)
                    VALUES (:employee_number, :full_name, :phone, :email, :job_title, :contract_type, :start_date, :end_date, :base_salary, :is_active)';
        } else {
            $sql = 'UPDATE hr_employees SET employee_number = :employee_number, full_name = :full_name, phone = :phone, email = :email, job_title = :job_title, contract_type = :contract_type, start_date = :start_date, end_date = :end_date, base_salary = :base_salary, is_active = :is_active WHERE id = :id';
            $data['id'] = $id;
        }
        $this->db->prepare($sql)->execute($data);
    }

    public function payrolls(): array
    {
        return $this->db->query('SELECT * FROM hr_payrolls ORDER BY period DESC, employee_name, id DESC')->fetchAll();
    }

    public function payroll(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT * FROM hr_payrolls WHERE id = :id');
        $statement->execute(['id' => $id]);
        return $statement->fetch() ?: null;
    }

    public function payrollItems(int $id): array
    {
        $statement = $this->db->prepare('SELECT kind, label, amount FROM hr_payroll_items WHERE payroll_id = :id ORDER BY id');
        $statement->execute(['id' => $id]);
        return $statement->fetchAll();
    }

    public function createPayroll(int $employeeId, string $period, array $items, int $userId): int
    {
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare('SELECT * FROM hr_employees WHERE id = :id FOR UPDATE');
            $statement->execute(['id' => $employeeId]);
            $employee = $statement->fetch();
            if (!$employee || !(int) $employee['is_active']) {
                throw new DomainException('Agent actif introuvable.');
            }
            $base = HrMoney::cents((string) $employee['base_salary']);
            $bonuses = 0;
            $deductions = 0;
            foreach ($items as $item) {
                if ($item['kind'] === 'bonus') {
                    $bonuses += $item['cents'];
                } else {
                    $deductions += $item['cents'];
                }
            }
            $net = $base + $bonuses - $deductions;
            if ($net < 0 || $net > 99999999999999 || $bonuses > 99999999999999 || $deductions > 99999999999999) {
                throw new DomainException('Le net à payer doit être positif ou nul et dans les limites autorisées.');
            }
            $statement = $this->db->prepare('INSERT INTO hr_payrolls (employee_id, period, employee_number, employee_name, job_title, base_salary, bonus_total, deduction_total, net_salary, created_by)
                VALUES (:employee_id, :period, :employee_number, :employee_name, :job_title, :base_salary, :bonus_total, :deduction_total, :net_salary, :created_by)');
            $statement->execute([
                'employee_id' => $employeeId, 'period' => $period, 'employee_number' => $employee['employee_number'],
                'employee_name' => $employee['full_name'], 'job_title' => $employee['job_title'], 'base_salary' => HrMoney::decimal($base),
                'bonus_total' => HrMoney::decimal($bonuses), 'deduction_total' => HrMoney::decimal($deductions),
                'net_salary' => HrMoney::decimal($net), 'created_by' => $userId,
            ]);
            $id = (int) $this->db->lastInsertId();
            $statement = $this->db->prepare('INSERT INTO hr_payroll_items (payroll_id, kind, label, amount) VALUES (:payroll_id, :kind, :label, :amount)');
            foreach ($items as $item) {
                $statement->execute(['payroll_id' => $id, 'kind' => $item['kind'], 'label' => $item['label'], 'amount' => HrMoney::decimal($item['cents'])]);
            }
            $this->db->commit();
            return $id;
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    public function validatePayroll(int $id): void
    {
        $statement = $this->db->prepare("UPDATE hr_payrolls SET status = 'validated' WHERE id = :id AND status = 'draft'");
        $statement->execute(['id' => $id]);
        if ($statement->rowCount() !== 1) {
            throw new DomainException('Ce bulletin ne peut pas être validé.');
        }
    }

    public function reopenPayroll(int $id): void
    {
        $statement = $this->db->prepare("UPDATE hr_payrolls SET status = 'draft' WHERE id = :id AND status = 'validated' AND expense_id IS NULL");
        $statement->execute(['id' => $id]);
        if ($statement->rowCount() !== 1) {
            throw new DomainException('Seul un bulletin validé et non payé peut être remis en brouillon.');
        }
    }

    public function deleteDraftPayroll(int $id): void
    {
        $statement = $this->db->prepare("DELETE FROM hr_payrolls WHERE id = :id AND status = 'draft'");
        $statement->execute(['id' => $id]);
        if ($statement->rowCount() !== 1) {
            throw new DomainException('Seul un brouillon peut être supprimé.');
        }
    }

    public function payPayroll(int $id, string $date, string $method, int $userId): void
    {
        $expenseNumber = (new NumberSequence())->next('expense');
        $paymentNumber = (new NumberSequence())->next('expense_payment');
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare('SELECT * FROM hr_payrolls WHERE id = :id FOR UPDATE');
            $statement->execute(['id' => $id]);
            $payroll = $statement->fetch();
            if (!$payroll || $payroll['status'] !== 'validated') {
                throw new DomainException('Seul un bulletin validé et non payé peut être réglé.');
            }
            if (HrMoney::cents((string) $payroll['net_salary']) <= 0) {
                throw new DomainException('Le net à payer doit être strictement positif.');
            }
            $categoryId = $this->db->query("SELECT id FROM expense_categories WHERE name = 'Salaires'")->fetchColumn();
            if (!$categoryId) {
                throw new DomainException('La catégorie de dépense Salaires est introuvable.');
            }
            $statement = $this->db->prepare("INSERT INTO expenses (expense_category_id, supplier_id, expense_number, expense_date, description, amount, payment_method, payment_status, amount_paid, balance_due, settled_at, created_by, is_payroll)
                VALUES (:category, NULL, :number, :date, :description, :amount, :method, 'paid', :paid, 0, NOW(), :user, 1)");
            $statement->execute([
                'category' => $categoryId, 'number' => $expenseNumber, 'date' => $date,
                'description' => 'Paiement bulletin RH #' . $id, 'amount' => $payroll['net_salary'],
                'method' => $method, 'paid' => $payroll['net_salary'], 'user' => $userId,
            ]);
            $expenseId = (int) $this->db->lastInsertId();
            $statement = $this->db->prepare('INSERT INTO expense_payments (expense_id, payment_number, payment_date, amount, method, reference, notes, recorded_by)
                VALUES (:expense, :number, :date, :amount, :method, NULL, :notes, :user)');
            $statement->execute([
                'expense' => $expenseId, 'number' => $paymentNumber, 'date' => $date,
                'amount' => $payroll['net_salary'], 'method' => $method, 'notes' => 'Paiement intégral de paie.', 'user' => $userId,
            ]);
            $statement = $this->db->prepare("UPDATE hr_payrolls SET status = 'paid', expense_id = :expense, paid_at = :date, payment_method = :method WHERE id = :id");
            $statement->execute(['expense' => $expenseId, 'date' => $date, 'method' => $method, 'id' => $id]);
            (new ActivityLog())->log('pay', 'Paiement du bulletin RH #' . $id, 'ressources_humaines', $userId);
            $this->db->commit();
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    public function absences(): array
    {
        return $this->db->query('SELECT a.*, e.full_name, e.employee_number FROM hr_absences a JOIN hr_employees e ON e.id = a.employee_id ORDER BY a.start_date DESC, a.id DESC')->fetchAll();
    }

    public function addAbsence(array $data): void
    {
        $statement = $this->db->prepare('INSERT INTO hr_absences (employee_id, kind, start_date, end_date, reason, status, created_by) VALUES (:employee_id, :kind, :start_date, :end_date, :reason, :status, :created_by)');
        $statement->execute($data);
    }

    public function setAbsenceStatus(int $id, string $status): void
    {
        $statement = $this->db->prepare('UPDATE hr_absences SET status = :status WHERE id = :id');
        $statement->execute(['status' => $status, 'id' => $id]);
        if ($statement->rowCount() === 0) {
            $statement = $this->db->prepare('SELECT id FROM hr_absences WHERE id = :id');
            $statement->execute(['id' => $id]);
            if (!$statement->fetch()) {
                throw new DomainException('Absence introuvable.');
            }
        }
    }

    public function advances(): array
    {
        return $this->db->query('SELECT a.*, e.full_name, e.employee_number, COALESCE((SELECT SUM(r.amount) FROM hr_advance_repayments r WHERE r.advance_id = a.id), 0) AS repaid FROM hr_advances a JOIN hr_employees e ON e.id = a.employee_id ORDER BY a.id DESC')->fetchAll();
    }

    public function addAdvance(array $data): void
    {
        $statement = $this->db->prepare('INSERT INTO hr_advances (employee_id, kind, issued_date, amount, note, created_by) VALUES (:employee_id, :kind, :issued_date, :amount, :note, :created_by)');
        $statement->execute($data);
    }

    public function repayments(int $id): array
    {
        $statement = $this->db->prepare('SELECT * FROM hr_advance_repayments WHERE advance_id = :id ORDER BY id DESC');
        $statement->execute(['id' => $id]);
        return $statement->fetchAll();
    }

    public function allRepayments(): array
    {
        return $this->db->query('SELECT r.*, e.full_name FROM hr_advance_repayments r JOIN hr_advances a ON a.id = r.advance_id JOIN hr_employees e ON e.id = a.employee_id ORDER BY r.id DESC')->fetchAll();
    }

    public function repayAdvance(int $id, string $date, int $cents, string $note, int $userId): void
    {
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare('SELECT * FROM hr_advances WHERE id = :id FOR UPDATE');
            $statement->execute(['id' => $id]);
            $advance = $statement->fetch();
            if (!$advance) {
                throw new DomainException('Avance introuvable.');
            }
            $statement = $this->db->prepare('SELECT COALESCE(SUM(amount), 0) FROM hr_advance_repayments WHERE advance_id = :id');
            $statement->execute(['id' => $id]);
            $balance = HrMoney::cents((string) $advance['amount']) - HrMoney::cents((string) $statement->fetchColumn());
            if ($cents <= 0 || $cents > $balance) {
                throw new DomainException('Le remboursement doit être positif et inférieur ou égal au solde.');
            }
            $statement = $this->db->prepare('INSERT INTO hr_advance_repayments (advance_id, repayment_date, amount, note, created_by) VALUES (:id, :date, :amount, :note, :user)');
            $statement->execute(['id' => $id, 'date' => $date, 'amount' => HrMoney::decimal($cents), 'note' => $note, 'user' => $userId]);
            $this->db->commit();
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }
}
