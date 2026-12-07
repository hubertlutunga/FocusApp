<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Models\ActivityLog;
use App\Models\HumanResources;
use App\Services\DocumentPdfService;
use App\Services\HrMoney;
use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;
use PDOException;
use Throwable;

final class HumanResourcesController extends Controller
{
    private bool $auditFailed = false;

    public function __construct()
    {
        header('Cache-Control: private, no-store');
    }

    public function index(): void
    {
        $model = new HumanResources();
        $this->render('hr.index', [
            'pageTitle' => 'Ressources humaines',
            'employees' => $model->employees(), 'payrolls' => $model->payrolls(),
            'absences' => $model->absences(), 'advances' => $model->advances(), 'repayments' => $model->allRepayments(),
        ]);
    }

    public function employeeForm(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $employee = $id > 0 ? (new HumanResources())->employee($id) : null;
        if ($id > 0 && !$employee) {
            http_response_code(404);
            exit('Agent introuvable.');
        }
        $this->render('hr.employee-form', ['pageTitle' => $employee ? 'Modifier un agent' : 'Nouvel agent', 'employee' => $employee]);
    }

    public function saveEmployee(): void
    {
        verify_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        $this->handle('/hr/employee' . ($id > 0 ? '?id=' . $id : ''), function () use ($id): void {
            $model = new HumanResources();
            if ($id < 0 || ($id > 0 && !$model->employee($id))) {
                throw new InvalidArgumentException('Agent introuvable.');
            }
            $email = $this->text('email', 150);
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('Adresse email invalide.');
            }
            $start = $this->date('start_date');
            $end = $this->text('end_date', 10);
            if ($end !== '') {
                $end = $this->validDate($end);
                if ($end < $start) {
                    throw new InvalidArgumentException('La fin du contrat doit suivre son début.');
                }
            }
            $model->saveEmployee($id > 0 ? $id : null, [
                'employee_number' => $this->text('employee_number', 50, true),
                'full_name' => $this->text('full_name', 150, true),
                'phone' => $this->text('phone', 50), 'email' => $email,
                'job_title' => $this->text('job_title', 150, true),
                'contract_type' => $this->text('contract_type', 100, true),
                'start_date' => $start, 'end_date' => $end !== '' ? $end : null,
                'base_salary' => HrMoney::decimal(HrMoney::cents($this->text('base_salary', 20, true))),
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
            ]);
            $this->audit('save', 'Fiche agent RH enregistrée');
        }, '/hr');
    }

    public function payrollForm(): void
    {
        $this->render('hr.payroll-form', ['pageTitle' => 'Préparer un bulletin', 'employees' => (new HumanResources())->employees()]);
    }

    public function createPayroll(): void
    {
        verify_csrf();
        $this->handle('/hr/payroll/create', function (): void {
            $month = $this->text('period', 7, true);
            if (!preg_match('/^\d{4}-\d{2}$/D', $month)) {
                throw new InvalidArgumentException('Mois de paie invalide.');
            }
            $period = $this->validDate($month . '-01');
            $items = [];
            foreach (['bonus', 'deduction'] as $kind) {
                $labels = $_POST[$kind . '_label'] ?? [];
                $amounts = $_POST[$kind . '_amount'] ?? [];
                if (!is_array($labels) || !is_array($amounts) || count($labels) !== count($amounts) || count($labels) > 30) {
                    throw new InvalidArgumentException('Liste des primes ou retenues invalide.');
                }
                foreach ($labels as $index => $label) {
                    $amount = $amounts[$index] ?? null;
                    if (!is_string($label) || !is_string($amount)) {
                        throw new InvalidArgumentException('Ligne de paie invalide.');
                    }
                    $label = trim($label);
                    $amount = trim($amount);
                    if ($label === '' && $amount === '') {
                        continue;
                    }
                    if ($label === '' || mb_strlen($label) > 150 || HrMoney::cents($amount) <= 0) {
                        throw new InvalidArgumentException('Chaque prime ou retenue doit avoir un libellé et un montant positif.');
                    }
                    $items[] = ['kind' => $kind, 'label' => $label, 'cents' => HrMoney::cents($amount)];
                }
            }
            $employeeId = (int) ($_POST['employee_id'] ?? 0);
            $id = (new HumanResources())->createPayroll($employeeId, $period, $items, (int) Auth::id());
            $this->audit('create', 'Création du bulletin RH #' . $id);
        }, '/hr');
    }

    public function payrollShow(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $model = new HumanResources();
        $payroll = $model->payroll($id);
        if (!$payroll) {
            http_response_code(404);
            exit('Bulletin introuvable.');
        }
        $this->render('hr.payroll-show', ['pageTitle' => 'Bulletin de paie', 'payroll' => $payroll, 'items' => $model->payrollItems($id)]);
    }

    public function validatePayroll(): void
    {
        verify_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        $this->handle('/hr/payroll?id=' . $id, function () use ($id): void {
            (new HumanResources())->validatePayroll($id);
            $this->audit('validate', 'Validation du bulletin RH #' . $id);
        }, '/hr/payroll?id=' . $id);
    }

    public function payPayroll(): void
    {
        verify_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        $this->handle('/hr/payroll?id=' . $id, function () use ($id): void {
            $method = $this->text('method', 30, true);
            if (!in_array($method, ['cash', 'bank_transfer', 'mobile_money', 'card', 'cheque', 'other'], true)) {
                throw new InvalidArgumentException('Mode de paiement invalide.');
            }
            (new HumanResources())->payPayroll($id, $this->date('payment_date'), $method, (int) Auth::id());
        }, '/hr/payroll?id=' . $id);
    }

    public function reopenPayroll(): void
    {
        verify_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        $this->handle('/hr/payroll?id=' . $id, function () use ($id): void {
            (new HumanResources())->reopenPayroll($id);
            $this->audit('update', 'Remise en brouillon du bulletin RH #' . $id);
        }, '/hr/payroll?id=' . $id);
    }

    public function deleteDraftPayroll(): void
    {
        verify_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        $this->handle('/hr/payroll?id=' . $id, function () use ($id): void {
            (new HumanResources())->deleteDraftPayroll($id);
            $this->audit('delete', 'Suppression du brouillon RH #' . $id);
        }, '/hr');
    }

    public function payrollPdf(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $model = new HumanResources();
        $payroll = $model->payroll($id);
        if (!$payroll) {
            http_response_code(404);
            exit('Bulletin introuvable.');
        }
        header('Cache-Control: private, no-store');
        (new DocumentPdfService())->streamPayroll($payroll, $model->payrollItems($id));
    }

    public function absenceCreate(): void
    {
        verify_csrf();
        $this->handle('/hr', function (): void {
            $kind = $this->text('kind', 20, true);
            if (!in_array($kind, ['leave', 'absence'], true)) {
                throw new InvalidArgumentException('Type d’absence invalide.');
            }
            $start = $this->date('start_date');
            $end = $this->date('end_date');
            if ($end < $start || !(new HumanResources())->employee((int) ($_POST['employee_id'] ?? 0))) {
                throw new InvalidArgumentException('Agent ou dates invalides.');
            }
            (new HumanResources())->addAbsence([
                'employee_id' => (int) $_POST['employee_id'], 'kind' => $kind,
                'start_date' => $start, 'end_date' => $end, 'reason' => $this->text('reason', 255),
                'status' => 'pending', 'created_by' => (int) Auth::id(),
            ]);
            $this->audit('create', 'Enregistrement d’une absence RH');
        }, '/hr');
    }

    public function absenceStatus(): void
    {
        verify_csrf();
        $this->handle('/hr', function (): void {
            $status = $this->text('status', 20, true);
            $id = (int) ($_POST['id'] ?? 0);
            if ($id <= 0 || !in_array($status, ['pending', 'approved', 'rejected'], true)) {
                throw new InvalidArgumentException('Statut invalide.');
            }
            (new HumanResources())->setAbsenceStatus($id, $status);
            $this->audit('update', 'Modification d’une absence RH #' . $id);
        }, '/hr');
    }

    public function advanceCreate(): void
    {
        verify_csrf();
        $this->handle('/hr', function (): void {
            $kind = $this->text('kind', 20, true);
            $employeeId = (int) ($_POST['employee_id'] ?? 0);
            $cents = HrMoney::cents($this->text('amount', 20, true));
            if (!in_array($kind, ['advance', 'loan'], true) || !(new HumanResources())->employee($employeeId) || $cents <= 0) {
                throw new InvalidArgumentException('Agent, type ou montant invalide.');
            }
            (new HumanResources())->addAdvance([
                'employee_id' => $employeeId, 'kind' => $kind, 'issued_date' => $this->date('issued_date'),
                'amount' => HrMoney::decimal($cents), 'note' => $this->text('note', 255), 'created_by' => (int) Auth::id(),
            ]);
            $this->audit('create', 'Enregistrement d’une avance RH');
        }, '/hr');
    }

    public function advanceRepay(): void
    {
        verify_csrf();
        $this->handle('/hr', function (): void {
            $id = (int) ($_POST['id'] ?? 0);
            (new HumanResources())->repayAdvance($id, $this->date('repayment_date'), HrMoney::cents($this->text('amount', 20, true)), $this->text('note', 255), (int) Auth::id());
            $this->audit('update', 'Remboursement avance RH #' . $id);
        }, '/hr');
    }

    private function handle(string $failure, callable $action, string $success): never
    {
        try {
            $action();
            Session::flash('alert', $this->auditFailed
                ? ['icon' => 'warning', 'title' => 'Enregistré avec avertissement', 'text' => 'L’opération est enregistrée, mais son inscription au journal a échoué. Contactez un administrateur technique.']
                : ['icon' => 'success', 'title' => 'Enregistré', 'text' => 'L’opération a été enregistrée.']);
            $this->redirect($success);
        } catch (PDOException $exception) {
            error_log('Erreur RH base de données : ' . $exception->getCode());
            Session::flash('alert', ['icon' => 'error', 'title' => 'Enregistrement impossible', 'text' => 'Vérifiez les données, notamment les doublons, et que la migration RH a été appliquée.']);
        } catch (InvalidArgumentException | DomainException $exception) {
            Session::flash('alert', ['icon' => 'error', 'title' => 'Enregistrement impossible', 'text' => $exception->getMessage()]);
        } catch (Throwable $exception) {
            error_log('Erreur RH : ' . get_class($exception));
            Session::flash('alert', ['icon' => 'error', 'title' => 'Enregistrement impossible', 'text' => 'Une erreur est survenue.']);
        }
        $this->redirect($failure);
    }

    private function audit(string $action, string $description): void
    {
        try {
            (new ActivityLog())->log($action, $description, 'ressources_humaines', Auth::id());
        } catch (Throwable $exception) {
            error_log('Journal RH indisponible : ' . get_class($exception));
            $this->auditFailed = true;
        }
    }

    private function text(string $key, int $max, bool $required = false): string
    {
        $value = $_POST[$key] ?? '';
        if (!is_string($value)) {
            throw new InvalidArgumentException('Champ invalide.');
        }
        $value = trim($value);
        if (mb_strlen($value) > $max || ($required && $value === '')) {
            throw new InvalidArgumentException('Veuillez compléter correctement tous les champs obligatoires.');
        }
        return $value;
    }

    private function date(string $key): string
    {
        return $this->validDate($this->text($key, 10, true));
    }

    private function validDate(string $value): string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('Date invalide.');
        }
        return $value;
    }
}
