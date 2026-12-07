<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\Router;
use App\Core\Session;
use App\Middleware\AdminMiddleware;
use App\Models\Expense;
use App\Models\ExpensePayment;
use App\Models\HumanResources;
use App\Models\Report;
use App\Services\DocumentPdfService;
use App\Services\HrMoney;

if (getenv('HR_TEST_DATABASE') !== 'focus_hr_test' || !getenv('HR_TEST_SOCKET') || str_contains((string) getenv('HR_TEST_SOCKET'), ';')) {
    exit("Tests RH refusés : fournir HR_TEST_DATABASE=focus_hr_test et HR_TEST_SOCKET vers un serveur MySQL isolé.\n");
}

$GLOBALS['config'] = ['app' => [], 'database' => [
    'host' => 'localhost;unix_socket=' . getenv('HR_TEST_SOCKET'), 'port' => 3306, 'dbname' => 'focus_hr_test', 'username' => 'root', 'password' => '',
    'charset' => 'utf8mb4', 'options' => [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false],
]];
require __DIR__ . '/../app/Helpers/functions.php';
spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        require __DIR__ . '/../app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    }
});
$_SESSION = [];
Session::set('auth.user', ['id' => 1, 'role_code' => 'administrateur']);

function hrCheck(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function hrReject(callable $action, string $message): void
{
    try {
        $action();
    } catch (RuntimeException | InvalidArgumentException | DomainException $exception) {
        return;
    }
    throw new RuntimeException($message);
}

$model = new HumanResources();
if (($argv[1] ?? '') === 'pay') {
    try {
        $model->payPayroll((int) $argv[2], '2026-12-10', 'cash', 1);
        echo 'PAID';
    } catch (DomainException $exception) {
        echo 'REJECTED';
    }
    exit;
}
if (($argv[1] ?? '') === 'pdf') {
    $payroll = $model->payroll((int) $argv[2]);
    (new DocumentPdfService())->streamPayroll($payroll, $model->payrollItems((int) $argv[2]));
}

hrCheck(HrMoney::cents('0.01') === 1 && HrMoney::decimal(HrMoney::cents('123.45')) === '123.45', 'Conversion monétaire inexacte');
foreach (['-1', '1.234', 'abc', '1000000000000'] as $invalid) {
    hrReject(static fn () => HrMoney::cents($invalid), 'Montant invalide accepté');
}
$db = Database::connection();
$model->saveEmployee(null, [
    'employee_number' => 'TEST-HR-' . bin2hex(random_bytes(6)), 'full_name' => 'Test Agent', 'phone' => '', 'email' => '',
    'job_title' => 'Technicien', 'contract_type' => 'CDI', 'start_date' => '2026-01-01',
    'end_date' => null, 'base_salary' => '1000.00', 'is_active' => 1,
]);
$employeeId = (int) $db->lastInsertId();
$items = [['kind' => 'bonus', 'label' => 'Prime test', 'cents' => 2501], ['kind' => 'deduction', 'label' => 'Retenue test', 'cents' => 1002]];
$payrollId = $model->createPayroll($employeeId, '2026-12-01', $items, 1);
hrCheck($model->payroll($payrollId)['net_salary'] === '1014.99', 'Net incorrect');
hrReject(static fn () => $model->createPayroll($employeeId, '2026-12-01', [], 1), 'Doublon de mois accepté');
hrReject(static fn () => $model->createPayroll($employeeId, '2026-11-01', [['kind' => 'deduction', 'label' => 'Excessive', 'cents' => 100001]], 1), 'Net négatif accepté');
$model->validatePayroll($payrollId);
$model->reopenPayroll($payrollId);
$model->validatePayroll($payrollId);

$command = [PHP_BINARY, __FILE__, 'pay', (string) $payrollId];
$processes = [];
for ($i = 0; $i < 2; $i++) {
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    hrCheck(is_resource($process), 'Démarrage du test concurrent impossible');
    $processes[] = [$process, $pipes];
}
$results = [];
foreach ($processes as [$process, $pipes]) {
    $results[] = stream_get_contents($pipes[1]);
    $error = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    hrCheck(proc_close($process) === 0, 'Échec du processus concurrent : ' . $error);
}
sort($results);
hrCheck($results === ['PAID', 'REJECTED'], 'Double paiement concurrent possible : ' . implode(', ', $results));
$payroll = $model->payroll($payrollId);
$expenseId = (int) $payroll['expense_id'];
hrCheck($payroll['status'] === 'paid' && $expenseId > 0, 'Bulletin non payé');
hrCheck((int) $db->query('SELECT COUNT(*) FROM expense_payments WHERE expense_id = ' . $expenseId)->fetchColumn() === 1, 'Nombre de règlements incorrect');
hrReject(static fn () => (new Expense())->softDelete($expenseId), 'Archivage de paie autorisé');
hrReject(static fn () => (new Expense())->updateExpense($expenseId, []), 'Modification de paie autorisée');
hrReject(static fn () => (new ExpensePayment())->createForExpense(['expense_id' => $expenseId]), 'Règlement supplémentaire de paie autorisé');
hrReject(static fn () => $model->reopenPayroll($payrollId), 'Réouverture de bulletin payé autorisée');

Session::set('auth.user.role_code', 'caissier');
hrCheck((new Expense())->find($expenseId) === null, 'Dépense de paie visible au caissier');
foreach ((new Expense())->all() as $expense) {
    hrCheck((int) $expense['id'] !== $expenseId, 'Dépense de paie dans la liste du caissier');
}
foreach ((new Report())->recentExpenses(100) as $expense) {
    hrCheck($expense['description'] !== 'Paiement bulletin RH #' . $payrollId, 'Dépense de paie dans les rapports du caissier');
}
hrCheck((new Report())->overview()['total_expenses'] >= 1014.99, 'Les totaux excluent la paie');
Session::set('auth.user.role_code', 'administrateur');

$controller = new \App\Controllers\HumanResourcesController();
ob_start();
$controller->index();
$indexHtml = ob_get_clean();
hrCheck(str_contains($indexHtml, 'Test Agent') && str_contains($indexHtml, 'Bulletins de paie'), 'Page RH invalide');
$_GET['id'] = (string) $payrollId;
ob_start();
$controller->payrollShow();
$payrollHtml = ob_get_clean();
hrCheck(str_contains($payrollHtml, '1014.99') && str_contains($payrollHtml, 'Bulletin PDF'), 'Page bulletin invalide');

$model->addAdvance(['employee_id' => $employeeId, 'kind' => 'advance', 'issued_date' => '2026-12-01', 'amount' => '100.00', 'note' => '', 'created_by' => 1]);
$advanceId = (int) $db->lastInsertId();
$model->repayAdvance($advanceId, '2026-12-02', 6000, '', 1);
hrReject(static fn () => $model->repayAdvance($advanceId, '2026-12-03', 4001, '', 1), 'Sur-remboursement autorisé');
hrReject(static fn () => $model->setAbsenceStatus(999999999, 'approved'), 'Absence inexistante acceptée');

$rollbackId = $model->createPayroll($employeeId, '2026-10-01', [], 1);
$model->validatePayroll($rollbackId);
$before = (int) $db->query('SELECT COUNT(*) FROM expenses')->fetchColumn();
$db->exec("CREATE TRIGGER test_hr_payment_fail BEFORE INSERT ON expense_payments FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'test rollback'");
try {
    hrReject(static fn () => $model->payPayroll($rollbackId, '2026-12-10', 'cash', 1), 'Erreur de règlement ignorée');
} finally {
    $db->exec('DROP TRIGGER test_hr_payment_fail');
}
hrCheck((int) $db->query('SELECT COUNT(*) FROM expenses')->fetchColumn() === $before && $model->payroll($rollbackId)['status'] === 'validated', 'Transaction non annulée');

$router = new Router();
require __DIR__ . '/../routes/web.php';
$property = new ReflectionProperty(Router::class, 'routes');
foreach ($property->getValue($router) as $routes) {
    foreach ($routes as $path => $route) {
        if (str_starts_with($path, '/hr')) {
            hrCheck(in_array(AdminMiddleware::class, $route['middleware'], true), 'Route RH non protégée : ' . $path);
        }
    }
}
$process = proc_open([PHP_BINARY, __FILE__, 'pdf', (string) $payrollId], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
hrCheck(is_resource($process), 'Démarrage du test PDF impossible');
$pdf = stream_get_contents($pipes[1]);
$error = stream_get_contents($pipes[2]);
fclose($pipes[1]);
fclose($pipes[2]);
hrCheck(proc_close($process) === 0 && str_starts_with($pdf, '%PDF-'), 'PDF invalide : ' . $error);
preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $streams);
$pdfContent = '';
foreach ($streams[1] as $stream) {
    $decoded = @gzuncompress($stream);
    if ($decoded !== false) {
        $pdfContent .= $decoded;
    }
}
hrCheck(str_contains($pdfContent, 'Test Agent') && str_contains($pdfContent, '1014.99') && str_contains($pdfContent, 'Prime test') && str_contains($pdfContent, 'Retenue test'), 'Données attendues absentes du PDF');
echo "Tests RH réussis.\n";
