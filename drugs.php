<?php
// drugs.php - cleaned optimized version (partial)
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/helpers.php';

if (!isset($_COOKIE['userid']) || !isset($_COOKIE['useremail'])) {
    header('Location: index.php');
    exit;
}
$userid = $_COOKIE['userid'];
$useremail = $_COOKIE['useremail'];

$userStmt = $db->prepare("SELECT id, Firstname, Sirname, Email, Role FROM tbl_users WHERE Password = ? AND Email = ? LIMIT 1");
$userStmt->bind_param('ss', $userid, $useremail);
$userStmt->execute();
$userRes = $userStmt->get_result();
if ($userRes->num_rows === 0) {
    header('Location: index.php');
    exit;
}
$userRow = $userRes->fetch_assoc();
$userStmt->close();

$today = new DateTime();
$todayStr = $today->format('Y-m-d');
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Drugs - Patients to be given drugs</title>
<link rel="stylesheet" href="admin/css/bootstrap.css">
<link rel="stylesheet" href="data-table/jquery.dataTables.min.css">
</head>
<body>
<div class="container">
<h2>LIST OF PATIENTS TO BE GIVEN DRUGS</h2>
<table id="example" class="display nowrap" style="width:100%">
<thead><tr><th>No</th><th>Name</th><th>Age</th><th>Gender</th><th>Location</th><th>Consultation</th><th>Laboratory</th><th>Receipt</th></tr></thead>
<tbody>
<?php
$patientsStmt = $db->prepare("SELECT id, Mtitle, Firstname, Sirname, Phone, Location, DOB, Gender, Status2 FROM tbl_petients WHERE Status = ? ORDER BY id DESC");
$filter = 'Pharmacy';
$patientsStmt->bind_param('s', $filter);
$patientsStmt->execute();
$patientsRes = $patientsStmt->get_result();

$labStmt = $db->prepare("SELECT Test_comment, Results, Officer, Diseased FROM tbl_laboratory WHERE Patientid = ?");
$treatStmt = $db->prepare("SELECT Drugid, Quantity, Timesperday, Prescribe_Comment, Status, Days, Amount FROM tbl_treatment WHERE Patientid = ? AND Status != 'Closed' AND Status != 'Notpaid'");
$drugStmt = $db->prepare("SELECT Strength, Medstype, RetailPrice FROM tbl_drugs WHERE Name = ? LIMIT 1");
$transStmt = $db->prepare("SELECT Unitprice FROM tbl_transactions WHERE Patientid = ? AND Drugname = ? LIMIT 1");

$count = 0;
while ($p = $patientsRes->fetch_assoc()) {
    $count++;
    $patientId = (int)$p['id'];
    $title = $p['Mtitle']; $pfname = $p['Firstname']; $psname = $p['Sirname'];
    $phone = $p['Phone']; $residence = $p['Location']; $dob = $p['DOB']; $gender = $p['Gender']; $status2 = $p['Status2'];
    $names = trim("$title $pfname $psname");
    $age = '';
    if (!empty($dob) && $dob !== '0000-00-00') {
        try { $age = (new DateTime($dob))->diff(new DateTime())->y; } catch (Exception $e) { $age = ''; }
    }

    $tests = $results = ''; $oficer = 'No consultation'; $comment=''; $labcost=0; $labc=''; $show3="<i style='color:red' class='fa fa-close'></i>&nbsp; <i class='fa fa-eyedropper fa-lg'></i>";
    $cost=''; $drug=''; $total=1500; $status=''; $button='btn-danger';

    $labStmt->bind_param('i', $patientId);
    $labStmt->execute();
    $labRes = $labStmt->get_result();
    if ($labRes && $labRes->num_rows > 0) {
        $labcost = 500;
        $show3="<i style='color:green' class='fa fa-close'></i>&nbsp; <i class='fa fa-eyedropper fa-lg'></i>";
        $labComments=[];
        while ($lr = $labRes->fetch_assoc()) {
            $labComments[] = $lr['Test_comment'];
            $results = $lr['Results'];
            $oficer = $lr['Officer'] ?: $oficer;
            $comment = $lr['Diseased'] ?: $comment;
        }
        $tests = implode('<br>', array_filter($labComments));
        $labc = "Lab tests fee = Ksh".$labcost.".00";
    }

    $treatStmt->bind_param('i', $patientId);
    $treatStmt->execute();
    $tRes = $treatStmt->get_result();
    if ($tRes && $tRes->num_rows > 0) {
        $costParts=[]; $drugParts=[];
        while ($tr = $tRes->fetch_assoc()) {
            $drugname = $tr['Drugid']; $quantity = (int)$tr['Quantity']; $units = $tr['Timesperday'];
            $comments = $tr['Prescribe_Comment']; $status = $tr['Status']; $ddays = (int)$tr['Days']; $amo = $tr['Amount'];
            $morning=''; $after=''; $price=0.0;
            $drugStmt->bind_param('s', $drugname); $drugStmt->execute(); $dRes = $drugStmt->get_result();
            if ($dRes && $dRes->num_rows>0) { $drow = $dRes->fetch_assoc(); $morning=$drow['Strength']; $after=$drow['Medstype']; $price=(float)$drow['RetailPrice']; }
            $transStmt->bind_param('is', $patientId, $drugname); $transStmt->execute(); $trRes = $transStmt->get_result();
            if ($trRes && $trRes->num_rows>0) { $trrow = $trRes->fetch_assoc(); $price=(float)$trrow['Unitprice']; }
            $rawCost = $quantity * $price;
            $fig = round($rawCost,0); $num0 = $fig % 50; $num1 = $num0 === 0 ? 0 : (50 - $num0); $costs = $fig + $num1;
            $costParts[] = e((string)$quantity).' x Ksh'.number_format($price,2).' = Ksh'.number_format($costs,2);
            $drugParts[] = e($drugname).' ('.e($morning).') '.e($amo).' ('.e($after).') ('.e($units).') a day for '.e((string)$ddays).' days';
            $total += $labcost + $costs;
            $cost .= implode('<br>', $costParts);
            $drug .= implode('<br>', $drugParts);
        }
        if ($status === 'Paid' || $status === '') { $button='btn-success'; } else { $button='btn-danger'; }
    }

    echo "<tr>";
    echo "<td>".e($count)."</td>";
    echo "<td>".e($title.' '.$pfname.' '.$psname)."</td>";
    echo "<td>".e($age)."</td>";
    echo "<td>".e($gender)."</td>";
    echo "<td>".e($residence)."</td>";
    echo "<td><i style='color:green' class='fa fa-check'>&nbsp; <i class='fa fa-user-md fa-lg'></i></td>";
    echo "<td>".$show3."</td>";
    $dataAttrs = ' data-pc=\"'.e($status).'\" data-pp=\"'.e($drug).'\" data-bn=\"'.e($names).'\" data-br=\"'.e($psname).'\" data-bl=\"'.e($gender).'\" data-bc=\"'.e($dob).'\" data-dp=\"'.e($cost).'\" data-tf=\"'.e($total).'\" data-pn=\"'.e($comment).'\" data-ad=\"'.e($tests).'\" data-ig=\"'.e($results).'\" data-id=\"'.e($patientId).'\" data-ik=\"'.e($status2).'\" data-it=\"kims\" data-im=\"kkk\" data-em=\"'.e($residence).'\" data-ep=\"'.e($phone).'\" data-et=\"'.e($labc).'\" data-pm=\"'.e($oficer).'\"';
    echo "<td><a data-toggle='modal' href='#displaystudentinfo2' {$dataAttrs} class='open-studentinfo2 btn btn-success' title='Click here to print view cost'><span class='fa fa-file-word-o' style='color:white;'></span></a></td>";
    echo "</tr>";
}
$patientsStmt->close();
$labStmt->close();
$treatStmt->close();
$drugStmt->close();
$transStmt->close();
?>
</tbody>
</table>
</div>
</body>
</html>
