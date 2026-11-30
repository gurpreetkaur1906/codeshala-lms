<?php
/*
 * CodeShala course content that can be applied to an existing database without touching student data:
 *  - explanations for every exam question (shown in the post-exam review)
 *  - the Java course (CC BY videos by Chris Thiel, AP Computer Science, streamed from archive.org)
 *  - a separate PRACTICE question pool per course (practice answers are revealed, so they never appear in final exams)
 * apply_seed_content() is idempotent: run it as often as you like.
 */

/** Question tuple: [text, options, correct(int|int[]), topic, explanation] */
function seed_questions(int $courseId, array $qs, string $pool = 'exam'): void
{
    foreach ($qs as [$text, $opts, $correct, $topic, $expl]) {
        $type = is_array($correct) ? 'multi' : ($opts === ['True', 'False'] ? 'tf' : 'mcq');
        $right = (array)$correct;
        q("INSERT INTO questions (course_id,topic,difficulty,type,question_text,marks,explanation,pool) VALUES (?,?,?,?,?,1,?,?)",
            [$courseId, $topic, $type === 'multi' ? 'hard' : 'medium', $type, $text, $expl, $pool]);
        $qid = (int)db()->lastInsertId();
        foreach ($opts as $i => $o) q("INSERT INTO question_options (question_id,option_text,is_correct,sort_order) VALUES (?,?,?,?)", [$qid, $o, in_array($i, $right, true) ? 1 : 0, $i]);
    }
}

const EXPLANATIONS = [
    // Python
    'What does print(type(3.0)) display?' => "3.0 has a decimal point, so Python stores it as a float.",
    'After x = 5 and then x = x + 2, what is the value of x?' => "The right side is evaluated first (5 + 2 = 7), then the name x is re-bound to 7.",
    'What is "ab" * 3 in Python?' => "Multiplying a string by an integer repeats it: \"ab\" three times is \"ababab\".",
    'If s = "python", what is s[1]?' => "Indexing starts at 0, so s[0] is \"p\" and s[1] is \"y\".",
    'What is len("MIT 6.0001")?' => "Count every character, including the space and the dot: M,I,T, ,6,.,0,0,0,1 = 10.",
    'Which keyword checks another condition after an if?' => "Python uses elif (short for \"else if\").",
    'How many times does for i in range(3): print(i) print?' => "range(3) yields 0, 1, 2, which is three values, so print runs three times.",
    'What does range(1, 10, 3) produce?' => "Start at 1, step by 3, stop before 10: 1, 4, 7.",
    'Which loop is best when you do not know the number of repetitions in advance?' => "A while loop keeps going until its condition becomes False, so it suits an unknown number of repetitions.",
    'A function with no return statement returns:' => "Every Python function returns something. Without return, it returns None.",
    'Which of these creates a tuple?' => "Parentheses with commas make a tuple. [] is a list and {} is a set or dict.",
    'After L = [1, 2, 3]; M = L; M.append(4), what is L?' => "M = L makes both names point to the SAME list (aliasing), so appending through M also changes L.",
    'Which creates an independent copy (clone) of list L?' => "Slicing the whole list, L[:], builds a new list with the same elements.",
    'The first parameter of a method inside a class is conventionally named:' => "By convention it is called self, and it refers to the object the method is called on.",
    'Which of these are MUTABLE in Python? (select all that apply)' => "Lists and dicts can be changed in place. Tuples and strings are immutable.",
    'Which are valid Python variable names? (select all that apply)' => "Names may contain letters, digits and _, but cannot start with a digit or be a keyword like for.",
    'Which of these are Python loop keywords/statements? (select all that apply)' => "Python has only for and while loops. repeat and loop are not keywords.",
    'Which operations work on BOTH strings and lists? (select all that apply)' => "Both are sequences, so indexing, slicing and len() work. .append() exists only for lists.",
    'Which statements about tuples are true? (select all that apply)' => "Tuples are immutable sequences: you can index and unpack them, but not append to them.",
    'Which values are treated as False in an if condition? (select all that apply)' => "0, empty strings and empty lists are falsy. \"False\" is a non-empty string, so it is truthy.",
    'Python uses indentation to mark which statements belong to a block.' => "True. Python uses indentation instead of braces to group statements.",
    'A string can be changed in place, e.g. s[0] = "J".' => "False. Strings are immutable; you must build a new string instead.",
    // DBMS
    'A foreign key in a child table refers to which key of the parent table?' => "A foreign key points to the parent's primary key (or another unique key), linking the two tables.",
    'What does a foreign key constraint enforce?' => "Referential integrity: every child value must exist in the parent table.",
    'Inserting a child row whose foreign key value does not exist in the parent table will:' => "The database rejects it with a constraint violation, so no orphan rows are created.",
    'ON DELETE CASCADE means that deleting a parent row will:' => "CASCADE automatically deletes the dependent child rows too.",
    'Which join returns only rows that have matching values in both tables?' => "An INNER JOIN keeps only the rows where the join condition matches in both tables.",
    'A LEFT OUTER JOIN returns:' => "Every left-table row appears; right-side columns are NULL where there is no match.",
    'A table with 4 rows CROSS JOINed with a table of 5 rows gives how many rows?' => "A cross join is a Cartesian product: 4 × 5 = 20 rows.",
    'Joining a table with itself (e.g. employee and manager in one table) is called a:' => "A self join uses two aliases of the same table.",
    'Which is a document-oriented NoSQL database?' => "MongoDB stores JSON-like documents. The others are relational SQL databases.",
    'NoSQL databases are typically designed to scale:' => "They usually scale out horizontally by adding more servers.",
    'Which are main families of NoSQL databases? (select all that apply)' => "The main families are key-value, document, column-family and graph. Spreadsheets are not a database type.",
    'Which are types of OUTER join? (select all that apply)' => "LEFT, RIGHT and FULL are outer joins. INNER is not.",
    'Which statements about a PRIMARY KEY are true? (select all that apply)' => "A primary key is unique, never NULL, and identifies each row. A table has only ONE primary key, although it can span several columns.",
    'Which are commonly cited advantages of NoSQL? (select all that apply)' => "NoSQL databases offer flexible schemas, horizontal scaling and big-data handling. A mandatory fixed schema is a relational trait.",
    'A foreign key column may contain duplicate values.' => "True. Many child rows can reference the same parent (one-to-many).",
    'SQL stands for Structured Query Language.' => "True.",
    // ML
    'In machine learning, an example is usually represented as a:' => "Each example becomes a feature vector: a list of numeric features.",
    'Learning from data where each example has a known label is called:' => "Supervised learning learns a mapping from features to known labels.",
    'Finding natural groups in unlabelled data is called:' => "Clustering is unsupervised: it groups similar examples without labels.",
    'The Euclidean distance between points (0,0) and (3,4) is:' => "√(3² + 4²) = √25 = 5.",
    'The Manhattan distance between (0,0) and (3,4) is:' => "|3| + |4| = 7, like walking city blocks.",
    'In k-means clustering, k is:' => "k is the number of clusters (centroids) you ask the algorithm to find.",
    'k-nearest neighbours classifies a new point by:' => "kNN looks at the k closest labelled examples and takes a majority vote.",
    'Sensitivity (recall) measures the fraction of:' => "Sensitivity = true positives / all actual positives.",
    'Why scale features before measuring distance?' => "Without scaling, a feature measured in large units (e.g. salary) would swamp the others in the distance.",
    'Which are supervised learning tasks? (select all that apply)' => "Classification and regression predict known labels. Clustering is unsupervised.",
    'Which are clustering algorithms? (select all that apply)' => "k-means and hierarchical clustering group data. Logistic regression and kNN are classifiers.",
    'Which are linkage metrics in hierarchical clustering? (select all that apply)' => "Single, complete and average linkage define the distance between clusters. \"Primary linkage\" doesn't exist.",
    'Which are measures used to evaluate a classifier? (select all that apply)' => "Accuracy, sensitivity and specificity are all classifier metrics.",
    'k-means always finds the globally best clustering regardless of starting centroids.' => "False. k-means can get stuck in a local optimum, so it is often run several times.",
    'Accuracy alone can be misleading when classes are very imbalanced.' => "True. If 99% are negative, always guessing \"negative\" scores 99% but finds no positives.",
    // AI
    'Which search strategy explores as deep as possible along one path before backtracking?' => "Depth-first search follows one branch to the end, then backtracks.",
    'Which search explores all nodes at the current depth before going deeper?' => "Breadth-first search expands level by level.",
    'Hill climbing always moves to:' => "It greedily picks the neighbour with the best heuristic value.",
    'Beam search limits the search by:' => "Beam search keeps only the best w partial paths at each level.",
    'In a game tree, minimax assumes the opponent will:' => "Minimax assumes a perfect opponent who minimises your score.",
    'Alpha-beta pruning:' => "It cuts off branches that cannot change the final decision. The result is identical to minimax.",
    'Searching to depth 1, then 2, then 3, so a move is always ready, is called:' => "Progressive (iterative) deepening always has the best move found so far ready.",
    '"Generate and test" means:' => "Generate candidate solutions, then test each one against the goal.",
    'Which are search methods covered in this course? (select all that apply)' => "Depth-first, breadth-first and hill climbing are search methods. Bubble sort is a sorting algorithm.",
    'Which are known problems of hill climbing? (select all that apply)' => "Hill climbing can stall on local maxima, plateaus and ridges, so it does NOT always find the global best.",
    'Which statements about alpha-beta are true? (select all that apply)' => "Alpha-beta gives the same answer as minimax with fewer nodes, and good ordering prunes more. It still needs static evaluation at the leaves.",
    'Which are examples of AI applications? (select all that apply)' => "Games, route planning and speech recognition use AI techniques. A plain text editor does not.",
    'Depth-first search is guaranteed to find the shortest path.' => "False. DFS returns the first path it reaches, which may be long.",
    'Breadth-first search finds a path with the fewest steps (when one exists).' => "True. Because it explores level by level, the first path found has the fewest edges.",
    'IBM Deep Blue, which beat Kasparov at chess, used minimax-style game-tree search.' => "True. Deep Blue (1997) used massive alpha-beta minimax search.",
];

function java_course(): array
{
    $u = fn(string $id, string $file) => 'https://archive.org/download/' . $id . '/' . $file;
    return [
        'meta' => [
            'title' => 'Java Programming: From Basics to OOP', 'slug' => 'java-programming-basics-to-oop', 'subject' => 'Java', 'difficulty' => 'beginner', 'hours' => 2.5, 'theme' => 1,
            'summary' => 'Set up Java, understand primitive types and random numbers, then build real classes with inheritance and interfaces.',
            'description' => "A hands-on Java course built from AP Computer Science lessons by teacher Chris Thiel (licensed CC BY, streamed from the Internet Archive).\nYou will install and use an IDE, debug code, explore how numbers are stored, and design classes the object-oriented way. Interfaces and a full MasterMind project are optional extras.",
            'syllabus' => "Writing and running Java with the BlueJ IDE\nUsing a debugger: breakpoints and stepping\nHow large an int can be, and integer overflow\nRandom numbers with Math.random() and java.util.Random\nObjects and classes: a Card class\nInheritance with subclasses and super",
        ],
        'modules' => [
            ['Getting Started', [
                ['Getting Started with BlueJ', 'Install the tools, create a project and run your first Java class.', $u('ChrisThielGettingStartedwithBlueJ', 'GettingStartedBlueJ.m4v'), 755, 1],
                ['Using the BlueJ Debugger', 'Breakpoints, stepping through code and inspecting variables.', $u('ChrisThielBlueJDebugger', 'BlueJDebugger.mp4'), 430, 1],
            ]],
            ['Numbers in Java', [
                ['Lab: How Big Can an int Be?', 'Compute powers of 2 to discover the limit of the int type.', $u('ChrisThielClassLab1', 'ClassLab1_512kb.mp4'), 678, 1],
                ['Lab Solution: int Overflow', 'Walkthrough of the solution, and what happens past the limit.', $u('ChrisThielClassLab1Solution', 'ClassLab1Solution_512kb.mp4'), 234, 1],
                ['Random Numbers in Java', 'Two ways to get random numbers: Math.random() and the Random class.', $u('ChrisThielRandomNumbers', 'RandomNumbers_512kb.mp4'), 909, 1],
            ]],
            ['Object-Oriented Java', [
                ['OOP: Building a Card Class', 'Create and test a playing-card object with fields, a constructor and methods.', $u('ChrisThielOOP_Acardclass', 'ACardClassPart1_512kb.mp4'), 1792, 1],
                ['Subclasses and Inheritance', 'Extend a class, reuse code and override behaviour.', $u('ChrisThielSubclassesinJava', 'Subclasses_512kb.mp4'), 1343, 1],
                ['Interfaces (optional)', 'Implement Java interfaces that work for any object.', $u('ChrisThielInterfacesPart3', 'InterfacesPart3_512kb.mp4'), 1064, 0],
            ]],
            ['Project', [
                ['Project: MasterMind with Arrays & ArrayList (optional)', 'Build a full game using arrays and ArrayList.', $u('ChrisThielMasterMindGameinJava', 'MasterMind.mp4'), 1754, 0],
            ]],
        ],
        'questions' => [
            ['What is the largest value an int can hold in Java?', ['32,767', '2,147,483,647', '9,223,372,036,854,775,807', 'There is no limit'], 1, 'Primitive types', "An int is 32-bit signed, so its maximum is 2³¹ − 1 = 2,147,483,647."],
            ['How many bits does a Java int use?', ['8', '16', '32', '64'], 2, 'Primitive types', "Java's int is always 32 bits on every platform. long is 64."],
            ['What happens when you add 1 to Integer.MAX_VALUE?', ['An exception is thrown', 'It becomes a long automatically', 'It wraps around to −2,147,483,648', 'It stays at the maximum'], 2, 'Primitive types', "Integer arithmetic overflows silently and wraps around to the minimum value."],
            ['Math.random() returns:', ['An int from 0 to 9', 'A double from 0.0 (inclusive) up to 1.0 (exclusive)', 'A double from 0.0 to 100.0', 'A boolean'], 1, 'Random numbers', "Math.random() gives a double in the range [0.0, 1.0)."],
            ['Which expression gives a random die roll from 1 to 6?', ['(int)(Math.random() * 6)', '(int)(Math.random() * 6) + 1', '(int)(Math.random() * 7)', 'Math.random(6)'], 1, 'Random numbers', "Math.random()*6 gives 0.0–5.99…, casting gives 0–5, and +1 shifts it to 1–6."],
            ['With Random r = new Random(); what range can r.nextInt(6) return?', ['1 to 6', '0 to 6', '0 to 5', '1 to 5'], 2, 'Random numbers', "nextInt(n) returns 0 (inclusive) up to n (exclusive): 0 to 5."],
            ['Which keyword creates a new object?', ['create', 'new', 'make', 'object'], 1, 'Classes', "new allocates the object and calls its constructor, e.g. new Card(...)."],
            ['A constructor in Java:', ['Has the same name as the class and no return type', 'Must return void', 'Can have any name', 'Is called with the keyword build'], 0, 'Classes', "Constructors share the class name and have no return type, not even void."],
            ['Which keyword makes a class a subclass of another?', ['implements', 'inherits', 'extends', 'super'], 2, 'Inheritance', "class Dog extends Animal { … } declares inheritance."],
            ['Inside a subclass constructor, how do you call the superclass constructor?', ['this(...)', 'super(...)', 'parent(...)', 'base(...)'], 1, 'Inheritance', "super(...) must be the first statement of the subclass constructor."],
            ['Why are fields usually declared private?', ['To make the program faster', 'Encapsulation: other classes must use methods to access them', 'Because Java requires it', 'So they cannot be printed'], 1, 'Classes', "private hides the data; getters and setters control how it is read or changed."],
            ['The purpose of overriding toString() is to:', ['Delete the object', 'Return a readable String version of the object', 'Convert numbers to text', 'Compare two objects'], 1, 'Classes', "System.out.println(obj) calls toString(), so overriding it prints something meaningful."],
            ['How should you compare the CONTENTS of two Strings a and b?', ['a == b', 'a.equals(b)', 'a = b', 'compare(a, b)'], 1, 'Strings', "== compares references (same object?). .equals() compares the characters."],
            ['Java source code is compiled into:', ['Machine code for one CPU only', 'Bytecode that runs on the Java Virtual Machine', 'Python code', 'HTML'], 1, 'Basics', "javac produces .class bytecode, which any JVM can run: \"write once, run anywhere\"."],
            ['What is the index of the first element of a Java array?', ['0', '1', '-1', 'It depends on the array'], 0, 'Arrays', "Java arrays are zero-indexed."],
            ['Which of these are PRIMITIVE types in Java? (select all that apply)', ['int', 'double', 'boolean', 'String'], [0, 1, 2], 'Primitive types', "int, double and boolean are primitives. String is a class (an object type)."],
            ['Which are core principles of object-oriented programming? (select all that apply)', ['Encapsulation', 'Inheritance', 'Polymorphism', 'Compilation'], [0, 1, 2], 'Classes', "Encapsulation, inheritance and polymorphism (plus abstraction) are OOP principles. Compilation is not."],
            ['Which statements about Java interfaces are true? (select all that apply)', ['A class can implement more than one interface', 'An interface lists methods an implementing class must provide', 'You cannot create an interface object with new', 'A class can extend several classes at once'], [0, 1, 2], 'Inheritance', "A class may implement many interfaces but can extend only ONE class."],
            ['Which are features of a debugger? (select all that apply)', ['Setting breakpoints', 'Stepping line by line', 'Inspecting variable values', 'Automatically fixing bugs'], [0, 1, 2], 'Tools', "A debugger helps you find bugs by pausing and inspecting the program. It never fixes them for you."],
            ['Which statements about ArrayList are true? (select all that apply)', ['It grows automatically as you add items', 'It is in the java.util package', 'Its size is fixed when created', 'You access items with get(index)'], [0, 1, 3], 'Arrays', "ArrayList is resizable, lives in java.util and uses get(i). Plain arrays have fixed size."],
            ['Java supports multiple inheritance of classes (one class extending two classes).', ['True', 'False'], 1, 'Inheritance', "False. Java allows single class inheritance. Interfaces provide the flexibility instead."],
            ['String is a primitive type in Java.', ['True', 'False'], 1, 'Strings', "False. String is a class in java.lang."],
        ],
    ];
}

const PRACTICE = [
    'python-programming-for-beginners' => [
        ['What is printed by print(10 % 3)?', ['3', '1', '3.33', '0'], 1, 'Operators', "% is the remainder operator: 10 = 3·3 + 1."],
        ['Which converts the string "42" into the integer 42?', ['str("42")', 'int("42")', 'float(42)', 'num("42")'], 1, 'Data types', "int() parses a string into an integer."],
        ['What does "Hello"[-1] return?', ['"H"', '"o"', 'Error', '"l"'], 1, 'Strings', "Negative indices count from the end: -1 is the last character."],
        ['Which statements about lists are true? (select all that apply)', ['They can hold mixed types', 'They are ordered', 'They are immutable', 'They support .append()'], [0, 1, 3], 'Lists', "Lists are ordered, mutable and can mix types. Only the \"immutable\" statement is false."],
        ['What is the value of bool([])?', ['True', 'False'], 1, 'Branching', "An empty list is falsy."],
        ['How do you start a single-line comment in Python?', ['//', '#', '/*', '--'], 1, 'Basics', "Python comments start with #."],
    ],
    'database-management-systems-sql-essentials' => [
        ['Which SQL command reads data from a table?', ['INSERT', 'SELECT', 'UPDATE', 'DROP'], 1, 'SQL', "SELECT queries data; the others modify data or structure."],
        ['Which clause filters rows in a SELECT?', ['ORDER BY', 'WHERE', 'GROUP BY', 'FROM'], 1, 'SQL', "WHERE keeps only rows that match a condition."],
        ['Which SQL commands change data? (select all that apply)', ['INSERT', 'UPDATE', 'DELETE', 'SELECT'], [0, 1, 2], 'SQL', "INSERT, UPDATE and DELETE are DML write commands. SELECT only reads."],
        ['A RIGHT OUTER JOIN keeps all rows from:', ['The left table', 'The right table', 'Neither', 'Both, always'], 1, 'Joins', "It's the mirror of LEFT JOIN: every right-table row is kept."],
        ['Graph databases like Neo4j are best for:', ['Highly connected data such as social networks', 'Storing images only', 'Spreadsheets', 'Compiling code'], 0, 'NoSQL', "Graph databases store nodes and relationships, which suits connected data."],
        ['A table can have only one primary key.', ['True', 'False'], 0, 'Keys', "True, although that one key may span several columns (a composite key)."],
    ],
    'machine-learning-fundamentals' => [
        ['Which is an example of classification?', ['Predicting tomorrow\'s temperature', 'Deciding if an email is spam', 'Grouping songs by similarity', 'Sorting a list'], 1, 'Basics', "Spam / not spam is a discrete label, so it is classification."],
        ['In k-means, each iteration moves every centroid to:', ['A random point', 'The mean of the points assigned to it', 'The origin', 'The farthest point'], 1, 'Clustering', "Assign points to the nearest centroid, then move each centroid to its cluster's mean."],
        ['Specificity measures the fraction of:', ['Actual negatives correctly identified', 'Actual positives correctly identified', 'Features used', 'Clusters found'], 0, 'Evaluation', "Specificity = true negatives / all actual negatives."],
        ['Which help reduce overfitting? (select all that apply)', ['More training data', 'A simpler model', 'Evaluating on held-out test data', 'Memorising the training set'], [0, 1, 2], 'Basics', "More data, simpler models and honest test sets fight overfitting."],
        ['Choosing k = 1 in kNN makes the classifier very sensitive to noisy points.', ['True', 'False'], 0, 'Classification', "True. With k=1 a single mislabelled neighbour decides the answer."],
        ['Distance between (1,1) and (4,5) using Euclidean distance:', ['5', '7', '25', '3'], 0, 'Distance', "√(3² + 4²) = 5."],
    ],
    'artificial-intelligence' => [
        ['Which search uses a queue (first in, first out)?', ['Depth-first', 'Breadth-first', 'Hill climbing', 'Minimax'], 1, 'Search', "BFS expands the oldest node first, which is a FIFO queue."],
        ['Which search typically uses a stack (last in, first out)?', ['Depth-first', 'Breadth-first', 'Beam', 'A*'], 0, 'Search', "DFS expands the newest node first, which is a LIFO stack."],
        ['In minimax, the MAX player chooses the move with the:', ['Lowest value', 'Highest value', 'Random value', 'First value'], 1, 'Games', "MAX maximises and MIN minimises the evaluation."],
        ['Which are uninformed (blind) search methods? (select all that apply)', ['Breadth-first', 'Depth-first', 'Hill climbing', 'British Museum (exhaustive) search'], [0, 1, 3], 'Search', "Hill climbing uses a heuristic, so it is informed. The others are blind."],
        ['A heuristic is:', ['A guaranteed exact answer', 'A rule of thumb estimating how close a state is to the goal', 'A type of database', 'A sorting algorithm'], 1, 'Search', "Heuristics guide informed search such as hill climbing and A*."],
        ['Alpha-beta pruning can change which move minimax picks.', ['True', 'False'], 1, 'Games', "False. It only skips work; the chosen move is the same."],
    ],
    'java-programming-basics-to-oop' => [
        ['Which method is the entry point of a Java application?', ['public void start()', 'public static void main(String[] args)', 'static run()', 'void init()'], 1, 'Basics', "The JVM starts execution at public static void main(String[] args)."],
        ['What does System.out.println(7 / 2) print?', ['3.5', '3', '4', '3.0'], 1, 'Primitive types', "Dividing two ints performs integer division, which truncates to 3."],
        ['Which keyword prevents a variable from being reassigned?', ['static', 'final', 'const', 'private'], 1, 'Basics', "final makes a variable a constant after its first assignment."],
        ['Which are valid ways to declare an int array of size 5? (select all that apply)', ['int[] a = new int[5];', 'int a[] = new int[5];', 'int a = new int[5];', 'int[] a = {0,0,0,0,0};'], [0, 1, 3], 'Arrays', "int a = new int[5] is wrong because a must be declared as an array type."],
        ['A subclass inherits the public methods of its superclass.', ['True', 'False'], 0, 'Inheritance', "True. That's the point of inheritance: reuse without rewriting."],
        ['Which package contains ArrayList?', ['java.lang', 'java.util', 'java.io', 'java.net'], 1, 'Arrays', "import java.util.ArrayList;"],
    ],
];

function apply_seed_content(int $adminId): array
{
    $log = [];
    // 1. explanations for existing exam questions (never overwrite an admin's own text)
    $n = 0;
    foreach (EXPLANATIONS as $text => $ex) $n += q("UPDATE questions SET explanation=? WHERE question_text=? AND (explanation IS NULL OR explanation='')", [$ex, $text])->rowCount();
    $log[] = "explanations added: $n";

    // 2. Java course
    $java = java_course();
    if (!scalar("SELECT id FROM courses WHERE slug=?", [$java['meta']['slug']])) {
        $m = $java['meta'];
        $catId = scalar("SELECT id FROM categories WHERE slug='programming'") ?: null;
        q("INSERT INTO courses (title,slug,summary,description,syllabus,category_id,grade,subject,difficulty,estimated_hours,cover_theme,featured,status,created_by) VALUES (?,?,?,?,?,?,'',?,?,?,?,1,'published',?)",
            [$m['title'], $m['slug'], $m['summary'], $m['description'], $m['syllabus'], $catId, $m['subject'], $m['difficulty'], $m['hours'], $m['theme'], $adminId]);
        $cid = (int)db()->lastInsertId();
        foreach ($java['modules'] as $mi => [$mt, $lessons]) {
            q("INSERT INTO modules (course_id,title,sort_order) VALUES (?,?,?)", [$cid, $mt, $mi + 1]);
            $mid = (int)db()->lastInsertId();
            foreach ($lessons as $li => [$t, $d, $url, $secs, $req]) {
                q("INSERT INTO lessons (module_id,title,description,video_url,duration_seconds,required,sort_order) VALUES (?,?,?,?,?,?,?)", [$mid, $t, $d, $url, $secs, $req, $li + 1]);
            }
        }
        q("INSERT INTO exams (course_id,title,question_count,duration_minutes,max_attempts,passing_percentage) VALUES (?,?,15,20,3,60.00)", [$cid, $m['title'] . ' — Final Exam']);
        seed_questions($cid, $java['questions'], 'exam');
        $log[] = 'Java course created (id ' . $cid . ')';
    }

    // 3. practice pools (only for courses that have none yet)
    foreach (PRACTICE as $slug => $qs) {
        $cid = (int)scalar("SELECT id FROM courses WHERE slug=?", [$slug]);
        if ($cid && !scalar("SELECT 1 FROM questions WHERE course_id=? AND pool='practice'", [$cid])) {
            seed_questions($cid, $qs, 'practice');
            $log[] = "practice questions added to $slug";
        }
    }
    return $log;
}
