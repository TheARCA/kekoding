# KEKODING — PROJECT OVERVIEW

## 1. Project Description

Kekoding adalah platform pembelajaran pemrograman interaktif berbasis web yang ditujukan untuk pelajar, mahasiswa, dan programmer pemula.

Platform ini memungkinkan pengguna mempelajari pemrograman melalui materi terstruktur, contoh kode, latihan interaktif, kuis, coding challenges, dan learning roadmaps.

Kekoding juga memiliki sistem administrasi berbasis Content Management System (CMS) untuk mengelola seluruh konten pembelajaran secara dinamis.

Artificial Intelligence digunakan sebagai fitur pendukung pembelajaran dan pengelolaan konten, bukan sebagai identitas utama platform.

## 2. Project Identity

- Project Name: Kekoding
- Tagline: Belajar. Ngoding. Berkembang.
- Project Type: Interactive Programming Learning Platform
- Primary Language: Bahasa Indonesia
- Target Audience: Students and Beginner Developers
- Development Approach: Modular Development
- Development Priority: Backend First, API First
- Application Type: Full-stack Web Application

## 3. User Roles

### Guest
- Mengakses halaman publik.
- Melihat katalog course.
- Melihat ringkasan kelas dan judul lesson; membaca isi materi memerlukan login serta email terverifikasi.
- Melihat learning roadmaps.
- Melihat coding challenges.
- Mengakses resources dan glossary.

### Student
- Seluruh akses guest.
- Mengikuti course.
- Mengerjakan kuis dan coding challenges.
- Menyimpan progress pembelajaran.
- Menyimpan bookmark dan catatan.
- Menggunakan code playground.
- Menggunakan learning assistant.
- Mengakses student dashboard.

### Administrator
- Mengelola seluruh konten pembelajaran.
- Mengelola pengguna dan hak akses.
- Mengelola file dan media.
- Mengelola publikasi konten.
- Menggunakan AI Content Assistant.
- Mengelola SEO dan konfigurasi website.
- Melihat statistik platform.

## 4. Public Website Features

- Landing Page
- Course Catalog
- Course Detail
- Learning Pages
- Course Categories
- Programming Languages
- Learning Roadmaps
- Coding Challenge Catalog
- Code Playground
- Learning Resources
- Programming Glossary
- Global Search
- Search and Filtering
- About Page
- Authentication Pages

## 5. Authentication and Account Features

- User Registration
- User Login
- User Logout
- Forgot Password
- Reset Password
- User Profile
- Account Settings
- Role-Based Access Control
- Account Status Management
- Authentication and Authorization

## 6. Learning Features

- Course Enrollment
- Structured Learning Materials
- Chapter and Lesson Navigation
- Code Examples
- Interactive Code Playground
- Coding Challenges
- Coding Submissions
- Interactive Quizzes
- Quiz Scoring
- Answer Explanations
- Learning Progress Tracking
- Learning History
- Continue Learning
- Bookmarks
- Personal Notes
- Learning Statistics
- Student Dashboard
- Achievements
- Certificates

## 7. Learning Content Hierarchy

- Category
  - Course
    - Chapter
      - Lesson
        - Theory
        - Code Examples
        - Exercises
        - Quizzes
        - Supporting Resources

Seluruh konten pembelajaran harus bersifat dinamis dan dapat dikelola melalui admin dashboard.

Hindari hardcoded learning content pada frontend.

## 8. Learning Content Categories

### Web Development
- HTML
- CSS
- JavaScript
- TypeScript

### Frontend Development
- React
- Tailwind CSS
- Responsive Web Design

### Backend Development
- PHP
- Laravel
- Node.js
- REST API

### Database
- SQL
- MySQL
- PostgreSQL
- Database Fundamentals

### General Programming
- Python
- Java
- C
- C++

### Software Engineering
- Algorithms
- Data Structures
- Object-Oriented Programming
- Clean Code
- Design Patterns
- Software Testing

### Developer Tools
- Git
- GitHub
- Terminal
- VS Code
- Postman

Daftar tersebut merupakan cakupan konten jangka panjang. Untuk versi awal, prioritaskan HTML, CSS, JavaScript, dan SQL.

## 9. Code Playground Features

- Interactive Code Editor
- Syntax Highlighting
- Code Execution
- Output Console
- Live Preview
- Reset Code
- Save Code
- Starter Code
- Error Display
- Multiple Files Support

Untuk versi awal, prioritaskan HTML, CSS, dan JavaScript.

Eksekusi kode pengguna harus dilakukan dalam lingkungan yang terisolasi dan tidak boleh memiliki akses langsung terhadap server backend atau data pengguna lainnya.

## 10. Coding Challenge Features

- Challenge Categories
- Programming Language Selection
- Difficulty Levels
- Challenge Description
- Problem Statement
- Starter Code
- Expected Output
- Test Cases
- Code Submission
- Submission Validation
- Submission Results
- Submission History
- Challenge Hints
- Challenge Completion Tracking

## 11. Quiz Features

- Multiple Choice Questions
- Answer Options
- Automatic Scoring
- Correct Answer Validation
- Answer Explanations
- Quiz Results
- Quiz Attempt History
- Quiz Completion Tracking

## 12. Learning Roadmap Features

- Frontend Developer Roadmap
- Backend Developer Roadmap
- Full Stack Developer Roadmap
- Programming Fundamentals Roadmap
- Database Developer Roadmap
- Roadmap Steps
- Related Courses
- Roadmap Progress Tracking

## 13. Student Dashboard

- Learning Overview
- Enrolled Courses
- Continue Learning
- Completed Lessons
- Course Progress
- Quiz History
- Coding Challenge History
- Saved Code
- Bookmarks
- Personal Notes
- Learning Statistics
- Achievements
- Certificates
- Account Settings

## 14. Student Learning Assistant

AI-powered assistance untuk membantu pengguna memahami materi pembelajaran.

- Explain Code
- Explain Errors
- Code Review
- Generate Challenge Hints
- Summarize Lessons
- Explain Programming Concepts
- Learning Recommendations

Learning assistant harus berfokus pada pembelajaran dan pemahaman, bukan hanya memberikan jawaban lengkap.

## 15. Administration Platform — Kekoding Studio

### Dashboard
- Platform Statistics
- User Statistics
- Course Statistics
- Learning Activity Statistics
- Recent Activities

### User Management
- User CRUD
- Role Management
- Permission Management
- Account Status Management

### Content Management
- Category Management
- Programming Language Management
- Course Management
- Chapter Management
- Lesson Management
- Code Example Management
- Quiz Management
- Question Management
- Coding Challenge Management
- Test Case Management
- Roadmap Management
- Resource Management
- Glossary Management

### Media Management
- File Upload
- Image Upload
- File Preview
- File Metadata
- File Organization
- File Download
- File Deletion
- Learning Attachments

### Publication Management
- Draft Content
- Published Content
- Archived Content
- Content Ordering
- Content Visibility
- Content Preview

### Additional Administration
- SEO Management
- Achievement Management
- Certificate Management
- Website Settings
- Branding Settings
- Administrator Activity Logs

## 16. Admin Content Assistant

AI-powered assistant untuk membantu administrator dalam membuat dan mengelola konten.

- Generate Course Outline
- Generate Chapter Outline
- Generate Lesson Content
- Generate Code Examples
- Generate Exercises
- Generate Quizzes
- Generate Coding Challenges
- Generate Lesson Summaries
- Improve Existing Content
- Translate Content
- Generate SEO Metadata

Seluruh hasil generasi AI harus dapat ditinjau, diedit, dan divalidasi oleh administrator sebelum dipublikasikan.

## 17. SEO Features

- Dynamic Page Titles
- Dynamic Meta Descriptions
- Custom URL Slugs
- Canonical URLs
- Open Graph Metadata
- Structured Data
- Dynamic Sitemap
- Robots Configuration
- Search Engine Indexing Control

SEO harus diterapkan pada halaman publik, terutama course, lesson, roadmap, dan resources.

## 18. Global Application Features

- Responsive Design
- Light Mode
- Dark Mode
- System Theme Preference
- Global Search
- Pagination
- Sorting and Filtering
- Notifications
- Loading States
- Empty States
- Error Handling
- Accessibility
- User Feedback
- Content Error Reporting

## 19. Academic Project Requirements

Project harus memenuhi requirement UAS Pemrograman Web berikut:

### Frontend
- Business Process
- User Flow
- Usability Principles
- React
- Component Rendering
- State Management
- React Context and Hooks
- Zustand State Management

### Backend
- Relational Database
- Object-Relational Mapping (ORM)
- Minimum 4 Database Relationships
- REST API
- Authentication and Authorization
- API Documentation using Swagger or Postman

### End User
- User Flow Implementation
- User-Friendly Interface
- SEO
- Dynamic SEO

### Administrator
- CRUD Operations
- Database Relationships
- File Management
- Routing
- AI Module

## 20. General Development Guidelines

- Use a modular development approach.
- Develop the backend before implementing the frontend.
- Follow an API-first development approach.
- Maintain separation of concerns between modules.
- Avoid redundant implementations.
- Avoid unnecessary architectural complexity.
- Keep business logic consistent across the application.
- Ensure every module has proper validation and authorization.
- Use dynamic data instead of hardcoded application content.
- Never expose sensitive credentials or API keys.
- Exclude environment files and secrets from version control.
- Provide proper error handling.
- Test each module independently.
- Maintain API documentation throughout development.
- Update project documentation after completing each module.
- Maintain a clear README and development changelog.
- Do not introduce unnecessary features outside the defined scope.
- Preserve existing functionality when developing new modules.

## 21. Development Priorities

### Phase 1 — Planning
- Project Requirements
- Business Process
- User Flow
- Module Definition
- Database Planning
- API Planning

### Phase 2 — Backend
- Backend Foundation
- Authentication and Authorization
- Learning Content Management
- Media Management
- Student Learning Management
- Quiz Management
- Coding Challenge Management
- AI Integration
- SEO Management
- Administration Services
- API Documentation
- Backend Testing

### Phase 3 — Admin Frontend
- Admin Dashboard
- Content Management Interfaces
- User Management Interfaces
- Media Library
- Content Assistant
- SEO Management

### Phase 4 — End User Frontend
- Public Website
- Course Catalog
- Learning Interface
- Student Dashboard
- Code Playground
- Quizzes
- Coding Challenges
- Learning Assistant

### Phase 5 — Final Integration
- Frontend and Backend Integration
- Functional Testing
- Security Testing
- Usability Testing
- SEO Validation
- Performance Optimization
- Final Documentation

## 22. Scope Control

The feature list represents the overall product vision, not a requirement to implement everything simultaneously.

Prioritize the core functionality required for the academic project. Advanced features such as certificates, achievements, multiple-language code execution, and personalized recommendations may be developed later.

## 23. Initial Agent Instructions

Understand the entire project overview before starting implementation.

Treat this document as the primary reference for the overall product scope.

Do not immediately implement the entire application. Do not generate frontend interfaces during the backend development stage.

Do not independently decide the final technology stack, database schema, directory structure, or architectural patterns until the relevant development instructions are provided.

Development will proceed incrementally, one module at a time, based on subsequent instructions.

Before implementing each module, identify its responsibilities, dependencies, business rules, and expected functionality.

Document all important implementation decisions and completed functionality.
