<?php
// includes/functions.php

function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    if (!headers_sent()) {
        header("Location: " . $url);
    } else {
        echo "<script>window.location.href=" . json_encode($url) . ";</script>";
        echo '<noscript><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url) . '"></noscript>';
    }
    exit;
}

function setFlash($message, $type = 'success') {
    $_SESSION['flash'] = [
        'message' => $message,
        'type' => $type
    ];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function formatMoney($amount) {
    return number_format((float)$amount, 2, ',', ' ') . ' ' . CURRENCY;
}

function formatDate($dateStr) {
    if (empty($dateStr)) return '-';
    $timestamp = strtotime($dateStr);
    return date('d/m/Y', $timestamp);
}

// Generate unique language switch URL preserving all GET query parameters
function getLanguageSwitchUrl($targetLang) {
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $parsed = parse_url($uri);
    $path = $parsed['path'] ?? '/';
    $query = [];
    if (isset($parsed['query'])) {
        parse_str($parsed['query'], $query);
    }
    $query['lang'] = $targetLang;
    return $path . '?' . http_build_query($query);
}

function generateReceiptNumber() {
    $db = getDB();
    $year = date('Y');
    $stmt = $db->query("SELECT MAX(id) FROM payments");
    $maxId = (int)$stmt->fetchColumn();
    $count = $maxId + 1;
    do {
        $receiptNo = 'REC-' . $year . '-' . str_pad($count, 5, '0', STR_PAD_LEFT);
        $check = $db->prepare("SELECT COUNT(*) FROM payments WHERE receipt_no = :r");
        $check->execute([':r' => $receiptNo]);
        if ((int)$check->fetchColumn() === 0) {
            return $receiptNo;
        }
        $count++;
    } while (true);
}

function generateMatricule() {
    $db = getDB();
    $year = date('Y');
    $stmt = $db->query("SELECT MAX(id) FROM students");
    $maxId = (int)$stmt->fetchColumn();
    $count = $maxId + 1;
    do {
        $matricule = 'ETU-' . $year . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
        $check = $db->prepare("SELECT COUNT(*) FROM students WHERE matricule = :m");
        $check->execute([':m' => $matricule]);
        if ((int)$check->fetchColumn() === 0) {
            return $matricule;
        }
        $count++;
    } while (true);
}

// Calculate Financial Totals for a Student or Enrollment
function getStudentFinancialSummary($studentId) {
    $db = getDB();
    
    // Get enrollment details
    $stmt = $db->prepare("SELECT * FROM enrollments WHERE student_id = :sid ORDER BY id DESC LIMIT 1");
    $stmt->execute([':sid' => $studentId]);
    $enrollment = $stmt->fetch();

    if (!$enrollment) {
        return [
            'has_enrollment' => false,
            'enrollment_id' => 0,
            'academic_year' => ACADEMIC_YEAR,
            'formation' => '',
            'total_amount' => 0,
            'discount' => 0,
            'final_amount' => 0,
            'paid_amount' => 0,
            'remaining_amount' => 0,
            'percentage_paid' => 0,
            'status' => 'non_inscrit'
        ];
    }

    $totalAmount = (float)$enrollment['total_amount'];
    $discount = (float)$enrollment['discount'];
    $finalAmount = (float)$enrollment['final_amount'];
    if ($finalAmount == 0 && ($totalAmount > 0 || $discount > 0)) {
        $finalAmount = max(0, $totalAmount - $discount);
    }

    // Calculate sum of payments for this enrollment
    $stmtPay = $db->prepare("SELECT SUM(amount) as total_paid FROM payments WHERE enrollment_id = :eid");
    $stmtPay->execute([':eid' => $enrollment['id']]);
    $paidAmount = (float)($stmtPay->fetchColumn() ?? 0);

    $remainingAmount = max(0, $finalAmount - $paidAmount);
    $percentagePaid = $finalAmount > 0 ? min(100, round(($paidAmount / $finalAmount) * 100, 1)) : 0;

    return [
        'has_enrollment' => true,
        'enrollment_id' => $enrollment['id'],
        'academic_year' => $enrollment['academic_year'],
        'formation' => $enrollment['formation'],
        'total_amount' => $totalAmount,
        'discount' => $discount,
        'final_amount' => $finalAmount,
        'paid_amount' => $paidAmount,
        'remaining_amount' => $remainingAmount,
        'percentage_paid' => $percentagePaid,
        'status' => $enrollment['status']
    ];
}

// Generate or fetch standard 10-month schedule (Sept to June) with month+year labels
function getPaymentSchedule($enrollmentId) {
    $db = getDB();
    if (!$enrollmentId) return [];
    
    // Check if schedule exists
    $stmt = $db->prepare("SELECT * FROM payment_schedules WHERE enrollment_id = :eid ORDER BY id ASC");
    $stmt->execute([':eid' => $enrollmentId]);
    $schedules = $stmt->fetchAll();

    if (empty($schedules)) {
        // Fetch enrollment
        $stmtEnr = $db->prepare("SELECT * FROM enrollments WHERE id = :eid");
        $stmtEnr->execute([':eid' => $enrollmentId]);
        $enr = $stmtEnr->fetch();

        if ($enr) {
            $months = [
                'Septembre', 'Octobre', 'Novembre', 'Décembre', 
                'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin'
            ];
            $monthlyExpected = $enr['final_amount'] > 0 ? round($enr['final_amount'] / count($months), 2) : 0;

            $stmtIns = $db->prepare("INSERT INTO payment_schedules (enrollment_id, student_id, month_name, expected_amount, paid_amount, status) VALUES (:eid, :sid, :m, :exp, 0, 'unpaid')");
            foreach ($months as $m) {
                $stmtIns->execute([
                    ':eid' => $enrollmentId,
                    ':sid' => $enr['student_id'],
                    ':m' => $m,
                    ':exp' => $monthlyExpected
                ]);
            }

            $stmt->execute([':eid' => $enrollmentId]);
            $schedules = $stmt->fetchAll();
        }
    }

    // Enrich with month+year labels
    foreach ($schedules as &$sched) {
        $sched['month_label'] = getMonthLabel($sched['month_name']);
    }
    unset($sched);

    return $schedules;
}

// Sync payment schedules — supports targeted partial payments per month
function syncPaymentSchedule($enrollmentId, $targetMonths = null, $targetAmount = 0) {
    $db = getDB();
    if (!$enrollmentId) return;
    
    // If targeted months are specified, distribute payment to those months
    if (!empty($targetMonths) && $targetAmount > 0) {
        $monthList = array_map('trim', is_array($targetMonths) ? $targetMonths : explode(',', $targetMonths));
        $stmtUpdate = $db->prepare("UPDATE payment_schedules SET paid_amount = :paid, status = :status WHERE id = :id");
        
        $remaining = $targetAmount;
        foreach ($monthList as $monthName) {
            if ($remaining <= 0) break;
            
            $stmtMonth = $db->prepare("SELECT * FROM payment_schedules WHERE enrollment_id = :eid AND month_name = :m LIMIT 1");
            $stmtMonth->execute([':eid' => $enrollmentId, ':m' => $monthName]);
            $sched = $stmtMonth->fetch();
            
            if ($sched) {
                $expected = (float)$sched['expected_amount'];
                $currentPaid = (float)$sched['paid_amount'];
                $due = max(0, $expected - $currentPaid);
                
                if ($due > 0) {
                    $payForThis = min($remaining, $due);
                    $newPaid = $currentPaid + $payForThis;
                    $status = ($newPaid >= $expected) ? 'paid' : 'partial';
                    
                    $stmtUpdate->execute([
                        ':paid' => $newPaid,
                        ':status' => $status,
                        ':id' => $sched['id']
                    ]);
                    
                    $remaining -= $payForThis;
                }
            }
        }
        return;
    }
    
    // Fallback: sequential distribution (legacy behavior)
    $stmtPay = $db->prepare("SELECT SUM(amount) FROM payments WHERE enrollment_id = :eid");
    $stmtPay->execute([':eid' => $enrollmentId]);
    $totalPaid = (float)($stmtPay->fetchColumn() ?? 0);

    $schedules = getPaymentSchedule($enrollmentId);

    $accumulatedPaid = $totalPaid;
    $stmtUpdate = $db->prepare("UPDATE payment_schedules SET paid_amount = :paid, status = :status WHERE id = :id");

    foreach ($schedules as $sched) {
        $expected = (float)$sched['expected_amount'];
        
        if ($accumulatedPaid >= $expected && $expected > 0) {
            $paidForThis = $expected;
            $status = 'paid';
            $accumulatedPaid -= $expected;
        } elseif ($accumulatedPaid > 0) {
            $paidForThis = $accumulatedPaid;
            $status = 'partial';
            $accumulatedPaid = 0;
        } else {
            $paidForThis = 0;
            $status = 'unpaid';
        }

        $stmtUpdate->execute([
            ':paid' => $paidForThis,
            ':status' => $status,
            ':id' => $sched['id']
        ]);
    }
}

// ─── MONTH MANAGEMENT ──────────────────────────────────────────────────────────

/**
 * Get the 10 academic months (Sept–June) with automatic year calculation.
 * Based on the ACADEMIC_YEAR setting (e.g., '2025-2026').
 */
function getAcademicYearMonths() {
    $academicYear = ACADEMIC_YEAR; // e.g., '2025-2026'
    $parts = explode('-', $academicYear);
    $startYear = (int)$parts[0];
    $endYear = (int)($parts[1] ?? ($startYear + 1));
    
    return [
        ['name' => 'Septembre', 'year' => $startYear, 'label' => "Septembre $startYear"],
        ['name' => 'Octobre',   'year' => $startYear, 'label' => "Octobre $startYear"],
        ['name' => 'Novembre',  'year' => $startYear, 'label' => "Novembre $startYear"],
        ['name' => 'Décembre',  'year' => $startYear, 'label' => "Décembre $startYear"],
        ['name' => 'Janvier',   'year' => $endYear,   'label' => "Janvier $endYear"],
        ['name' => 'Février',   'year' => $endYear,   'label' => "Février $endYear"],
        ['name' => 'Mars',      'year' => $endYear,   'label' => "Mars $endYear"],
        ['name' => 'Avril',     'year' => $endYear,   'label' => "Avril $endYear"],
        ['name' => 'Mai',       'year' => $endYear,   'label' => "Mai $endYear"],
        ['name' => 'Juin',      'year' => $endYear,   'label' => "Juin $endYear"],
    ];
}

/**
 * Get month label with year (e.g., "Septembre 2025" or "Janvier 2026")
 */
function getMonthLabel($monthName) {
    $academicYear = ACADEMIC_YEAR;
    $parts = explode('-', $academicYear);
    $startYear = (int)$parts[0];
    $endYear = (int)($parts[1] ?? ($startYear + 1));
    
    $firstSemester = ['Septembre', 'Octobre', 'Novembre', 'Décembre'];
    $year = in_array($monthName, $firstSemester) ? $startYear : $endYear;
    
    return "$monthName $year";
}

/**
 * Generate unique receipt number for unified receipts (prefix RU-)
 */
function generateUnifiedReceiptNo() {
    $db = getDB();
    $year = date('Y');
    $count = 1;
    do {
        $no = 'RU-' . $year . '-' . str_pad($count, 5, '0', STR_PAD_LEFT);
        $chk = $db->prepare("SELECT COUNT(*) FROM unified_receipts WHERE receipt_no = :r");
        $chk->execute([':r' => $no]);
        if ((int)$chk->fetchColumn() === 0) return $no;
        $count++;
    } while (true);
}

/**
 * Create a unified receipt grouping multiple payment types.
 * 
 * @param int $studentId
 * @param array $items Array of ['type' => 'formation'|'inscription'|'transport', 'reference_id' => int, 'month_label' => string, 'amount_due' => float, 'amount_paid' => float]
 * @param string $paymentMode
 * @param string $notes
 * @return int The unified receipt ID
 */
function createUnifiedReceipt($studentId, $items, $paymentMode = 'cash', $notes = '') {
    $db = getDB();
    
    $receiptNo = generateUnifiedReceiptNo();
    $paymentDate = date('Y-m-d');
    
    // Calculate totals per category
    $totalFormation = 0;
    $totalInscription = 0;
    $totalTransport = 0;
    $grandTotal = 0;
    $grandRemaining = 0;
    
    foreach ($items as $item) {
        $paid = (float)($item['amount_paid'] ?? 0);
        $due = (float)($item['amount_due'] ?? 0);
        $remaining = max(0, $due - $paid);
        
        switch ($item['type']) {
            case 'formation':
                $totalFormation += $paid;
                break;
            case 'inscription':
                $totalInscription += $paid;
                break;
            case 'transport':
                $totalTransport += $paid;
                break;
        }
        $grandTotal += $paid;
        $grandRemaining += $remaining;
    }
    
    // Insert unified receipt
    $stmtReceipt = $db->prepare("
        INSERT INTO unified_receipts (receipt_no, student_id, payment_date, payment_mode, notes, total_formation, total_inscription, total_transport, grand_total, grand_remaining)
        VALUES (:rec, :sid, :pd, :pm, :notes, :tf, :ti, :tt, :gt, :gr)
    ");
    $stmtReceipt->execute([
        ':rec' => $receiptNo,
        ':sid' => $studentId,
        ':pd' => $paymentDate,
        ':pm' => $paymentMode,
        ':notes' => $notes,
        ':tf' => $totalFormation,
        ':ti' => $totalInscription,
        ':tt' => $totalTransport,
        ':gt' => $grandTotal,
        ':gr' => $grandRemaining,
    ]);
    
    $receiptId = $db->lastInsertId();
    
    // Insert items
    $stmtItem = $db->prepare("
        INSERT INTO unified_receipt_items (receipt_id, item_type, reference_id, month_label, amount_due, amount_paid, amount_remaining, status)
        VALUES (:rid, :type, :ref, :ml, :due, :paid, :rem, :st)
    ");
    
    foreach ($items as $item) {
        $due = (float)($item['amount_due'] ?? 0);
        $paid = (float)($item['amount_paid'] ?? 0);
        $remaining = max(0, $due - $paid);
        
        if ($paid >= $due && $due > 0) {
            $status = 'paid';
        } elseif ($paid > 0) {
            $status = 'partial';
        } else {
            $status = 'unpaid';
        }
        
        $stmtItem->execute([
            ':rid' => $receiptId,
            ':type' => $item['type'],
            ':ref' => $item['reference_id'] ?? null,
            ':ml' => $item['month_label'] ?? '',
            ':due' => $due,
            ':paid' => $paid,
            ':rem' => $remaining,
            ':st' => $status,
        ]);
    }
    
    return $receiptId;
}

// ─── GLOBAL FINANCIAL SUMMARY (Inscription + Formation + Transport) ────────
function getStudentGlobalFinance($studentId) {
    $db = getDB();

    // ── Inscription ──────────────────────────────────────────────────────────
    $stmtReg = $db->prepare("SELECT * FROM registration_fees WHERE student_id = :sid ORDER BY id DESC LIMIT 1");
    $stmtReg->execute([':sid' => $studentId]);
    $reg = $stmtReg->fetch();

    $inscFee      = $reg ? (float)$reg['fee_amount']    : 0;
    $inscDiscount = $reg ? (float)$reg['discount']      : 0;
    $inscFinal    = $reg ? (float)$reg['final_amount']  : 0;
    $inscPaid     = $reg ? (float)$reg['paid_amount']   : 0;
    $inscRest     = max(0, $inscFinal - $inscPaid);

    // ── Formation ────────────────────────────────────────────────────────────
    $stmtEnr = $db->prepare("SELECT * FROM enrollments WHERE student_id = :sid ORDER BY id DESC LIMIT 1");
    $stmtEnr->execute([':sid' => $studentId]);
    $enr = $stmtEnr->fetch();

    $formTotal    = $enr ? (float)$enr['total_amount']  : 0;
    $formDiscount = $enr ? (float)$enr['discount']      : 0;
    $formFinal    = $enr ? (float)$enr['final_amount']  : 0;
    if ($formFinal == 0 && ($formTotal > 0 || $formDiscount > 0)) {
        $formFinal = max(0, $formTotal - $formDiscount);
    }
    $formPaid = 0;
    if ($enr) {
        $stmtPay = $db->prepare("SELECT SUM(amount) FROM payments WHERE enrollment_id = :eid");
        $stmtPay->execute([':eid' => $enr['id']]);
        $formPaid = (float)($stmtPay->fetchColumn() ?? 0);
    }
    $formRest = max(0, $formFinal - $formPaid);

    // ── Transport ────────────────────────────────────────────────────────────
    $stmtTr = $db->prepare("SELECT * FROM student_transport WHERE student_id = :sid AND uses_transport = 1 AND status = 'active' ORDER BY id DESC LIMIT 1");
    $stmtTr->execute([':sid' => $studentId]);
    $transport = $stmtTr->fetch();

    $transMonthly = $transport ? (float)$transport['monthly_fee'] : 0;

    // Count expected months
    $stmtTrPay = $db->prepare("SELECT SUM(expected_amount) as total_exp, SUM(paid_amount) as total_paid FROM transport_payments WHERE student_id = :sid");
    $stmtTrPay->execute([':sid' => $studentId]);
    $trPayRow = $stmtTrPay->fetch();
    $transTotal = (float)($trPayRow['total_exp']  ?? 0);
    $transPaid  = (float)($trPayRow['total_paid'] ?? 0);
    $transRest  = max(0, $transTotal - $transPaid);

    // ── Totaux ───────────────────────────────────────────────────────────────
    $grandTotal = $inscFinal + $formFinal + $transTotal;
    $grandPaid  = $inscPaid  + $formPaid  + $transPaid;
    $grandRest  = max(0, $grandTotal - $grandPaid);
    $pct        = $grandTotal > 0 ? min(100, round(($grandPaid / $grandTotal) * 100, 1)) : 0;

    return [
        'inscription' => [
            'fee_amount'   => $inscFee,
            'discount'     => $inscDiscount,
            'final_amount' => $inscFinal,
            'paid_amount'  => $inscPaid,
            'remaining'    => $inscRest,
            'status'       => $reg['status'] ?? 'unpaid',
            'receipt_no'   => $reg['receipt_no'] ?? '',
            'payment_mode' => $reg['payment_mode'] ?? '',
            'payment_date' => $reg['payment_date'] ?? '',
        ],
        'formation' => [
            'total_amount' => $formTotal,
            'discount'     => $formDiscount,
            'final_amount' => $formFinal,
            'paid_amount'  => $formPaid,
            'remaining'    => $formRest,
            'has_enrollment' => (bool)$enr,
            'enrollment_id'  => $enr['id'] ?? 0,
        ],
        'transport' => [
            'uses_transport' => (bool)$transport,
            'monthly_fee'    => $transMonthly,
            'total_expected' => $transTotal,
            'paid_amount'    => $transPaid,
            'remaining'      => $transRest,
        ],
        'totals' => [
            'grand_total' => $grandTotal,
            'grand_paid'  => $grandPaid,
            'grand_rest'  => $grandRest,
            'percentage'  => $pct,
        ]
    ];
}

// Generate unique receipt for registration/transport
function generateGenericReceiptNo($prefix = 'REC') {
    $db = getDB();
    $year = date('Y');
    $count = 1;
    do {
        $no = $prefix . '-' . $year . '-' . str_pad($count, 5, '0', STR_PAD_LEFT);
        // Check in both payments, registration_fees, transport_payments
        $found = false;
        foreach (['payments', 'registration_fees', 'transport_payments'] as $tbl) {
            $chk = $db->prepare("SELECT COUNT(*) FROM {$tbl} WHERE receipt_no = :r");
            $chk->execute([':r' => $no]);
            if ((int)$chk->fetchColumn() > 0) { $found = true; break; }
        }
        if (!$found) return $no;
        $count++;
    } while (true);
}

// Get transport payment schedule for a student (auto-generate & sync 10 school year months)
function getTransportSchedule($studentId) {
    $db = getDB();
    
    // Check if student has active transport assignment
    $stmtSt = $db->prepare("SELECT id, monthly_fee FROM student_transport WHERE student_id = :sid AND status = 'active' AND uses_transport = 1 LIMIT 1");
    $stmtSt->execute([':sid' => $studentId]);
    $st = $stmtSt->fetch();
    
    if ($st) {
        $stId = $st['id'];
        $monthlyFee = (float)$st['monthly_fee'];
        
        $academicYear = defined('ACADEMIC_YEAR') ? ACADEMIC_YEAR : '2025-2026';
        $yearParts = explode('-', $academicYear);
        $yearPrefix = $yearParts[0] ?? date('Y');
        $yearSuffix = $yearParts[1] ?? ($yearPrefix + 1);
        
        $months = [
            'Septembre', 'Octobre', 'Novembre', 'Décembre', 
            'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin'
        ];
        
        $stmtCheck = $db->prepare("SELECT * FROM transport_payments WHERE student_id = :sid AND month_name = :mname LIMIT 1");
        $stmtIns = $db->prepare("
            INSERT INTO transport_payments (student_id, student_transport_id, month_name, month_year, expected_amount, status)
            VALUES (:sid, :stid, :mname, :myear, :exp, 'unpaid')
        ");
        $stmtUpExp = $db->prepare("UPDATE transport_payments SET expected_amount = :exp, student_transport_id = :stid WHERE id = :id");
        
        foreach ($months as $index => $mname) {
            $myear = ($index < 4) ? $yearPrefix : $yearSuffix;
            $stmtCheck->execute([':sid' => $studentId, ':mname' => $mname]);
            $existing = $stmtCheck->fetch();
            
            if (!$existing) {
                $stmtIns->execute([
                    ':sid' => $studentId,
                    ':stid' => $stId,
                    ':mname' => $mname,
                    ':myear' => $myear,
                    ':exp' => $monthlyFee
                ]);
            } else if ((float)$existing['expected_amount'] <= 0 && $monthlyFee > 0) {
                $stmtUpExp->execute([
                    ':exp' => $monthlyFee,
                    ':stid' => $stId,
                    ':id' => $existing['id']
                ]);
            }
        }
    }
    
    $stmt = $db->prepare("SELECT * FROM transport_payments WHERE student_id = :sid ORDER BY id ASC");
    $stmt->execute([':sid' => $studentId]);
    $records = $stmt->fetchAll();
    
    // Sort array by school year month order: Sept, Oct, Nov, Dec, Jan, Fev, Mar, Avr, Mai, Jun
    $monthOrder = [
        'Septembre' => 1, 'Octobre' => 2, 'Novembre' => 3, 'Décembre' => 4,
        'Janvier' => 5, 'Février' => 6, 'Mars' => 7, 'Avril' => 8, 'Mai' => 9, 'Juin' => 10
    ];
    
    usort($records, function($a, $b) use ($monthOrder) {
        $ordA = $monthOrder[$a['month_name']] ?? 99;
        $ordB = $monthOrder[$b['month_name']] ?? 99;
        if ($ordA === $ordB) {
            return $a['id'] <=> $b['id'];
        }
        return $ordA <=> $ordB;
    });
    
    return $records;
}

// ─── TRAÇABILITÉ — Enregistrer une activité dans les logs ────────────────────
/**
 * Enregistre une opération dans la table activity_logs.
 *
 * @param string $action      Type d'action : 'login', 'logout', 'create', 'update', 'delete', 'view'
 * @param string $module      Module concerné : 'students', 'payments', 'teachers', 'enrollments', etc.
 * @param string $description Description détaillée de l'opération
 */
function logActivity(string $action, string $module, string $description = '') {
    // Ne pas logger si aucun utilisateur n'est connecté
    if (empty($_SESSION['admin_id'])) return;

    $db = getDB();
    $stmt = $db->prepare(
        "INSERT INTO activity_logs (admin_id, admin_username, admin_name, admin_role, action, module, description, ip_address)
         VALUES (:aid, :ausr, :aname, :arole, :act, :mod, :desc, :ip)"
    );
    $stmt->execute([
        ':aid'   => $_SESSION['admin_id']       ?? null,
        ':ausr'  => $_SESSION['admin_username'] ?? 'inconnu',
        ':aname' => $_SESSION['admin_name']     ?? 'Inconnu',
        ':arole' => $_SESSION['admin_role']     ?? 'superadmin',
        ':act'   => $action,
        ':mod'   => $module,
        ':desc'  => $description,
        ':ip'    => $_SERVER['REMOTE_ADDR']     ?? '0.0.0.0',
    ]);
}

// ─── CONTRÔLE D'ACCÈS — Vérifier le rôle de l'utilisateur connecté ──────────
/**
 * Vérifie si l'utilisateur connecté a un rôle suffisant.
 * Redirige avec un message d'erreur si l'accès est refusé.
 *
 * @param string $requiredRole  'superadmin' ou 'administratif'
 * @param bool   $redirectOnFail Si true, redirige vers dashboard avec flash
 * @return bool
 */
function canAccess(string $requiredRole = 'superadmin', bool $redirectOnFail = true): bool {
    $currentRole = $_SESSION['admin_role'] ?? 'administratif';

    // Hiérarchie des rôles : superadmin > administratif
    $hierarchy = ['superadmin' => 2, 'administratif' => 1];
    $current   = $hierarchy[$currentRole]   ?? 0;
    $required  = $hierarchy[$requiredRole]  ?? 2;

    if ($current >= $required) {
        return true;
    }

    if ($redirectOnFail) {
        setFlash('Accès refusé. Vous n\'avez pas les droits nécessaires pour cette page.', 'danger');
        redirect('/dashboard.php');
    }
    return false;
}

// ─── HELPER — Récupérer le libellé du rôle ───────────────────────────────────
function getRoleLabel(string $role): string {
    return match($role) {
        'superadmin'    => 'Super Administrateur',
        'administratif' => 'Administratif',
        default         => 'Utilisateur',
    };
}

// ─── HELPER — Récupérer la couleur badge du rôle ─────────────────────────────
function getRoleBadgeClass(string $role): string {
    return match($role) {
        'superadmin'    => 'bg-danger',
        'administratif' => 'bg-info',
        default         => 'bg-secondary',
    };
}
