# Document module

Purpose: Private storage and metadata for sensitive attachments such as sick notes and doctor letters.

Public API: `Contracts\DocumentStore`, `DTOs\DocumentReference`, and document events.

Owns: Document metadata tables and models (private). Files live on the private disk.

Depends on: None.

Key rules: Serve attachments only through authorized routes. Restrict by role and Policy. Never log file contents.

How to test: `composer test -- --filter=Document`

Gotchas: Use the `private` filesystem disk. Public URLs are forbidden for health-related files.
