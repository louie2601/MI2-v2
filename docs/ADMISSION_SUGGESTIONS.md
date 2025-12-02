Admission Suggestions — Features and Endpoints
===========================================

This document describes the suggestion features added to the Admission area to help admission officers process applications faster and avoid duplicates.

Features added
--------------
- Applicant autocomplete / typeahead for quick lookup (`PHP/search_applicants.php`).
- Recent applicants quick-picks (`PHP/recent_applicants.php`).
- Duplicate detection endpoint (`PHP/detect_duplicate_applicant.php`) and UI that shows likely duplicate applications when viewing application details or entering applicant information.

Where used
----------
- `admission/manage_applications.php` — search & recent picks, duplicate detection results are displayed in the details modal when viewing an application.
- `admission/admission_dashboard.php` — quick search box and recent applicant quick-picks were added.
- `student/new_application.php` — server-side duplicate detection before creating a new application (shows matches and requires a confirm checkbox to proceed).

Server endpoints
----------------
- `PHP/search_applicants.php?q=...` — search applicants (returns JSON list).
- `PHP/recent_applicants.php?limit=N` — list recent applicants.
- `PHP/detect_duplicate_applicant.php?first=...&last=...&birthdate=...&contact=...` — returns matching application candidates for manual review.

Notes & next steps
------------------
- Server-side duplicate prevention was added for the public `student/new_application.php` flow to avoid obvious duplicates. Parent-flow duplicate handling is surfaced through a suggestion UI to avoid accidental duplication during parent enrollment.
- Next improvements: add server-side duplicate prevention for parent enrollment flow and provide clear override options in a single UX flow so staff can resolve duplicates without losing form state.
