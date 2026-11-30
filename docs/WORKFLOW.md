# Main Workflow

```mermaid
flowchart TD
 A[Staff uploads PDF] --> B[Store document privately]
 B --> C[Queue processing job]
 C --> D[Prepare / process PDF]
 D --> E[AI classification and extraction]
 E --> F[Normalize extracted values]
 F --> G[Validate fields and formats]
 G --> H[Staff reviews extracted data]
 H --> I{Corrections needed?}
 I -- Yes --> J[Staff corrects fields]
 J --> H
 I -- No --> K[Staff submits for review]
 K --> L[Manager reviews]
 L --> M{Decision}
 M -- Approve --> N[Save verified snapshot]
 M -- Reject --> O[Record rejection reason]
 O --> H
 N --> P[Dashboard / reporting / audit trail]
```

## Negative scenarios
- Processing failure should preserve a meaningful failure state and processing log; retry behavior depends on queue configuration.
- Unauthorized approval attempts must be rejected server-side.
- Private files must not be accessible by guessing a public URL.

## Demo scenario
1. Sign in as Staff and upload a synthetic PDF.
2. Wait for processing.
3. Inspect classification and extracted fields.
4. Correct a field if appropriate and submit for review.
5. Sign in as Manager and approve or reject.
6. Verify resulting status and available audit/verified records.

Use synthetic documents only.
