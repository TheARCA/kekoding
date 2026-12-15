# KEKODING — FRONTEND REQUIREMENTS

## 1. General Overview

Frontend Kekoding merupakan antarmuka platform pembelajaran pemrograman interaktif yang terintegrasi dengan backend melalui REST API.

Frontend terdiri dari tiga bagian utama:

- Public Website
- Student Workspace
- Administration Platform (Kekoding Studio)

Seluruh data dan konten dinamis harus berasal dari backend API.

Performa termasuk aspek penilaian UAS. Gunakan build produksi untuk pengukuran, dokumentasikan kondisi uji dan bandingkan sebelum/sesudah optimasi. Baseline awal dan prioritas dicatat pada [Baseline performa](docs/PERFORMANCE_BASELINE.md); rubrik penilaian dosen belum ditentukan dalam dokumentasi ini.

Materi saat ini: kelas **Belajar HTML** memuat tiga lesson pada bab Elemen dan Struktur: Pengenalan HTML, Dokumen dan Navigasi, serta Proyek Mini: Jurnal Belajarku. Tersedia 29 aktivitas dan dua kuis berisi 16 soal. Naskah, contoh, petunjuk, rubrik, dan soal merupakan materi asli Kekoding yang dikelola melalui Studio. Progres empat aktivitas awal dipertahankan; enam belas lesson lama tetap draft. Rincian ada pada [kurikulum aktif](docs/HTML_ELEMENTS_CURRICULUM.md).

Rincian referensi empat bab, lesson, kuis, proyek dan tampilan silabus dicatat pada [Referensi silabus Belajar HTML](docs/HTML_SYLLABUS_REFERENCE.md). Referensi ini belum menjadi konten terbit.

Pengantar dan instruksi praktik ditampilkan bersama pada panel materi. Jalankan menampilkan pratinjau serta memeriksa aktivitas HTML menggunakan backend. Tombol Selesai/Berikutnya menyimpan completion setelah aktivitas lulus. Judul dan isi pengantar dikelola melalui Studio. Kartu kelas menggunakan thumbnail dari API; logo HTML5 diberikan pengguna untuk kelas Belajar HTML.

## 2. Branding & Design Direction

- Brand Name: Kekoding
- Referensi produk: gabungan Dicoding dan Codecademy.
- Identitas visual Kekoding: gaya komik, font Papernotes, dan ikon Font Awesome yang konsisten.
- Tagline: Belajar. Ngoding. Berkembang.
- Primary Language: Bahasa Indonesia
- Modern and minimalistic design
- Developer-oriented interface
- Beginner-friendly learning experience
- Clean typography
- Consistent visual hierarchy
- Responsive layout
- Light and dark mode
- Accessible interface
- Consistent design system

Hindari desain yang terlalu menyerupai produk AI generik, penggunaan gradient berlebihan, dekorasi yang tidak memiliki fungsi, dan animasi yang mengganggu pengalaman pengguna.

Halaman fungsional seperti Kelas mengutamakan judul ringkas, pencarian, filter, dan konten utama. Hero promosi besar digunakan sesuai kebutuhan halaman; jangan menjadikannya pola wajib pada semua halaman.

Ruang belajar mengikuti pola kerja Codecademy: materi, editor, dan hasil/AI berdampingan pada desktop, dengan navigasi panel pada HP. Identitas visual tetap comic Kekoding; gunakan Papernotes untuk antarmuka dan monospace untuk kode. Kurikulum dibuka melalui drawer, navigasi lesson tetap terlihat, dan perpindahan panel mempertahankan draf. Implementasi dan peta kode tersedia di [panduan ruang belajar](docs/LEARNING_WORKSPACE.md).

Navbar setelah login menyediakan Beranda, Kelas dan Belajarku (Studio untuk admin), pencarian kelas dengan query backend, ikon tema serta dropdown akun berisi profil, keamanan dan keluar. Navigasi aktif mengikuti rute; pada HP navigasi/pencarian menjadi panel buka-tutup. Implementasi: frontend/src/member-navigation.jsx dan member-navigation.css. Rincian validasi dicatat di [catatan polishing](docs/POLISHING_NOTES.md).

Beranda setelah login memakai susunan panel comic: lanjut belajar, jurnal empat statistik, rak kelas, jejak aktivitas dan pilihan kelas. Data berasal dari /me/dashboard dan /courses. Efek masuk bertahap, scroll reveal, hover dan tekan mengikuti prefers-reduced-motion. Implementasi: frontend/src/member-home.jsx dan member-home.css. Halaman ini mengutamakan aktivitas belajar pengguna.

Kelas pertama bernama **Belajar HTML**: bab Elemen dan Struktur memuat tiga lesson terbit, 29 aktivitas, dua kuis (16 soal), dan proyek jurnal belajar pribadi. Aktivitas serta lesson berikutnya terkunci sampai pendahulunya selesai. Materi asli, kode awal, petunjuk per instruksi, rubrik dan soal dikelola melalui Studio. Kuis dapat diulang dan menyimpan nilai. Enam belas lesson lama tetap draft. Lihat [kurikulum aktif](docs/HTML_ELEMENTS_CURRICULUM.md) dan [panduan pengelolaan](docs/STUDIO_ACTIVITIES.md).

## 3. Public Website

### Homepage
- Navigation Bar
- Hero Section
- Featured Courses
- Course Categories
- Popular Learning Roadmaps
- Featured Coding Challenges
- Platform Features
- Learning Statistics
- Call to Action
- Footer

### Course Catalog
- Course Listing
- Course Cards
- Search Courses
- Category Filter
- Programming Language Filter
- Difficulty Filter
- Sorting
- Pagination

### Course Detail
- Course Title
- Course Description
- Course Thumbnail
- Difficulty Level
- Estimated Learning Duration
- Learning Objectives
- Prerequisites
- Course Curriculum
- Chapter and Lesson Listing
- Enrollment Button
- Related Courses

### Learning Roadmaps
- Roadmap Catalog
- Roadmap Detail
- Visual Learning Path
- Roadmap Steps
- Related Courses
- Estimated Learning Duration

### Coding Challenges
- Challenge Catalog
- Challenge Detail
- Language Filter
- Difficulty Filter
- Completion Status
- Problem Description

### Resources
- Resource Catalog
- Programming Cheatsheets
- Documentation References
- Downloadable Materials
- Resource Detail

### Glossary
- Programming Terminology
- Term Definitions
- Search
- Alphabetical Navigation
- Related Terms

### Additional Public Pages
- About Kekoding
- Frequently Asked Questions
- Contact
- Privacy Policy
- Terms of Service
- Search Results
- Not Found Page

## 4. Authentication Pages

- Login
- Registration
- Forgot Password
- Reset Password
- Email Verification (if supported by backend)
- Authentication Error States

Authentication forms must provide proper validation, loading states, error feedback, and success feedback.

## 5. Student Workspace

### Student Dashboard
- Learning Overview
- Enrolled Courses
- Continue Learning
- Course Progress
- Completed Lessons
- Recent Learning Activities
- Quiz Statistics
- Coding Challenge Statistics
- Recommended Courses

### Learning Interface
- Course Navigation Sidebar
- Chapter Navigation
- Lesson Navigation
- Lesson Title
- Learning Objectives
- Theory Content
- Syntax-highlighted Code Examples
- Copy Code Button
- Interactive Code Examples
- Supporting Images
- Supporting Attachments
- Previous and Next Lesson Navigation
- Mark Lesson as Completed
- Course Progress Indicator
- Bookmark Lesson
- Personal Notes
- Report Content Error

### Code Playground
- Interactive Code Editor
- Syntax Highlighting
- Language Selection
- File Tabs
- Run Code
- Stop Execution (where supported)
- Reset Code
- Save Code
- Output Console
- Live Preview
- Error Display
- Editor Settings
- Fullscreen Mode

Initial playground support should prioritize HTML, CSS, and JavaScript.

User code must execute within an isolated environment.

### Coding Challenge Workspace
- Challenge Description
- Problem Statement
- Input and Output Examples
- Constraints
- Starter Code
- Code Editor
- Run Code
- Submit Solution
- Test Case Results
- Submission Status
- Submission History
- Challenge Hint
- Completion Indicator

### Quiz Interface
- Quiz Introduction
- Question Navigation
- Multiple Choice Answers
- Answer Selection
- Quiz Submission
- Quiz Results
- Score Display
- Correct and Incorrect Answer Review
- Answer Explanations
- Retry Quiz
- Quiz Attempt History

### My Learning
- Enrolled Courses
- In-progress Courses
- Completed Courses
- Learning History
- Course Progress
- Continue Learning

### Bookmarks
- Saved Courses
- Saved Lessons
- Saved Resources
- Remove Bookmark

### Personal Notes
- Create Notes
- Edit Notes
- Delete Notes
- Notes Associated with Lessons
- Search Notes

### Saved Code
- Saved Playground Projects
- Open Saved Code
- Rename Saved Code
- Delete Saved Code

### Student Learning Assistant
- Explain Code
- Explain Errors
- Review Code
- Request Challenge Hints
- Summarize Lessons
- Ask Programming Questions
- Display AI Responses
- Loading and Error States

The learning assistant should be integrated naturally into the learning experience rather than becoming the primary interface of the website.

### Achievements
- Achievement Collection
- Learning Milestones
- Completion Badges
- Achievement Progress

### Certificates
- Certificate Listing
- Certificate Preview
- Certificate Download

### Profile & Settings
- User Profile
- Profile Picture
- Edit Profile
- Change Password
- Account Settings
- Theme Preferences
- Notification Preferences

## 6. Administration Platform — Kekoding Studio

### Admin Layout
- Administration Sidebar
- Header
- Breadcrumb Navigation
- Global Search
- Account Menu
- Collapsible Navigation
- Responsive Administration Layout

### Overview Dashboard
- Total Users
- Total Courses
- Total Chapters
- Total Lessons
- Total Challenges
- Total Quizzes
- Published and Draft Content
- Learning Activity Statistics
- Recent Administrative Activities

### Category Management
- Category Listing
- Create Category
- Edit Category
- Delete Category
- Category Status

### Programming Language Management
- Language Listing
- Create Language
- Edit Language
- Delete Language
- Language Icon and Information

### Course Management
- Course Listing
- Create Course
- Edit Course
- Delete Course
- Course Thumbnail
- Course Information
- Course Categories
- Difficulty Level
- Prerequisites
- Learning Objectives
- Publication Status
- Curriculum Management

### Chapter Management
- Chapter Listing
- Create Chapter
- Edit Chapter
- Delete Chapter
- Chapter Ordering
- Course Association

### Lesson Management
- Lesson Listing
- Create Lesson
- Edit Lesson
- Delete Lesson
- Lesson Ordering
- Rich Text or Markdown Content Editor
- Code Blocks
- Code Examples
- Images and Attachments
- Lesson Preview
- Publication Status

### Curriculum Builder
- Course Curriculum Overview
- Chapter Management
- Lesson Management
- Reorder Chapters
- Reorder Lessons
- Expand and Collapse Chapters
- Content Status Indicators

### Quiz Management
- Quiz Listing
- Create Quiz
- Edit Quiz
- Delete Quiz
- Question Builder
- Answer Option Management
- Correct Answer Selection
- Answer Explanations
- Quiz Preview

### Coding Challenge Management
- Challenge Listing
- Create Challenge
- Edit Challenge
- Delete Challenge
- Problem Editor
- Starter Code Editor
- Test Case Management
- Difficulty Selection
- Language Selection
- Challenge Preview

### Roadmap Management
- Roadmap Listing
- Create Roadmap
- Edit Roadmap
- Delete Roadmap
- Roadmap Step Management
- Related Course Selection
- Step Ordering
- Roadmap Preview

### Resource Management
- Resource Listing
- Create Resource
- Edit Resource
- Delete Resource
- Resource Categories
- File Attachments
- External References

### Glossary Management
- Term Listing
- Create Term
- Edit Term
- Delete Term
- Term Definitions
- Related Terms

### Media Library
- File Listing
- Grid View
- List View
- File Upload
- Drag-and-Drop Upload
- Upload Progress
- File Preview
- File Search
- File Filtering
- File Metadata
- Rename File
- Delete File
- Copy File URL
- Media Selection Dialog

### User Management
- User Listing
- User Search
- User Filtering
- User Detail
- Edit User
- Account Status Management
- Role Assignment

### Role & Permission Management
- Role Listing
- Permission Listing
- Create Role
- Edit Role
- Assign Permissions

### Achievement Management
- Achievement Listing
- Achievement Configuration
- Badge Management
- Achievement Criteria

### Certificate Management
- Certificate Listing
- Certificate Information
- Certificate Preview

### SEO Management
- SEO Title
- Meta Description
- URL Slug
- Canonical URL
- Open Graph Image
- Open Graph Metadata
- Indexing Configuration
- Search Result Preview

### Website Settings
- Website Information
- Website Logo
- Favicon
- Branding Settings
- General Configuration
- Social Media Links
- Footer Configuration

### Activity Logs
- Administrator Activities
- Action Details
- Activity Timestamp
- Search and Filtering

## 7. Admin Content Assistant

Provide an integrated content generation interface within Kekoding Studio.

- Generate Course Outline
- Generate Chapter Outline
- Generate Lesson Content
- Generate Code Examples
- Generate Exercises
- Generate Quizzes
- Generate Coding Challenges
- Generate Summaries
- Improve Existing Content
- Translate Content
- Generate SEO Metadata

The interface must support:

- Generation Configuration
- Prompt Input
- Content Context Selection
- Generation Progress
- Generated Content Preview
- Edit Generated Content
- Regenerate Content
- Apply Generated Content
- Save as Draft
- Error Handling

AI-generated content must not be automatically published without administrator review.

## 8. Shared Interface Components

Create reusable components that can be used across different modules.

- Buttons
- Form Inputs
- Text Areas
- Select Components
- Checkboxes
- Radio Buttons
- Search Inputs
- Cards
- Tables
- Pagination
- Tabs
- Badges
- Progress Indicators
- Dropdown Menus
- Dialogs
- Confirmation Dialogs
- Drawers
- Tooltips
- Toast Notifications
- Breadcrumbs
- Navigation Components
- File Upload Components
- Content Editors
- Code Editors
- Skeleton Loaders
- Empty States
- Error States

Avoid duplicating components that provide the same functionality.

## 9. State Management

Frontend must demonstrate the required state management concepts:

- Zustand State Management
- React Context
- React Hooks
- Local Component State
- Dynamic Component Rendering
- Conditional Rendering
- Shared Application State

State management responsibilities must be clearly separated.

Avoid storing the same data redundantly in multiple state management mechanisms.

## 10. Routing & Access Control

- Public Routes
- Authentication Routes
- Student Routes
- Administrator Routes
- Protected Routes
- Role-Based Navigation
- Unauthorized Access Page
- Not Found Page
- Route Redirection
- Dynamic Content Routes

Frontend access control must follow the authentication and authorization rules defined by the backend.

Backend authorization remains the source of truth for all protected operations.

## 11. API Integration

- Centralized API Communication
- Authentication Integration
- Course API Integration
- Chapter API Integration
- Lesson API Integration
- Enrollment API Integration
- Learning Progress API Integration
- Quiz API Integration
- Coding Challenge API Integration
- Media API Integration
- User Management API Integration
- AI API Integration
- SEO API Integration
- Site Settings API Integration

All API interactions must provide appropriate:

- Loading States
- Success Feedback
- Error Feedback
- Validation Feedback
- Empty States
- Pagination
- Filtering
- Sorting

Do not duplicate backend business logic within the frontend.

## 12. SEO Requirements

Apply SEO and dynamic SEO to publicly accessible content.

- Dynamic Page Title
- Dynamic Meta Description
- Canonical URL
- Open Graph Metadata
- Structured Data
- Semantic HTML
- Accessible Image Alt Text
- Search Engine Friendly URLs
- Sitemap Integration
- Indexing Configuration
- Social Sharing Metadata

SEO metadata must be obtained dynamically from the backend where applicable.

Public content must use a rendering approach that supports search engine discoverability. Do not rely exclusively on client-side metadata updates.

Private student pages, authentication pages, and administration pages should not be indexed.

## 13. Usability & Accessibility

- Responsive Desktop Layout
- Responsive Tablet Layout
- Responsive Mobile Layout
- Consistent Navigation
- Clear User Feedback
- Accessible Form Labels
- Keyboard Navigation
- Visible Focus States
- Readable Typography
- Sufficient Color Contrast
- Predictable Interface Behavior
- Confirmation for Destructive Actions
- Consistent Loading States
- Helpful Error Messages

## 14. Main User Flows

### Guest Flow
Homepage → Explore Courses → Course Detail → Register or Login → Enroll Course

### Student Learning Flow
Student Dashboard → Enrolled Course → Chapter → Lesson → Exercise or Quiz → Complete Lesson → Update Progress

### Coding Challenge Flow
Challenge Catalog → Challenge Detail → Write Code → Run Code → Submit Solution → View Result

### Administrator Content Flow
Admin Dashboard → Create Course → Create Chapters → Create Lessons → Add Learning Content → Preview → Publish

### AI Content Generation Flow
Select Content → Configure Generation → Generate Content → Review → Edit → Save Draft → Publish

## 15. General Development Rules

- Use React without Next.js.
- Follow a modular development approach.
- Implement reusable and maintainable components.
- Integrate with existing backend API contracts.
- Do not independently modify backend contracts.
- Avoid hardcoded production data.
- Keep UI logic separate from business logic.
- Avoid redundant components and state.
- Maintain consistent design patterns.
- Never expose API keys or sensitive credentials.
- Provide proper loading, empty, success, and error states.
- Maintain responsive layouts.
- Follow usability and accessibility principles.
- Document each completed module.
- Test each module before moving to the next.
- Preserve existing functionality when developing additional modules.
- Avoid unnecessary dependencies and features.

## 16. Frontend Development Priorities

### Phase 1 — Frontend Foundation
- Design System
- Shared Components
- Application Layouts
- Routing
- Theme Management
- State Management
- API Integration
- Authentication Integration

### Phase 2 — Administration Platform
- Admin Layout
- Admin Dashboard
- Category Management
- Programming Language Management
- Course Management
- Chapter Management
- Lesson Management
- Curriculum Builder
- Media Library
- User Management
- Content Assistant
- SEO Management

### Phase 3 — Public Website
- Homepage
- Course Catalog
- Course Detail
- Public Learning Pages
- Search
- Authentication Pages
- Dynamic SEO

### Phase 4 — Student Workspace
- Student Dashboard
- Course Enrollment
- Learning Interface
- Learning Progress
- Bookmarks
- Personal Notes
- Quiz Interface

### Phase 5 — Interactive Learning
- Code Playground
- Coding Challenges
- Learning Roadmaps
- Student Learning Assistant
- Learning Resources
- Glossary

### Phase 6 — Optional Expansion
- Achievements
- Certificates
- Notifications
- Advanced Learning Statistics
- Personalized Recommendations

### Phase 7 — Final Integration
- End-to-End Testing
- Responsive Testing
- Usability Testing
- Accessibility Testing
- SEO Validation
- Performance Optimization
- Final Documentation

## 17. Initial Agent Instructions

Read PROJECT_OVERVIEW.md and the existing backend documentation before implementing frontend modules.

Understand the entire frontend scope and its relationship with the backend.

Do not implement all frontend features simultaneously.

Do not invent API endpoints, response structures, or database fields.

Use the existing backend implementation and API documentation as the source of truth.

If required backend functionality is unavailable, document the missing dependency instead of silently creating a conflicting implementation.

Development must proceed incrementally, one module at a time.

Do not finalize additional frontend libraries, directory structures, or visual design decisions until further instructions are provided.

The feature list represents the overall product vision. Prioritize the core academic requirements before implementing optional features.
