<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class CreateFacultyAccountController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        [$conn, $laravelUser] = LegacyDashboardBootstrap::boot();

        $result = (function () use ($conn, $request, $laravelUser) {
            return require app_path('Support/create_faculty_account_runtime.php');
        })();

        $conn->close();

        if ($result instanceof RedirectResponse) {
            return $result;
        }

        return view('admin.create-faculty-account', $result);
    }

    public function bulkImport(Request $request): JsonResponse|StreamedResponse
    {
        [$conn] = LegacyDashboardBootstrap::boot();

        try {
            if (!isset($_SESSION['admin_id'])) {
                return response()->json(['success' => false, 'message' => 'Unauthorized.'], 401);
            }

            $sessionAccountType = isset($_SESSION['account_type']) ? (int) $_SESSION['account_type'] : 1;

            $colsToAdd = [
                'force_password_change' => "ALTER TABLE users ADD COLUMN force_password_change TINYINT(1) NOT NULL DEFAULT 0",
                'mobile_phone' => "ALTER TABLE users ADD COLUMN mobile_phone VARCHAR(20) DEFAULT NULL",
                'employee_id' => "ALTER TABLE users ADD COLUMN employee_id VARCHAR(50) DEFAULT NULL",
            ];
            foreach ($colsToAdd as $colName => $alterSql) {
                $chk = $conn->query("SHOW COLUMNS FROM users LIKE '{$colName}'");
                if ($chk && $chk->num_rows === 0) {
                    $conn->query($alterSql);
                }
            }

            if ($request->input('action') === 'download_template') {
                $conn->close();
                return response()->streamDownload(function (): void {
                    echo "last_name,first_name,middle_name,employee_id,email,mobile_phone,role\n";
                    echo "Dela Cruz,Juan,Santos,EMP-2024-001,jdelacruz@school.edu.ph,09171234567,Faculty\n";
                    echo "Reyes,Maria,Garcia,EMP-2024-002,mreyes@school.edu.ph,09281234567,Faculty\n";
                }, 'faculty_import_template.csv', ['Content-Type' => 'text/csv']);
            }

            $file = $request->file('csv_file');
            if (!$file || !$file->isValid()) {
                return response()->json(['success' => false, 'message' => 'No file uploaded or upload error.'], 422);
            }

            $ext = strtolower((string) $file->getClientOriginalExtension());
            if ($ext !== 'csv') {
                return response()->json(['success' => false, 'message' => 'Only CSV files are allowed.'], 422);
            }

            $handle = fopen($file->getRealPath(), 'r');
            if (!$handle) {
                return response()->json(['success' => false, 'message' => 'Cannot read uploaded file.'], 422);
            }

            $header = fgetcsv($handle);
            if (!$header) {
                fclose($handle);
                return response()->json(['success' => false, 'message' => 'CSV file is empty.'], 422);
            }

            $header = array_map(static fn ($h) => strtolower(trim(str_replace([' ', '-'], '_', (string) $h))), $header);
            $requiredCols = ['last_name', 'first_name', 'employee_id', 'email'];
            foreach ($requiredCols as $col) {
                if (!in_array($col, $header, true)) {
                    fclose($handle);
                    return response()->json([
                        'success' => false,
                        'message' => "Missing required column: '{$col}'. Required: last_name, first_name, employee_id, email.",
                    ], 422);
                }
            }

            $colIdx = array_flip($header);
            $results = [];
            $success = 0;
            $skipped = 0;
            $errors = 0;
            $rowNum = 1;

            $idQuery = $conn->query("SELECT MAX(CAST(user_id AS UNSIGNED)) as max_id FROM users WHERE account_type = 2 AND user_id REGEXP '^[0-9]+$'");
            $maxId = (int) (($idQuery && $idQuery->num_rows > 0) ? ($idQuery->fetch_assoc()['max_id'] ?? 200000) : 200000);
            $nextId = $maxId > 0 ? $maxId + 1 : 200001;

            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;
                if (empty(array_filter($row))) {
                    continue;
                }

                $get = static function (string $col) use ($row, $colIdx): string {
                    return (isset($colIdx[$col]) && isset($row[$colIdx[$col]])) ? trim((string) $row[$colIdx[$col]]) : '';
                };

                $lastName = $get('last_name');
                $firstName = $get('first_name');
                $middleName = $get('middle_name');
                $employeeId = $get('employee_id');
                $email = $get('email');
                $mobile = $get('mobile_phone');
                $roleStr = strtolower($get('role'));

                $rowErrors = [];
                if ($lastName === '') $rowErrors[] = 'last_name is required';
                if ($firstName === '') $rowErrors[] = 'first_name is required';
                if ($employeeId === '') $rowErrors[] = 'employee_id is required';
                if ($email === '') $rowErrors[] = 'email is required';
                if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $rowErrors[] = 'invalid email format';
                if ($mobile !== '' && !preg_match('/^[0-9]{11}$/', $mobile)) $rowErrors[] = 'mobile_phone must be 11 digits';

                if (!empty($rowErrors)) {
                    $results[] = [
                        'row' => $rowNum,
                        'name' => "{$firstName} {$lastName}",
                        'status' => 'error',
                        'reason' => implode('; ', $rowErrors),
                    ];
                    $errors++;
                    continue;
                }

                $accountType = 2;
                if ($sessionAccountType !== 3 && in_array($roleStr, ['dean', 'co-dean', 'codean'], true)) {
                    $accountType = 3;
                }

                $chkEmail = $conn->prepare('SELECT user_id FROM users WHERE email = ?');
                if (!$chkEmail) {
                    $results[] = ['row' => $rowNum, 'name' => "{$firstName} {$lastName}", 'status' => 'error', 'reason' => 'DB prepare error: '.$conn->error];
                    $errors++;
                    continue;
                }
                $chkEmail->bind_param('s', $email);
                $chkEmail->execute();
                $chkEmail->store_result();
                if ($chkEmail->num_rows > 0) {
                    $results[] = ['row' => $rowNum, 'name' => "{$firstName} {$lastName}", 'status' => 'skipped', 'reason' => "Email '{$email}' already exists."];
                    $chkEmail->close();
                    $skipped++;
                    continue;
                }
                $chkEmail->close();

                $chkEmpId = $conn->prepare('SELECT user_id FROM users WHERE employee_id = ?');
                if ($chkEmpId) {
                    $chkEmpId->bind_param('s', $employeeId);
                    $chkEmpId->execute();
                    $chkEmpId->store_result();
                    if ($chkEmpId->num_rows > 0) {
                        $results[] = ['row' => $rowNum, 'name' => "{$firstName} {$lastName}", 'status' => 'skipped', 'reason' => "Employee ID '{$employeeId}' already exists."];
                        $chkEmpId->close();
                        $skipped++;
                        continue;
                    }
                    $chkEmpId->close();
                }

                $baseUsername = self::generateUsername($firstName, $middleName, $lastName);
                $username = self::makeUsernameUnique($conn, $baseUsername);
                $name = preg_replace('/\s+/', ' ', trim("{$firstName} {$middleName} {$lastName}")) ?: trim("{$firstName} {$lastName}");
                $hashedPassword = password_hash($employeeId, PASSWORD_DEFAULT);

                $userId = (string) $nextId;
                $nextId++;

                $stmt = $conn->prepare('INSERT INTO users (user_id, name, username, email, mobile_phone, password, account_type, employee_id, force_password_change, school_id, program_id, department) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, NULL, NULL, NULL)');
                if (!$stmt) {
                    $stmt = $conn->prepare('INSERT INTO users (user_id, name, username, email, mobile_phone, password, account_type, force_password_change, school_id, program_id, department) VALUES (?, ?, ?, ?, ?, ?, ?, 1, NULL, NULL, NULL)');
                    if (!$stmt) {
                        $results[] = ['row' => $rowNum, 'name' => "{$firstName} {$lastName}", 'status' => 'error', 'reason' => 'DB prepare error: '.$conn->error];
                        $errors++;
                        continue;
                    }
                    $stmt->bind_param('ssssssi', $userId, $name, $username, $email, $mobile, $hashedPassword, $accountType);
                } else {
                    $stmt->bind_param('ssssssis', $userId, $name, $username, $email, $mobile, $hashedPassword, $accountType, $employeeId);
                }

                if ($stmt->execute()) {
                    $results[] = [
                        'row' => $rowNum,
                        'name' => $name,
                        'username' => $username,
                        'employee_id' => $employeeId,
                        'email' => $email,
                        'role' => $accountType === 3 ? 'Dean' : 'Faculty',
                        'status' => 'success',
                    ];
                    $success++;
                } else {
                    $results[] = ['row' => $rowNum, 'name' => "{$firstName} {$lastName}", 'status' => 'error', 'reason' => 'Insert failed: '.$stmt->error];
                    $errors++;
                }
                $stmt->close();
            }

            fclose($handle);

            return response()->json([
                'success' => true,
                'summary' => [
                    'total' => $rowNum - 1,
                    'created' => $success,
                    'skipped' => $skipped,
                    'errors' => $errors,
                ],
                'results' => $results,
            ]);
        } finally {
            if (isset($conn) && $conn instanceof \mysqli) {
                $conn->close();
            }
        }
    }

    private static function generateUsername(string $first, string $middle, string $last): string
    {
        $first = strtolower((string) preg_replace('/[^a-zA-Z0-9]/', '', trim($first)));
        $middle = strtolower((string) preg_replace('/[^a-zA-Z0-9]/', '', trim($middle)));
        $last = strtolower((string) preg_replace('/[^a-zA-Z0-9]/', '', trim($last)));
        $midInitial = $middle !== '' ? substr($middle, 0, 1) : '';
        return $first.$midInitial.$last;
    }

    private static function makeUsernameUnique(\mysqli $conn, string $base): string
    {
        $username = $base;
        $suffix = 1;
        while (true) {
            $chk = $conn->prepare('SELECT user_id FROM users WHERE username = ?');
            if (!$chk) {
                return $username;
            }
            $chk->bind_param('s', $username);
            $chk->execute();
            $chk->store_result();
            $exists = $chk->num_rows > 0;
            $chk->close();
            if (!$exists) {
                return $username;
            }
            $username = $base.$suffix;
            $suffix++;
        }
    }
}
