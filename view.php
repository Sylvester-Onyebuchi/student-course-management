<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Course & Student Management</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header>
    <h1>Student & Course Management</h1>
   
    <p> <b>It adds, edit, delete and display student and course data</b></p>
    <nav>
        <a href="#dashboard">Dashboard</a>
        <a href="#courses">Manage Courses</a>
        <a href="#students">Manage Students</a>
        <a href="#formats">Raw XML & JSON Data View</a>
    </nav>
</header>

<main>
    <section id="dashboard" class="section">
        <h2>Dashboard Overview</h2>
        <div class="cards">
            <div class="card">
                <h3>Total Registered Students</h3>
                <p><?= count($students); ?></p>
            </div>
            <div class="card">
                <h3>Total Active Courses</h3>
                <p><?= count($courses); ?></p>
            </div>
            <div class="card">
                <h3>Storage Modules</h3>
                <p>XML + JSON Engine</p>
            </div>
        </div>
    </section>

    <section id="courses" class="section">
        <h2>Course Section</h2>
        <?php if ($courseErrorMessage !== ""): ?>
            <div class="error"><?= htmlspecialchars($courseErrorMessage); ?></div>
        <?php endif; ?>

        <form method="POST" class="form">
            <h3><?= $editCourse ? "Edit Course Parameters" : "Add New Course"; ?></h3>
            <input type="hidden" name="course_id" value="<?= htmlspecialchars($editCourse["id"] ?? ""); ?>">
            
            <input type="text" name="course_name" placeholder="Course Name (e.g., Advanced Databases)" value="<?= htmlspecialchars($editCourse["name"] ?? ""); ?>" required>
            <input type="text" name="course_description" placeholder="Short course outline statement..." value="<?= htmlspecialchars($editCourse["description"] ?? ""); ?>" required>
            <input type="number" name="course_year" min="1" max="3" placeholder="Restricted to Student Year (1-3)" value="<?= htmlspecialchars($editCourse["year"] ?? ""); ?>" required>
            
            <button type="submit" name="submit_course"><?= $editCourse ? "Update Course Data" : "Register Course"; ?></button>
            <?php if ($editCourse): ?>
                <a href="index.php#courses" class="cancel-link">Cancel</a>
            <?php endif; ?>
        </form>

        <div class="course-list-container" style="margin-top:25px;">
            <?php if (count($courses) > 0): ?>
                <?php foreach ($courses as $c): ?>
                    <div class="course-display-row">
                        <div class="course-meta">
                            <h4><?= htmlspecialchars($c["name"]); ?> <span>(Target Level: Year <?= htmlspecialchars($c["year"]); ?> Only)</span></h4>
                            <p><?= htmlspecialchars($c["description"]); ?></p>
                        </div>
                        <div class="course-actions">
                            <a class="edit-btn" href="index.php?c_action=edit_course&c_id=<?= $c["id"]; ?>#courses">Edit</a>
                            <a class="delete-btn" href="index.php?c_action=delete_course&c_id=<?= $c["id"]; ?>" onclick="return confirm('Drop this course option from database?');">Delete</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="color:#64748b; font-style:italic;">No active courses configured in courses.json database.</p>
            <?php endif; ?>
        </div>
    </section>

    <section id="students" class="section">
        <div class="top-row">
            <h2>Student Section</h2>
            <form method="GET" class="search-form">
                <input type="text" name="search" placeholder="search..." value="<?= htmlspecialchars($search); ?>">
                <button type="submit">Search</button>
                <?php if ($search !== ""): ?>
                    <a class="cancel-link" href="index.php#students">Reset View</a>
                <?php endif; ?>
            </form>
        </div>

        <?php if ($errorMessage !== ""): ?>
            <div class="error"><?= htmlspecialchars($errorMessage); ?></div>
        <?php endif; ?>

        <form method="POST" class="form">
            <h3><?= $editStudent ? "Modify Student Properties" : "Enroll New Active Student"; ?></h3>
            <input type="hidden" name="student_id" value="<?= htmlspecialchars($editStudent["id"] ?? ""); ?>">
            <input type="text" name="name" placeholder="Full name" value="<?= htmlspecialchars($editStudent["name"] ?? ""); ?>" required>
            <input type="email" name="email" placeholder="Email address" value="<?= htmlspecialchars($editStudent["email"] ?? ""); ?>" required>

            <select name="course" required>
                <option value="">Select Course</option>
                <?php foreach ($courses as $c): ?>
                    <option value="<?= htmlspecialchars($c["name"]); ?>" <?= isset($editStudent["course"]) && $editStudent["course"] === $c["name"] ? "selected" : ""; ?>>
                        <?= htmlspecialchars($c["name"]); ?> (Year Required: <?= $c["year"] ?>)
                    </option>
                <?php endforeach; ?>
            </select>

            <input type="number" name="year" min="1" max="3" placeholder="Student Academic Year (1-3)" value="<?= htmlspecialchars($editStudent["year"] ?? ""); ?>" required>
            <button type="submit" name="submit_student"><?= $editStudent ? "Update Records" : "Enroll"; ?></button>
            <?php if ($editStudent): ?>
                <a href="index.php#students" class="cancel-link">Cancel</a>
            <?php endif; ?>
        </form>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Enrolled Course</th>
                        <th>Year Of Study</th>
                        <th>Control Handling</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($filteredStudents) > 0): ?>
                        <?php foreach ($filteredStudents as $student): ?>
                            <tr>
                                <td><?= htmlspecialchars($student["id"]); ?></td>
                                <td><?= htmlspecialchars($student["name"]); ?></td>
                                <td><?= htmlspecialchars($student["email"]); ?></td>
                                <td><span class="course-badge"><?= htmlspecialchars($student["course"]); ?></span></td>
                                <td><?= htmlspecialchars($student["year"]); ?></td>
                                <td>
                                    <a class="edit-btn" href="index.php?action=edit&id=<?= urlencode($student["id"]); ?>#students">Edit</a>
                                    <a class="delete-btn" href="index.php?action=delete&id=<?= urlencode($student["id"]); ?>" onclick="return confirm('Purge student enrollment verification track record permanently?');">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6">No registered student records located checking specified parameters.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section id="formats" class="section">
        <h2>XML & JSON Display</h2>
        <p>The system stores student indexes in both xml and json files as shown below.</p>
        <div class="format-grid">
            <div>
                <h3>Student data in XML format</h3>
                <pre><code><?= htmlspecialchars($xmlContent); ?></code></pre>
            </div>
            <div>
                <h3>Student data in JSON format</h3>
                <pre><code><?= htmlspecialchars($jsonContent); ?></code></pre>
            </div>
        </div>
    </section>
</main>

<footer>
    <p>Student & Course Management System Built By Sylvester Onah</p>
    <p><?php echo date("Y") ?></p>
</footer>
</body>
</html>