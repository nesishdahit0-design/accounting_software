<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
require_once 'config.php';

$voucher_types = $conn->query("SELECT * FROM voucher_types")->fetchAll();
$ledgers       = $conn->query("SELECT * FROM ledgers ORDER BY ledger_name")->fetchAll();
$error         = '';
$type_labels   = ['Receipt'=>'RV','Payment'=>'PV','Journal'=>'JV','Contra'=>'CV'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $voucher_no      = trim($_POST['voucher_no'] ?? '');
    $voucher_type_id = trim($_POST['voucher_type_id'] ?? '');
    $voucher_date    = trim($_POST['voucher_date'] ?? '');
    $narration       = trim($_POST['narration'] ?? '');
    $entry_ledgers   = $_POST['entry_ledger'] ?? [];
    $entry_types     = $_POST['entry_type'] ?? [];
    $entry_amounts   = $_POST['entry_amount'] ?? [];

    // Collect valid entries
    $total_dr = 0; $total_cr = 0; $valid_entries = [];
    foreach ($entry_ledgers as $i => $ledger_id) {
        $amt  = floatval($entry_amounts[$i] ?? 0);
        $type = $entry_types[$i] ?? 'Dr';
        if (!empty($ledger_id) && $amt > 0) {
            if ($type === 'Dr') $total_dr += $amt;
            else                $total_cr += $amt;
            $valid_entries[] = ['ledger_id' => intval($ledger_id), 'type' => $type, 'amount' => $amt];
        }
    }

    // Validations
    if (empty($voucher_no)) {
        $error = 'Voucher No अनिवार्य छ!';
    } elseif (empty($voucher_type_id)) {
        $error = 'Voucher Type छान्नुहोस्! (RV / PV / JV / CV मध्ये एउटा click गर्नुहोस्)';
    } elseif (empty($voucher_date)) {
        $error = 'Date अनिवार्य छ!';
    } elseif (count($valid_entries) < 2) {
        $error = 'कम्तीमा २ वटा entries हुनुपर्छ! Ledger छान्नुहोस् र Amount हाल्नुहोस्।';
    } elseif (round($total_dr, 2) !== round($total_cr, 2)) {
        $error = 'Debit (रु '.number_format($total_dr,2).') र Credit (रु '.number_format($total_cr,2).') बराबर हुनुपर्छ!';
    } else {
        try {
            $conn->beginTransaction();

            // Insert voucher — created_by column check
            $has_created_by = $conn->query("SHOW COLUMNS FROM vouchers LIKE 'created_by'")->rowCount() > 0;
            if ($has_created_by) {
                $stmt = $conn->prepare("INSERT INTO vouchers (voucher_no, voucher_type_id, voucher_date, total_amount, narration, created_by) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$voucher_no, $voucher_type_id, $voucher_date, $total_dr, $narration, $_SESSION['user_id']]);
            } else {
                $stmt = $conn->prepare("INSERT INTO vouchers (voucher_no, voucher_type_id, voucher_date, total_amount, narration) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$voucher_no, $voucher_type_id, $voucher_date, $total_dr, $narration]);
            }
            $voucher_id = $conn->lastInsertId();

            // Insert voucher_entries only if table exists
            $has_entries_table = $conn->query("SHOW TABLES LIKE 'voucher_entries'")->rowCount() > 0;
            if ($has_entries_table) {
                $estmt = $conn->prepare("INSERT INTO voucher_entries (voucher_id, ledger_id, entry_type, amount) VALUES (?, ?, ?, ?)");
                foreach ($valid_entries as $e) {
                    $estmt->execute([$voucher_id, $e['ledger_id'], $e['type'], $e['amount']]);
                }
            }

            // Update ledger current_balance
            foreach ($valid_entries as $e) {
                $lstmt = $conn->prepare("SELECT current_balance FROM ledgers WHERE ledger_id = ?");
                $lstmt->execute([$e['ledger_id']]);
                $led = $lstmt->fetch();
                if ($led) {
                    // Dr = balance badhchha, Cr = balance ghataunchha (for asset/expense accounts)
                    $new_bal = ($e['type'] === 'Dr')
                        ? $led['current_balance'] + $e['amount']
                        : $led['current_balance'] - $e['amount'];
                    $conn->prepare("UPDATE ledgers SET current_balance = ? WHERE ledger_id = ?")
                         ->execute([$new_bal, $e['ledger_id']]);
                }
            }

            $conn->commit();
            $_SESSION['success'] = 'Voucher "'.$voucher_no.'" (रु '.number_format($total_dr,2).') सफलतापूर्वक थपियो!';
            header('Location: vouchers.php');
            exit();

        } catch (PDOException $ex) {
            $conn->rollBack();
            $error = 'Database Error: ' . $ex->getMessage();
        }
    }
}

// Auto-select first voucher type if only one exists and none selected
$default_type_id = $_POST['voucher_type_id'] ?? ($voucher_types[0]['voucher_type_id'] ?? '');
?>
<!DOCTYPE html>
<html lang="ne">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Voucher - Accounting System</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .form-box { max-width: 860px; }

        .section-label {
            font-size: 12px; font-weight: 700; text-transform: uppercase;
            letter-spacing: .7px; color: #718096;
            margin: 22px 0 10px; padding-bottom: 6px;
            border-bottom: 1px solid #e2e8f0;
        }

        /* ── Voucher Type Cards ── */
        .type-cards { display: flex; gap: 10px; flex-wrap: wrap; }
        .type-card {
            border: 2px solid #e2e8f0; border-radius: 8px;
            padding: 10px 22px; cursor: pointer; text-align: center;
            min-width: 88px; background: white; transition: all .2s;
            user-select: none;
        }
        .type-card:hover  { border-color: #1a365d; background: #f0f4ff; }
        .type-card.selected { border-color: #1a365d; background: #1a365d; color: white; }
        .type-card .tc-code { font-size: 20px; font-weight: 700; }
        .type-card .tc-name { font-size: 11px; opacity: .8; margin-top: 2px; }
        /* Red border kalai type select garina bhane */
        .type-required-hint {
            display: none; font-size: 12px; color: #c53030;
            margin-top: 6px; font-weight: 500;
        }
        .type-required-hint.show { display: block; }

        /* ── Entry Table ── */
        .entry-table { width: 100%; border-collapse: collapse; margin: 12px 0 8px; }
        .entry-table thead th {
            background: #1a365d; color: white;
            padding: 10px 12px; font-size: 12px;
            text-transform: uppercase; letter-spacing: .5px;
        }
        .entry-table td {
            padding: 7px 6px; border-bottom: 1px solid #e2e8f0; vertical-align: middle;
        }
        .entry-table tbody tr:hover { background: #f8f9fd; }
        .entry-table select,
        .entry-table input[type="number"],
        .entry-table input[type="text"] {
            padding: 8px 10px; border: 1.5px solid #e2e8f0; border-radius: 6px;
            font-size: 13px; font-family: inherit; width: 100%; background: white;
            transition: border-color .2s; box-sizing: border-box;
        }
        .entry-table select:focus,
        .entry-table input:focus {
            outline: none; border-color: #1a365d;
            box-shadow: 0 0 0 2px rgba(26,54,93,.1);
        }
        .dr-cr-select { max-width: 80px; }
        .remove-row-btn {
            background: none; border: none; cursor: pointer;
            color: #e53e3e; font-size: 18px; padding: 4px 8px;
            border-radius: 4px; transition: background .2s;
        }
        .remove-row-btn:hover { background: #fff5f5; }

        .add-row-btn {
            background: none; border: 1.5px dashed #1a365d;
            color: #1a365d; padding: 8px 18px; border-radius: 7px;
            font-size: 13px; font-weight: 600; cursor: pointer;
            font-family: inherit; transition: all .2s; margin-top: 8px;
        }
        .add-row-btn:hover { background: #ebf4ff; }

        /* ── Balance Bar ── */
        .balance-bar {
            display: flex; align-items: center; gap: 16px;
            margin: 12px 0; padding: 13px 18px;
            background: #f8f9fd; border-radius: 8px;
            border: 1.5px solid #e2e8f0; font-size: 14px;
            flex-wrap: wrap;
        }
        .bal-label { color: #718096; font-weight: 500; margin-right: 2px; }
        .bal-dr    { color: #e53e3e; font-weight: 700; font-size: 16px; }
        .bal-cr    { color: #276749; font-weight: 700; font-size: 16px; }
        .bal-status { margin-left: auto; font-weight: 600; }
        .bal-status.ok       { color: #276749; }
        .bal-status.mismatch { color: #e53e3e; }

        /* ── Submit area ── */
        .form-actions { display: flex; gap: 10px; margin-top: 8px; padding-top: 18px; border-top: 1px solid #e2e8f0; }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>
    <div class="container">

        <div class="page-header">
            <div>
                <h1>➕ नयाँ Voucher थप्नुहोस्</h1>
                <div class="page-subtitle">Double-entry format मा Voucher दर्ता गर्नुहोस्</div>
            </div>
            <a href="vouchers.php" class="btn btn-secondary">⬅ फिर्ता</a>
        </div>

        <?php if ($error): ?>
        <div class="message error" style="margin-bottom:20px;">
            ❌ <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>

        <div class="form-box">
        <form method="POST" id="voucherForm" onsubmit="return validateForm()">

            <!-- ── SECTION 1: Header ── -->
            <div class="section-label">📋 Voucher Information</div>

            <div class="form-row">
                <div class="form-group">
                    <label>Voucher No <span class="required">*</span></label>
                    <input type="text" name="voucher_no" id="voucher_no"
                           placeholder="e.g. RV-0218-001" required
                           value="<?php echo htmlspecialchars($_POST['voucher_no'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Date <span class="required">*</span></label>
                    <input type="date" name="voucher_date"
                           value="<?php echo htmlspecialchars($_POST['voucher_date'] ?? date('Y-m-d')); ?>"
                           required>
                </div>
            </div>

            <div class="form-group">
                <label>Voucher Type <span class="required">*</span>
                    <span style="color:#718096;font-weight:400;font-size:12px;"> — तलबाट एउटा click गर्नुहोस्</span>
                </label>
                <input type="hidden" name="voucher_type_id" id="voucher_type_id"
                       value="<?php echo htmlspecialchars($default_type_id); ?>">
                <div class="type-cards">
                    <?php if (empty($voucher_types)): ?>
                    <div style="background:#fff8f0;border:1.5px solid #fbd38d;border-radius:8px;padding:14px 18px;color:#744210;font-size:13px;width:100%;">
                        ⚠️ <strong>Voucher Types छैन!</strong> — पहिले database मा voucher types add गर्नुहोस्।<br>
                        <span style="font-size:12px;margin-top:6px;display:block;">तलको SQL आफ्नो phpMyAdmin मा run गर्नुहोस्:</span>
                        <code style="display:block;background:#1a202c;color:#68d391;padding:10px 14px;border-radius:6px;margin-top:8px;font-size:12px;line-height:1.8;">
                            INSERT INTO voucher_types (type_name, type_code) VALUES<br>
                            &nbsp;('Receipt', 'RV'),<br>
                            &nbsp;('Payment', 'PV'),<br>
                            &nbsp;('Journal', 'JV'),<br>
                            &nbsp;('Contra', 'CV');
                        </code>
                        <span style="font-size:12px;margin-top:6px;display:block;">Run गरेपछि यो page refresh गर्नुहोस्।</span>
                    </div>
                    <?php else: ?>
                    <?php foreach ($voucher_types as $vt):
                        $code     = $type_labels[$vt['type_name']] ?? strtoupper(substr($vt['type_name'],0,2));
                        $selected = ($default_type_id == $vt['voucher_type_id']);
                    ?>
                    <div class="type-card <?php echo $selected ? 'selected' : ''; ?>"
                         onclick="selectType(this, '<?php echo $vt['voucher_type_id']; ?>', '<?php echo $code; ?>')"
                         title="<?php echo htmlspecialchars($vt['type_name']); ?>">
                        <div class="tc-code"><?php echo $code; ?></div>
                        <div class="tc-name"><?php echo htmlspecialchars($vt['type_name']); ?></div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div class="type-required-hint" id="typeHint">
                    ⚠️ Voucher Type छान्नुहोस्!
                </div>
            </div>

            <!-- ── SECTION 2: Entries ── -->
            <div class="section-label">💰 Debit / Credit Entries</div>

            <table class="entry-table">
                <thead>
                    <tr>
                        <th style="width:40%">Ledger (खाता) *</th>
                        <th style="width:12%">Dr / Cr</th>
                        <th style="width:20%">Amount (रु) *</th>
                        <th style="width:22%">Particular</th>
                        <th style="width:6%"></th>
                    </tr>
                </thead>
                <tbody id="entryBody">
                <?php
                $prev = [];
                if (!empty($_POST['entry_ledger'])) {
                    foreach ($_POST['entry_ledger'] as $i => $l) {
                        $prev[] = [
                            'l' => $l,
                            't' => $_POST['entry_type'][$i] ?? 'Dr',
                            'a' => $_POST['entry_amount'][$i] ?? '',
                            'p' => $_POST['entry_particular'][$i] ?? '',
                        ];
                    }
                } else {
                    $prev = [
                        ['l'=>'','t'=>'Dr','a'=>'','p'=>''],
                        ['l'=>'','t'=>'Cr','a'=>'','p'=>''],
                    ];
                }
                foreach ($prev as $pe): ?>
                <tr>
                    <td>
                        <select name="entry_ledger[]" required>
                            <option value="">-- Ledger छान्नुहोस् --</option>
                            <?php foreach ($ledgers as $l): ?>
                            <option value="<?php echo $l['ledger_id']; ?>"
                                <?php echo ($pe['l'] == $l['ledger_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($l['ledger_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <select name="entry_type[]" class="dr-cr-select" onchange="updateBalance()">
                            <option value="Dr" <?php echo ($pe['t']==='Dr') ? 'selected':''; ?>>Dr</option>
                            <option value="Cr" <?php echo ($pe['t']==='Cr') ? 'selected':''; ?>>Cr</option>
                        </select>
                    </td>
                    <td>
                        <input type="number" name="entry_amount[]" class="entry-amount"
                               step="0.01" min="0.01" placeholder="0.00"
                               value="<?php echo htmlspecialchars($pe['a']); ?>"
                               oninput="updateBalance()">
                    </td>
                    <td>
                        <input type="text" name="entry_particular[]"
                               placeholder="विवरण"
                               value="<?php echo htmlspecialchars($pe['p']); ?>">
                    </td>
                    <td style="text-align:center;">
                        <button type="button" class="remove-row-btn" onclick="removeRow(this)" title="हटाउनुहोस्">✕</button>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <button type="button" class="add-row-btn" onclick="addRow()">➕ Row थप्नुहोस्</button>

            <!-- Balance Bar -->
            <div class="balance-bar">
                <span class="bal-label">Total Dr:</span>
                <span class="bal-dr" id="totalDr">रु 0.00</span>
                <span class="bal-label" style="margin-left:8px;">Total Cr:</span>
                <span class="bal-cr" id="totalCr">रु 0.00</span>
                <span class="bal-status mismatch" id="balStatus">⚠️ Dr र Cr बराबर हुनुपर्छ</span>
            </div>

            <!-- ── SECTION 3: Narration ── -->
            <div class="section-label">📝 Narration / विवरण</div>
            <div class="form-group">
                <textarea name="narration" rows="2"
                          placeholder="यस भौचरको छोटो विवरण लेख्नुहोस्..."><?php echo htmlspecialchars($_POST['narration'] ?? ''); ?></textarea>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-success" id="submitBtn">
                    💾 Voucher Save गर्नुहोस्
                </button>
                <a href="vouchers.php" class="btn btn-secondary">Cancel</a>
            </div>

        </form>
        </div>
    </div>

<script>
// Ledger options for dynamic rows
const ledgerOpts = `<option value="">-- Ledger छान्नुहोस् --</option><?php
    foreach ($ledgers as $l)
        echo '<option value="'.$l['ledger_id'].'">'.htmlspecialchars($l['ledger_name'], ENT_QUOTES).'</option>';
?>`;

// ── Select voucher type ──
function selectType(card, typeId, prefix) {
    document.querySelectorAll('.type-card').forEach(c => c.classList.remove('selected'));
    card.classList.add('selected');
    document.getElementById('voucher_type_id').value = typeId;
    document.getElementById('typeHint').classList.remove('show');

    // Auto-fill voucher number
    const vno = document.getElementById('voucher_no');
    if (!vno.value || /^(RV|PV|JV|CV)-/.test(vno.value)) {
        const d  = new Date();
        const mm = String(d.getMonth()+1).padStart(2,'0');
        const dd = String(d.getDate()).padStart(2,'0');
        vno.value = prefix + '-' + mm + dd + '-001';
    }

    updateSubmitBtn();
}

// ── Add new row ──
function addRow() {
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td><select name="entry_ledger[]" required>${ledgerOpts}</select></td>
        <td><select name="entry_type[]" class="dr-cr-select" onchange="updateBalance()">
            <option value="Dr">Dr</option>
            <option value="Cr">Cr</option>
        </select></td>
        <td><input type="number" name="entry_amount[]" class="entry-amount"
                   step="0.01" min="0.01" placeholder="0.00" oninput="updateBalance()"></td>
        <td><input type="text" name="entry_particular[]" placeholder="विवरण"></td>
        <td style="text-align:center;">
            <button type="button" class="remove-row-btn" onclick="removeRow(this)">✕</button>
        </td>`;
    document.getElementById('entryBody').appendChild(tr);
}

// ── Remove row ──
function removeRow(btn) {
    const rows = document.querySelectorAll('#entryBody tr');
    if (rows.length <= 2) {
        alert('कम्तीमा २ rows राख्नुपर्छ!');
        return;
    }
    btn.closest('tr').remove();
    updateBalance();
}

// ── Update Dr/Cr totals ──
function updateBalance() {
    let dr = 0, cr = 0;
    document.querySelectorAll('#entryBody tr').forEach(row => {
        const type = row.querySelector('.dr-cr-select')?.value;
        const amt  = parseFloat(row.querySelector('.entry-amount')?.value) || 0;
        if (type === 'Dr') dr += amt;
        else               cr += amt;
    });
    document.getElementById('totalDr').textContent = 'रु ' + dr.toFixed(2);
    document.getElementById('totalCr').textContent = 'रु ' + cr.toFixed(2);

    const st = document.getElementById('balStatus');
    if (dr > 0 && Math.round(dr*100) === Math.round(cr*100)) {
        st.textContent = '✅ Balanced! रु ' + dr.toFixed(2);
        st.className   = 'bal-status ok';
    } else {
        const diff     = Math.abs(dr - cr).toFixed(2);
        st.textContent = '⚠️ Difference: रु ' + diff;
        st.className   = 'bal-status mismatch';
    }
    updateSubmitBtn();
}

// ── Enable/disable submit ──
function updateSubmitBtn() {
    const typeSelected = document.getElementById('voucher_type_id').value !== '';
    const drText = document.getElementById('totalDr').textContent;
    const crText = document.getElementById('totalCr').textContent;
    const balanced = document.getElementById('balStatus').classList.contains('ok');
    const btn = document.getElementById('submitBtn');

    if (typeSelected && balanced) {
        btn.disabled      = false;
        btn.style.opacity = '1';
        btn.style.cursor  = 'pointer';
    } else {
        btn.disabled      = false; // NOT disabled — server le validate garchha
        btn.style.opacity = '1';
        btn.style.cursor  = 'pointer';
    }
}

// ── Final check on submit ──
function validateForm() {
    const typeId = document.getElementById('voucher_type_id').value;
    if (!typeId) {
        document.getElementById('typeHint').classList.add('show');
        document.querySelector('.type-cards').scrollIntoView({behavior:'smooth', block:'center'});
        return false;
    }
    return true;
}

// Init on page load
updateBalance();
</script>
</body>
</html>