<?php

require_once "./function.php";

$students = loadStudents($xmlFile);

$editStudent = null;
$errorMessage = "";

/*
|--------------------------------------------------------------------------
| DELETE
|--------------------------------------------------------------------------
*/
if (
    isset($_GET["action"]) &&
    $_GET["action"] === "delete" &&
    isset($_GET["id"])
) {
    $deleteId = $_GET["id"];

    $students = array_filter(
        $students,
        fn($student) => $student["id"] !== $deleteId
    );

    saveStudents($students, $xmlFile, $jsonFile);

    header("Location: index.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| EDIT MODE
|--------------------------------------------------------------------------
*/
if (
    isset($_GET["action"]) &&
    $_GET["action"] === "edit" &&
    isset($_GET["id"])
) {
    foreach ($students as $student) {
        if ($student["id"] === $_GET["id"]) {
            $editStudent = $student;
            break;
        }
    }
}

/*
|--------------------------------------------------------------------------
| ADD OR UPDATE
|--------------------------------------------------------------------------
*/
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $studentId = $_POST["student_id"] ?? "";
    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $course = trim($_POST["course"]);
    $year = trim($_POST["year"]);

    if (
        empty($name) ||
        empty($email) ||
        empty($course) ||
        empty($year)
    ) {
        $errorMessage = "All fields are required.";
    } else {

        if (!empty($studentId)) {

            foreach ($students as &$student) {

                if ($student["id"] === $studentId) {
                    $student["name"] = $name;
                    $student["email"] = $email;
                    $student["course"] = $course;
                    $student["year"] = $year;
                    break;
                }
            }

        } else {

            $students[] = [
                "id" => getNextStudentId($students),
                "name" => $name,
                "email" => $email,
                "course" => $course,
                "year" => $year
            ];
        }

        saveStudents($students, $xmlFile, $jsonFile);

        header("Location: index.php");
        exit();
    }
}