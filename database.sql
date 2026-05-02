CREATE TABLE quiz_questions(
id INT AUTO_INCREMENT PRIMARY KEY,
chapter_id INT,
question_no INT,
question TEXT,
option_a VARCHAR(255),
option_b VARCHAR(255),
option_c VARCHAR(255),
option_d VARCHAR(255),
answer CHAR(1)
);