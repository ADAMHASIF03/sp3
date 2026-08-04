# Graph Report - app  (2026-06-10)

## Corpus Check
- cluster-only mode — file stats not available

## Summary
- 438 nodes · 654 edges · 35 communities (14 shown, 21 thin omitted)
- Extraction: 93% EXTRACTED · 7% INFERRED · 0% AMBIGUOUS · INFERRED: 44 edges (avg confidence: 0.8)
- Token cost: 0 input · 0 output

## Community Hubs (Navigation)
- [[_COMMUNITY_Community 0|Community 0]]
- [[_COMMUNITY_Community 1|Community 1]]
- [[_COMMUNITY_Community 2|Community 2]]
- [[_COMMUNITY_Community 3|Community 3]]
- [[_COMMUNITY_Community 4|Community 4]]
- [[_COMMUNITY_Community 5|Community 5]]
- [[_COMMUNITY_Community 6|Community 6]]
- [[_COMMUNITY_Community 7|Community 7]]
- [[_COMMUNITY_Community 8|Community 8]]
- [[_COMMUNITY_Community 9|Community 9]]
- [[_COMMUNITY_Community 10|Community 10]]
- [[_COMMUNITY_Community 11|Community 11]]
- [[_COMMUNITY_Community 12|Community 12]]
- [[_COMMUNITY_Community 13|Community 13]]
- [[_COMMUNITY_Community 14|Community 14]]
- [[_COMMUNITY_Community 15|Community 15]]
- [[_COMMUNITY_Community 16|Community 16]]
- [[_COMMUNITY_Community 17|Community 17]]
- [[_COMMUNITY_Community 18|Community 18]]
- [[_COMMUNITY_Community 19|Community 19]]
- [[_COMMUNITY_Community 20|Community 20]]
- [[_COMMUNITY_Community 21|Community 21]]
- [[_COMMUNITY_Community 22|Community 22]]
- [[_COMMUNITY_Community 23|Community 23]]
- [[_COMMUNITY_Community 24|Community 24]]
- [[_COMMUNITY_Community 25|Community 25]]
- [[_COMMUNITY_Community 26|Community 26]]
- [[_COMMUNITY_Community 27|Community 27]]
- [[_COMMUNITY_Community 28|Community 28]]
- [[_COMMUNITY_Community 29|Community 29]]
- [[_COMMUNITY_Community 30|Community 30]]
- [[_COMMUNITY_Community 31|Community 31]]
- [[_COMMUNITY_Community 32|Community 32]]
- [[_COMMUNITY_Community 33|Community 33]]
- [[_COMMUNITY_Community 34|Community 34]]

## God Nodes (most connected - your core abstractions)
1. `ReportList` - 20 edges
2. `Evaluate` - 19 edges
3. `StudentList` - 17 edges
4. `LecturerList` - 16 edges
5. `EditLecturer` - 14 edges
6. `ViewReport` - 14 edges
7. `SubjectScore` - 14 edges
8. `LecturerInvitation` - 14 edges
9. `StudentInvitation` - 14 edges
10. `CourseList` - 13 edges

## Surprising Connections (you probably didn't know these)
- `LecturerRegistrationController` --inherits--> `Controller`  [EXTRACTED]
  Http/Controllers/LecturerRegistrationController.php → Http/Controllers/Controller.php
- `StudentRegistrationController` --inherits--> `Controller`  [EXTRACTED]
  Http/Controllers/StudentRegistrationController.php → Http/Controllers/Controller.php
- `LoginController` --inherits--> `Controller`  [EXTRACTED]
  Http/Controllers/Auth/LoginController.php → Http/Controllers/Controller.php
- `VerifyEmailController` --inherits--> `Controller`  [EXTRACTED]
  Http/Controllers/Auth/VerifyEmailController.php → Http/Controllers/Controller.php
- `EvaluationReportController` --inherits--> `Controller`  [EXTRACTED]
  Http/Controllers/EvaluationReportController.php → Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (35 total, 21 thin omitted)

### Community 0 - "Community 0"
Cohesion: 0.06
Nodes (14): Model, Course, BelongsTo, HasMany, Courses_Enrollment, BelongsTo, Faculty, HasMany (+6 more)

### Community 1 - "Community 1"
Cohesion: 0.06
Nodes (4): LecturerList, Evaluate, StudentDashboard, StudentList

### Community 2 - "Community 2"
Cohesion: 0.07
Nodes (4): EditLecturer, Collection, BelongsTo, SubjectList

### Community 3 - "Community 3"
Cohesion: 0.08
Nodes (5): CourseList, FacultyList, SemesterList, EvaluateList, WithPagination

### Community 4 - "Community 4"
Cohesion: 0.10
Nodes (6): AdminDashboard, StudentRegistrationController, Request, BelongsTo, StudentInvitation, AddStudent

### Community 5 - "Community 5"
Cohesion: 0.11
Nodes (6): LecturerRegistrationController, Request, AddLecturer, LecturerInvitation, BelongsTo, WithFileUploads

### Community 7 - "Community 7"
Cohesion: 0.16
Nodes (8): LoginController, VerifyEmailController, Controller, EvaluationReportController, EmailVerificationRequest, Request, Request, RedirectResponse

### Community 10 - "Community 10"
Cohesion: 0.22
Nodes (6): ConfirmPassword, ForgotPassword, Register, ResetPassword, Component, Appearance

### Community 11 - "Community 11"
Cohesion: 0.21
Nodes (5): Authenticatable, HasFactory, HasOne, User, Notifiable

### Community 14 - "Community 14"
Cohesion: 0.25
Nodes (3): BelongsTo, HasMany, Student

### Community 15 - "Community 15"
Cohesion: 0.36
Nodes (3): Lecturer, BelongsTo, HasMany

### Community 16 - "Community 16"
Cohesion: 0.53
Nodes (4): Closure, Request, Response, AdminMiddleware

### Community 17 - "Community 17"
Cohesion: 0.53
Nodes (4): Closure, Request, Response, LectureMiddleware

### Community 18 - "Community 18"
Cohesion: 0.53
Nodes (4): Closure, Request, Response, StudentMiddleware

## Knowledge Gaps
- **21 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `LecturerInvitation` connect `Community 5` to `Community 0`, `Community 4`?**
  _High betweenness centrality (0.081) - this node is a cross-community bridge._
- **Why does `StudentInvitation` connect `Community 4` to `Community 0`?**
  _High betweenness centrality (0.081) - this node is a cross-community bridge._
- **Why does `Controller` connect `Community 7` to `Community 4`, `Community 5`?**
  _High betweenness centrality (0.068) - this node is a cross-community bridge._
- **Are the 12 inferred relationships involving `Evaluate` (e.g. with `.canDelete()` and `.getEvaluationCount()`) actually correct?**
  _`Evaluate` has 12 INFERRED edges - model-reasoned connections that need verification._
- **Should `Community 0` be split into smaller, more focused modules?**
  _Cohesion score 0.06236786469344609 - nodes in this community are weakly interconnected._
- **Should `Community 1` be split into smaller, more focused modules?**
  _Cohesion score 0.0627177700348432 - nodes in this community are weakly interconnected._
- **Should `Community 2` be split into smaller, more focused modules?**
  _Cohesion score 0.07422402159244265 - nodes in this community are weakly interconnected._