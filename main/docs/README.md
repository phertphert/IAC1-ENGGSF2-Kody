# Kody Documentation Index

Authoritative architecture, policy, implementation, and operational documentation for the Kody platform.

## Core Architecture & Status
- [Architecture Conventions](architecture.md) — Modular monolith layout, security invariants, database boundaries, and coding standards
- [Implementation Status Map](implementation-status.md) — Master feature traceability index
- [Deferred Features Register](deferred-features.md) — Explicitly paused third-party activations and future scope
- [Current Learning Policy](current-learning-policy.md) — Progression, XP, KodeBits, streaks, and admission rules
- [System Scope Review](system-scope-review-2026-11-13.md) — Full-system consolidation scope review
- [Refactoring Review](refactoring-review-2026-10-26.md) — Query-budget, projection, and maintainability roadmap
- [Static Analysis Scope](static-analysis-2026-11-18.md) — PHPStan / Larastan boundaries (`composer analyse`)
- [Runtime Baseline Decision](runtime-baseline-decision.md) — PHP 8.4, Node 22, and PostgreSQL 17 baseline

## Learning, Tower & Games
- [Tower & Media Implementation](tower-and-media-implementation.md) — Editable Tower architecture, private document uploads, and Office previews
- [Three-Track Tower Expansion](tower-skill-expansion.md) — 80-level Beginner, Intermediate, and Expert track design
- [Tower Content Guide](tower-content-guide.md) & [Teaching Matrix](tower-teaching-matrix.md) — Curriculum authoring standards and concept coverage
- [Game Overhaul](game-overhaul-2026-11-21.md) & [Game Workspace Rework](game-workspace-rework-2026-11-19.md) — Focused play panes, direct controls, and shared interpreters
- [Arcade Templates Implementation](arcade-templates-implementation.md), [Garden Designer](garden-designer-implementation.md), & [Game Presets](game-presets-implementation.md) — Configurable game engines and presets
- [Platform Completion & Mixed Quizzes](platform-completion-implementation.md) & [Play Implementation](play-implementation.md) — Multi-question mixed quizzes and assessment validation
- [Consolidated Learner Flow](consolidated-learner-flow.md) & [Gamified Journey Flow](gamified-journey-flow.md) — Course trails, continuations, and progression HUD
- [Kody World Implementation](kody-world-implementation.md) & [Page Guides & Game Lobbies](page-guides-and-game-lobbies.md) — Branding art, companion, and contextual guides

## Creator Studio, Courses & Coding Challenges
- [Creator Studio Implementation](creator-studio-implementation.md) & [Creator Workflow Clarity](creator-workflow-clarity-2026-11-19.md) — Module authoring, review submission, and form ergonomics
- [Course Composition](course-composition-implementation.md) & [Course Learning](course-learning-implementation.md) — Sequential course paths, revisions, and enrollments
- [Challenge Studio](challenge-studio-implementation.md) & [Challenge Submissions](challenge-submission-implementation.md) — Authoring test cases, Judge0 evaluation pipeline, and attempt limits
- [Weekly Challenge Plan](weekly-challenge-plan.md) — Scheduled weekly competitions and immutable published results
- [Simple Learning & Creator Credibility](simple-learning-and-creator-credibility.md) & [Creator Insights & Support](creator-insights-and-support.md) — Public creator profiles, qualification badges, and private analytics
- [Content Moderation & Withdrawal](content-withdrawal-implementation.md), [Content Deletion](content-deletion-implementation.md), & [Content Feedback](content-feedback-implementation.md)

## Accounts, Security & Governance
- [Account Implementation Plan](account-implementation-plan.md) & [Login Implementation](login-implementation.md) — Registration, email/OTP verification, lockouts, and single-session enforcement
- [Google Authentication](google-authentication-implementation.md) — OAuth linking and sign-in flow
- [Account Governance](account-governance-implementation.md), [Archival](account-archival-implementation.md), & [Deletion Plan](account-deletion-plan.md) — Enforcements, erasure, and privacy retention
- [Creator Review](creator-review-implementation.md), [Contributor Application](contributor-application-plan.md), & [Moderator Appointments](moderator-appointments-implementation.md)
- [Profile Editing](profile-editing-implementation.md), [Recovery Profile](recovery-profile-implementation.md), & [Support Corrections](support-profile-corrections-implementation.md)
- [FAQ Implementation](faq-implementation.md)

## Economy, Finance & Reporting
- [Economy & Launch Decisions](economy-and-launch-decisions.md) & [Economy Implementation](economy-implementation.md) — Ledger-owned KodeBits, entitlements, and payouts
- [System Reports](system-reports-implementation.md) & [Financial Report Reads](financial-report-reads-2026-11-18.md) — Calendar cash reconciliation, expenses, and PDF/XLSX exports
- [Sustainability Analysis](sustainability-analysis.md) — Pricing and payout planning model

## UI, Accessibility & Front-End Architecture
- [Interface Implementation](interface-implementation.md) & [Style Audit](style-audit-2026-11-22.md) — Shared semantic tokens, focus surfaces, and WCAG AA accessibility
- [Page-Specific Assets](page-specific-assets-2026-11-19.md) — Vite entry points and script stacking
- [Navigation & Feedback](navigation-and-feedback-implementation.md), [Navigation Discovery](navigation-discovery-2026-11-18.md), & [Workflow Quality Audit](workflow-quality-audit.md)
- [Form Guidance Inventory](form-guidance-inventory.md) — Inline validation and accessibility contracts

## Setup, Operations & Verification
- [Local Administrator & Role Accounts Setup](local-administrator-setup.md) & [Role Demonstration](role-application-demonstration.md)
- [Integration Setup](integration-setup.md), [Third-Party Account Setup Guide](third-party-account-setup-guide.md), & [Xendit Local Sandbox](xendit-local-sandbox.md)
- [Deployment & Operations](deployment-operations.md), [Render & Supabase Guide](render-supabase.md), & [Security & Operations Consolidation](consolidation-security-and-operations.md)
- [Acceptance Verification](acceptance-verification.md), [Requirements Acceptance Audit](requirements-acceptance-audit.md), & [Release Evidence Index](release-evidence-index.md)
