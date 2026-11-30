# Manufacturing Document Intelligence System (MDIS)

MDIS is a Laravel-based portfolio project for managing manufacturing documents and supporting AI-assisted classification, structured data extraction, validation, human correction, and managerial review.

## Main workflow
1. Staff uploads a PDF.
2. The processing pipeline prepares the file and performs classification/extraction.
3. Extracted values are normalized and validated.
4. Staff reviews and corrects the result.
5. Staff submits the document for review.
6. Manager approves or rejects it.
7. The system retains a verified snapshot and relevant activity history.
8. Dashboard/reporting presents operational information.

## Roles
| Role | Responsibility |
|---|---|
| Administrator | System and access administration. Broad privileges; do not publish unrestricted admin credentials. |
| Staff | Uploads and manages own documents, processes them, corrects extraction, and submits for review. |
| Manager | Reviews submitted documents and approves or rejects them. |

## Technology
Confirmed project foundation: PHP, Laravel 11, MySQL, Laravel Breeze, Spatie Laravel Permission, Eloquent, private filesystem storage, Laravel queue/database queue, and an AI provider abstraction with Mock and Gemini provider foundations.

The project notes mention Groq + Qwen as a candidate real-provider combination. Do not claim it is active until credentials and an end-to-end real-provider test have succeeded.

## Local development
The documented development environment is Windows 11 + Laragon. The local URL used was `http://manufacturing-document-intelligence.test`.

Generic Laravel setup outline (verify the repository's actual `.env.example`, migrations, and package scripts first):

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Run `php artisan queue:work` in a separate terminal if document processing relies on queued jobs.

## Demo access
Demo users are configured through environment variables and `DemoAccountSeeder`, gated by `DEMO_MODE=true`. Public login should expose only approved, least-privilege credentials. The current administrator role is broad and should not be published until a restricted demo-admin role is implemented and tested.

## Deployment note
The previous public preview used Cloudflare Quick Tunnel to a local Laragon/Apache environment. Quick Tunnel URLs can change; the local machine and services must remain online. This is a temporary preview, not permanent production hosting.

## Documentation
- [Architecture](docs/ARCHITECTURE.md)
- [Workflow](docs/WORKFLOW.md)
- [User Guide](docs/USER_GUIDE.md)
- [Development](docs/DEVELOPMENT.md)
- [Security](docs/SECURITY.md)
- [Portfolio Case Study](docs/CASE_STUDY.md)
- [Release Checklist](docs/RELEASE_CHECKLIST.md)

## Status honesty
Project notes report implementation and testing of major document, AI/mock processing, validation, correction, review/approval, and frontend flows to varying extents. Unit tests were reported complete; additional essential QA was scoped. Do not describe the application as production-ready solely because it is reachable through a tunnel.
