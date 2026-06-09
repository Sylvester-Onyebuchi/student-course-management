<?php
$xmlFile = __DIR__ . "/data/students.xml";
$jsonFile = __DIR__ . "/data/students.json";
$courseJsonFile = __DIR__ . "/data/courses.json";

/* Initialize storage directory and payload structures if missing */
if (!is_dir(__DIR__ . "/data")) {
    mkdir(__DIR__ . "/data", 0777, true);
}
if (!file_exists($xmlFile)) {
    file_put_contents($xmlFile, "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<students>\n</students>");
}
if (!file_exists($jsonFile)) {
    file_put_contents($jsonFile, json_encode(["students" => []], JSON_PRETTY_PRINT));
}
if (!file_exists($courseJsonFile)) {
    // Default initial seed data with target years
    $defaultCourses = [
        ["id" => 1, "name" => "XML and JSON", "description" => "Learn structured data using XML documents and JSON objects.", "year" => 1],
        ["id" => 2, "name" => "Web Technologies", "description" => "Build interactive websites using HTML, CSS, and JavaScript.", "year" => 2],
        ["id" => 3, "name" => "Databases", "description" => "Understand storing and organizing data for applications.", "year" => 3]
    ];
    file_put_contents($courseJsonFile, json_encode(["courses" => $defaultCourses], JSON_PRETTY_PRINT));
}

/**
 * Load Students
 */
function loadStudents($xmlFile) {
    $students = [];
    if (!file_exists($xmlFile)) return $students;
    $xml = simplexml_load_file($xmlFile);
    if (!$xml) return $students;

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

/**
 * Save Students
 */
function saveStudents($xmlFile, $jsonFile, $students) {
    $students = array_values($students);

    // Save XML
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
    $dom->save($xmlFile);

    // Save JSON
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
    file_put_contents($jsonFile, json_encode($jsonData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

/**
 * Load Dynamic Courses from JSON
 */
function loadCourses($courseJsonFile) {
    if (!file_exists($courseJsonFile)) return [];
    $data = json_decode(file_get_contents($courseJsonFile), true);
    return $data["courses"] ?? [];
}

/**
 * Save Dynamic Courses to JSON
 */
function saveCourses($courseJsonFile, $courses) {
    $courses = array_values($courses);
    $data = ["courses" => $courses];
    file_put_contents($courseJsonFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function getNextId($items) {
    $maxId = 0;
    foreach ($items as $item) {
        if ((int)$item["id"] > $maxId) {
            $maxId = (int)$item["id"];
        }
    }
    return $maxId + 1;
}