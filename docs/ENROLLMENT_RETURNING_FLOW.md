# Returning (Old) Student Enrollment Flow

This document describes the behavior implemented when an admin sets a new enrollment period in MI2.

## Goal
When an administrator activates a new enrollment period, students and parents that have previous enrollments should be able to re-enroll (as returning/old students) immediately. The system should route them to the returning/old student enrollment form so they can fill and submit enrollments for the new period.

## Behavior implemented
1. Admin sets/activates a new enrollment period in the admin UI (handled by `PHP/process_enrollment_period.php`).
   - Existing enrollments with status `enrolled` will be set to `not_enrolled` (current behavior), and the new period is flagged active.
2. Users (students and parents) visiting the enrollment flow will be directed to a single entry page: `/enroll_select.php`.
   - `enroll_select.php` checks for an active enrollment period.
   - If the user already submitted an enrollment in the active period, they receive a notice and are directed to their dashboard.
   - If the user has one or more prior enrollments (created before the active period start) and has not yet enrolled in the active period, the page will automatically redirect them:
     - students -> `/student/old_student_enrollment.php`
     - parents -> `/Parent/parent_enrollment.php?returning=1`
   - If the user has no prior enrollments, they are offered the new application flow.

3. Parent flow updates
   - `Parent/parent_enrollment.php` now accepts `?returning=1` to prefill the old-student enrollment form from the parent's latest enrollment record and submit the returning-student enrollment (creates `application` + `application_details` + `enrollment`) and then redirects to payment.

## How to verify
1. Activate an enrollment period through the admin UI.
2. Log in as a student who has older enrollments (created before the new period) and visit `/enroll_select.php` — you should be redirected automatically to `/student/old_student_enrollment.php` to fill the returning-student form.
3. Log in as a parent who previously enrolled a child—visit `/enroll_select.php` — you should be redirected to `/Parent/parent_enrollment.php?returning=1` with form prefilled and able to submit an old-student enrollment.

## Notes and further improvements
- You can tweak the detection rule (currently uses `created_at < enrollment_period.start_date`) if you prefer a different eligibility criteria.

Note: The parent dashboard now shows the "School Year" for each child enrollment record directly under the enrollment status badge so parents can easily see which school year each enrollment belongs to.

Registrar requirements announcements: Registrar can now create "Requirement Sets" (announcements) for a specific school year and grade level. Requirement sets include an `Application Type` target (New Student, Returning or Both) and default to `New Student`. The system shows requirement sets only when:

- the requirement's `application_type` is `New Student` or `Both`, and
- the child's original application (`application_details.application_type`) is `New Student`, and
- the child is marked `enrolled`.

In short: announcements are targeted at New Students by default; returning students will not see them unless a requirement set targets `Both` or `Returning` explicitly.

Important: Requirement sets represent physical documents that parents/students must submit in person to the Registrar office. The system does not accept photo uploads as proof — parents must provide original/physical copies when requested.
- For large schools you may want to precompute eligible lists or provide a bulk migrate tool when activating a new period.
- Consider adding tests and more validation for edge cases (missing columns, malformed dates).

---
File: `enroll_select.php` and `Parent/parent_enrollment.php` were modified to support the returning flow.
