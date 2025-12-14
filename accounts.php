<?php
// accounts.php - cleaned version (partial)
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
$firstname = $userRow['Firstname'];
$sirname = $userRow['Sirname'];
$emails = $userRow['Email'];
$uid = $userRow['id'];
$role = $userRow['Role'];
$userStmt->close();

$today = new DateTime();
$todayStr = $today->format('Y-m-d');
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Accounts - Patients Sent to Pay</title>
<link rel="stylesheet" href="admin/css/bootstrap.css">
<link rel="stylesheet" href="data-table/jquery.dataTables.min.css">
</head>
<body>
<div class="container">
<h2>LIST OF PATIENTS SENT TO PAY</h2>
<table id="example" class="display nowrap" style="width:100%">
<thead>
<tr><th>No</th><th>Name</th><th>Age</th><th>Gender</th><th>Location</th><th>Scheme</th><th>Cash</th><th>Receipt</th></tr>
</thead>
<tbody>
<?php
$stmt = $db->prepare("SELECT id, Mtitle, Firstname, Sirname, Phone, Location, DOB, Gender FROM tbl_petients WHERE Status = ? ORDER BY id DESC");
$status = 'Accounts';
$stmt->bind_param('s', $status);
$stmt->execute();
$res = $stmt->get_result();
$count = 0;
$labStmt = $db->prepare("SELECT Test_comment, Results, Officer FROM tbl_laboratory WHERE Patientid = ? AND Date = ?");
$treatStmt = $db->prepare("SELECT Drugid, Quantity, Timesperday, Prescribe_Comment, Status, Days, Amount FROM tbl_treatment WHERE Patientid = ? AND Date = ? AND Status != 'Closed'");
$drugStmt = $db->prepare("SELECT Strength, Medstype, RetailPrice FROM tbl_drugs WHERE Name = ? LIMIT 1");
$transStmt = $db->prepare("SELECT Unitprice FROM tbl_transactions WHERE Patientid = ? AND Date = ? AND Drugname = ? LIMIT 1");

while ($row = $res->fetch_assoc()) {
    $count++;
    $patientId = (int)$row['id'];
    $title = $row['Mtitle']; $pfname = $row['Firstname']; $psname = $row['Sirname'];
    $phone = $row['Phone']; $residence = $row['Location']; $dob = $row['DOB']; $gender = $row['Gender'];
    $names = trim("$title $pfname $psname");
    $age = '';
    if (!empty($dob) && $dob !== '0000-00-00') {
        try { $age = (new DateTime($dob))->diff(new DateTime())->y; } catch (Exception $e) { $age = ''; }
    }

    // defaults
    $tests = $results = ''; $officer = 'No consultation'; $labcost = 0; $labc = '';
    $drugList = ''; $costDesc = ''; $total = 0; $comment = ''; $status = ''; $button='btn-danger'; $btnz=0;

    // lab (today)
    $labStmt->bind_param('is', $patientId, $todayStr);
    $labStmt->execute();
    $labRes = $labStmt->get_result();
    if ($labRes && $labRes->num_rows > 0) {
        $labComments = [];
        while ($lr = $labRes->fetch_assoc()) {
            $labComments[] = $lr['Test_comment'];
            $results = $lr['Results'];
            $officer = $lr['Officer'] ?: $officer;
        }
        $tests = implode("<br>", $labComments);
        $labcost = 0;
        $labc = $labcost > 0 ? 'Lab tests fee = Ksh'.$labcost.'.00' : '';
    }
    // treatments (today)
    $treatStmt->bind_param('is', $patientId, $todayStr);
    $treatStmt->execute();
    $tRes = $treatStmt->get_result();
    if ($tRes && $tRes->num_rows > 0) {
        $parts=[];$costsArr=[];
        while ($tr = $tRes->fetch_assoc()) {
            $drugname = $tr['Drugid']; $quantity = (int)$tr['Quantity']; $units=$tr['Timesperday'];
            $presComment = $tr['Prescribe_Comment']; $status = $tr['Status']; $ddays = (int)$tr['Days']; $amo = $tr['Amount'];
            $price = 0; $morning=''; $after='';
            $drugStmt->bind_param('s', $drugname); $drugStmt->execute(); $dres = $drugStmt->get_result();
            if ($dres && $dres->num_rows>0) { $d=$dres->fetch_assoc(); $morning=$d['Strength']; $after=$d['Medstype']; $price=(float)$d['RetailPrice']; }
            $transStmt->bind_param('iss', $patientId, $todayStr, $drugname); $transStmt->execute(); $trr=$transStmt->get_result();
            if ($trr && $trr->num_rows>0) { $trrrow=$trr->fetch_assoc(); $price=(float)$trrrow['Unitprice']; }
            $rawCost = $quantity * $price;
            $fig = round($rawCost,0); $num0 = $fig % 50; $num1 = $num0===0?0:(50-$num0); $costs = $fig+$num1;
            $parts[] = e($drugname).' ('.e($morning).') '.e($amo).' ('.e($after).') ('.e($units).') '.$ddays.' days';
            $costsArr[] = e((string)$quantity).' x Ksh'.number_format($price,2).' = Ksh'.number_format($costs,2);
            $total += $labcost + $costs;
            $comment = $presComment;
        }
        $drugList = implode('<br>', $parts);
        $costDesc = implode('<br>', $costsArr);
        if ($status === 'Paid' || $status === '') { $button='btn-success'; $btnz=1; } else { $button='btn-danger'; $btnz=0; }
    }

    echo "<tr>";
    echo "<td>".e($count)."</td>";
    echo "<td>".e($title.' '.$pfname.' '.$psname)."</td>";
    echo "<td>".e($age)."</td>";
    echo "<td>".e($gender)."</td>";
    echo "<td>".e($residence)."</td>";
    if ($btnz == 0) {
        echo "<td><a data-toggle='modal' data-id='".e($patientId)."' data-ik='".e($names)."' class='open-Scheme btn btn-info' title='pay by scheme' href='#Schemepay'><span class='fa fa-credit-card' style='color:white;'></span></a></td>";
        echo "<td><a data-id='".e($patientId)."' class='open-Cash btn btn-info' title='pay by cash'><span class='fa fa-money' style='color:white;'></span></a></td>";
    } else {
        echo "<td>Paid</td><td>Paid</td>";
    }
    $dataAttrs = ' data-pc="'.e($status).'" data-pp="'.e($drugList).'" data-bn="'.e($names).'" data-br="'.e($psname).'" data-bl="'.e($gender).'" data-bc="'.e($dob).'" data-dp="'.e($costDesc).'" data-tf="'.e($total).'" data-pn="'.e($comment).'" data-ad="'.e($tests).'" data-ig="'.e($results).'" data-id="'.e($patientId).'" data-ik="James" data-it="kims" data-im="kkk" data-em="'.e($residence).'" data-ep="'.e($phone).'" data-et="'.e($labc).'" data-pm="'.e($officer).'"';
    echo "<td><a data-toggle='modal' href='#displaystudentinfo' {$dataAttrs} class='open-studentinfo btn ".e($button)."' title='Click here to view and print receipt'><span class='fa fa-file-word-o' style='color:blue;'></span></a></td>";
    echo "</tr>";
}
$stmt->close();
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
