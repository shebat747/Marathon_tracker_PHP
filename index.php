<?php
// ---------------- Functions ----------------
function calcAverageSpeed($distanceCovered, $elapsedMinutes) {
    if ($elapsedMinutes <= 0) return 0;
    $hours = $elapsedMinutes / 60;
    return $distanceCovered / $hours; // km/h
}

function calcRequiredSpeed($totalDistance, $distanceCovered, $elapsedMinutes, $targetMinutes) {
    // FIX: use $distanceCovered (not $coveredDistance)
    $remainingDistance = $totalDistance - $distanceCovered;
    $timeLeftMin = $targetMinutes - $elapsedMinutes;
    if ($timeLeftMin <= 0 || $remainingDistance <= 0) return 0;
    $hoursLeft = $timeLeftMin / 60;
    return $remainingDistance / $hoursLeft;
}

function formatSpeed($speed) { return number_format($speed, 2) . " km/h"; }

function saveRaceToFile($data) {
    $file = 'race_data.txt';
    $entry = implode(" | ", $data) . "\n";
    file_put_contents($file, $entry, FILE_APPEND);
}

// ---------------- Session for Race Records ----------------
session_start();
if (!isset($_SESSION['allRaces'])) {
    $_SESSION['allRaces'] = [
        'completed_race' => [
            ['Name' => 'City Marathon', 'Location' => 'Berlin', 'Timestamp' => '2024-05-20', 'MinutesCompleted' => 300],
            ['Name' => 'River Run', 'Location' => 'London', 'Timestamp' => '2023-10-02', 'MinutesCompleted' => 240]
        ],
        'not_completed_race' => [
            ['Name' => 'Hill Challenge', 'Location' => 'Boston', 'Timestamp' => '2023-03-15', 'Reason' => 'Injury', 'MinutesCompleted' => 120],
            ['Name' => 'Desert Ultra', 'Location' => 'Dubai', 'Timestamp' => '2022-11-01', 'Reason' => 'Exhaustion', 'MinutesCompleted' => 90]
        ]
    ];
}

// ---------------- Input Handling ----------------
$error = "";
$result = [];
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['step1'])) {
    $totalDistance   = isset($_POST['totalDistance'])   ? floatval($_POST['totalDistance'])   : 0;
    $distanceCovered = isset($_POST['coveredDistance']) ? floatval($_POST['coveredDistance']) : 0;
    $elapsedMinutes  = isset($_POST['elapsedTime'])     ? floatval($_POST['elapsedTime'])     : 0;
    $targetMinutes   = isset($_POST['targetTime'])      ? floatval($_POST['targetTime'])      : 0;

    if ($totalDistance <= 0 || $distanceCovered < 0 || $elapsedMinutes < 0 || $targetMinutes <= 0) {
        $error = "Please enter valid positive values.";
    } elseif ($distanceCovered > $totalDistance) {
        $error = "Covered distance cannot exceed total distance.";
    } else {
        $avgSpeed = calcAverageSpeed($distanceCovered, $elapsedMinutes);
        $reqSpeed = calcRequiredSpeed($totalDistance, $distanceCovered, $elapsedMinutes, $targetMinutes);

        $result['averageSpeed'] = formatSpeed($avgSpeed);
        $result['requiredSpeed'] = formatSpeed($reqSpeed);

        // Save to file
        saveRaceToFile([$totalDistance, $distanceCovered, $elapsedMinutes, $targetMinutes, $avgSpeed, $reqSpeed]);
    }
}

// ---------------- Handle Record Add/Delete ----------------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['addRecord'])) {
    $type = $_POST['raceType'];
    $name = trim($_POST['raceName']);
    $location = trim($_POST['raceLocation']);
    $timestamp = trim($_POST['raceDate']);
    $minutesCompleted = max(0, intval($_POST['raceMinutes']));

    if (!in_array($type, ['completed_race', 'not_completed_race'])) {
        $error = 'Invalid race type.';
    } elseif ($name === '' || $location === '' || $timestamp === '') {
        $error = 'Please fill in Name, Location and Date.';
    } else {
        if ($type == 'completed_race') {
            $_SESSION['allRaces'][$type][] = ['Name' => $name, 'Location' => $location, 'Timestamp' => $timestamp, 'MinutesCompleted' => $minutesCompleted];
        } else {
            $reason = trim($_POST['raceReason']);
            $_SESSION['allRaces'][$type][] = ['Name' => $name, 'Location' => $location, 'Timestamp' => $timestamp, 'Reason' => ($reason ?: 'N/A'), 'MinutesCompleted' => $minutesCompleted];
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['deleteRecord'])) {
    $type = $_POST['type'];
    $index = intval($_POST['index']);
    if (isset($_SESSION['allRaces'][$type][$index])) { array_splice($_SESSION['allRaces'][$type], $index, 1); }
}

// ---------------- Download Records ----------------
if (isset($_POST['downloadRecords'])) {
    $filename = "records.txt";
    header('Content-Type: text/plain');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    echo "=== COMPLETED RACES ===\n";
    foreach ($_SESSION['allRaces']['completed_race'] as $r) {
        echo "Completed: {$r['Name']} | {$r['Location']} | {$r['Timestamp']} | Minutes: {$r['MinutesCompleted']}\n";
    }
    echo "\n=== NOT COMPLETED RACES ===\n";
    foreach ($_SESSION['allRaces']['not_completed_race'] as $r) {
        echo "Not Completed: {$r['Name']} | {$r['Location']} | {$r['Timestamp']} | Minutes: {$r['MinutesCompleted']} | Reason: {$r['Reason']}\n";
    }
    exit;
}

$allRaces = $_SESSION['allRaces'];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Marathon Tracker</title>
    <style>
        :root { --card-bg: rgba(255,255,255,0.9); --card-border:#ccc; --text:#111; --muted:#666; }
        body.dark { --card-bg: rgba(30,30,30,0.9); --card-border:#555; --text:#f5f5f5; --muted:#aaa; }

        body { font-family: Arial, sans-serif; margin: 0; color: var(--text);
               background: url('flower.jpg') no-repeat center center fixed; background-size: cover; }
        .container { max-width: 1000px; margin: auto; padding: 20px; display: flex; gap: 20px; }
        .page { display: none; padding: 20px; border: 1px solid var(--card-border); background: var(--card-bg); margin-bottom: 10px; border-radius: 8px; }
        .active { display: block; }
        .sidebar { width: 35%; padding: 15px; border: 1px solid var(--card-border); border-radius: 8px; background: var(--card-bg); }
        .content { width: 65%; }
        button, input, select { padding: 8px; margin: 5px 0; border-radius: 5px; border: 1px solid #333; }
        button { cursor: pointer; }
        button:hover { background: #eee; }
        body.dark button:hover { background: #444; color: #fff; }
        .error { color: #ff4d4f; font-weight: bold; }
        .record-card { border: 1px solid var(--card-border); border-radius: 8px; padding: 10px; margin: 8px 0; background: var(--card-bg); }
        .topbar { text-align: right; padding: 10px; }
        .toggle-btn { font-size: 18px; background: none; border: none; cursor: pointer; }
        .section-title { margin-top: 8px; }
        .collapse-toggle { display: inline-flex; align-items: center; gap: 8px; background: none; border: none; font-weight: bold; cursor: pointer; padding: 6px 0; }
        .collapse-content { display: none; }
        .collapse-content.open { display: block; }
        .arrow { font-size: 14px; }
    </style>
    <script>
      // Apply saved theme ASAP to prevent flash
      (function(){
        try { if(localStorage.getItem('theme')==='dark'){ document.addEventListener('DOMContentLoaded', function(){ document.body.classList.add('dark'); }); } } catch(e){}
      })();
    </script>
</head>
<body>
<div class="topbar">
    <button class="toggle-btn" onclick="toggleDarkMode()">☀️</button>
</div>

<div class="container">
    <div class="content">
        <!-- Page 1 -->
        <div class="page active" id="page1">
            <h2>Enter Marathon Details</h2>
            <?php if ($error) echo "<p class='error'>$error</p>"; ?>
            <form method="post">
                <label>Total Marathon Distance (km):</label><br>
                <input type="number" step="0.1" name="totalDistance" required><br>
                <label>Distance Covered (km):</label><br>
                <input type="number" step="0.1" name="coveredDistance" required><br>
                <label>Elapsed Time (minutes):</label><br>
                <input type="number" step="0.1" name="elapsedTime" required><br>
                <label>Target Time (minutes):</label><br>
                <input type="number" step="0.1" name="targetTime" required><br>
                <button type="submit" name="step1">Next</button>
            </form>
        </div>

        <!-- Page 2 -->
        <?php if (!empty($result)) { ?>
        <div class="page active" id="page2">
            <h2>Race Calculations</h2>
            <div>
                <h4>Current Average Speed:</h4>
                <p><?php echo htmlspecialchars($result['averageSpeed']); ?></p>
            </div>
            <div>
                <h4>Required Speed to Finish on Target:</h4>
                <p><?php echo htmlspecialchars($result['requiredSpeed']); ?></p>
            </div>
        </div>
        <?php } ?>
    </div>

    <div class="sidebar">
        <h3 class="section-title">Data Record</h3>
        <form method="post" style="margin-bottom:10px;">
            <button type="submit" name="downloadRecords">Download All Records</button>
        </form>

        <strong>Completed Races</strong>
        <?php foreach ($allRaces['completed_race'] as $i => $race) { ?>
            <div class="record-card">
                <p><b><?php echo htmlspecialchars($race['Name']); ?></b></p>
                <p>Location: <?php echo htmlspecialchars($race['Location']); ?></p>
                <p>Date: <?php echo htmlspecialchars($race['Timestamp']); ?></p>
                <p>Minutes Completed: <?php echo intval($race['MinutesCompleted']); ?> min</p>
                <form method="post">
                    <input type="hidden" name="type" value="completed_race">
                    <input type="hidden" name="index" value="<?php echo $i; ?>">
                    <button type="submit" name="deleteRecord">Delete</button>
                </form>
            </div>
        <?php } ?>

        <strong>Not Completed Races</strong>
        <?php foreach ($allRaces['not_completed_race'] as $i => $race) { ?>
            <div class="record-card">
                <p><b><?php echo htmlspecialchars($race['Name']); ?></b></p>
                <p>Location: <?php echo htmlspecialchars($race['Location']); ?></p>
                <p>Date: <?php echo htmlspecialchars($race['Timestamp']); ?></p>
                <p>Minutes Completed: <?php echo intval($race['MinutesCompleted']); ?> min</p>
                <p>Reason: <?php echo htmlspecialchars($race['Reason']); ?></p>
                <form method="post">
                    <input type="hidden" name="type" value="not_completed_race">
                    <input type="hidden" name="index" value="<?php echo $i; ?>">
                    <button type="submit" name="deleteRecord">Delete</button>
                </form>
            </div>
        <?php } ?>

        <h4 class="section-title">
            <button class="collapse-toggle" type="button" onclick="toggleAddForm()">
                <span id="addArrow" class="arrow">▼</span> Add New Race Record
            </button>
        </h4>
        <div id="addForm" class="collapse-content">
            <form method="post">
                <label>Race Type:</label>
                <select name="raceType">
                    <option value="completed_race">Completed</option>
                    <option value="not_completed_race">Not Completed</option>
                </select><br>
                <input type="text" name="raceName" placeholder="Race Name" required><br>
                <input type="text" name="raceLocation" placeholder="Location" required><br>
                <input type="text" name="raceDate" placeholder="YYYY-MM-DD" required><br>
                <input type="number" name="raceMinutes" placeholder="Minutes Completed" required><br>
                <input type="text" name="raceReason" placeholder="Reason (if not completed)"><br>
                <button type="submit" name="addRecord">Add</button>
            </form>
        </div>
    </div>
</div>

<script>
function toggleDarkMode() {
    const isDark = document.body.classList.toggle('dark');
    try { localStorage.setItem('theme', isDark ? 'dark' : 'light'); } catch(e){}
    const btn = document.querySelector('.toggle-btn');
    btn.textContent = isDark ? '🌙' : '☀️';
}

function toggleAddForm(){
    const content = document.getElementById('addForm');
    const arrow = document.getElementById('addArrow');
    const open = content.classList.toggle('open');
    arrow.textContent = open ? '▲' : '▼';
}

// Set initial state on load
window.addEventListener('DOMContentLoaded', function(){
    const saved = (function(){ try { return localStorage.getItem('theme'); } catch(e){ return null; } })();
    if(saved === 'dark') document.body.classList.add('dark');
    document.querySelector('.toggle-btn').textContent = document.body.classList.contains('dark') ? '🌙' : '☀️';
    // Show JS alert if PHP set an error message (prevents mode change)
    <?php if ($error) { echo "alert('" . addslashes($error) . "');"; } ?>
});
</script>
</body>
</html>