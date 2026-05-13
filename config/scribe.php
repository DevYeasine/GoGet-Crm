<?php

use Knuckles\Scribe\Extracting\Strategies;

return [

    /*
    |--------------------------------------------------------------------------
    | General
    |--------------------------------------------------------------------------
    */
    'theme'       => 'default',
    'title'       => 'CRM Backend API',
    'description' => 'A comprehensive CRM platform built with Laravel 12. Covers Leads, Clients, Appointments, Filing Pipelines, Compliance Alerts, Documents, Email Drafts, Automation Rules, and Invoices.',
    'base_url'    => env('APP_URL', 'http://localhost:8000'),
    'logo'        => false,
    'last_updated'=> 'Last updated: {date:F j, Y}',

    /*
    |--------------------------------------------------------------------------
    | Authentication — Sanctum Bearer Token
    |--------------------------------------------------------------------------
    | All routes require a bearer token obtained from POST /api/v1/login.
    | Routes annotated with @unauthenticated are excluded automatically.
    */
    'auth' => [
        'enabled'    => true,
        'default'    => true,
        'in'         => 'bearer',
        'name'       => 'Authorization',
        'use_value'  => env('SCRIBE_AUTH_KEY'),
        'placeholder'=> '{YOUR_BEARER_TOKEN}',
        'extra_info' => 'Obtain a token by calling **POST /api/v1/login**. Include it as `Authorization: Bearer {token}` on every protected request.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    */
    'routes' => [
        [
            'match' => [
                'prefixes' => ['api/*'],
                'domains'  => ['*'],
            ],
            'include' => [],
            'exclude' => [],
            'apply'   => [
                'headers' => [
                    'Accept'       => 'application/json',
                    'Content-Type' => 'application/json',
                ],
                // Disable live response calls — use @response docblocks instead.
                'response_calls' => [
                    'methods'             => [],
                    'config'              => [],
                    'queryParams'         => [],
                    'bodyParams'          => [],
                    'fileParams'          => [],
                    'cookies'             => [],
                ],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Intro text (shown at the top of the docs)
    |--------------------------------------------------------------------------
    */
    'intro_text' => <<<'INTRO'
Welcome to the **CRM Backend API** documentation.

## Authentication
All endpoints (except `/auth/register` and `/auth/login`) require a valid Sanctum Bearer token.

1. Call `POST /api/v1/login` with `email` and `password`.
2. Copy the `access_token` from the response.
3. Set `Authorization: Bearer <token>` on every subsequent request.

## Response Format
Every response follows this envelope:
```json
{
  "success": true | false,
  "message": "Human-readable message",
  "data":    { ... } | [ ... ] | null
}
```
Paginated list responses also include `meta` and `links` objects.

## Roles
| Role | Access |
|------|--------|
| `user` | Standard read/write |
| `manager` | Approve filing pipelines |
| `accounting` | Secure client fields |
| `admin` | Full access including Automation Rules (admin-only) |
INTRO,

    /*
    |--------------------------------------------------------------------------
    | Example code languages shown in docs
    |--------------------------------------------------------------------------
    */
    'example_languages' => ['bash', 'javascript', 'php', 'python'],

    /*
    |--------------------------------------------------------------------------
    | Groups / Ordering
    |--------------------------------------------------------------------------
    */
    'groups' => [
        'default_group' => 'Endpoints',
        'order'         => [
            'Authentication',
            'Activity Log',
            'Leads',
            'Clients',
            'Appointments',
            'Filing Pipelines',
            'Compliance Alerts',
            'Documents',
            'Document Checklists',
            'Email Drafts',
            'Automation Rules',
            'Invoices',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Postman Collection Export
    |--------------------------------------------------------------------------
    | Generated at: public/docs/collection.json
    | Import into Postman via: File > Import > Link or file.
    */
    'postman' => [
        'enabled'   => true,
        'overrides' => [
            'info.version'     => '1.0.0',
            'info.description' => 'CRM Backend API — Postman collection with all endpoints.',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | OpenAPI / Swagger Export
    |--------------------------------------------------------------------------
    | Generated at: public/docs/openapi.yaml
    */
    'openapi' => [
        'enabled'   => true,
        'overrides' => [
            'info.version' => '1.0.0',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Try It Out (interactive docs)
    |--------------------------------------------------------------------------
    */
    'try_it_out' => [
        'enabled'  => true,
        'base_url' => null,
        'use_csrf' => false,
        'csrf_url' => '/sanctum/csrf-cookie',
    ],

    /*
    |--------------------------------------------------------------------------
    | Extraction Strategies
    |--------------------------------------------------------------------------
    */
    'strategies' => [
        'metadata' => [
            Strategies\Metadata\GetFromDocBlocks::class,
            Strategies\Metadata\GetFromMetadataAttributes::class,
        ],
        'urlParameters' => [
            Strategies\UrlParameters\GetFromLaravelAPI::class,
            Strategies\UrlParameters\GetFromUrlParamAttribute::class,
            Strategies\UrlParameters\GetFromDocBlocks::class,
        ],
        'queryParameters' => [
            Strategies\QueryParameters\GetFromFormRequest::class,
            Strategies\QueryParameters\GetFromInlineValidator::class,
            Strategies\QueryParameters\GetFromQueryParamAttribute::class,
            Strategies\QueryParameters\GetFromDocBlocks::class,
        ],
        'headers' => [
            Strategies\Headers\GetFromRouteRules::class,
            Strategies\Headers\GetFromHeaderAttribute::class,
            Strategies\Headers\GetFromDocBlocks::class,
        ],
        'bodyParameters' => [
            Strategies\BodyParameters\GetFromFormRequest::class,
            Strategies\BodyParameters\GetFromInlineValidator::class,
            Strategies\BodyParameters\GetFromBodyParamAttribute::class,
            Strategies\BodyParameters\GetFromDocBlocks::class,
        ],
        'responses' => [
            Strategies\Responses\UseResponseAttributes::class,
            Strategies\Responses\UseTransformerTags::class,
            Strategies\Responses\UseApiResourceTags::class,
            Strategies\Responses\UseResponseTag::class,
            Strategies\Responses\UseResponseFileTag::class,
            Strategies\Responses\ResponseCalls::class,
        ],
        'responseFields' => [
            Strategies\ResponseFields\GetFromResponseFieldAttribute::class,
            Strategies\ResponseFields\GetFromDocBlocks::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Miscellaneous
    |--------------------------------------------------------------------------
    */
    'fractal'   => ['serializer' => null],
    'faker_seed'=> null,
    'database_connections_to_transact' => [config('database.default')],
    'routeMatcher' => \Knuckles\Scribe\Matching\RouteMatcher::class,

];
