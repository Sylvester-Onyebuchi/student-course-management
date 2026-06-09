<?php
$xmlFile = __DIR__ . "/data/students.xml";
$jsonFile = __DIR__ . "/data/students.json";

$courses = [
    ["name" => "XML and JSON", "description" => "Learn structured data using XML documents and JSON objects."],
    ["name" => "Web Technologies", "description" => "Build interactive websites using HTML, CSS, and JavaScript."],
    ["name" => "Databases", "description" => "Understand storing and organizing data for applications."]
];

$allowedCourses = array_column($courses, "name");
$errorMessage = "";

/*
|--------------------------------------------------------------------------
| Create data folder/files if they do not exist
|--------------------------------------------------------------------------
*/
if (!is_dir(__DIR__ . "/data")) {
    mkdir(__DIR__ . "/data", 0777, true);
}

if (!file_exists($xmlFile)) {
    file_put_contents($xmlFile, "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<students>\n</students>");
}

if (!file_exists($jsonFile)) {
    file_put_contents($jsonFile, json_encode(["students" => []], JSON_PRETTY_PRINT));
}

/*
|--------------------------------------------------------------------------
| Load students from XML
|--------------------------------------------------------------------------
*/
function loadStudents($xmlFile) {
    $students = [];

    if (!file_exists($xmlFile)) {
        return $students;
    }

    $xml = simplexml_load_file($xmlFile);

    if (!$xml) {
        return $students;
    }

    foreach ($xml->student as $student) {
        $students[] = [
            "id" => (string) $student["id"],
            "name" => (string) $student->name,
            "email" => (string) $student->email,
            "course" => (string) $student->course,
            "year" => (string) $student->year
        ];
    }

    return $students;
}

/*
|--------------------------------------------------------------------------
| Save students to XML and JSON
|--------------------------------------------------------------------------
*/
function saveStudents($xmlFile, $jsonFile, $students) {
    $students = array_values($students);

    /*
    |-------------------------
    | Save XML
    |-------------------------
    */
    $dom = new DOMDocument("1.0", "UTF-8");
    $dom->preserveWhiteSpace = false;
    $dom->formatOutput = true;

    $root = $dom->createElement("students");

    foreach ($students as $student) {
        $studentNode = $dom->createElement("student");
        $studentNode->setAttribute("id", (string) $student["id"]);

        $studentNode->appendChild($dom->createElement("name", htmlspecialchars($student["name"])));
        $studentNode->appendChild($dom->createElement("email", htmlspecialchars($student["email"])));
        $studentNode->appendChild($dom->createElement("course", htmlspecialchars($student["course"])));
        $studentNode->appendChild($dom->createElement("year", htmlspecialchars($student["year"])));

        $root->appendChild($studentNode);
    }

    $dom->appendChild($root);

    if ($dom->save($xmlFile) === false) {
        die("Error: XML file could not be saved. Check your data folder permission.");
    }

    /*
    |-------------------------
    | Save JSON
    |-------------------------
    */
    $jsonData = ["students" => []];

    foreach ($students as $student) {
        $jsonData["students"][] = [
            "id" => (int) $student["id"],
            "name" => $student["name"],
            "email" => $student["email"],
            "course" => $student["course"],
            "year" => (int) $student["year"]
        ];
    }

    $saved = file_put_contents(
        $jsonFile,
        json_encode($jsonData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
    );

    if ($saved === false) {
        die("Error: JSON file could not be saved. Check your data folder permission.");
    }
}

/*
|--------------------------------------------------------------------------
| Get next student ID
|--------------------------------------------------------------------------
*/
function getNextStudentId($students) {
    $maxId = 0;

    foreach ($students as $student) {
        if ((int) $student["id"] > $maxId) {
            $maxId = (int) $student["id"];
        }
    }

    return $maxId + 1;
}

$students = loadStudents($xmlFile);

/*
|--------------------------------------------------------------------------
| Delete student
|--------------------------------------------------------------------------
*/
if (isset($_GET["action"], $_GET["id"]) && $_GET["action"] === "delete") {
    $deleteId = (string) $_GET["id"];

    $students = array_filter($students, function ($student) use ($deleteId) {
        return (string) $student["id"] !== $deleteId;
    });

    saveStudents($xmlFile, $jsonFile, $students);

    header("Location: index.php#students");
    exit();
}

/*
|--------------------------------------------------------------------------
| Edit mode
|--------------------------------------------------------------------------
*/
$editStudent = null;

if (isset($_GET["action"], $_GET["id"]) && $_GET["action"] === "edit") {
    $editId = (string) $_GET["id"];

    foreach ($students as $student) {
        if ((string) $student["id"] === $editId) {
            $editStudent = $student;
            break;
        }
    }
}

/*
|--------------------------------------------------------------------------
| Add or update student
|--------------------------------------------------------------------------
*/
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $studentId = trim($_POST["student_id"] ?? "");
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $course = trim($_POST["course"] ?? "");
    $year = trim($_POST["year"] ?? "");

    if ($name === "" || $email === "" || $course === "" || $year === "") {
        $errorMessage = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = "Please enter a valid email address.";
    } elseif (!in_array($course, $GLOBALS["allowedCourses"])) {
        $errorMessage = "Invalid course selected.";
    } elseif ((int) $year < 1 || (int) $year > 3) {
        $errorMessage = "Year must be between 1 and 3.";
    } else {
        if ($studentId !== "") {
            /*
            |-------------------------
            | Update existing student
            |-------------------------
            */
            foreach ($students as &$student) {
                if ((string) $student["id"] === (string) $studentId) {
                    $student["name"] = $name;
                    $student["email"] = $email;
                    $student["course"] = $course;
                    $student["year"] = $year;
                    break;
                }
            }

            unset($student);
        } else {
            /*
            |-------------------------
            | Add new student
            |-------------------------
            */
            $students[] = [
                "id" => (string) getNextStudentId($students),
                "name" => $name,
                "email" => $email,
                "course" => $course,
                "year" => $year
            ];
        }

        saveStudents($xmlFile, $jsonFile, $students);

        header("Location: index.php#students");
        exit();
    }
}

/*
|--------------------------------------------------------------------------
| Reload data after actions
|--------------------------------------------------------------------------
*/
$students = loadStudents($xmlFile);

/*
|--------------------------------------------------------------------------
| Search students
|--------------------------------------------------------------------------
*/
$search = trim($_GET["search"] ?? "");
$filteredStudents = $students;

if ($search !== "") {
    $filteredStudents = array_filter($students, function ($student) use ($search) {
        return stripos($student["name"], $search) !== false ||
               stripos($student["email"], $search) !== false ||
               stripos($student["course"], $search) !== false ||
               stripos($student["year"], $search) !== false;
    });
}

/*
|--------------------------------------------------------------------------
| Load JSON for display
|--------------------------------------------------------------------------
*/
$jsonContent = file_exists($jsonFile) ? file_get_contents($jsonFile) : "";
$xmlContent = file_exists($xmlFile) ? file_get_contents($xmlFile) : "";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Management System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            background: #f4f7fb;
            color: #222;
        }

        header {
            background: linear-gradient(135deg, #1d4ed8, #0f172a);
            color: white;
            padding: 35px 8%;
        }

        header h1 {
            margin: 0;
            font-size: 34px;
        }

        header p {
            margin-top: 10px;
            color: #dbeafe;
        }

        nav {
            margin-top: 20px;
        }

        nav a {
            color: white;
            text-decoration: none;
            margin-right: 20px;
            font-weight: bold;
        }

        main {
            padding: 30px 8%;
        }

        .section {
            background: white;
            padding: 25px;
            margin-bottom: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.08);
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
        }

        .card {
            background: #eff6ff;
            padding: 20px;
            border-radius: 10px;
            border-left: 5px solid #2563eb;
        }

        .card h3 {
            margin: 0 0 10px;
        }

        .card p {
            font-size: 28px;
            font-weight: bold;
            margin: 0;
        }

        .top-row {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }

        .search-form {
            display: flex;
            gap: 10px;
        }

        input, select, button {
            padding: 11px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 15px;
        }

        button {
            background: #2563eb;
            color: white;
            border: none;
            cursor: pointer;
            font-weight: bold;
        }

        button:hover {
            background: #1d4ed8;
        }

        .form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
            margin-top: 20px;
        }

        .form h3 {
            grid-column: 1 / -1;
            margin-bottom: 5px;
        }

        .form button {
            width: fit-content;
            padding-left: 25px;
            padding-right: 25px;
        }

        .cancel-link {
            display: inline-block;
            width: fit-content;
            padding: 11px 18px;
            border-radius: 8px;
            background: #64748b;
            color: white;
            text-decoration: none;
            font-weight: bold;
        }

        .table-wrapper {
            overflow-x: auto;
            margin-top: 18px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th {
            background: #0f172a;
            color: white;
            text-align: left;
        }

        th, td {
            padding: 13px;
            border-bottom: 1px solid #e2e8f0;
        }

        tr:hover {
            background: #f8fafc;
        }

        .edit-btn {
            color: #2563eb;
            font-weight: bold;
            text-decoration: none;
            margin-right: 12px;
        }

        .delete-btn {
            color: #dc2626;
            font-weight: bold;
            text-decoration: none;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            border-radius: 8px;
            margin-top: 15px;
        }

        .format-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 20px;
        }

        pre {
            background: #0f172a;
            color: #d1d5db;
            padding: 18px;
            border-radius: 10px;
            overflow-x: auto;
            max-height: 420px;
        }

        footer {
            text-align: center;
            padding: 25px;
            background: #0f172a;
            color: white;
        }
    </style>
</head>

<body>

<header>
    <h1>Student Management System</h1>
    <p>Add, edit, delete, search, and automatically save student data to XML and JSON.</p>

    <nav>
        <a href="#dashboard">Dashboard</a>
        <a href="#students">Students</a>
        <a href="#formats">XML & JSON</a>
    </nav>
</header>

<main>

    <section id="dashboard" class="section">
        <h2>Dashboard</h2>

        <div class="cards">
            <div class="card">
                <h3>Total Students</h3>
                <p><?= count($students); ?></p>
            </div>

            <div class="card">
                <h3>Total Courses</h3>
                <p><?= count($courses); ?></p>
            </div>

            <div class="card">
                <h3>Data Files</h3>
                <p>XML + JSON</p>
            </div>
        </div>
    </section>

    <section id="students" class="section">
        <div class="top-row">
            <h2>Students</h2>

            <form method="GET" class="search-form">
                <input
                    type="text"
                    name="search"
                    placeholder="Search students..."
                    value="<?= htmlspecialchars($search); ?>"
                >
                <button type="submit">Search</button>

                <?php if ($search !== ""): ?>
                    <a class="cancel-link" href="index.php#students">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <?php if ($errorMessage !== ""): ?>
            <div class="error"><?= htmlspecialchars($errorMessage); ?></div>
        <?php endif; ?>

        <form method="POST" class="form">
            <h3><?= $editStudent ? "Edit Student" : "Add Student"; ?></h3>

            <input
                type="hidden"
                name="student_id"
                value="<?= htmlspecialchars($editStudent["id"] ?? ""); ?>"
            >

            <input
                type="text"
                name="name"
                placeholder="Full name"
                value="<?= htmlspecialchars($editStudent["name"] ?? ""); ?>"
                required
            >

            <input
                type="email"
                name="email"
                placeholder="Email address"
                value="<?= htmlspecialchars($editStudent["email"] ?? ""); ?>"
                required
            >

            <select name="course" required>
                <option value="">Select course</option>

                <?php foreach ($courses as $course): ?>
                    <option
                        value="<?= htmlspecialchars($course["name"]); ?>"
                        <?= isset($editStudent["course"]) && $editStudent["course"] === $course["name"] ? "selected" : ""; ?>
                    >
                        <?= htmlspecialchars($course["name"]); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <input
                type="number"
                name="year"
                min="1"
                max="3"
                placeholder="Year"
                value="<?= htmlspecialchars($editStudent["year"] ?? ""); ?>"
                required
            >

            <button type="submit">
                <?= $editStudent ? "Update Student" : "Add Student"; ?>
            </button>

            <?php if ($editStudent): ?>
                <a href="index.php#students" class="cancel-link">Cancel Edit</a>
            <?php endif; ?>
        </form>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Course</th>
                        <th>Year</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (count($filteredStudents) > 0): ?>
                        <?php foreach ($filteredStudents as $student): ?>
                            <tr>
                                <td><?= htmlspecialchars($student["id"]); ?></td>
                                <td><?= htmlspecialchars($student["name"]); ?></td>
                                <td><?= htmlspecialchars($student["email"]); ?></td>
                                <td><?= htmlspecialchars($student["course"]); ?></td>
                                <td><?= htmlspecialchars($student["year"]); ?></td>
                                <td>
                                    <a
                                        class="edit-btn"
                                        href="index.php?action=edit&id=<?= urlencode($student["id"]); ?>#students"
                                    >
                                        Edit
                                    </a>

                                    <a
                                        class="delete-btn"
                                        href="index.php?action=delete&id=<?= urlencode($student["id"]); ?>"
                                        onclick="return confirm('Are you sure you want to delete this student?');"
                                    >
                                        Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">No students found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section id="formats" class="section">
        <h2>XML and JSON Files</h2>
        <p>Every add, edit, and delete action automatically rewrites both files.</p>

        <div class="format-grid">
            <div>
                <h3>students.xml</h3>
                <pre><code><?= htmlspecialchars($xmlContent); ?></code></pre>
            </div>

            <div>
                <h3>students.json</h3>
                <pre><code><?= htmlspecialchars($jsonContent); ?></code></pre>
            </div>
        </div>
    </section>

</main>

<footer>
    <p>Student Management System Built By Sylvester Onah</p>
    <p>&copy; <?= date("Y"); ?></p>
</footer>

</body>
</html>
