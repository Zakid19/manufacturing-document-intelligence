
<?php

return [
  /*
    |--------------------------------------------------------------------------
    | Document Storage
    |--------------------------------------------------------------------------
    |
    | Uploaded business documents must remain on private storage.
    | Do not use the public filesystem disk for confidential documents.
    |
    */

  'disk' => env('DOCUMENT_STORAGE_DISK', 'local'),

  'directory' => env(
    'DOCUMENT_STORAGE_DIRECTORY',
    'documents'
  ),

  /*
    |--------------------------------------------------------------------------
    | Upload Restrictions
    |--------------------------------------------------------------------------
    */

  'max_file_size_kb' => (int) env(
    'DOCUMENT_MAX_FILE_SIZE_KB',
    10240
  ),

  'allowed_extensions' => [
    'pdf',
  ],

  'allowed_mime_types' => [
    'application/pdf',
  ],

  /*
    |--------------------------------------------------------------------------
    | File Integrity
    |--------------------------------------------------------------------------
    */

  'hash_algorithm' => 'sha256',
];
