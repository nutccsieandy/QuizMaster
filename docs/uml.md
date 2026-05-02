# UML 設計文件

## 1. Use Case Diagram
```plantuml
@startuml
left to right direction
actor 學生 as Student
actor 管理員 as Admin
rectangle Python學習測驗系統 {
  Student --> (註冊帳號)
  Student --> (登入前台)
  Student --> (瀏覽課程章節)
  Student --> (進行選擇題測驗)
  Student --> (查詢成績)
  Student --> (登出)

  Admin --> (登入後台)
  Admin --> (匯入題庫CSV)
  Admin --> (新增題目)
  Admin --> (編輯題目)
  Admin --> (停用或刪除題目)
  Admin --> (管理會員成績)
  Admin --> (登出)
}
@enduml
```

## 2. Class Diagram
```plantuml
@startuml
class User {
  +AC: string
  +PW: string
  +ROLE: string
  +CN: int
  +VA: int
  +DC: int
  +LP: int
  +FC: int
  +AZ: int
  +SU: int
}

class QuizQuestion {
  +id: int
  +chapter_id: int
  +question_no: int
  +question: text
  +option_a: string
  +option_b: string
  +option_c: string
  +option_d: string
  +answer: char
  +active: bool
}

class QuizAttempt {
  +id: int
  +account: string
  +chapter_id: int
  +score: int
  +total: int
  +taken_at: datetime
}

class AuthService {
  +require_login()
  +require_admin()
  +current_user()
}

class QuizService {
  +import_question_bank_csv()
  +quiz_questions()
  +grade_choice_quiz()
  +save_quiz_score()
}

User "1" -- "0..*" QuizAttempt
QuizQuestion "1..*" -- "1" QuizService
AuthService ..> User
QuizService ..> QuizQuestion
QuizService ..> QuizAttempt
@enduml
```

## 3. Activity Diagram：前台作答流程
```plantuml
@startuml
start
:學生登入;
:進入章節頁;
if (該章是否有啟用題目?) then (有)
  :顯示選擇題;
  :學生選擇 A/B/C/D;
  :送出答案;
  :系統比對正確答案;
  :計算分數;
  :更新 user 章節分數;
  :新增 quiz_attempts 作答紀錄;
  :顯示得分;
else (沒有)
  :顯示尚未建立題目;
endif
stop
@enduml
```

## 4. Activity Diagram：後台匯入題庫
```plantuml
@startuml
start
:管理員登入後台;
:進入題庫管理;
:上傳單一 CSV;
:系統檢查標題欄位;
if (欄位正確?) then (是)
  :逐列檢查章節、題號、題目、選項、答案;
  if (資料正確?) then (是)
    :新增或更新題目;
    :顯示成功筆數;
  else (否)
    :顯示錯誤行數與原因;
  endif
else (否)
  :顯示缺少欄位;
endif
stop
@enduml
```

## 5. Sequence Diagram：測驗批改
```plantuml
@startuml
actor 學生
participant "chX.php" as Page
participant "QuizService" as Service
participant "quiz_questions" as Questions
participant "user" as User
participant "quiz_attempts" as Attempts

學生 -> Page: 送出測驗答案
Page -> Service: grade_choice_quiz(chapter_id, answers)
Service -> Questions: 查詢啟用題目與正確答案
Questions --> Service: 題目與答案
Service --> Page: score, total
Page -> Service: save_quiz_score(account, chapter_id, score, total)
Service -> User: 更新章節分數
Service -> Attempts: 新增作答紀錄
Page --> 學生: 顯示得分
@enduml
```

## 6. ERD
```plantuml
@startuml
entity "user" as user {
  * AC : varchar(50) <<PK>>
  --
  PW : varchar(255)
  ROLE : varchar(20)
  CN : int
  VA : int
  DC : int
  LP : int
  FC : int
  AZ : int
  SU : int
}

entity "quiz_questions" as qq {
  * id : int <<PK>>
  --
  chapter_id : int
  question_no : int
  question : text
  option_a : varchar(255)
  option_b : varchar(255)
  option_c : varchar(255)
  option_d : varchar(255)
  answer : char(1)
  active : tinyint
  created_at : timestamp
  updated_at : timestamp
}

entity "quiz_attempts" as qa {
  * id : int <<PK>>
  --
  account : varchar(50) <<FK>>
  chapter_id : int
  score : int
  total : int
  taken_at : timestamp
}

user ||--o{ qa : has
@enduml
```
