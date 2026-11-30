<?php
/*
 * One-time FRESH installer: creates the database, all tables, the admin account and the course catalogue.
 * For an existing site use migrate.php instead (it keeps all student data).
 * Run from a terminal (it refuses to run from the browser):
 *     C:\xampp\php\php.exe install.php
 * WARNING: re-running DROPS and recreates every LMS table.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Run install.php from the command line.'); }
require __DIR__ . '/config.php';

$root = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$root->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$root->exec('USE `' . DB_NAME . '`');
foreach (['schema.sql', 'schema_v2.sql'] as $file) {
    foreach (array_filter(array_map('trim', explode(";\n", preg_replace('/^--.*$/m', '', file_get_contents(__DIR__ . '/' . $file))))) as $stmt) $root->exec($stmt);
}
echo "Schema created.\n";

require __DIR__ . '/inc/bootstrap.php';

// ---------------- admin account (change the password after first login). No demo students: students register themselves.
$ADMIN_PASS = '123456';
q("INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,'admin')", ['Site Administrator', 'admin@admin.com', password_hash($ADMIN_PASS, PASSWORD_DEFAULT)]);
$adminId = (int)db()->lastInsertId();

q("INSERT INTO categories (name,slug) VALUES ('Programming','programming'),('Databases','databases'),('AI & Machine Learning','ai-ml')");
$cat = [
    'prog' => (int)scalar("SELECT id FROM categories WHERE slug='programming'"),
    'db' => (int)scalar("SELECT id FROM categories WHERE slug='databases'"),
    'ai' => (int)scalar("SELECT id FROM categories WHERE slug='ai-ml'"),
];

/*
 * VIDEO SOURCES: free, openly licensed learning content streamed directly from the Internet Archive (archive.org):
 *  - MIT OpenCourseWare 6.0001 / 6.0002 / 6.034 (license CC BY-NC-SA 3.0, https://ocw.mit.edu)
 *  - Prof. Parteek Bhatia, "Simplifying Computer Education" SQL/DBMS videos (license CC BY 3.0)
 * Durations were read from archive.org metadata. Each lesson tuple: [title, description, mp4_url, seconds, required]
 */
const MIT_PY = 'https://archive.org/download/MIT6.0001F16/MIT6_0001F16_';
const MIT_DS = 'https://archive.org/download/MIT6.0002F16/MIT6_0002F16_';
const MIT_AI = 'https://archive.org/download/MIT6.034F10/MIT6_034F10_';
const PB = 'https://archive.org/download/youtube-';

function make_course(array $d, array $modules, int $adminId): int
{
    q("INSERT INTO courses (title,slug,summary,description,syllabus,category_id,grade,subject,difficulty,estimated_hours,cover_theme,featured,status,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,'published',?)",
        [$d['title'], slugify($d['title']), $d['summary'], $d['description'], $d['syllabus'], $d['cat'], '', $d['subject'], $d['difficulty'], $d['hours'], $d['theme'], 1, $adminId]);
    $cid = (int)db()->lastInsertId();
    foreach ($modules as $mi => [$mt, $lessons]) {
        q("INSERT INTO modules (course_id,title,sort_order) VALUES (?,?,?)", [$cid, $mt, $mi + 1]);
        $mid = (int)db()->lastInsertId();
        foreach ($lessons as $li => [$title, $desc, $url, $secs, $req]) {
            q("INSERT INTO lessons (module_id,title,description,video_url,duration_seconds,required,sort_order) VALUES (?,?,?,?,?,?,?)",
                [$mid, $title, $desc, $url, $secs, $req, $li + 1]);
        }
    }
    q("INSERT INTO exams (course_id,title,question_count,duration_minutes,max_attempts,passing_percentage) VALUES (?,?,?,?,3,60.00)",
        [$cid, $d['title'] . ' — Final Exam', $d['exam_q'], $d['exam_min']]);
    return $cid;
}
/** Question tuple: [text, options, correct, topic]. correct = index (single-correct MCQ / True-False) or array of indexes (multiple-correct MCQ). */
function add_questions(int $cid, array $qs): void
{
    foreach ($qs as [$text, $opts, $correct, $topic]) {
        $type = is_array($correct) ? 'multi' : ($opts === ['True', 'False'] ? 'tf' : 'mcq');
        $right = (array)$correct;
        q("INSERT INTO questions (course_id,topic,difficulty,type,question_text,marks) VALUES (?,?,?,?,?,1)", [$cid, $topic, $type === 'multi' ? 'hard' : 'medium', $type, $text]);
        $qid = (int)db()->lastInsertId();
        foreach ($opts as $i => $o) q("INSERT INTO question_options (question_id,option_text,is_correct,sort_order) VALUES (?,?,?,?)", [$qid, $o, in_array($i, $right, true) ? 1 : 0, $i]);
    }
}

// ================================================================ Course 1: Python (MIT 6.0001 short exercise videos)
$python = make_course([
    'title' => 'Python Programming for Beginners', 'subject' => 'Python', 'difficulty' => 'beginner', 'hours' => 1, 'theme' => 0, 'cat' => $cat['prog'],
    'summary' => 'Learn Python step by step with short MIT OpenCourseWare videos: variables, strings, branching, loops, functions, lists and classes.',
    'description' => "Short worked examples from MIT's 6.0001 Introduction to Computer Science and Programming in Python (MIT OpenCourseWare, CC BY-NC-SA).\nEach required lesson is only 1 to 4 minutes long. The full first lecture is included as an optional deep dive.",
    'syllabus' => "Python shell vs editor, and variable bindings\nStrings, comparisons and branching (if/elif/else)\nwhile and for loops\nFunction calls\nTuples, lists, aliasing and mutation\nClasses and methods",
    'exam_q' => 20, 'exam_min' => 30,
], [
    ['Getting Started', [
        ['Shell vs. Editor', 'Running Python interactively vs. writing a program file.', MIT_PY . 'Lecture_01_exercise_01_300k.mp4', 80, 1],
        ['Variable Bindings', 'How names are bound to values, and rebinding.', MIT_PY . 'Lecture_01_exercise_03_300k.mp4', 100, 1],
    ]],
    ['Control Flow', [
        ['Strings', 'Creating, indexing and concatenating strings.', MIT_PY . 'Lecture_02_exercise_01_300k.mp4', 53, 1],
        ['Branching', 'if / elif / else decisions.', MIT_PY . 'Lecture_02_exercise_03_300k.mp4', 65, 1],
        ['While Loops', 'Repeating while a condition holds.', MIT_PY . 'Lecture_02_exercise_04_300k.mp4', 111, 1],
        ['For Loops', 'Iterating with range() and over sequences.', MIT_PY . 'Lecture_02_exercise_05_300k.mp4', 114, 1],
    ]],
    ['Functions & Data Structures', [
        ['Function Calls', 'Defining functions, arguments and return values.', MIT_PY . 'Lecture_04_exercise_01_300k.mp4', 154, 1],
        ['Tuples', 'Immutable sequences and tuple unpacking.', MIT_PY . 'Lecture_05_exercise_01_300k.mp4', 209, 1],
        ['Simple Lists', 'Creating and indexing lists.', MIT_PY . 'Lecture_05_exercise_02_300k.mp4', 168, 1],
        ['List Aliasing & Mutation', 'Why two names can point to the same list.', MIT_PY . 'Lecture_05_exercise_04_300k.mp4', 114, 1],
    ]],
    ['Object-Oriented Python', [
        ['Class Definition', 'Defining your own type with class.', MIT_PY . 'Lecture_08_exercise_01_300k.mp4', 50, 1],
        ['Methods', 'Functions that belong to a class.', MIT_PY . 'Lecture_08_exercise_03_300k.mp4', 86, 1],
        ['Full Lecture 1: What is Computation?', 'Optional: the complete first MIT lecture (43 min).', MIT_PY . 'Lecture_01_300k.mp4', 2586, 0],
    ]],
], $adminId);
add_questions($python, [
    // single-correct MCQ
    ['What does print(type(3.0)) display?', ["<class 'int'>", "<class 'float'>", "<class 'str'>", "<class 'bool'>"], 1, 'Data types'],
    ['After x = 5 and then x = x + 2, what is the value of x?', ['5', '2', '7', '52'], 2, 'Bindings'],
    ['What is "ab" * 3 in Python?', ['"ab3"', '"ababab"', 'Error', '"aaabbb"'], 1, 'Strings'],
    ['If s = "python", what is s[1]?', ['"p"', '"y"', '"t"', '"n"'], 1, 'Strings'],
    ['What is len("MIT 6.0001")?', ['8', '9', '10', '11'], 2, 'Strings'],
    ['Which keyword checks another condition after an if?', ['else if', 'elif', 'elseif', 'then'], 1, 'Branching'],
    ['How many times does for i in range(3): print(i) print?', ['2', '3', '4', 'Forever'], 1, 'Loops'],
    ['What does range(1, 10, 3) produce?', ['1, 4, 7', '1, 3, 6, 9', '1, 4, 7, 10', '3, 6, 9'], 0, 'Loops'],
    ['Which loop is best when you do not know the number of repetitions in advance?', ['for loop over range()', 'while loop', 'Neither', 'A tuple'], 1, 'Loops'],
    ['A function with no return statement returns:', ['0', 'False', 'None', 'An empty string'], 2, 'Functions'],
    ['Which of these creates a tuple?', ['[1, 2]', '(1, 2)', '{1, 2}', '"1, 2"'], 1, 'Tuples'],
    ['After L = [1, 2, 3]; M = L; M.append(4), what is L?', ['[1, 2, 3]', '[1, 2, 3, 4]', '[4]', 'Error'], 1, 'Aliasing'],
    ['Which creates an independent copy (clone) of list L?', ['M = L', 'M = L[:]', 'M == L', 'M = L.append()'], 1, 'Aliasing'],
    ['The first parameter of a method inside a class is conventionally named:', ['this', 'self', 'cls_obj', 'me'], 1, 'Classes'],
    // multiple-correct MCQ (select all that apply)
    ['Which of these are MUTABLE in Python? (select all that apply)', ['list', 'tuple', 'dict', 'str'], [0, 2], 'Data types'],
    ['Which are valid Python variable names? (select all that apply)', ['total_sum', '2nd_value', '_count', 'for'], [0, 2], 'Bindings'],
    ['Which of these are Python loop keywords/statements? (select all that apply)', ['for', 'while', 'repeat', 'loop'], [0, 1], 'Loops'],
    ['Which operations work on BOTH strings and lists? (select all that apply)', ['Indexing with [i]', 'Slicing with [a:b]', 'len()', '.append()'], [0, 1, 2], 'Strings'],
    ['Which statements about tuples are true? (select all that apply)', ['They are immutable', 'They can be indexed', 'They support .append()', 'They can be unpacked: a, b = (1, 2)'], [0, 1, 3], 'Tuples'],
    ['Which values are treated as False in an if condition? (select all that apply)', ['0', '""', '[]', '"False"'], [0, 1, 2], 'Branching'],
    // true / false
    ['Python uses indentation to mark which statements belong to a block.', ['True', 'False'], 0, 'Branching'],
    ['A string can be changed in place, e.g. s[0] = "J".', ['True', 'False'], 1, 'Strings'],
]);

// ================================================================ Course 2: DBMS (Parteek Bhatia, CC BY)
$dbms = make_course([
    'title' => 'Database Management Systems: SQL Essentials', 'subject' => 'DBMS', 'difficulty' => 'intermediate', 'hours' => 1, 'theme' => 4, 'cat' => $cat['db'],
    'summary' => 'Foreign key constraints, SQL joins and an introduction to NoSQL databases, taught by Prof. Parteek Bhatia.',
    'description' => "Core relational-database skills: linking tables with foreign keys, combining them with joins, and understanding when NoSQL databases are used instead.\nVideos by Prof. Parteek Bhatia (Simplifying Computer Education), licensed CC BY 3.0. A Hindi explanation of foreign keys is included as an optional lesson.",
    'syllabus' => "Primary keys, foreign keys and referential integrity\nON DELETE behaviour between parent and child tables\nInner, outer, cross and self joins\nNoSQL: key-value, document, column-family and graph databases",
    'exam_q' => 10, 'exam_min' => 15,
], [
    ['Keys & Constraints', [
        ['SQL Foreign Key Tutorial', 'Creating parent/child tables and enforcing referential integrity.', PB . 'V_zL94zyuYc/V_zL94zyuYc.mp4', 441, 1],
        ['Foreign Key Constraint (in Hindi)', 'Optional: the same concept explained in Hindi.', PB . 'JMyvVOsCbPw/JMyvVOsCbPw.mp4', 747, 0],
    ]],
    ['Querying Multiple Tables', [
        ['SQL Joining of Tables', 'Combining rows from related tables with joins.', PB . 'xUJnewKRI_g/xUJnewKRI_g.mp4', 552, 1],
    ]],
    ['Beyond Relational', [
        ['NoSQL Introduction', 'Why NoSQL exists and its main families.', PB . '6Pp88Qc1CvE/6Pp88Qc1CvE.mp4', 590, 1],
    ]],
], $adminId);
add_questions($dbms, [
    ['A foreign key in a child table refers to which key of the parent table?', ['Any column', 'The primary (or unique) key', 'The index name', 'The table name'], 1, 'Keys'],
    ['What does a foreign key constraint enforce?', ['Faster queries', 'Referential integrity', 'Encryption', 'Sorting'], 1, 'Keys'],
    ['Inserting a child row whose foreign key value does not exist in the parent table will:', ['Succeed silently', 'Be rejected with a constraint error', 'Create the parent row automatically', 'Delete the parent table'], 1, 'Keys'],
    ['ON DELETE CASCADE means that deleting a parent row will:', ['Be blocked', 'Also delete the matching child rows', 'Set child keys to 100', 'Do nothing'], 1, 'Keys'],
    ['Which join returns only rows that have matching values in both tables?', ['LEFT OUTER JOIN', 'INNER JOIN', 'FULL OUTER JOIN', 'CROSS JOIN'], 1, 'Joins'],
    ['A LEFT OUTER JOIN returns:', ['Only matching rows', 'All rows of the left table, plus matches from the right (NULL where none)', 'All rows of the right table only', 'No rows'], 1, 'Joins'],
    ['A table with 4 rows CROSS JOINed with a table of 5 rows gives how many rows?', ['9', '20', '4', '5'], 1, 'Joins'],
    ['Joining a table with itself (e.g. employee and manager in one table) is called a:', ['Self join', 'Natural key', 'Union', 'Trigger'], 0, 'Joins'],
    ['Which is a document-oriented NoSQL database?', ['MySQL', 'MongoDB', 'Oracle SQL', 'SQLite'], 1, 'NoSQL'],
    ['NoSQL databases are typically designed to scale:', ['Vertically only', 'Horizontally across many servers', 'Not at all', 'Only on one disk'], 1, 'NoSQL'],
    ['Which are main families of NoSQL databases? (select all that apply)', ['Key-value', 'Document', 'Graph', 'Spreadsheet'], [0, 1, 2], 'NoSQL'],
    ['Which are types of OUTER join? (select all that apply)', ['LEFT', 'RIGHT', 'FULL', 'INNER'], [0, 1, 2], 'Joins'],
    ['Which statements about a PRIMARY KEY are true? (select all that apply)', ['Values must be unique', 'It cannot be NULL', 'A table can have many primary keys', 'It identifies each row'], [0, 1, 3], 'Keys'],
    ['Which are commonly cited advantages of NoSQL? (select all that apply)', ['Flexible / schema-less data', 'Easy horizontal scaling', 'Handles very large data volumes', 'Mandatory fixed schema'], [0, 1, 2], 'NoSQL'],
    ['A foreign key column may contain duplicate values.', ['True', 'False'], 0, 'Keys'],
    ['SQL stands for Structured Query Language.', ['True', 'False'], 0, 'Basics'],
]);

// ================================================================ Course 3: Machine Learning (MIT 6.0002)
$ml = make_course([
    'title' => 'Machine Learning Fundamentals', 'subject' => 'Machine Learning', 'difficulty' => 'intermediate', 'hours' => 3, 'theme' => 3, 'cat' => $cat['ai'],
    'summary' => "Prof. John Guttag's MIT lectures on machine learning: feature vectors, distance, clustering and classification.",
    'description' => "Three lectures from MIT 6.0002 Introduction to Computational Thinking and Data Science (MIT OpenCourseWare, CC BY-NC-SA).\nYou will learn how ML represents examples as features, how clustering groups unlabelled data, and how classifiers are built and evaluated.",
    'syllabus' => "What machine learning is; supervised vs unsupervised learning\nFeature vectors and distance metrics (Euclidean, Manhattan)\nHierarchical and k-means clustering\nClassification with k-nearest neighbours and logistic regression\nAccuracy, sensitivity and specificity",
    'exam_q' => 10, 'exam_min' => 15,
], [
    ['Foundations', [
        ['Lecture 11: Introduction to Machine Learning', 'Features, distance metrics, supervised vs unsupervised learning.', MIT_DS . 'lec11_300k.mp4', 3090, 1],
    ]],
    ['Unsupervised & Supervised Learning', [
        ['Lecture 12: Clustering', 'Hierarchical clustering, linkage metrics and k-means.', MIT_DS . 'lec12_300k.mp4', 3039, 1],
        ['Lecture 13: Classification', 'k-nearest neighbours, logistic regression and evaluating classifiers.', MIT_DS . 'lec13_300k.mp4', 2993, 1],
        ['Lecture 14: Classification and Statistical Sins', 'Optional: ROC curves, AUC and common mistakes.', MIT_DS . 'lec14_300k.mp4', 2965, 0],
    ]],
], $adminId);
add_questions($ml, [
    ['In machine learning, an example is usually represented as a:', ['Feature vector', 'SQL table', 'Compiler', 'Web page'], 0, 'Features'],
    ['Learning from data where each example has a known label is called:', ['Unsupervised learning', 'Supervised learning', 'Clustering', 'Sorting'], 1, 'Basics'],
    ['Finding natural groups in unlabelled data is called:', ['Classification', 'Regression', 'Clustering', 'Compilation'], 2, 'Clustering'],
    ['The Euclidean distance between points (0,0) and (3,4) is:', ['5', '7', '12', '1'], 0, 'Distance'],
    ['The Manhattan distance between (0,0) and (3,4) is:', ['5', '7', '12', '25'], 1, 'Distance'],
    ['In k-means clustering, k is:', ['The number of features', 'The number of clusters', 'The learning rate', 'The number of labels'], 1, 'Clustering'],
    ['k-nearest neighbours classifies a new point by:', ['A majority vote of its k closest training examples', 'Choosing randomly', 'Using only the first example', 'Sorting the features'], 0, 'Classification'],
    ['Sensitivity (recall) measures the fraction of:', ['Actual positives correctly identified', 'Actual negatives correctly identified', 'All predictions that are wrong', 'Features used'], 0, 'Evaluation'],
    ['Why scale features before measuring distance?', ['So one feature with large units does not dominate the distance', 'To delete features', 'To add labels', 'To make training slower'], 0, 'Features'],
    ['Which are supervised learning tasks? (select all that apply)', ['Classification', 'Regression', 'Clustering', 'Predicting labels from labelled examples'], [0, 1, 3], 'Basics'],
    ['Which are clustering algorithms? (select all that apply)', ['k-means', 'Hierarchical (agglomerative) clustering', 'Logistic regression', 'k-nearest neighbours'], [0, 1], 'Clustering'],
    ['Which are linkage metrics in hierarchical clustering? (select all that apply)', ['Single linkage', 'Complete linkage', 'Average linkage', 'Primary linkage'], [0, 1, 2], 'Clustering'],
    ['Which are measures used to evaluate a classifier? (select all that apply)', ['Accuracy', 'Sensitivity', 'Specificity', 'Screen resolution'], [0, 1, 2], 'Evaluation'],
    ['k-means always finds the globally best clustering regardless of starting centroids.', ['True', 'False'], 1, 'Clustering'],
    ['Accuracy alone can be misleading when classes are very imbalanced.', ['True', 'False'], 0, 'Evaluation'],
]);

// ================================================================ Course 4: Artificial Intelligence (MIT 6.034)
$ai = make_course([
    'title' => 'Artificial Intelligence', 'subject' => 'Artificial Intelligence', 'difficulty' => 'advanced', 'hours' => 3, 'theme' => 5, 'cat' => $cat['ai'],
    'summary' => "Prof. Patrick Winston's famous MIT AI lectures: what AI is, search algorithms, and game playing with minimax and alpha-beta.",
    'description' => "Lectures from MIT 6.034 Artificial Intelligence, Fall 2010 (MIT OpenCourseWare, CC BY-NC-SA).\nStart with what AI is, then learn how programs search for solutions and how game-playing programs choose moves.",
    'syllabus' => "Definition and scope of AI; generate-and-test\nDepth-first, breadth-first, hill-climbing and beam search\nGame trees, minimax and alpha-beta pruning\nProgressive deepening",
    'exam_q' => 10, 'exam_min' => 15,
], [
    ['What Is AI?', [
        ['Lecture 1: Introduction and Scope', 'What AI is, its history, and the generate-and-test method.', MIT_AI . 'lec01_300k.mp4', 2839, 1],
    ]],
    ['Search', [
        ['Lecture 4: Depth-First, Hill Climbing, Beam', 'Basic search strategies and their trade-offs.', MIT_AI . 'lec04_300k.mp4', 2921, 1],
        ['Lecture 6: Games, Minimax, and Alpha-Beta', 'How game-playing programs choose moves.', MIT_AI . 'lec06_300k.mp4', 2896, 1],
    ]],
    ['Learning', [
        ['Lecture 12a: Neural Nets', 'Optional: how neural networks learn by back-propagation.', MIT_AI . 'lec12A_300k.mp4', 3042, 0],
    ]],
], $adminId);
add_questions($ai, [
    ['Which search strategy explores as deep as possible along one path before backtracking?', ['Breadth-first search', 'Depth-first search', 'Beam search', 'Binary search'], 1, 'Search'],
    ['Which search explores all nodes at the current depth before going deeper?', ['Depth-first search', 'Breadth-first search', 'Hill climbing', 'Minimax'], 1, 'Search'],
    ['Hill climbing always moves to:', ['A random node', 'The neighbour that looks closest to the goal', 'The deepest node', 'The start node'], 1, 'Search'],
    ['Beam search limits the search by:', ['Keeping only the best w paths at each level', 'Searching every node', 'Using no heuristic', 'Going backwards'], 0, 'Search'],
    ['In a game tree, minimax assumes the opponent will:', ['Play randomly', 'Play the move that is worst for you', 'Always pass', 'Copy your moves'], 1, 'Games'],
    ['Alpha-beta pruning:', ['Changes the minimax result', 'Skips branches that cannot affect the minimax result', 'Searches more nodes than minimax', 'Only works for one player'], 1, 'Games'],
    ['Searching to depth 1, then 2, then 3, so a move is always ready, is called:', ['Progressive (iterative) deepening', 'Hill climbing', 'Back-propagation', 'Clustering'], 0, 'Games'],
    ['"Generate and test" means:', ['Produce candidate solutions and check each one', 'Write tests before code', 'Generate random numbers', 'Compile then run'], 0, 'Introduction'],
    ['Which are search methods covered in this course? (select all that apply)', ['Depth-first', 'Breadth-first', 'Hill climbing', 'Bubble sort'], [0, 1, 2], 'Search'],
    ['Which are known problems of hill climbing? (select all that apply)', ['Getting stuck on a local maximum', 'Plateaus (flat areas)', 'Ridges', 'Always finding the global best'], [0, 1, 2], 'Search'],
    ['Which statements about alpha-beta are true? (select all that apply)', ['It gives the same answer as plain minimax', 'It can reduce the number of nodes evaluated', 'Good move ordering makes it prune more', 'It requires no static evaluation'], [0, 1, 2], 'Games'],
    ['Which are examples of AI applications? (select all that apply)', ['Game-playing programs', 'Route planning', 'Speech recognition', 'A plain text editor'], [0, 1, 2], 'Introduction'],
    ['Depth-first search is guaranteed to find the shortest path.', ['True', 'False'], 1, 'Search'],
    ['Breadth-first search finds a path with the fewest steps (when one exists).', ['True', 'False'], 0, 'Search'],
    ['IBM Deep Blue, which beat Kasparov at chess, used minimax-style game-tree search.', ['True', 'False'], 0, 'Games'],
]);

// ================================================================ CodeShala extras: explanations, Java course, practice pools
require __DIR__ . '/inc/seed_content.php';
foreach (apply_seed_content($adminId) as $line) echo "  $line\n";
q("UPDATE courses SET cover_theme=4 WHERE slug='database-management-systems-sql-essentials'");
q("UPDATE courses SET cover_theme=2 WHERE slug='machine-learning-fundamentals'");
q("UPDATE courses SET cover_theme=3 WHERE slug='artificial-intelligence'");

echo "\nCodeShala installed.\nAdmin login (change it after first login): admin@admin.com / $ADMIN_PASS\n";
