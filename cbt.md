# Lumix CBT — School Computer-Based Testing System Roadmap

> **Living Roadmap Document** — Updated as each stage is completed and approved.
> **Current Status:** All 11 Stages Completed — Production-ready School CBT System verified end-to-end.

---

## Stage Progress Tracker

| Stage | Title | Status | Dependencies |
| --- | --- | --- | --- |
| Stage 1 | Existing Project Audit and Architecture Planning | Completed | None |
| Stage 2 | Academic Configuration | Completed | Stage 1 |
| Stage 3 | Subject Management | Completed | Stage 2 |
| Stage 4 | Student Records and Academic Enrollments | Completed | Stages 2, 3 |
| Stage 5 | Assessment Foundation (Tests & Examinations) | Completed | Stages 2, 3 |
| Stage 6 | Question and Answer Option Management | Completed | Stage 5 |
| Stage 7 | Assessment Publishing, Eligibility, and Access Control | Completed | Stages 4, 5, 6 |
| Stage 8 | Student CBT Interface (React + Inertia.js) | Completed | Stage 7 |
| Stage 9 | Assessment Submission, Timer Integrity, and Automatic Scoring | Completed | Stage 8 |
| Stage 10 | Result Management, Filtering, and Reporting | Completed | Stages 4, 5, 9 |
| Stage 11 | Testing, Security Hardening, and Final Improvements | Completed | Stages 2–10 |

---

## 1. Existing Project Audit

### 1.1 Installed Technology Stack

- **Backend:** Laravel `13.49.0` on PHP `8.5.0`, SQLite (`DB_CONNECTION=sqlite`, in-memory SQLite for Pest tests).
- **Admin Panel:** Filament `v5.12.7` (`App\Providers\Filament\AdminPanelProvider` registered at `/admin`, backed by `User` model).
- **Student Frontend:** Inertia.js `v3.8.0` (`inertiajs/inertia-laravel`), `@inertiajs/react` `v3.12.0`, `@inertiajs/vite` `v3.12.0`, React `19.3.1`, Tailwind CSS `v4.0`, Vite `8.0`.
- **Testing & Formatting:** Pest `v5.3.7`, Laravel Pint `v1.32.3`.
- **Existing Non-Filament Web Routes:** Blade pages at `/` (`home`), `/login`, `/dashboard`, and `POST /logout` backed by `LoginController` and `DashboardController` (16 passing Pest tests).

### 1.2 Audit of Existing Models, Migrations, and Factories

| Existing Model / Table | Current Columns & Relationships | Reusable? | Gaps / Required Modifications |
| --- | --- | --- | --- |
| `User` (`users`) | `name`, `email`, `password` (hashed cast). Powers `/admin` Filament auth and existing web auth. | **Reuse as-is** | None required for MVP admin access (role/permission expansion optional later). |
| `Student` (`students`) | `fullname`. `hasMany`: `results`, `attempts`, `accessCode`. | **Reuse & Extend** | Needs `admission_number` (unique), `status`, and session-scoped `enrollments()` relationship (`StudentEnrollment`). No student password/guard needed because student entry is **access-code-only**. Keep existing `accessCode()` intact for backward compatibility (optionally add `accessCodes()` alias). |
| `Cbt` (`cbts`) | `title`, `duration`, `total_questions`, `total_marks` (int), `status` (default `'active'`). `hasMany`: `questions`, `accessCode`, `attempts`, `results`. | **Reuse & Extend** | Core unified **Assessment** model for both Tests and Examinations. Needs FKs: `assessment_type_id`, `academic_session_id`, `term_id`, `subject_id`, `school_class_id`, `class_arm_id` (nullable). Needs `instructions`, `starts_at`, `ends_at`, `shuffle_questions`, `shuffle_options`, `max_attempts`, `show_result_immediately`. Upgrade `total_marks` to `decimal(8, 2)` (supports both integer and fractional marks). Default `status` changes from `'active'` to `'draft'` with a PHP Enum. |
| `Question` (`questions`) | `cbt_id` (FK cascade), `question` (text), `type` (default `'mcq'`), `mark` (unsigned int). `belongsTo`: `cbt`; `hasMany`: `options`. | **Reuse & Extend** | `type` exists in DB but is missing from `$fillable`. Upgrade `mark` to `decimal(8, 2)` (supports whole and decimal marks like `0.5`, `1.5`, `2`). Add `image_path` (nullable), `position` (nullable int for ordering), and optional `explanation` (nullable text). |
| `Option` (`options`) | `question_id`, `option_text` (text), `is_correct` (boolean cast). `belongsTo`: `question`. | **Reuse & Harden** | Fix existing migration to add foreign key constraint (`->constrained()->cascadeOnDelete()`) on `question_id`. Add `position` (tinyint) and optional `image_path` (nullable). |
| `AccessCode` (`access_codes`) | `cbt_id` (FK), `student_id` (FK), `code`, `status` (default `'active'`). Unique `['cbt_id', 'student_id']`. | **Reuse & Extend** | Primary student entry credential (**access-code-only** flow). Add unique index on `code`, `used_at`, `expires_at`, `AccessCodeStatus` enum, and `attempt()` (`hasOne`) relationship. |
| `Attempt` (`attempts`) | `cbt_id` (FK), `student_id` (FK), `access_code_id` (FK), `status` (default `'inprogress'`). `belongsTo`: `student`, `cbt`; `hasMany`: `answers`. | **Reuse & Extend** | Keeps `access_code_id` FK (every attempt is authorized by a student's `AccessCode`). Add `started_at`, `expires_at` (server-enforced deadline), `submitted_at`, `question_order` (JSON for consistent resume), `ip_address`, `user_agent`. Add `accessCode()` and `result()` relationships on model. |
| `Answer` (`answers`) | `attempt_id`, `question_id`, `option_id`. Unique `['attempt_id', 'question_id']`. `belongsTo`: `attempt`, `question`, `option`. | **Reuse & Harden** | Fix existing migration to add foreign key constraints on `attempt_id`, `question_id`, and `option_id`. Make `option_id` nullable (allows clearing a choice or flagging before answering), add `is_flagged` (boolean) and `answered_at` (timestamp). |
| `Result` (`results`) | `cbt_id` (FK), `student_id` (FK), `attempt_id` (FK), `score` (unsigned int), `finalized_at`. `belongsTo`: `student`, `cbt`, `attempt`. | **Reuse & Extend** | Fix existing migration timestamp order so `attempts` runs before `results`. Upgrade `score` to `decimal(8, 2)`. Add `unique('attempt_id')` to prevent duplicate results, plus `class_arm_id` (nullable FK snapshot of student's arm at test time), `total_marks` (`decimal(8, 2)` snapshot), `percentage`, `total_questions`, `correct_answers`, `wrong_answers`, `unanswered`. |

### 1.3 Existing Issues Discovered During Audit

1. **Migration Ordering Defect:** `create_results_table` references `attempts` even though its timestamp is earlier than `create_attempts_table`. **Confirmed:** We will fix the existing migration timestamp order directly so `migrate:fresh` succeeds cleanly on SQLite, MySQL, and PostgreSQL.
2. **Missing Foreign Key Constraints:** `options.question_id` and `answers.{attempt_id, question_id, option_id}` lack `->constrained()->cascadeOnDelete()`, risking orphaned records. **Confirmed:** We will fix these directly in the existing migrations.
3. **Mark Precision:** `cbts.total_marks`, `questions.mark`, and `results.score` are `unsignedInteger`. **Confirmed:** Upgrade to `decimal(8, 2)` to support both integer (`1`, `2`) and fractional (`0.5`, `1.5`) marks.
4. **No Academic Structure:** Sessions, terms, sections (JSS/SSS), class levels, class arms, progression paths, subject categories, subjects, and student enrollments do not exist yet.
5. **No Duplicate-Submission / Timer Enforcement Columns:** `attempts` lacks `started_at`, `expires_at`, and `submitted_at`; `results` lacks `unique('attempt_id')`.
6. **Retiring `version-1` Blade Admin Pages:** **Confirmed:** `/` will transition to the React/Inertia Student CBT entry portal (access-code-only), and `/admin` (Filament) will serve administrators exclusively (retiring the temporary `version-1` Blade `/login` and `/dashboard` routes in Stage 7/8).

---

## 2. Proposed System Architecture

### 2.1 Dual-Interface Single-App Architecture

```text
                         ┌─────────────────────────────────────────┐
                         │         Laravel 13 Application          │
                         │  (Models, Enums, Services, Policies)    │
                         └───────────┬─────────────────┬───────────┘
                                     │                 │
                   ┌─────────────────▼───┐       ┌─────▼───────────────────┐
                   │   Filament v5       │       │  Inertia.js v3 + React  │
                   │   Admin Panel       │       │  Student CBT Portal     │
                   │   (/admin/*)        │       │  (/ & /cbt/*)           │
                   │                     │       │                         │
                   │ • Academic setup    │       │ • Access-code entry (/) │
                   │ • Subjects & classes│       │ • Instructions screen   │
                   │ • Students & promos │       │ • Exam runner & timer   │
                   │ • CBTs & Questions  │       │ • Autosave & flagging   │
                   │ • Access codes      │       │ • Resume on refresh     │
                   │ • Live monitoring   │       │ • Submission summary    │
                   │ • Results & exports │       │                         │
                   └─────────────────────┘       └─────────────────────────┘
```

- **Shared Domain Layer (`app/Models`, `app/Enums`, `app/Services`, `app/Policies`):** All academic rules, eligibility checks, access-code verification, timer calculations, answer persistence, and automatic scoring live in clean Laravel classes—never duplicated inside Filament pages or React components.
- **Admin Panel (`app/Filament`):** Uses Filament v5 Resources, RelationManagers, Actions, and Widgets authenticated via the default `web` guard (`User` model) at `/admin`.
- **Student Portal (`resources/js/Pages`, `app/Http/Controllers/Student`):** Uses React 19 + Inertia.js v3 mounted at `/` (access-code entry) and `/cbt/*` (instructions, exam runner, submission). Access is **access-code-only**: entering a valid `AccessCode` establishes a scoped CBT session (`cbt_access_code_id` / `cbt_student_id` in Laravel session) isolated from Filament admin auth (`User`).

### 2.2 Shared Assessment Engine (Tests & Examinations)

Rather than duplicating tables or engines for Tests and Examinations:

- **`assessment_types` table** defines configurable assessment types:
  - `id`, `name` (e.g., `CA 1`, `CA 2`, `CA 3`, `Topic Test`, `First Term Examination`), `slug`, `category` (`test` | `examination` via `App\Enums\AssessmentCategory`), `default_max_score`, `is_active`.
  - Future categories (e.g., `mock`, `placement`, `practice`) can be added without redesigning any assessment, question, attempt, or result tables.
- **`cbts` table** (existing `Cbt` model) serves as the single Assessment entity for every Test and Examination, referencing `assessment_type_id`, `academic_session_id`, `term_id`, `subject_id`, `school_class_id`, and nullable `class_arm_id`.
- **Shared Engine Tables:** `questions`, `options`, `access_codes`, `attempts`, `answers`, and `results` work identically for both Tests and Examinations.
- **Result Separation:** Reporting queries filter via `cbt.assessmentType.category` (`test` vs `examination`) or specific `assessment_type_id` (e.g. `CA 1`), guaranteeing test scores and examination scores are never accidentally mixed.

### 2.3 Academic Structure (JSS, SSS, Classes, Arms, Progression, Subjects)

- **Temporal Hierarchy:** `AcademicSession` (e.g., `2026/2027`, single active flag) `hasMany` `Term` (First/Second/Third Term, single active flag within active session).
- **Structural Hierarchy:**
  - `SchoolSection` (`JSS`, `SSS` — configurable, not hardcoded) `hasMany` `SchoolClass` (`JSS 1`, `JSS 2`, `JSS 3`, `SSS 1`, `SSS 2`, `SSS 3`).
  - `SchoolClass` `hasMany` `ClassArm` (`A`, `B`, `C` → rendered as `JSS 1A`, `JSS 1B`, `SSS 1A`).
  - **Configurable Class Progression:** `school_classes.next_class_id` (nullable self-referencing FK) + `is_terminal` (boolean). For example: `JSS 1 → JSS 2 → JSS 3 → SSS 1 → SSS 2 → SSS 3 (terminal)`. Administrators configure or adjust progression paths in Filament without code changes.
- **Deduplicated Subject Management:**
  - `SubjectCategory` (`Science`, `Arts`, `Commercial` — admin-configured, never hardcoded).
  - `Subject` exists **once** per subject (`Mathematics`, `Physics`, `Economics`) with `is_general` (boolean).
  - `subject_category_subject` pivot allows a specialized subject (e.g., `Economics`) to belong to one or more categories (`Commercial`, `Arts`) without duplicating the subject record.
  - `class_subject` pivot (`school_class_id`, `subject_id`, `is_compulsory`) maps which subjects are offered in which classes (e.g., `Mathematics` offered in JSS 1–SSS 3, `Physics` offered in SSS 1–SSS 3).
- **Session-Scoped Student Enrollment:**
  - `student_enrollments` (`student_id`, `academic_session_id`, `school_class_id`, `class_arm_id`, `subject_category_id` nullable, `status`) tracks which class, arm, and optional SSS track a student belongs to in each academic session (`unique(['student_id', 'academic_session_id'])`).
  - Preserves historical accuracy: when a student promotes from `JSS 1A` (2025/2026) to `JSS 2B` (2026/2027), all 2025/2026 assessment results remain accurately tied to `JSS 1A`.

### 2.4 Assessment Lifecycle

```text
  Draft ──► Published ──► Active ──► Completed ──► Closed
    │           │            │           ▲
    └───────────┴────────────┴───────────┘ (Admin can close/archive when needed)
```

| Status | Meaning | Student Visibility | Student Can Start? | Editable Questions? |
| --- | --- | --- | --- | --- |
| `draft` | Under preparation by admin | Hidden | No | Yes |
| `published` | Scheduled / announced to eligible students | Visible (with instructions & schedule) | Only once window opens & status is `active` | Limited (guarded) |
| `active` | Currently open for student attempts | Visible | Yes (within `starts_at`–`ends_at` & authorized) | Locked (protects fairness) |
| `completed` | Sitting window ended; results ready/finalized | Visible in history | No | Locked |
| `closed` | Archived / locked from further changes | Read-only archive | No | Locked |

### 2.5 Proposed Database ER Overview

```mermaid
erDiagram
    academic_sessions ||--o{ terms : has
    academic_sessions ||--o{ student_enrollments : tracks
    academic_sessions ||--o{ cbts : scopes
    terms ||--o{ cbts : scopes

    school_sections ||--o{ school_classes : contains
    school_classes ||--o{ school_classes : "next_class_id (progression)"
    school_classes ||--o{ class_arms : divides_into
    school_classes ||--o{ class_subject : offers
    school_classes ||--o{ student_enrollments : assigns
    school_classes ||--o{ cbts : targets

    class_arms ||--o{ student_enrollments : places
    class_arms ||--o{ cbts : "optional arm target"
    class_arms ||--o{ results : "arm snapshot"

    subject_categories ||--o{ subject_category_subject : classifies
    subject_categories ||--o{ student_enrollments : "optional SSS track"
    subjects ||--o{ subject_category_subject : belongs_to
    subjects ||--o{ class_subject : offered_in
    subjects ||--o{ cbts : evaluates

    assessment_types ||--o{ cbts : categorizes

    students ||--o{ student_enrollments : has
    students ||--o{ access_codes : receives
    students ||--o{ attempts : takes
    students ||--o{ results : earns

    cbts ||--o{ questions : contains
    cbts ||--o{ access_codes : issues
    cbts ||--o{ attempts : records
    cbts ||--o{ results : produces

    questions ||--o{ options : has
    questions ||--o{ answers : answered_by

    access_codes ||--o| attempts : authorizes
    attempts ||--o{ answers : stores
    attempts ||--o| results : yields
    options ||--o{ answers : selected_in
```

---

## 3. Detailed Development Stages

---

### Stage 1: Existing Project Audit and Architecture Planning

#### 1. Stage Title
Existing Project Audit and Architecture Planning

#### 2. Objective
Inspect the existing Laravel 13 codebase, database schema, models, factories, and tests; identify reusable assets and schema gaps; design a unified, maintainable architecture for both Tests and Examinations; and produce `cbt.md` as the master roadmap.

#### 3. Requirements
- Audit all existing models, migrations, factories, routes, views, and tests.
- Identify reusable models (`User`, `Student`, `Cbt`, `Question`, `Option`, `AccessCode`, `Attempt`, `Answer`, `Result`) and avoid duplicate tables.
- Identify schema defects (migration order bug on `results`, missing FK constraints on `options`/`answers`, non-nullable `attempts.access_code_id`).
- Design the academic hierarchy, subject classification, shared assessment engine, student CBT lifecycle, and result reporting model.
- Document every stage in `cbt.md`.

#### 4. Database Changes
- **Models to create:** None (planning stage only).
- **Models to modify:** None.
- **Migrations required:** None.
- **Relationships required:** Documented in Section 2.5 above.
- **Existing database structures to reuse:** All 9 existing models/tables identified and mapped.

#### 5. Backend Implementation
- None (no application code modified in Stage 1).

#### 6. Admin Interface
- None (existing Filament v5 panel at `/admin` verified ready).

#### 7. Student Interface
- None (existing Inertia v3 + React 19 + Vite 8 setup verified ready).

#### 8. Testing
- Baseline check: existing Pest test suite passes (`16 passed, 55 assertions`).

#### 9. Completion Criteria
- Complete audit of existing project documented.
- `cbt.md` created in project root covering all stages with every required subsection.
- Architecture decisions and open clarification questions presented to the user and approved before starting Stage 2.

#### 10. Dependencies
- None.

---

### Stage 2: Academic Configuration

#### 1. Stage Title
Academic Configuration

#### 2. Objective
Build the school's foundational academic calendar and class hierarchy—academic sessions, terms, school sections (JSS/SSS), class levels, class arms, and configurable class progression paths—managed through Filament.

#### 3. Requirements
- Create and manage Academic Sessions (e.g., `2026/2027`) with exactly one active session at a time.
- Create and manage Terms (`First Term`, `Second Term`, `Third Term`) belonging to a session, with at most one active term (within the active session).
- Create and manage School Sections dynamically (e.g., `JSS`, `SSS`).
- Create and manage Class Levels (`JSS 1`–`SSS 3`) under sections, distinctly separated from Class Arms (`A`, `B`, `C` → `JSS 1A`, etc.).
- Configure Class Progression Paths (`next_class_id` + `is_terminal`) dynamically, with validation preventing self-loops or circular progression chains.
- Provide a clean Filament admin workflow for configuring all academic structures.

#### 4. Database Changes
- **Models to create:**
  - `App\Models\AcademicSession`
  - `App\Models\Term`
  - `App\Models\SchoolSection`
  - `App\Models\SchoolClass`
  - `App\Models\ClassArm`
- **Models to modify:** None.
- **Migrations required:**
  - `create_academic_sessions_table` (`id`, `name` unique, `starts_at`, `ends_at`, `is_active` default `false`, `timestamps`)
  - `create_terms_table` (`id`, `academic_session_id` FK cascade, `name`, `order` tinyint, `starts_at`, `ends_at`, `is_active` default `false`, `timestamps`; unique `['academic_session_id', 'name']`)
  - `create_school_sections_table` (`id`, `name` unique, `code` unique, `order` tinyint, `timestamps`)
  - `create_school_classes_table` (`id`, `school_section_id` FK, `name` unique, `level_order` tinyint, `next_class_id` nullable self-FK `nullOnDelete`, `is_terminal` default `false`, `timestamps`)
  - `create_class_arms_table` (`id`, `school_class_id` FK cascade, `name`, `is_active` default `true`, `timestamps`; unique `['school_class_id', 'name']`)
- **Relationships required:**
  - `AcademicSession` `hasMany` `Term` (+ `scopeActive()`)
  - `Term` `belongsTo` `AcademicSession` (+ `scopeActive()`)
  - `SchoolSection` `hasMany` `SchoolClass`
  - `SchoolClass` `belongsTo` `SchoolSection`, `hasMany` `ClassArm`, `belongsTo` `nextClass` (`SchoolClass`), `hasMany` `previousClasses` (`SchoolClass`)
  - `ClassArm` `belongsTo` `SchoolClass` (+ computed `full_name` attribute, e.g. `"JSS 1A"`)
- **Existing database structures to reuse:** `User` (Filament admin access).

#### 5. Backend Implementation
- **Services / Actions (only where business rules apply):**
  - `AcademicCalendarService` (or model-level transactional methods): ensures activating a session deactivates all others, and activating a term activates its parent session and deactivates other terms.
  - Validation rule / service check preventing circular `next_class_id` chains (e.g. `JSS 1 → JSS 2 → JSS 1`) and rejecting `next_class_id` when `is_terminal = true`.
- **Factories & Seeders:** Factories for all 5 models + an optional `AcademicStructureSeeder` for standard JSS 1–SSS 3 setup.

#### 6. Admin Interface
- Filament navigation group: **Academic Setup**.
- **Resources:**
  - `AcademicSessionResource` (with `TermsRelationManager`, "Set Active" table action, active badge).
  - `SchoolSectionResource` (sections list, code, ordering).
  - `SchoolClassResource` (section selector, `level_order`, `next_class_id` progression selector, `is_terminal` toggle, `ClassArmsRelationManager` for managing arms inline).
  - `ClassArmResource` (optional standalone list/filter by class and section, or managed primarily via `SchoolClassResource` + quick list).
- **Widget:** Small overview stat/callout showing the currently active Academic Session and Term.

#### 7. Student Interface
- None in this stage.

#### 8. Testing
- **Automated (Pest):**
  - Only one `AcademicSession` and one `Term` can be active simultaneously.
  - `SchoolClass` progression chain resolves `JSS 1 → JSS 2 → ... → SSS 3` and rejects self-reference or cycles.
  - Unique constraints on term per session and arm per class.
  - Filament resource CRUD tests (create/edit/list sessions, terms, sections, classes, arms).
- **Manual:** Configure a full JSS 1–SSS 3 progression path with arms and verify active session/term switching in `/admin`.

#### 9. Completion Criteria
- Admin can dynamically create sessions, terms, sections, classes, class arms, and progression paths in Filament.
- Active session and active term are uniquely enforced and queryable.
- All Stage 2 Pest tests pass.

#### 10. Dependencies
- Stage 1.

---

### Stage 3: Subject Management

#### 1. Stage Title
Subject Management

#### 2. Objective
Allow administrators to configure subject categories (e.g., Science, Arts, Commercial), create deduplicated subjects (general or categorized), and assign subjects to appropriate classes without duplicating subject records.

#### 3. Requirements
- Create and manage configurable Subject Categories (not hardcoded).
- Create and manage Subjects with `name`, optional `code`, `is_general` flag, and active status.
- Link non-general subjects to one or more Subject Categories (supporting subjects shared across tracks, e.g., Economics in Commercial and Arts).
- Assign subjects to one or more `SchoolClass` levels (with optional `is_compulsory` flag) so the same `Mathematics` record is reused across JSS 1–SSS 3.
- Query all subjects available to a given `SchoolClass` and optional `SubjectCategory`.

#### 4. Database Changes
- **Models to create:**
  - `App\Models\SubjectCategory`
  - `App\Models\Subject`
- **Models to modify:**
  - `App\Models\SchoolClass` (add `subjects()` `BelongsToMany` relationship).
- **Migrations required:**
  - `create_subject_categories_table` (`id`, `name` unique, `slug` unique, `description` nullable, `timestamps`)
  - `create_subjects_table` (`id`, `name` unique, `code` nullable unique, `is_general` default `false`, `is_active` default `true`, `timestamps`)
  - `create_subject_category_subject_table` (`id`, `subject_id` FK cascade, `subject_category_id` FK cascade, `timestamps`; unique `['subject_id', 'subject_category_id']`)
  - `create_class_subject_table` (`id`, `school_class_id` FK cascade, `subject_id` FK cascade, `is_compulsory` default `true`, `timestamps`; unique `['school_class_id', 'subject_id']`)
- **Relationships required:**
  - `SubjectCategory` `belongsToMany` `Subject`
  - `Subject` `belongsToMany` `SubjectCategory`, `belongsToMany` `SchoolClass` (with `is_compulsory` pivot)
  - `SchoolClass` `belongsToMany` `Subject` (with `is_compulsory` pivot)
- **Existing database structures to reuse:** `SchoolClass` from Stage 2.

#### 5. Backend Implementation
- **Query Scopes / Helper Method on `Subject` or `SchoolClass`:**
  - `Subject::availableFor(SchoolClass $class, ?SubjectCategory $category = null)` returning general subjects assigned to `$class` plus category-matched subjects assigned to `$class`.
- **Validation:** Prevent marking a subject as both `is_general = true` and attaching specialized categories (or clear categories automatically when `is_general` is toggled on).
- **Factories:** `SubjectCategoryFactory`, `SubjectFactory`.

#### 6. Admin Interface
- Filament navigation group: **Academic Setup**.
- **Resources:**
  - `SubjectCategoryResource` (CRUD for categories with subject count).
  - `SubjectResource` (name, code, `is_general` toggle, conditional `categories` multi-select hidden when `is_general` is true, `schoolClasses` assignment multi-select or `SchoolClassesRelationManager`, filter by general vs category and by class).
- **RelationManager on `SchoolClassResource`:** `SubjectsRelationManager` allowing admins to attach/detach subjects and toggle `is_compulsory` per class.

#### 7. Student Interface
- None in this stage.

#### 8. Testing
- **Automated (Pest):**
  - Single `Subject` record can be attached to multiple `SchoolClass` records without duplication.
  - `availableFor($class, $category)` returns general subjects for all students in the class and only matching specialized subjects for a student's category.
  - Filament CRUD tests for `SubjectCategoryResource` and `SubjectResource`.
- **Manual:** Create Mathematics (General), Physics (Science), Literature (Arts), Economics (Commercial + Arts), assign to classes, and verify class subject filtering.

#### 9. Completion Criteria
- Subject categories and subjects are fully dynamic and deduplicated.
- Subjects cleanly map to classes and categories.
- All Stage 3 Pest tests pass.

#### 10. Dependencies
- Stage 2.

---

### Stage 4: Student Records and Academic Enrollments

#### 1. Stage Title
Student Records and Academic Enrollments

#### 2. Objective
Extend the existing `Student` model so students have unique identifiers, session-scoped class/arm/category enrollments, and support for class progression across academic sessions without losing historical records.

#### 3. Requirements
- Extend existing `students` table rather than creating a second student model.
- Assign each student a unique `admission_number` and `status` (`active`, `graduated`, `transferred`, `inactive`).
- Track a student's class level, class arm, and optional subject category per academic session via `student_enrollments`.
- Support promoting eligible students from one academic session to the next using the configured `SchoolClass.next_class_id` progression path (marking terminal class students as graduated).
- Support optional per-student elective subject overrides if needed.

#### 4. Database Changes
- **Models to create:**
  - `App\Models\StudentEnrollment`
- **Models to modify:**
  - `App\Models\Student`: add `admission_number`, `status`, `enrollments()`, `currentEnrollment()`, and keep existing `results()`, `attempts()`, `accessCode()` relationships intact.
  - `App\Models\ClassArm`: add `enrollments()` relationship.
- **Migrations required:**
  - `add_academic_fields_to_students_table` (`admission_number` unique string, `status` default `'active'`)
  - `create_student_enrollments_table` (`id`, `student_id` FK cascade, `academic_session_id` FK cascade, `school_class_id` FK, `class_arm_id` FK, `subject_category_id` nullable FK `nullOnDelete`, `status` default `'active'`, `timestamps`; unique `['student_id', 'academic_session_id']`)
- **Relationships required:**
  - `Student` `hasMany` `StudentEnrollment`, `hasOne` `currentEnrollment` (scoped to active `AcademicSession`)
  - `StudentEnrollment` `belongsTo` `Student`, `AcademicSession`, `SchoolClass`, `ClassArm`, `SubjectCategory`
- **Existing database structures to reuse:** `students` table, `Student` model, `StudentFactory`, `StudentModelTest`.

#### 5. Backend Implementation
- **Enums:** `App\Enums\StudentStatus`, `App\Enums\EnrollmentStatus`.
- **Action / Service:** `PromoteStudentsAction` — takes selected students (or a class arm) from a source `AcademicSession` and creates enrollments in the target `AcademicSession` using `SchoolClass::nextClass`, flagging `is_terminal` classes as `graduated`.
- **Consistency Rule:** Validate that `student_enrollments.class_arm_id` belongs to `student_enrollments.school_class_id`.

#### 6. Admin Interface
- Filament navigation group: **Students**.
- **Resources:**
  - `StudentResource`: manage `fullname`, `admission_number`, `status`, filters by active session's class, arm, and subject category.
  - `EnrollmentsRelationManager` on `StudentResource`: view/manage session enrollment history.
- **Bulk Action:** "Promote to Next Session" bulk action on `StudentResource` (select target session and target arm in `nextClass`, executes `PromoteStudentsAction`).

#### 7. Student Interface
- None in this stage (access-code entry UI will be built in Stage 7/8).

#### 8. Testing
- **Automated (Pest):**
  - Existing `StudentModelTest` continues passing without regressions.
  - Enrolling a student in a session enforces unique `(student_id, academic_session_id)` and arm-belongs-to-class validation.
  - `PromoteStudentsAction` promotes `JSS 1A → JSS 2` and graduates `SSS 3` students while preserving previous session enrollment rows.
  - Filament `StudentResource` CRUD and filtering tests.
- **Manual:** Create students, enroll in JSS 1A and SSS 1A (Science), run promotion to next session in Filament.

#### 9. Completion Criteria
- Students are managed in Filament with unique admission numbers and session-scoped class/arm/category enrollments.
- Progression action works using configured `SchoolClass` paths.
- Existing `StudentModelTest` and all Stage 4 tests pass.

#### 10. Dependencies
- Stages 2 and 3.

---

### Stage 5: Assessment Foundation (Tests & Examinations)

#### 1. Stage Title
Assessment Foundation (Tests & Examinations)

#### 2. Objective
Extend the existing `Cbt` model into the unified Assessment engine supporting configurable assessment types (Tests and Examinations), academic context linking (session, term, subject, class, optional arm), configuration fields, and an explicit status lifecycle.

#### 3. Requirements
- Create configurable Assessment Types grouped under `test` or `examination` categories (e.g., `CA 1`, `CA 2`, `CA 3`, `Topic Test`, `First Term Examination`).
- Extend `Cbt` with academic relationships: `assessment_type_id`, `academic_session_id`, `term_id`, `subject_id`, `school_class_id`, and optional `class_arm_id` (null = all arms of that class).
- Allow multiple tests for the same subject, class, and term (e.g. CA 1, CA 2, Topic Test).
- Configure duration, total marks (`decimal(8, 2)` supporting integer & decimal marks), number of questions, instructions, scheduling window (`starts_at`, `ends_at`), randomization toggles (`shuffle_questions`, `shuffle_options`), `max_attempts`, and `show_result_immediately`.
- Enforce the assessment lifecycle (`draft`, `published`, `active`, `completed`, `closed`) with validated state transitions.
- Fix existing migrations directly: reorder `create_results_table` after `create_attempts_table`, add missing FK constraints on `options` and `answers`, and upgrade `total_marks` / `mark` / `score` to `decimal(8, 2)`.

#### 4. Database Changes
- **Models to create:**
  - `App\Models\AssessmentType`
- **Models to modify:**
  - `App\Models\Cbt`: add fillable attributes, casts (`AssessmentStatus` enum, `decimal:2` for `total_marks`, datetimes, booleans), and `belongsTo` relationships (`assessmentType`, `academicSession`, `term`, `subject`, `schoolClass`, `classArm`).
- **Migrations required:**
  - `create_assessment_types_table` (`id`, `name` unique, `slug` unique, `category` string, `default_max_score` nullable `decimal(8, 2)`, `is_active` default `true`, `timestamps`)
  - *(Completed during Stage 2 migration cleanup)*: Reordered `create_options_table` before `create_answers_table` and `create_results_table` after `create_attempts_table`, added missing FKs on `options` and `answers`, added `unique('attempt_id')` on `results`, and upgraded `cbts.total_marks`, `questions.mark`, and `results.score` to `decimal(8, 2)`.
  - `add_assessment_configuration_to_cbts_table` (`assessment_type_id` FK, `academic_session_id` FK, `term_id` FK, `subject_id` FK, `school_class_id` FK, `class_arm_id` nullable FK `nullOnDelete`, `instructions` nullable text, `starts_at` nullable timestamp, `ends_at` nullable timestamp, `shuffle_questions` default `false`, `shuffle_options` default `false`, `max_attempts` unsigned tinyint default `1`, `show_result_immediately` default `false`; change `status` default to `'draft'`)
- **Relationships required:**
  - `AssessmentType` `hasMany` `Cbt`
  - `Cbt` `belongsTo` `AssessmentType`, `AcademicSession`, `Term`, `Subject`, `SchoolClass`, `ClassArm`
  - Inverse `hasMany(Cbt::class)` on `AcademicSession`, `Term`, `Subject`, `SchoolClass`, `ClassArm`
- **Existing database structures to reuse:** `cbts` table, `Cbt` model, `CbtFactory`.

#### 5. Backend Implementation
- **Enums:**
  - `App\Enums\AssessmentCategory` (`Test = 'test'`, `Examination = 'examination'`)
  - `App\Enums\AssessmentStatus` (`Draft = 'draft'`, `Published = 'published'`, `Active = 'active'`, `Completed = 'completed'`, `Closed = 'closed'`) with helper methods (`canTransitionTo()`, `isEditable()`, `isTakeable()`).
- **Validation Rules:**
  - `term_id` must belong to `academic_session_id`.
  - `class_arm_id` (if present) must belong to `school_class_id`.
  - `subject_id` must be assigned to `school_class_id`.
  - `ends_at` (if present) must be after `starts_at`.
- **Factories:** `AssessmentTypeFactory`, updated `CbtFactory` with states (`->test()`, `->examination()`, `->draft()`, `->active()`).

#### 6. Admin Interface
- Filament navigation group: **Assessments**.
- **Resources:**
  - `AssessmentTypeResource` (manage CA 1, CA 2, Term Exam, etc., with category badge).
  - `CbtResource` (labelled **Assessments**):
    - Form with dependent reactive selects (Session → Term; Class → Class Arm + assigned Subjects), type selector, duration/marks/question count, instructions rich/plain editor, schedule & access settings.
    - Table with badges for Assessment Type (`Test` vs `Examination`), Status badge, filters by Session, Term, Class, Subject, Category (`Test`/`Examination`), and Status.
    - Header/Table status transition actions (guarded by `AssessmentStatus::canTransitionTo()`).

#### 7. Student Interface
- None in this stage.

#### 8. Testing
- **Automated (Pest):**
  - Creating multiple Tests and Examinations for the same subject/class/term using the shared `Cbt` model.
  - Filtering `Cbt` queries by `AssessmentCategory::Test` vs `AssessmentCategory::Examination`.
  - Validation rejects mismatched term/session, arm/class, or unassigned subject/class.
  - Status lifecycle transitions allow valid transitions and reject invalid ones.
  - Filament `AssessmentTypeResource` and `CbtResource` CRUD tests.
- **Manual:** Create CA 1 (Test) and First Term Exam (Examination) for Mathematics in JSS 1 in Filament; confirm reactive dropdowns and filters work cleanly.

#### 9. Completion Criteria
- Both Tests and Examinations are created and managed through the unified `Cbt` model and Filament `CbtResource`.
- Academic consistency and status lifecycle rules are enforced.
- All existing tests and Stage 5 Pest tests pass.

#### 10. Dependencies
- Stages 2 and 3.

---

### Stage 6: Question and Answer Option Management

#### 1. Stage Title
Question and Answer Option Management

#### 2. Objective
Enable administrators to author, order, and manage multiple-choice questions, answer options (with exactly one or valid correct answer), marks allocation, and optional question images for any Test or Examination.

#### 3. Requirements
- Create, edit, reorder, and delete MCQ questions belonging to a `Cbt`.
- Manage answer options per question (minimum 2 options, typically 4, with correct answer marked).
- Support optional question images (diagrams, formulas, charts) stored via Laravel's filesystem disk.
- Allocate marks per question and surface live totals (added questions count vs `cbt.total_questions`, sum of question marks vs `cbt.total_marks`) as clear indicators/warnings in Filament.
- Lock question editing/deletion once an assessment is `active`, `completed`, `closed`, or already has student attempts (protecting scoring integrity).
- Structure question creation cleanly via a dedicated service/DTO so future CSV/Excel/DOCX question imports can reuse the exact same creation & validation logic.

#### 4. Database Changes
- **Models to create:** None (reuses `Question` and `Option`).
- **Models to modify:**
  - `App\Models\Question`: add `type`, `image_path`, `position`, `explanation` to `$fillable`; add `correctOption()` / `correctOptions()` helper relationship.
  - `App\Models\Option`: add `position`, `image_path` to `$fillable`; keep `is_correct` boolean cast.
- **Migrations required:**
  - `add_media_and_ordering_to_questions_and_options_table`:
    - `questions`: `image_path` (nullable string), `position` (unsigned int default `0`), `explanation` (nullable text)
    - `options`: `position` (unsigned tinyint default `0`), `image_path` (nullable string)
- **Relationships required:**
  - `Cbt` `hasMany` `Question` (ordered by `position`, `id`)
  - `Question` `hasMany` `Option` (ordered by `position`, `id`)
- **Existing database structures to reuse:** `questions` and `options` tables, `Question` and `Option` models, `QuestionFactory`, `OptionFactory`.

#### 5. Backend Implementation
- **Service / Action:** `SaveQuestionAction` (persists a question + its options inside a DB transaction; ready to be reused by future bulk-import jobs).
- **Policy:** `QuestionPolicy` — forbids creating/updating/deleting questions if `$cbt->status` is not editable (`draft`/`published` with zero attempts).
- **Validation:**
  - Minimum 2 options per MCQ question.
  - Exactly 1 option marked `is_correct = true` for single-choice MCQ.
  - `mark > 0`.
  - Image upload validation (`image`, `max:2048`, safe MIME types).

#### 6. Admin Interface
- **RelationManager on `CbtResource`:** `QuestionsRelationManager`
  - Modal/page form with Question text, optional `FileUpload` for question image, `mark` input, optional `explanation`, and a Filament `Repeater` for `options` (`option_text`, `is_correct` toggle) with validation ensuring at least 2 options and 1 correct option.
  - Reorderable table (`->reorderable('position')`) showing question preview, image indicator, option count, mark, and correct option preview.
  - Summary header/banner on `CbtResource` showing `Questions Added: X / total_questions` and `Marks Sum: Y / total_marks`.

#### 7. Student Interface
- None in this stage.

#### 8. Testing
- **Automated (Pest):**
  - Creating a question with 4 options and 1 correct answer persists cleanly.
  - Validation fails when 0 options are marked correct, multiple are marked correct (single-choice MCQ), or fewer than 2 options exist.
  - Question image upload stores and cleans up properly (`Storage::fake()`).
  - Editing/deleting questions is blocked when `Cbt` is `active` or already has an `Attempt`.
- **Manual:** Add 5 MCQ questions (including one with an image) to a Test and reorder them in Filament.

#### 9. Completion Criteria
- Admins can manage MCQ questions, options, correct answers, marks, and images inside Filament for both Tests and Examinations.
- Question mutations are locked once an assessment is live or attempted.
- All Stage 6 Pest tests pass.

#### 10. Dependencies
- Stage 5.

---

### Stage 7: Assessment Publishing, Eligibility, and Access Control

#### 1. Stage Title
Assessment Publishing, Eligibility, and Access Control

#### 2. Objective
Implement assessment publishing validation, student eligibility resolution (matching a student's active enrollment to class, arm, subject, and category), access-code generation/verification, and strict student authorization policies before opening the React CBT runner.

#### 3. Requirements
- **Publishing Guardrails:** Prevent publishing/activating a `Cbt` if:
  - It has fewer questions than `total_questions` (or zero questions).
  - Any question lacks a valid correct option.
  - Sum of question marks doesn't match `total_marks` (or explicitly confirm behavior).
- **Eligibility Engine:** A student is eligible for a `Cbt` only if:
  - The student's `status` is `active`.
  - The student has an active `StudentEnrollment` in `cbt.academic_session_id` matching `cbt.school_class_id`.
  - If `cbt.class_arm_id` is set, the student's enrollment matches `cbt.class_arm_id`.
  - The `cbt.subject_id` is either a general subject for that class OR belongs to the student's `subject_category_id` (and optional student subject enrollment).
  - The `Cbt` is `active` (or `published` for previewing upcoming assessments) and within its `[starts_at, ends_at]` schedule window.
  - The student has remaining attempts (`completed/in-progress attempts < max_attempts`).
- **Access Control (Access-Code-Only Entry):**
  - Every student assessment participation is authorized via a unique per-(student, assessment) `AccessCode`.
  - Submitting a valid access code on `/` verifies eligibility, establishes a scoped CBT session (`cbt_access_code_id`, `cbt_student_id`), and redirects to the assessment instructions (or resumes an unexpired `in_progress` attempt if the student reconnects after an interruption).
  - Transition `/` from the `version-1` Blade view to the React/Inertia access-code entry page (with top-right **Admin Sign in** link to `/admin/login`), retiring the temporary `version-1` Blade `/login` and `/dashboard` routes.
- **Bulk Access Code Generation:** Admin action in Filament to generate unique access codes for all eligible students of a `Cbt` (and revoke/regenerate codes or print/export code sheets per class arm).

#### 4. Database Changes
- **Models to create:** None.
- **Models to modify:**
  - `App\Models\AccessCode`: add `used_at`, `expires_at` casts; add `status` enum cast (`App\Enums\AccessCodeStatus`); add `attempt()` `HasOne` relationship.
  - `App\Models\Attempt`: add `accessCode()` `BelongsTo` and `result()` `HasOne` relationships; add casts for `started_at`, `expires_at`, `submitted_at`, `question_order` (`array`), and `AttemptStatus` enum.
- **Migrations required:**
  - `update_access_codes_and_attempts_for_access_control`:
    - `access_codes`: add `used_at` (nullable timestamp), `expires_at` (nullable timestamp), unique index on `code`.
    - `attempts`: add `started_at`, `expires_at`, `submitted_at`, `question_order` (nullable json), `ip_address` (nullable string), `user_agent` (nullable text).
- **Relationships required:**
  - `AccessCode` `hasOne` `Attempt`
  - `Attempt` `belongsTo` `AccessCode`, `hasOne` `Result`
- **Existing database structures to reuse:** `access_codes`, `attempts`, `StudentEnrollment`, `Cbt`.

#### 5. Backend Implementation
- **Enums:** `App\Enums\AccessCodeStatus` (`Active`, `Used`, `Revoked`, `Expired`), `App\Enums\AttemptStatus` (`InProgress`, `Submitted`, `AutoSubmitted`, `Expired`).
- **Services / Actions:**
  - `AssessmentEligibilityService`: single source of truth returning eligible `Student` collections for a `Cbt` and validating whether an `AccessCode` grants access (`verifyAccessCode(string $code)` — checks code status, expiry, student status, enrollment match, assessment status/window, and whether an active attempt can be resumed).
  - `PublishAssessmentAction`: validates readiness (questions, options, marks) before transitioning `Draft → Published` or `Published → Active`.
  - `GenerateAccessCodesAction`: generates cryptographically random, unambiguous uppercase codes (e.g., `8`-char excluding `0/O/1/I`) for all eligible students of a `Cbt`.
- **Middleware:** `EnsureActiveCbtSession` — protects `/cbt/*` routes by verifying a valid, authorized access-code session (strictly isolated from Filament admin sessions).
- **Controller:** `Student\AccessCodeController` (`create()` renders React `/` home entry page; `store()` verifies code and starts scoped CBT session; `destroy()` clears student CBT session).

#### 6. Admin Interface
- **Actions on `CbtResource`:**
  - "Publish" / "Activate" / "Complete" / "Close" actions invoking `PublishAssessmentAction` with clear Filament notifications on validation failures.
  - "Generate Access Codes" action + printable/exportable list of codes per class arm.
- **RelationManager on `CbtResource`:** `AccessCodesRelationManager` (view issued codes, status badges, revoke/regenerate individual codes).

#### 7. Student Interface
- **Inertia / React Page:**
  - `Pages/Home.jsx` mounted at `/` (matching monochrome black-and-white design: centered Access Code input + Start button, clear validation error feedback, and top-right link to `/admin/login`).
- **Shared Inertia Props (`HandleInertiaRequests`):** Share minimal active CBT session context (`student.fullname`, `student.admission_number`, `class_arm`) when present — never sensitive fields.

#### 8. Testing
- **Automated (Pest):**
  - Publishing fails if questions are missing or lack a correct option.
  - Eligible student list for JSS 1A includes only JSS 1A enrolled students (not JSS 1B or JSS 2); SSS 1 Science assessment includes only Science-track / general-eligible students (not Arts-only).
  - Entering a valid active access code starts a CBT session and redirects to assessment instructions.
  - Entering an invalid, revoked, expired, already-completed, or out-of-window access code fails with a clear error message.
  - Re-entering a used code whose attempt is still `in_progress` and unexpired resumes the session cleanly.
  - Unverified visitors cannot access `/cbt/*` routes directly, and student CBT sessions cannot access `/admin`.
- **Manual:** Publish an assessment, generate access codes in Filament, enter a valid code on `/`, and verify invalid/revoked codes are blocked.

#### 9. Completion Criteria
- Publishing guardrails prevent broken assessments from going live.
- Eligibility engine enforces class, arm, subject/category, and schedule rules when generating and verifying access codes.
- `/` runs as the React/Inertia access-code entry portal with clean session isolation from `/admin`.
- All Stage 7 Pest tests pass.

#### 10. Dependencies
- Stages 4, 5, and 6.

---

### Stage 8: Student CBT Interface (React + Inertia.js)

#### 1. Stage Title
Student CBT Interface (React + Inertia.js)

#### 2. Objective
Build the responsive, distraction-free React + Inertia.js student assessment experience covering the assessment instructions screen, live question runner, question palette navigation, countdown timer, answer flagging, and resilient auto-saving.

#### 3. Requirements
- **Assessment Instructions Screen (`/cbt/instructions`):** Display student name, admission number, class/arm, assessment title, type badge (`Test` vs `Examination`), subject, duration, total questions, total marks, instructions, and a "Start Assessment" (or "Resume Assessment") button.
- **Distraction-Free Exam Runner (`/cbt/attempt/{attempt}`):**
  - Single-question focused view with Previous / Next navigation.
  - Interactive question navigator grid showing Answered, Unanswered, Current, and Flagged-for-Review states.
  - Support rendering question images cleanly on desktop, tablet, and mobile.
  - Live countdown timer synchronized with server-side `attempt.expires_at` (re-synced on load/reload so refreshing never resets the timer!).
  - **Resilient Answer Saving:** Immediately persist each answer selection to the server (`POST/PATCH` upsert into `answers`), with optimistic UI, saving/saved indicator, and graceful offline/retry feedback so browser refreshes or brief drops never lose student work.
  - **Resume Support:** If a student closes the browser or loses power and re-enters their access code while `attempt` is still `in_progress` and unexpired, they resume cleanly with the exact same `question_order` and all saved answers restored.
  - **Security:** API/Inertia payloads to the student MUST NEVER include `options.is_correct` or `questions.explanation`!

#### 4. Database Changes
- **Models to create:** None.
- **Models to modify:**
  - `App\Models\Answer`: add `is_flagged`, `answered_at` to `$fillable` and casts; ensure `option_id` is nullable.
- **Migrations required:**
  - `add_tracking_fields_to_answers_table` (`is_flagged` boolean default `false`, `answered_at` nullable timestamp, `option_id` nullable).
- **Relationships required:** Existing `Attempt → answers`, `Cbt → questions → options`.
- **Existing database structures to reuse:** `cbts`, `questions`, `options`, `attempts`, `answers`, `access_codes`.

#### 5. Backend Implementation
- **Controllers (`App\Http\Controllers\Student`):**
  - `AssessmentController`: `instructions()` (renders instructions screen for the active access-code session), `start()` (creates or resumes `Attempt` via `StartAttemptAction`), `take(Attempt)` (renders runner with sanitized questions/options—explicitly stripping `is_correct`—saved answers, and server `remaining_seconds` / `expires_at`).
  - `AnswerController`: `upsert(Request, Attempt)` — validates attempt ownership against the active CBT session, `in_progress` status, non-expired deadline, and that `option_id` belongs to `question_id` and `question_id` belongs to `attempt.cbt_id`; upserts into `answers` using the unique `(attempt_id, question_id)` index.
- **Actions / Services:**
  - `StartAttemptAction`: runs in DB transaction with row locking to prevent concurrent duplicate attempts; marks `AccessCode` as `used`; builds and saves `question_order` (and option order if `shuffle_options` is enabled); calculates server-authoritative `expires_at = min(now + duration, cbt.ends_at)`.

#### 6. Admin Interface
- **Live Monitoring (lightweight):** Add an `AttemptsRelationManager` (or Monitoring table view) on `CbtResource` showing students currently `In Progress`, `Submitted`, start time, and remaining time.

#### 7. Student Interface
- **Shared Layout & Components (`resources/js/Components/Cbt/`):**
  - `StudentLayout.jsx` (clean distraction-free monochrome layout for instructions and exam runner).
  - `CountdownTimer.jsx` (computes remaining time from server `expires_at` + clock-skew offset, visual urgency states at 5 min / 1 min, triggers auto-submit callback at `00:00`).
  - `QuestionNavigator.jsx` (responsive desktop sidebar + mobile collapsible drawer showing answered/unanswered/flagged status).
  - `QuestionCard.jsx` (renders question text, optional image with zoom/fit, radio option cards, clear choice, flag-for-review toggle).
  - `SubmitConfirmModal.jsx` (warns about unanswered or flagged questions before final submission).
- **Inertia Pages (`resources/js/Pages/Student/`):**
  - `AssessmentInstructions.jsx` (student identity verification, assessment metadata, instructions, Start/Resume CTA).
  - `AssessmentRunner.jsx` (full interactive CBT taking experience).

#### 8. Testing
- **Automated (Pest):**
  - Starting an assessment creates an `Attempt` with accurate `started_at`, `expires_at`, and `question_order`, and marks `AccessCode` as `used`.
  - Re-calling start while an `in_progress` attempt exists resumes the same attempt instead of creating a duplicate.
  - Saving an answer persists via upsert; updating the same question replaces `option_id` cleanly.
  - Validation rejects an `option_id` that does not belong to `question_id`, or a `question_id` belonging to another `Cbt`.
  - Inertia response payload for `AssessmentRunner` strictly excludes `is_correct` and `explanation`.
  - A different CBT session receives `403 Forbidden` when attempting to read or save answers on someone else's `Attempt`.
- **Manual:** Complete an assessment on desktop and mobile viewports; refresh mid-exam to confirm answers, question order, and remaining timer persist accurately.

#### 9. Completion Criteria
- Students can enter their access code on `/`, review instructions, start/resume an assessment, navigate/flag questions, save answers reliably, and see an accurate server-backed countdown timer on desktop, tablet, and mobile.
- `is_correct` is never leaked to the client.
- All Stage 8 Pest tests pass.

#### 10. Dependencies
- Stage 7.

---

### Stage 9: Assessment Submission, Timer Integrity, and Automatic Scoring

#### 1. Stage Title
Assessment Submission, Timer Integrity, and Automatic Scoring

#### 2. Objective
Implement secure assessment submission, server-side expiration enforcement, idempotent duplicate-submission prevention, and accurate automatic scoring that records immutable `Result` snapshots.

#### 3. Requirements
- Allow students to submit manually from the exam runner (with confirmation modal) and trigger automatic submission when the countdown timer reaches zero.
- Enforce timer integrity on the server:
  - Reject new answer saves once `now() > attempt.expires_at` (with a small configurable network grace buffer, e.g., 10–15 seconds, for final in-flight saves/submissions).
  - Scheduled background command to auto-submit and score abandoned/expired `in_progress` attempts so no attempt stays stuck forever.
- Prevent duplicate submissions using database transactions + `lockForUpdate()` + `unique('attempt_id')` on `results`.
- Calculate score strictly on the server by joining `attempt.answers` with `questions` and `options` where `options.is_correct = true` (summing `question.mark`).
- Store a complete result snapshot (`score`, `total_marks`, `percentage`, `total_questions`, `correct_answers`, `wrong_answers`, `unanswered`, `class_arm_id`, `finalized_at`).
- Display a clean submission confirmation screen (showing score immediately ONLY if `cbt.show_result_immediately = true`; otherwise showing a clear "Submitted successfully" confirmation).

#### 4. Database Changes
- **Models to create:** None.
- **Models to modify:**
  - `App\Models\Result`: add `class_arm_id`, `total_marks`, `percentage`, `total_questions`, `correct_answers`, `wrong_answers`, `unanswered` to `$fillable` and casts (`decimal:2` for `score`, `total_marks`, `percentage`); add `classArm()` `BelongsTo` relationship.
- **Migrations required:**
  - `enhance_results_table_for_scoring_snapshots`:
    - Add `unique('attempt_id')`
    - Add `class_arm_id` (nullable FK `nullOnDelete`), `total_marks` (`decimal(8, 2)`), `percentage` (`decimal(5, 2)`), `total_questions` (unsigned int), `correct_answers` (unsigned int), `wrong_answers` (unsigned int), `unanswered` (unsigned int).
- **Relationships required:**
  - `Result` `belongsTo` `ClassArm`, `Attempt`, `Student`, `Cbt`.
- **Existing database structures to reuse:** `attempts`, `answers`, `results`, `questions`, `options`.

#### 5. Backend Implementation
- **Actions / Services:**
  - `SubmitAttemptAction`: runs inside `DB::transaction()`:
    1. Locks `Attempt` row (`lockForUpdate()`).
    2. If already `submitted`/`auto_submitted`, returns the existing `Result` idempotently (no duplicate scoring or errors on double-click!).
    3. Marks attempt `submitted` (or `auto_submitted` if expired/auto-closed) and sets `submitted_at = now()`.
    4. Delegates score calculation to `ScoreAttemptService`.
    5. Creates the `Result` record with exact class arm snapshot from the student's session enrollment and `finalized_at = now()`.
  - `ScoreAttemptService`: pure, thoroughly unit-tested scoring logic calculating `score`, `correct_answers`, `wrong_answers`, `unanswered`, and `percentage`.
- **Controller:**
  - `Student\SubmissionController`: `store(Attempt)` (invokes `SubmitAttemptAction` and redirects to summary page), `show(Attempt)` (renders submission confirmation).
- **Console Command (Scheduled):**
  - `cbt:close-expired-attempts`: finds `in_progress` attempts past `expires_at + grace` and submits/scores them automatically via `SubmitAttemptAction`.

#### 6. Admin Interface
- **Action on `AttemptsRelationManager`:** "Force Submit & Score" action for admins to manually close a stuck student attempt if needed.

#### 7. Student Interface
- **Inertia Page:** `Pages/Student/AssessmentSubmitted.jsx` — confirmation screen showing submission timestamp, answered count, and score breakdown (only if `show_result_immediately` is enabled on the assessment), clears the active CBT session on exit, and links back to `/` (Access Code entry) for the next assessment.

#### 8. Testing
- **Automated (Pest):**
  - Submitting an attempt accurately sums marks for correct answers, ignores wrong/unanswered questions, and calculates exact percentage.
  - Submitting the same attempt twice (double-click / race) produces only 1 `Result` and never errors or double-counts.
  - Saving an answer after `expires_at + grace` is rejected (`422`/`403`) and auto-closes or requires submission.
  - `cbt:close-expired-attempts` command auto-submits and scores expired attempts while leaving active unexpired attempts untouched.
  - Score is hidden on `AssessmentSubmitted` when `show_result_immediately = false`, and shown when `true`.
- **Manual:** Take a short test, intentionally leave 1 question unanswered, submit, verify exact score; let another test expire at `00:00` and verify auto-submission.

#### 9. Completion Criteria
- Automatic scoring is accurate, server-side only, and snapshot-safe.
- Duplicate submissions and expired answer tampering are prevented.
- Abandoned expired attempts are cleanly auto-submitted.
- All Stage 9 Pest tests pass.

#### 10. Dependencies
- Stage 8.

---

### Stage 10: Result Management and Reporting

#### 1. Stage Title
Result Management and Reporting

#### 2. Objective
Provide comprehensive Filament result administration, filtering, analytics, and CSV/Excel exports that strictly preserve the separation between Tests and Examinations across sessions, terms, classes, arms, and subjects.

#### 3. Requirements
- View individual student results (full history filtered by session, term, subject, and assessment type).
- View class-wide and arm-wide results for any assessment or subject.
- Filter results by:
  - Academic Session
  - Term
  - Assessment Category (`Test` vs `Examination`) — **keeping tests and examinations strictly separable**
  - Specific Assessment Type (`CA 1`, `CA 2`, `First Term Exam`, etc.)
  - School Section, Class, and Class Arm
  - Subject
  - Student (name or admission number)
- Inspect a student's individual attempt breakdown (which options were selected vs correct options) for audit/dispute resolution.
- Export filtered result sheets (CSV/XLSX) for offline grading, report-card compilation, or integration with a broader school result management system.
- Dashboard summary widgets for administrators (active assessments, recent submissions, average scores).

#### 4. Database Changes
- **Models to create:** None.
- **Models to modify:**
  - `App\Models\Result`: add convenient query scopes (`forSession()`, `forTerm()`, `forCategory()`, `forSubject()`, `forClass()`, `forClassArm()`).
- **Migrations required:**
  - `add_reporting_indexes_to_results_and_cbts_table` (composite indexes on `cbts(academic_session_id, term_id, school_class_id, subject_id, assessment_type_id)` and `results(cbt_id, class_arm_id, student_id)` for fast reporting queries).
- **Relationships required:** Existing `Result` → `Student`, `Cbt` (with `assessmentType`, `subject`, `academicSession`, `term`, `schoolClass`), `ClassArm`, `Attempt`.
- **Existing database structures to reuse:** `results`, `attempts`, `answers`, `cbts`, `students`.

#### 5. Backend Implementation
- **Filament Exporter:** `App\Filament\Exports\ResultExporter` (using Filament v5's built-in export system backed by `openspout/openspout` and `league/csv` already installed with Filament!).
- **Service (optional, only if needed):** `ResultSummaryService` for aggregated class/subject Test vs Examination summary views (e.g., listing all Mathematics Tests for JSS 1 in First Term side by side without mixing Examination scores).

#### 6. Admin Interface
- Filament navigation group: **Results & Reports**.
- **Resources:**
  - `ResultResource` (read-only / admin-managed):
    - Table columns: Student (Name + Admission No), Class & Arm, Subject, Assessment Title, Category Badge (`Test` vs `Examination`), Assessment Type (`CA 1`, `First Term Exam`), Score (`score / total_marks`), Percentage, Finalized At.
    - Rich filters: Session (defaults to active session), Term (defaults to active term), Category (`Test` / `Examination`), Assessment Type, Class, Class Arm, Subject.
    - Export action (`ExportAction::make()->exporter(ResultExporter::class)`).
    - View Attempt Breakdown modal/page showing question-by-question answers for dispute verification.
- **RelationManagers:**
  - `ResultsRelationManager` on `StudentResource` (individual student result history, filterable by Tests vs Examinations).
  - `ResultsRelationManager` on `CbtResource` (per-assessment scoreboard + export).
- **Widgets on Filament Dashboard:**
  - Active Session & Term overview.
  - Active Assessments & In-Progress Attempts count.
  - Recent Results / Completion Rate stats.

#### 7. Student Interface
- None in this stage (students access assessments via access codes on `/` and view immediate scores on `AssessmentSubmitted.jsx` only when enabled per assessment).

#### 8. Testing
- **Automated (Pest):**
  - Filtering `ResultResource` by `category = test`, `subject = Mathematics`, `class = JSS 1`, `term = First Term` returns ONLY Mathematics tests and excludes Mathematics examinations and other subjects/terms.
  - Filtering by `class_arm_id` returns only students from that arm, even if the `Cbt` targeted the whole class level.
  - `ResultExporter` outputs accurate columns and values.
  - Non-admin users cannot access Filament result routes or exports.
- **Manual:** Filter tests vs examinations in Filament, inspect an attempt breakdown, and export a CSV/XLSX class sheet.

#### 9. Completion Criteria
- Administrators can view, filter, inspect, and export individual and class-level results while keeping Tests and Examinations cleanly separated.
- Reporting queries are indexed and free of N+1 issues.
- All Stage 10 Pest tests pass.

#### 10. Dependencies
- Stages 4, 5, and 9.

---

### Stage 11: Testing, Security Hardening, and Final Improvements

#### 1. Stage Title
Testing, Security Hardening, and Final Improvements

#### 2. Objective
Perform end-to-end verification across the full CBT lifecycle, tighten security and rate limiting, eliminate any N+1 queries, polish responsive UX, and ensure the codebase is production-ready.

#### 3. Requirements
- End-to-end automated feature test suite covering the full academic setup → assessment creation → student taking → scoring → reporting pipeline.
- Security audit:
  - Rate limiting on student login, access-code verification, and answer-saving endpoints.
  - Strict authorization verification (horizontal privilege escalation checks: Student A cannot view/modify Student B's attempts, answers, or results; Students cannot access `/admin`; Guests cannot access student portal or `/admin`).
  - Verify `is_correct` is never serialized into any student-facing Inertia/JSON response.
  - Verify CSRF protection, session regeneration on login/logout, and safe file upload handling for question images.
- Performance review:
  - Verify eager loading on Filament tables, eligibility queries, exam runner, and result exports (test with `Model::preventLazyLoading()` enabled in dev/testing).
- UX polish:
  - Keyboard shortcuts / accessibility review on the React exam runner (ARIA labels, focus states, clear error recovery).
  - Clean handling of network disconnection during answer saving.
  - Confirm existing unrelated application features still behave as intended (or clean deprecation if replaced).

#### 4. Database Changes
- **Models to create:** None.
- **Models to modify:** None (only index tweaks if profiling reveals slow queries).
- **Migrations required:** None (unless profiling identifies a missing index).
- **Relationships required:** Verified eager-loaded across all queries.
- **Existing database structures to reuse:** Entire schema finalized in Stages 2–10.

#### 5. Backend Implementation
- Configure `RateLimiter` rules in `AppServiceProvider` for student auth, access codes, and answer saves.
- Enable `Model::preventLazyLoading(! app()->isProduction())` in `AppServiceProvider` and resolve any lazy-loading violations.
- Run Laravel Pint (`vendor/bin/pint`) across the entire codebase.

#### 6. Admin Interface
- Final polish of Filament navigation ordering, empty states, global search attributes (Students, Assessments, Subjects), and dashboard widgets.

#### 7. Student Interface
- Final responsive QA across mobile, tablet, and desktop breakpoints; offline-retry toast/banner for answer saving; smooth loading states on Inertia transitions.

#### 8. Testing
- **Automated (Pest):**
  - Full end-to-end lifecycle test (both a Test and an Examination taken by multiple students across multiple arms/categories, scored, filtered, and exported).
  - Security & authorization test suite (cross-student isolation, rate limiting, tampered option IDs, expired submissions, leaked `is_correct` check).
  - Full `php artisan test` passes cleanly with `preventLazyLoading` active.
- **Manual:** Complete smoke test on fresh seeded database (`php artisan migrate:fresh --seed`) covering both `/admin` and Student CBT portal.

#### 9. Completion Criteria
- Full automated test suite passes with zero failures or lazy-loading exceptions.
- Security checklist verified.
- Production Vite build (`npm run build`) and Pint formatting pass cleanly.
- `cbt.md` updated with all stages marked Completed.

#### 10. Dependencies
- Stages 2–10.

---

## 4. Confirmed Architectural Decisions

All 5 design clarifications have been confirmed and incorporated into the roadmap above:

1. **Student Access Flow:** **Access-code-only** — students enter a per-assessment `AccessCode` on `/`, receive a scoped CBT session isolated from `/admin`, review instructions, take/resume the assessment, and submit. No separate student password/guard required.
2. **Root Route (`/`):** Transitions to the **React + Inertia.js** Student CBT entry portal (monochrome black-and-white style with top-right link to `/admin/login`), retiring the temporary `version-1` Blade `/login` and `/dashboard` pages in Stage 7.
3. **Subject Categories:** **Multi-category** via `subject_category_subject` pivot so shared subjects (e.g., *Economics*, *Geography*) can belong to multiple categories without duplicating `Subject` records.
4. **Question & Assessment Marks:** **Both integers and decimals** supported via `decimal(8, 2)` on `cbts.total_marks`, `questions.mark`, `results.score`, `results.total_marks`, and `assessment_types.default_max_score`.
5. **Existing Migrations:** Fix the existing migration ordering (`attempts` before `results`) and harden missing foreign keys (`options`, `answers`) directly in the existing migrations so `migrate:fresh` works cleanly across SQLite, MySQL, and PostgreSQL.
