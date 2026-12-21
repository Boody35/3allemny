-- =========================================================
-- 3allemny database (MySQL / MariaDB, XAMPP compatible)
-- Import with phpMyAdmin (Import tab) or:
--   mysql -u root -p < database.sql
-- Importing again resets everything to the demo data.
-- All people, emails and course content here are DEMO data.
-- =========================================================

CREATE DATABASE IF NOT EXISTS allemny_db
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE allemny_db;
SET NAMES utf8mb4;  -- keep Japanese and other non-English letters correct

-- Drop child tables first because of the foreign keys.
DROP TABLE IF EXISTS lesson_progress;
DROP TABLE IF EXISTS lesson_notes;
DROP TABLE IF EXISTS lessons;
DROP TABLE IF EXISTS courses;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS students;  -- old table name from the first version

-- ---------------------------------------------------------
-- users: every account. role is 'student' or 'admin'.
-- New sign-ups always get the 'student' role.
-- Admins run the website and do not belong to a faculty,
-- so faculty and academic_year are NULL for them.
-- ---------------------------------------------------------
CREATE TABLE users (
    user_id       INT AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(60)  NOT NULL,
    email         VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('student', 'admin') NOT NULL DEFAULT 'student',
    faculty       VARCHAR(40)  NULL,
    academic_year TINYINT      NULL,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- courses: the course catalog
-- ---------------------------------------------------------
CREATE TABLE courses (
    course_id     INT AUTO_INCREMENT PRIMARY KEY,
    code          VARCHAR(5)   NOT NULL UNIQUE,
    title         VARCHAR(80)  NOT NULL,
    subject       VARCHAR(40)  NOT NULL,
    course_type   VARCHAR(10)  NOT NULL,
    academic_year TINYINT      NOT NULL,
    instructor    VARCHAR(60)  NOT NULL,
    summary       VARCHAR(160) NOT NULL,
    description   TEXT         NOT NULL,
    skills        VARCHAR(200) NOT NULL DEFAULT '',
    image         VARCHAR(60)  NOT NULL DEFAULT 'default.svg'
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- lessons: each lesson belongs to one course (1 course : N lessons)
-- content: blank line = new paragraph, lines starting with "- " = list
-- ---------------------------------------------------------
CREATE TABLE lessons (
    lesson_id     INT AUTO_INCREMENT PRIMARY KEY,
    course_id     INT          NOT NULL,
    lesson_number TINYINT      NOT NULL,
    title         VARCHAR(80)  NOT NULL,
    content       TEXT         NOT NULL,
    code_example  TEXT         NULL,
    practice      VARCHAR(255) NOT NULL,
    image         VARCHAR(60)  NULL,
    UNIQUE KEY uq_course_lesson (course_id, lesson_number),
    CONSTRAINT fk_lessons_course FOREIGN KEY (course_id)
        REFERENCES courses (course_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- lesson_notes: a user's private note for one lesson
-- (users M : N lessons, at most one note per user per lesson)
-- ---------------------------------------------------------
CREATE TABLE lesson_notes (
    note_id    INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT       NOT NULL,
    lesson_id  INT       NOT NULL,
    note_text  TEXT      NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_lesson (user_id, lesson_id),
    CONSTRAINT fk_notes_user FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON DELETE CASCADE,
    CONSTRAINT fk_notes_lesson FOREIGN KEY (lesson_id)
        REFERENCES lessons (lesson_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- lesson_progress: which lessons a student has opened and when.
-- The admin uses it to see who studies each course and how far they got.
-- (users M : N lessons, one row per user per lesson)
-- ---------------------------------------------------------
CREATE TABLE lesson_progress (
    progress_id  INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT       NOT NULL,
    lesson_id    INT       NOT NULL,
    first_viewed TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_viewed  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_progress_user_lesson (user_id, lesson_id),
    CONSTRAINT fk_progress_user FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON DELETE CASCADE,
    CONSTRAINT fk_progress_lesson FOREIGN KEY (lesson_id)
        REFERENCES lessons (lesson_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================================
-- Demo seed data
--   admin@example.com    / Admin@123    (role admin)
--   student@example.com  / Student@123  (role student)
--   student2@example.com / Student@123  (role student)
-- Passwords are stored only as password_hash() bcrypt hashes.
-- =========================================================

INSERT INTO users (user_id, full_name, email, password_hash, role, faculty, academic_year) VALUES
(1, 'Site Admin', 'admin@example.com', '$2y$10$Nmc0KAr5VEj.icQR83VdU.5Lyqb9gMY0xkpMIbjUhYwyZA1oc0sTW', 'admin', NULL, NULL),
(2, 'Sample Student', 'student@example.com', '$2y$10$qMmTYW299Bjkfy.WxYxMQOAjy3igikF4.QWRhKq5xRDSVTJAFCqRe', 'student', 'Computer Science', 2),
(3, 'Second Student', 'student2@example.com', '$2y$10$qMmTYW299Bjkfy.WxYxMQOAjy3igikF4.QWRhKq5xRDSVTJAFCqRe', 'student', 'Engineering', 1);

-- The five original 3allemny courses keep their original names, types, years,
-- subjects and fictional instructors (WEB, JPN, ETH, SWE, DAT); five demo courses were added.
INSERT INTO courses (course_id, code, title, subject, course_type, academic_year, instructor, summary, description, skills, image) VALUES
(1, 'WEB', 'Web Programming', 'Computer Science', 'Core', 2, 'Dr. Mariam Adel', 'Build web pages with HTML, CSS and JavaScript.', 'Build a page with HTML, style it with CSS, and make it interactive with JavaScript. Finish by connecting a page to PHP and MySQL.', 'HTML, CSS, JavaScript, DOM, AJAX, PHP', 'web.svg'),
(2, 'JPN', 'Japanese Language', 'Humanities', 'LRA', 1, 'Dr. Hana Nabil', 'Practice greetings, introductions and hiragana.', 'Start speaking and reading basic Japanese: everyday greetings, a short self-introduction, the hiragana script, numbers and polite classroom phrases.', 'Greetings, Hiragana, Self-introduction, Numbers, Speaking', 'jpn.svg'),
(3, 'ETH', 'Technology and Society', 'Humanities', 'LRA', 2, 'Dr. Omar Kamal', 'Explore privacy, accessibility and digital responsibility.', 'Discuss how technology affects people: personal data and privacy, accessible design for everyone, misinformation and responsible behaviour online.', 'Privacy, Accessibility, Digital citizenship, Ethics', 'eth.svg'),
(4, 'SWE', 'Software Engineering', 'Computer Science', 'Major', 3, 'Dr. Salma Hassan', 'Turn requirements into designs and test cases.', 'Follow a small project from requirements to UML design and test cases, and learn how teams plan, track and review their work.', 'Requirements, UML, Agile, Testing, Git', 'swe.svg'),
(5, 'DAT', 'Data Visualization', 'Computer Science', 'Elective', 4, 'Dr. Karim Samir', 'Choose clear charts for comparisons and trends.', 'Pick the right chart for the question, use colour and labels carefully, and avoid charts that mislead the reader.', 'Chart selection, Colour, Storytelling, Dashboards', 'dat.svg'),
(6, 'PRG', 'Programming Fundamentals', 'Computer Science', 'Core', 1, 'Dr. Youssef Fathy', 'Learn variables, conditions, loops and functions step by step.', 'Your first programming course: think in algorithms, draw flowcharts, and write small programs with variables, conditions, loops and functions.', 'Algorithms, Flowcharts, Variables, Loops, Functions', 'prg.svg'),
(7, 'DBS', 'Database Systems', 'Computer Science', 'Core', 2, 'Dr. Laila Mostafa', 'Design tables, link them with keys and query them with SQL.', 'Understand relational databases: tables, primary and foreign keys, ER diagrams, SQL queries and joins, and basic normalization.', 'SQL, ER diagrams, Keys, Joins, Normalization', 'dbs.svg'),
(8, 'NET', 'Computer Networks', 'Computer Science', 'Core', 3, 'Dr. Ahmed Ragab', 'See how data travels from your laptop to a web server.', 'Learn the layers of a network, IP addresses, DNS and HTTP, and follow a web request from the browser to the server and back.', 'OSI model, TCP/IP, IP addressing, DNS, HTTP', 'net.svg'),
(9, 'ENG', 'Academic Writing', 'Humanities', 'LRA', 3, 'Dr. Nadia Fouad', 'Write clear reports, paragraphs and references in English.', 'Plan and write academic texts: strong paragraphs, a clear essay structure, formal style, and correct citations for your project reports.', 'Paragraphs, Essay structure, Formal style, Citations', 'eng.svg'),
(10, 'AIN', 'Introduction to Artificial Intelligence', 'Computer Science', 'Elective', 4, 'Dr. Tarek Saleh', 'Discover search, machine learning and responsible AI.', 'A friendly first look at artificial intelligence: problem solving with search, decision trees, how machines learn from data, and the limits and risks of AI.', 'Search, Machine learning, Decision trees, AI ethics', 'ain.svg');

-- Web Programming lessons
INSERT INTO lessons (course_id, lesson_number, title, content, code_example, practice, image) VALUES
(1, 1, 'Introduction to HTML', 'HTML describes the structure of a webpage. The head contains metadata. The body holds the visible page.', '<h1>My first page</h1>', 'Create one heading and one paragraph.', NULL),
(1, 2, 'HTML Elements & Forms', 'A label connects to an input when its for attribute matches the input ID.', '<label for="email">Email</label>\n<input id="email" type="text" />', 'Click the label and see which field receives focus.', NULL),
(1, 3, 'Introduction to CSS', 'A CSS selector identifies the elements that receive a style. Link your stylesheet in the document head.\n\nEvery element is a box. The box model adds content, padding, border and margin from the inside out.', 'h1 { color: #273469; }', 'Add a class to a paragraph and style that class.', 'box-model.svg'),
(1, 4, 'JavaScript Basics', 'Use var for a variable and if/else to choose what happens based on a condition.', 'var score = 3;\nif (score >= 3) {\n    score = score + 1;\n}', 'Change the initial score and predict the result.', NULL),
(1, 5, 'DOM & Events', 'An event such as a click can call a named function that updates a page element.', 'document.getElementById("message").innerHTML = "Ready";', 'Add a button that changes the text of a paragraph.', NULL),
(1, 6, 'Responsive Design', 'A responsive page changes its layout to fit the screen. The viewport meta tag tells phones to use the real screen width.\n\nMedia queries apply CSS only when a condition is true, for example when the screen is narrower than 800 pixels.\n\n- Use percentages and max-width instead of fixed widths\n- Stack columns on small screens\n- Test on a phone and on a desktop', '@media (max-width: 800px) {\n    .columns { flex-direction: column; }\n}', 'Make a two-column layout that becomes one column on a phone.', NULL),
(1, 7, 'AJAX and JSON', 'AJAX lets JavaScript ask the server for data without reloading the page. JSON is a text format for data that both PHP and JavaScript understand.\n\n- PHP turns an array into JSON with json_encode()\n- JavaScript reads it with JSON.parse()\n- Always handle errors and show a loading message', 'var request = new XMLHttpRequest();\nrequest.open("GET", "api/courses.php?type=Core", true);\nrequest.onload = function () {\n    var data = JSON.parse(request.responseText);\n};\nrequest.send();', 'Open the catalog, filter the courses and watch the request in the browser Network tab.', NULL),
(1, 8, 'PHP and MySQL', 'PHP runs on the server. It can read form data, talk to the database and build the page that the browser receives.\n\nUse PDO prepared statements so that user input is never mixed with SQL text. This prevents SQL injection.', '$stmt = $pdo->prepare("SELECT * FROM courses WHERE code = ?");\n$stmt->execute(array($code));\n$course = $stmt->fetch();', 'Write a query that returns all Year 2 courses.', NULL);

-- Japanese Language lessons
INSERT INTO lessons (course_id, lesson_number, title, content, code_example, practice, image) VALUES
(2, 1, 'Greetings', 'Japanese greetings change with the time of day. A small bow is a polite way to greet a teacher or a classmate.\n\n- おはようございます (ohayou gozaimasu): Good morning\n- こんにちは (konnichiwa): Hello / Good afternoon\n- こんばんは (konbanwa): Good evening\n- さようなら (sayounara): Goodbye\n- ありがとうございます (arigatou gozaimasu): Thank you', NULL, 'Greet a classmate three times, once for each time of day.', 'jpn-greetings.svg'),
(2, 2, 'Self-introduction', 'A short self-introduction (じこしょうかい, jikoshoukai) starts with はじめまして, gives your name with です, and ends with よろしくおねがいします.\n\n- はじめまして (hajimemashite): Nice to meet you\n- わたしは サラ です (watashi wa Sara desu): I am Sara\n- がくせい です (gakusei desu): I am a student\n- よろしくおねがいします (yoroshiku onegaishimasu): Please treat me kindly', 'はじめまして。\nわたしは サラ です。\nE-JUST の がくせい です。\nよろしくおねがいします。', 'Write and say your own four-line introduction.', NULL),
(2, 3, 'Hiragana: the five vowels', 'Hiragana is the basic Japanese script. It has 46 main characters. Every character is one sound, and every row of the hiragana table is built on the five vowels a, i, u, e and o.\n\nLearn these five shapes first. They appear inside every other row.', 'あ a    い i    う u    え e    お o', 'Write each vowel five times while saying its sound aloud.', 'hiragana-vowels.svg'),
(2, 4, 'Hiragana: K and S rows', 'Add a consonant before each vowel to make the next rows. The K row is ka, ki, ku, ke, ko and the S row is sa, shi, su, se, so.\n\nNotice that し is read "shi", not "si".', 'か ka   き ki   く ku   け ke   こ ko\nさ sa   し shi  す su   せ se   そ so', 'Read the word すし (sushi) and かさ (kasa, umbrella).', 'hiragana-ks.svg'),
(2, 5, 'Hiragana: T, N and H rows', 'The T row has two special sounds: ち is "chi" and つ is "tsu". In the H row, ふ is read "fu".\n\nWith these rows you can already read many real words.\n\n- ねこ (neko): cat\n- いぬ (inu): dog\n- はな (hana): flower\n- つくえ (tsukue): desk', 'た ta   ち chi  つ tsu  て te   と to\nな na   に ni   ぬ nu   ね ne   の no\nは ha   ひ hi   ふ fu   へ he   ほ ho', 'Find three words in this lesson and copy them in hiragana.', 'hiragana-tnh.svg'),
(2, 6, 'Numbers 1 to 10', 'Japanese numbers are easy to combine. After ten, 11 is じゅういち (ten-one) and 20 is にじゅう (two-ten).\n\nThe numbers 4 and 7 have two readings: よん / し and なな / しち.', 'いち 1   に 2   さん 3   よん 4   ご 5\nろく 6   なな 7   はち 8   きゅう 9   じゅう 10', 'Say your phone number in Japanese.', 'jpn-numbers.svg'),
(2, 7, 'Classroom phrases', 'Polite phrases help you take part in class.\n\n- わかりません (wakarimasen): I do not understand\n- もういちど おねがいします (mou ichido onegaishimasu): Once more, please\n- ゆっくり おねがいします (yukkuri onegaishimasu): Slowly, please\n- しつもん が あります (shitsumon ga arimasu): I have a question', NULL, 'Use two classroom phrases in a short dialogue with a partner.', NULL);

-- Technology and Society lessons
INSERT INTO lessons (course_id, lesson_number, title, content, code_example, practice, image) VALUES
(3, 1, 'Privacy and personal data', 'Personal data is any information that identifies a person, such as a name, an email address, a photo or a location. Apps often collect more data than they need.\n\nAsk three questions before sharing:\n\n- Who collects it?\n- Why do they need it?\n- How long will they keep it?', NULL, 'Open the permission settings of one app on your phone and list what it can access.', 'privacy.svg'),
(3, 2, 'Accessibility for everyone', 'Accessible design lets people with different abilities use technology: people who are blind or have low vision, people who cannot use a mouse, and people who cannot hear audio.\n\n- Give every image a text alternative\n- Use enough colour contrast\n- Make every control work with the keyboard\n- Add captions to videos', '<img src="logo.png" alt="3allemny logo" />', 'Use a website with the keyboard only and note any control you cannot reach.', NULL),
(3, 3, 'Digital footprint', 'Everything you post, like or search leaves a digital footprint. Future universities and employers may find it.\n\nThink before posting, review old posts regularly, and use strong, different passwords for each account.', NULL, 'Search for your own name and describe what a stranger could learn about you.', NULL),
(3, 4, 'Misinformation', 'False information spreads faster than corrections. Before sharing a story, check the source, the date and whether other trusted sources report the same thing.\n\n- Read past the headline\n- Check who wrote it\n- Look for evidence and links\n- Be careful with edited images', NULL, 'Choose one viral post and check it with two independent sources.', NULL),
(3, 5, 'Responsible technology', 'Engineers make choices that affect users: what data to store, who can use a product and how it may be misused. Codes of ethics help teams discuss these choices before a product is released.', NULL, 'Pick a popular app and write one change that would make it more responsible.', NULL);

-- Software Engineering lessons
INSERT INTO lessons (course_id, lesson_number, title, content, code_example, practice, image) VALUES
(4, 1, 'Software requirements', 'Requirements describe what a system must do. Functional requirements describe features, for example "a student can search courses". Non-functional requirements describe qualities such as speed, security and usability.', 'FR-1: The student can sign in with email and password.\nNFR-1: Each page loads in under 2 seconds.', 'Write three functional and two non-functional requirements for a library app.', NULL),
(4, 2, 'Use case diagrams', 'A use case diagram shows actors (users or other systems) and the goals they achieve with the system. Each oval is one use case and each line links an actor to a use case.\n\n<<include>> means a use case always uses another one. <<extend>> means it sometimes adds to another one.', NULL, 'Draw a use case diagram with one actor and four use cases for 3allemny.', 'use-case-example.svg'),
(4, 3, 'Design with UML', 'Class diagrams show the main classes, their attributes and relationships. Sequence diagrams show the messages exchanged between objects over time, for example during sign-in.', 'Student --> LoginPage : enter email, password\nLoginPage --> Server : POST login.php\nServer --> Database : SELECT user', 'Draw a sequence diagram for saving a lesson note.', NULL),
(4, 4, 'Agile and Scrum', 'Agile teams deliver software in short cycles called sprints, usually two weeks long. Scrum gives the team three roles and a few regular meetings.\n\n- Product owner: decides what is most important\n- Scrum master: removes problems for the team\n- Developers: build and test the product\n- Daily stand-up: a 15-minute meeting every day', NULL, 'Split the 3allemny project into five user stories for one sprint.', NULL),
(4, 5, 'Testing and test cases', 'A test case lists the steps, the input data and the expected result. Run it, then record the actual result as pass or fail.\n\nTest both valid and invalid input.', 'TC-01  Login with correct password  -> Home page opens\nTC-02  Login with wrong password    -> Error message shown', 'Write two test cases for the course search filters.', NULL);

-- Data Visualization lessons
INSERT INTO lessons (course_id, lesson_number, title, content, code_example, practice, image) VALUES
(5, 1, 'Choosing the right chart', 'Start from the question, not from the chart.\n\n- Compare categories: bar chart\n- Show a trend over time: line chart\n- Show parts of a whole: stacked bar (or a pie with few parts)\n- Show a relationship between two numbers: scatter plot', NULL, 'Choose a chart for "monthly temperature in Alexandria" and explain why.', 'chart-types.svg'),
(5, 2, 'Bar charts done well', 'Bars should start at zero so that their lengths are honest. Sort bars by value and label them directly when possible.', NULL, 'Redraw a bar chart from a newspaper with sorted bars and direct labels.', NULL),
(5, 3, 'Colour and labels', 'Use colour to highlight, not to decorate. Keep one calm colour for the main data and a strong colour for the item you want readers to notice. Always add a clear title and axis labels.', NULL, 'Make a chart where only one bar is highlighted in colour.', NULL),
(5, 4, 'Avoiding misleading charts', 'Charts can mislead with a cut axis, 3D effects or missing context. Check the axis, the units and the data source before trusting a chart.', NULL, 'Find a misleading chart online and describe how to fix it.', NULL);

-- Programming Fundamentals lessons
INSERT INTO lessons (course_id, lesson_number, title, content, code_example, practice, image) VALUES
(6, 1, 'Algorithms and flowcharts', 'An algorithm is a list of clear steps that solves a problem. A flowchart draws the algorithm: ovals start and end, rectangles are actions, and diamonds are decisions.', NULL, 'Draw a flowchart that decides if a number is even or odd.', 'flowchart.svg'),
(6, 2, 'Variables and data types', 'A variable is a named box that stores a value. Common data types are whole numbers, decimal numbers, text and true/false values.', 'var age = 19;          // number\nvar name = "Sara";     // text\nvar passed = true;     // boolean', 'Create variables for your name, age and favourite course.', NULL),
(6, 3, 'Conditions', 'A condition lets the program choose. The code inside if runs only when the condition is true; otherwise the else part runs.', 'var grade = 72;\nif (grade >= 50) {\n    result = "Pass";\n} else {\n    result = "Fail";\n}', 'Extend the example to print A, B, C or F.', NULL),
(6, 4, 'Loops', 'A loop repeats code. A for loop is useful when you know how many times to repeat.', 'var total = 0;\nfor (var i = 1; i <= 10; i++) {\n    total = total + i;\n}\n// total is 55', 'Change the loop to add only the even numbers.', NULL),
(6, 5, 'Functions', 'A function is a named block of code. It can take parameters and return a value, so you can reuse it many times.', 'function average(a, b) {\n    return (a + b) / 2;\n}\nvar result = average(80, 90); // 85', 'Write a function that returns the larger of two numbers.', NULL);

-- Database Systems lessons
INSERT INTO lessons (course_id, lesson_number, title, content, code_example, practice, image) VALUES
(7, 1, 'What is a database?', 'A relational database stores data in tables. Each row is one record and each column is one attribute. A database management system such as MySQL stores the tables and answers queries.', NULL, 'List three tables a library system would need.', NULL),
(7, 2, 'Keys and relationships', 'A primary key identifies each row. A foreign key in one table points to the primary key of another table, which creates a relationship.\n\n- One-to-many: one course has many lessons\n- Many-to-many: students and lessons, linked through a notes table', NULL, 'Find the primary and foreign keys in the 3allemny ERD.', 'er-example.svg'),
(7, 3, 'SQL SELECT', 'SELECT reads data. WHERE filters rows and ORDER BY sorts them.', 'SELECT title, academic_year\nFROM courses\nWHERE subject = ''Computer Science''\nORDER BY academic_year;', 'Write a query that lists all LRA courses.', NULL),
(7, 4, 'Joining tables', 'A JOIN combines rows from two tables using the key that links them.', 'SELECT courses.title, lessons.title\nFROM lessons\nJOIN courses ON lessons.course_id = courses.course_id\nWHERE courses.code = ''WEB'';', 'Join users and lesson_notes to show who wrote each note.', NULL),
(7, 5, 'Normalization basics', 'Normalization removes repeated data. Instead of writing the instructor name in every lesson row, store it once in the courses table and link lessons to the course.', NULL, 'Find repeated data in a spreadsheet of your choice and split it into two tables.', NULL);

-- Computer Networks lessons
INSERT INTO lessons (course_id, lesson_number, title, content, code_example, practice, image) VALUES
(8, 1, 'Network layers', 'Networks are built in layers. Each layer does one job and uses the layer below it. The TCP/IP model has four layers: application, transport, internet and link.', NULL, 'Match HTTP, TCP, IP and Wi-Fi to their layers.', 'network-layers.svg'),
(8, 2, 'IP addresses', 'Every device on a network has an IP address, for example 192.168.1.10. Private addresses are used inside a home or university network; a router connects them to the internet.', 'IPv4: 192.168.1.10\nIPv6: 2001:db8::1', 'Find the IP address of your laptop and your phone.', NULL),
(8, 3, 'DNS', 'People remember names, computers use numbers. DNS translates a name such as example.com into an IP address before the browser can connect.', NULL, 'Use the nslookup command to find the address of a website.', NULL),
(8, 4, 'HTTP requests and responses', 'The browser sends an HTTP request (method, address and headers). The server answers with a status code and a body.\n\n- 200: OK\n- 302: Redirect\n- 404: Not found\n- 500: Server error', 'GET /3allemny/courses.php HTTP/1.1\nHost: localhost\n\nHTTP/1.1 200 OK\nContent-Type: text/html', 'Open the browser Network tab and find one 200 and one 302 response.', NULL);

-- Academic Writing lessons
INSERT INTO lessons (course_id, lesson_number, title, content, code_example, practice, image) VALUES
(9, 1, 'Strong paragraphs', 'A good academic paragraph has one main idea.\n\n- Topic sentence: states the idea\n- Supporting sentences: give evidence and examples\n- Concluding sentence: links back to the idea', NULL, 'Write one paragraph about why you chose your faculty.', 'paragraph-structure.svg'),
(9, 2, 'Essay structure', 'An essay has an introduction with a thesis statement, body paragraphs that each support the thesis, and a conclusion that summarises without adding new ideas.', NULL, 'Write a thesis statement for an essay about online learning.', NULL),
(9, 3, 'Formal style', 'Academic writing is formal and precise. Avoid contractions and slang, use the third person, and choose exact words.\n\n- don''t  ->  do not\n- a lot of  ->  many / much\n- get better  ->  improve', NULL, 'Rewrite an informal message to your professor in formal style.', NULL),
(9, 4, 'Citing sources', 'Cite every idea that is not yours. A citation in the text points to a full reference in the reference list at the end.', 'In text:  (Smith, 2023)\nReference: Smith, J. (2023). Web design basics. City: Publisher.', 'Write a reference for one website you used in a project.', NULL);

-- Introduction to Artificial Intelligence lessons
INSERT INTO lessons (course_id, lesson_number, title, content, code_example, practice, image) VALUES
(10, 1, 'What is AI?', 'Artificial intelligence is the study of programs that perform tasks that usually need human intelligence, such as understanding language, recognising images or planning.', NULL, 'List three AI features you used this week.', NULL),
(10, 2, 'Problem solving with search', 'Many problems can be solved by searching through possible states. Breadth-first search explores level by level and finds the shortest path when every step costs the same.', NULL, 'Find the shortest path on a small map by hand using breadth-first search.', NULL),
(10, 3, 'Machine learning basics', 'In machine learning a program learns patterns from examples instead of following hand-written rules. A decision tree asks yes/no questions to reach a prediction.', NULL, 'Draw a decision tree that decides if you should take an umbrella.', 'decision-tree.svg'),
(10, 4, 'Responsible AI', 'AI systems can be wrong, biased or used to mislead. Good practice includes checking training data, explaining decisions and keeping a human in the loop for important choices.', NULL, 'Describe one risk of using AI to grade student essays.', NULL);

-- One demo note so the notes feature shows data immediately.
INSERT INTO lesson_notes (user_id, lesson_id, note_text) VALUES
(2, 1, 'Demo note: the head holds metadata, the body holds the visible page.');

-- Demo progress: lessons the two students have already opened.
INSERT INTO lesson_progress (user_id, lesson_id, first_viewed, last_viewed)
SELECT 2, l.lesson_id, '2026-12-01 10:00:00', '2026-12-03 18:30:00' FROM lessons l JOIN courses c ON c.course_id = l.course_id WHERE c.code = 'WEB' AND l.lesson_number <= 3;
INSERT INTO lesson_progress (user_id, lesson_id, first_viewed, last_viewed)
SELECT 2, l.lesson_id, '2026-12-05 09:15:00', '2026-12-05 09:40:00' FROM lessons l JOIN courses c ON c.course_id = l.course_id WHERE c.code = 'JPN' AND l.lesson_number <= 2;
INSERT INTO lesson_progress (user_id, lesson_id, first_viewed, last_viewed)
SELECT 3, l.lesson_id, '2026-12-07 20:00:00', '2026-12-07 20:10:00' FROM lessons l JOIN courses c ON c.course_id = l.course_id WHERE c.code = 'PRG' AND l.lesson_number = 1;
