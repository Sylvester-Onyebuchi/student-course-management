<?php
require_once __DIR__ . '/function.php';

$errorMessage = "";
$courseErrorMessage = "";
$students = loadStudents($xmlFile);
$courses = loadCourses($courseJsonFile);
$allowedCourses = array_column($courses, "name");


if (isset($_GET["action"], $_GET["id"]) && $_GET["action"] === "delete") {
    $deleteId = (string) $_GET["id"];
    $students = array_filter($students, function ($student) use ($deleteId) {
        return (string) $student["id"] !== $deleteId;
    });
    saveStudents($xmlFile, $jsonFile, $students);
    header("Location: index.php#students");
    exit();
}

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

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["submit_student"])) {
    $studentId = trim($_POST["student_id"] ?? "");
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $courseName = trim($_POST["course"] ?? "");
    $year = trim($_POST["year"] ?? "");

    // Find the course details to check its assigned year level
    $targetCourse = null;
    foreach ($courses as $c) {
        if ($c["name"] === $courseName) {
            $targetCourse = $c;
            break;
        }
    }

    if ($name === "" || $email === "" || $courseName === "" || $year === "") {
        $errorMessage = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = "Please enter a valid email address.";
    } elseif (!$targetCourse) {
        $errorMessage = "Invalid course selected.";
    } elseif ((int)$year < 1 || (int)$year > 3) {
        $errorMessage = "Year must be between 1 and 3.";
    } elseif ((int)$year !== (int)$targetCourse["year"]) {
        // ENROLLMENT CRITICAL VALIDATION RULE RULE MATCH
        $errorMessage = "Enrollment Rejected! This course is reserved strictly for Year " . $targetCourse["year"] . " students. (Student is Year $year)";
    } else {
        if ($studentId !== "") {
            foreach ($students as &$student) {
                if ((string) $student["id"] === (string) $studentId) {
                    $student["name"] = $name;
                    $student["email"] = $email;
                    $student["course"] = $courseName;
                    $student["year"] = $year;
                    break;
                }
            }
            unset($student);
        } else {
            $students[] = [
                "id" => (string) getNextId($students),
                "name" => $name,
                "email" => $email,
                "course" => $courseName,
                "year" => $year
            ];
        }
        saveStudents($xmlFile, $jsonFile, $students);
        header("Location: index.php#students");
        exit();
    }
}


if (isset($_GET["c_action"], $_GET["c_id"]) && $_GET["c_action"] === "delete_course") {
    $deleteCourseId = (int) $_GET["c_id"];
    $courses = array_filter($courses, function ($course) use ($deleteCourseId) {
        return (int) $course["id"] !== $deleteCourseId;
    });
    saveCourses($courseJsonFile, $courses);
    header("Location: index.php#courses");
    exit();
}

$editCourse = null;
if (isset($_GET["c_action"], $_GET["c_id"]) && $_GET["c_action"] === "edit_course") {
    $editCourseId = (int) $_GET["c_id"];
    foreach ($courses as $course) {
        if ((int) $course["id"] === $editCourseId) {
            $editCourse = $course;
            break;
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["submit_course"])) {
    $courseId = trim($_POST["course_id"] ?? "");
    $c_name = trim($_POST["course_name"] ?? "");
    $c_desc = trim($_POST["course_description"] ?? "");
    $c_year = trim($_POST["course_year"] ?? "");

    if ($c_name === "" || $c_desc === "" || $c_year === "") {
        $courseErrorMessage = "All fields are required.";
    } elseif ((int)$c_year < 1 || (int)$c_year > 3) {
        $courseErrorMessage = "Course availability year must be between 1 and 3.";
    } else {
        if ($courseId !== "") {
            foreach ($courses as &$course) {
                if ((int) $course["id"] === (int) $courseId) {
                    $course["name"] = $c_name;
                    $course["description"] = $c_desc;
                    $course["year"] = (int)$c_year;
                    break;
                }
            }
            unset($course);
        } else {
            $courses[] = [
                "id" => getNextId($courses),
                "name" => $c_name,
                "description" => $c_desc,
                "year" => (int)$c_year
            ];
        }
        saveCourses($courseJsonFile, $courses);
        header("Location: index.php#courses");
        exit();
    }
}



$students = loadStudents($xmlFile);
$courses = loadCourses($courseJsonFile);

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

$xmlContent = file_exists($xmlFile) ? file_get_contents($xmlFile) : "";
$jsonContent = file_exists($jsonFile) ? file_get_contents($jsonFile) : "";

require_once __DIR__ . '/view.php';