# Architecture Overview

## Style
MDIS uses a Modular Monolith: one Laravel application with internal business-domain boundaries.

| Module | Responsibility |
|---|---|
| Identity | Users, roles, permissions |
| Documents | Upload and document management |
| Processing | Jobs, queues, processing attempts |
| AI | Provider contracts, DTOs, provider implementations |
| Intelligence | Classification, extraction, normalization, validation |
| Workflow | Correction, review, approval |
| Reporting | Dashboard queries and reports |
| Audit | Activity history |

Eloquent models remain in `app/Models` in the documented structure.

## Conceptual component diagram

```mermaid
flowchart TD
 U[Staff / Manager / Administrator] --> WEB[Laravel Web Layer]
 WEB --> ID[Identity & Authorization]
 WEB --> DOC[Document Management]
 DOC --> FS[Private File Storage]
 DOC --> Q[Processing Queue]
 Q --> PDF[PDF Processing]
 PDF --> AI[AI Provider Abstraction]
 AI --> MOCK[Mock Provider]
 AI --> REAL[Configured Real Provider]
 PDF --> INTEL[Classification & Extraction]
 INTEL --> VAL[Normalization & Validation]
 VAL --> HR[Human Review & Correction]
 HR --> WF[Review / Approval Workflow]
 WF --> SNAP[Verified Snapshot]
 WEB --> REP[Reporting]
 WEB --> AUD[Audit Trail]
 ID --> DB[(MySQL)]
 DOC --> DB
 PDF --> DB
 INTEL --> DB
 WF --> DB
 REP --> DB
 AUD --> DB
```

This is a conceptual diagram, not a class-level map of the repository.

## AI abstraction
Project notes describe Mock and Gemini provider foundations. Mock supports deterministic testing without API quota. A real provider must be considered active only after credentials, structured output, error handling, and a full document flow are verified. Groq + Qwen is mentioned as a candidate, not confirmed active.

## Storage and data
MySQL stores application records and workflow state. Private filesystem storage holds uploaded documents. Laravel queue handles background processing where configured. Validation and human correction provide checks before managerial approval.

## Physical ERD
A precise ERD must be generated from the actual `database/migrations` and foreign keys. The source materials available for this document do not contain the full migration set; therefore this package does not invent table names or relationships. Generate the physical ERD from the repository before presenting it as the actual schema.
