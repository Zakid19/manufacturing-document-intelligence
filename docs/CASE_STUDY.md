# Portfolio Case Study: MDIS

## Overview
Manufacturing Document Intelligence System (MDIS) explores how AI-assisted document processing can support manufacturing document workflows.

## Problem
Operational information may be stored in PDFs. Manually locating and re-entering that information can be repetitive and may lead to inconsistent data entry.

## Solution
MDIS supports document upload, AI-assisted classification and extraction, normalization and validation, staff correction, and manager approval/rejection.

## Capabilities
- Role-based access for Administrator, Staff, and Manager.
- PDF upload and private document management.
- AI provider abstraction with Mock and Gemini foundations documented.
- Classification, structured extraction, normalization, and validation.
- Human review and correction.
- Manager approval/rejection workflow.
- Verified snapshot and audit-traceability concepts.
- Dashboard and reporting capabilities.

## Engineering
The application follows a Laravel Modular Monolith approach with Identity, Documents, Processing, AI, Intelligence, Workflow, Reporting, and Audit responsibilities.

## Verification and limitations
Project notes report successful implementation/testing of major flows to varying extents, including Mock-based processing. Unit tests were reported complete; further essential QA was scoped. Add measured test counts, extraction accuracy, processing time, or real-provider results only after collecting evidence.

Next steps: generate physical ERD from migrations, verify real-provider flow, complete essential security/regression checks, and replace temporary tunnel hosting if a permanent demo is needed.
