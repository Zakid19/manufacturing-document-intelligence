<?php

return [
  'default' => env('AI_PROVIDER', 'mock'),

  'providers' => [
    'groq' => [
      'base_url' => env(
        'GROQ_BASE_URL',
        'https://api.groq.com/openai/v1'
      ),
      'api_key' => env('GROQ_API_KEY'),
      'model' => env('GROQ_MODEL', 'qwen/qwen3.8-27b'),
      'timeout' => (int) env('GROQ_TIMEOUT', 90),
      'connect_timeout' => (int) env('GROQ_CONNECT_TIMEOUT', 15),
      'generation' => [
        'temperature' => (float) env('GROQ_TEMPERATURE', 0.1),
        'max_completion_tokens' => (int) env(
          'GROQ_MAX_COMPLETION_TOKENS',
          8192
        ),
      ],
    ],
  ],

  'generation' => [
    'temperature' => 0.1,
    'maxOutputTokens' => 8192,
  ],

  'classification' => [
    'min_confidence' => (float) env(
      'AI_CLASSIFICATION_MIN_CONFIDENCE',
      0.65
    ),
  ],
];
