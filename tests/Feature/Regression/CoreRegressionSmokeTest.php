<?php

namespace Tests\Feature\Regression;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CoreRegressionSmokeTest extends TestCase
{
  public function test_public_homepage_remains_accessible(): void
  {
    $this->get(route('home'))
      ->assertOk();
  }

  public function test_critical_application_routes_remain_registered(): void
  {
    $routeNames = [
      'dashboard',
      'documents.index',
      'documents.create',
      'documents.store',
      'documents.show',
      'documents.preview',
      'documents.download',
      'documents.process',
      'documents.processing-status',
      'documents.submit-review',
      'reviews.index',
      'reviews.show',
      'reviews.approve',
      'reviews.reject',
      'reports.index',
      'reports.approvals',
      'reports.export',
      'audit-logs.index',
    ];

    foreach ($routeNames as $routeName) {
      $this->assertTrue(
        Route::has($routeName),
        "Expected route [{$routeName}] to remain registered."
      );
    }
  }

  public function test_guest_is_redirected_from_core_authenticated_pages(): void
  {
    $protectedUrls = [
      route('dashboard'),
      route('documents.index'),
      route('documents.create'),
      route('reports.index'),
      route('audit-logs.index'),
    ];

    foreach ($protectedUrls as $url) {
      $this->get($url)
        ->assertRedirect(route('login'));
    }
  }

  public function test_guest_cannot_access_document_detail_preview_or_download_endpoints(): void
  {
    $protectedUrls = [
      route('documents.show', ['document' => 1]),
      route('documents.preview', ['document' => 1]),
      route('documents.download', ['document' => 1]),
    ];

    foreach ($protectedUrls as $url) {
      $this->get($url)
        ->assertRedirect(route('login'));
    }
  }

  public function test_document_file_routes_keep_authentication_and_ownership_middleware(): void
  {
    $routeNames = [
      'documents.show',
      'documents.preview',
      'documents.download',
    ];

    foreach ($routeNames as $routeName) {
      $route = Route::getRoutes()->getByName($routeName);

      $this->assertNotNull($route);
      $middleware = $route->gatherMiddleware();

      $this->assertContains('auth', $middleware);
      $this->assertContains('active', $middleware);
      $this->assertContains('can:view,document', $middleware);
    }
  }

  public function test_document_upload_and_processing_routes_keep_required_guards(): void
  {
    $expectedMiddleware = [
      'documents.store' => [
        'auth',
        'active',
        'permission:documents.upload',
      ],
      'documents.process' => [
        'auth',
        'active',
        'can:process,document',
      ],
      'documents.submit-review' => [
        'auth',
        'active',
        'permission:reviews.submit',
        'can:view,document',
      ],
    ];

    foreach ($expectedMiddleware as $routeName => $required) {
      $route = Route::getRoutes()->getByName($routeName);

      $this->assertNotNull($route);

      foreach ($required as $middleware) {
        $this->assertContains(
          $middleware,
          $route->gatherMiddleware(),
          "Route [{$routeName}] is missing middleware [{$middleware}]."
        );
      }
    }
  }

  public function test_review_reporting_and_audit_routes_remain_authenticated_and_permission_gated(): void
  {
    $expectedMiddleware = [
      'reviews.index' => 'permission:reviews.view_all',
      'reviews.approve' => 'permission:reviews.approve',
      'reviews.reject' => 'permission:reviews.reject',
      'reports.index' => 'permission:reports.view',
      'reports.export' => 'permission:reports.export',
      'audit-logs.index' => 'permission:audit.view',
    ];

    foreach ($expectedMiddleware as $routeName => $permissionMiddleware) {
      $route = Route::getRoutes()->getByName($routeName);

      $this->assertNotNull($route);
      $middleware = $route->gatherMiddleware();

      $this->assertContains('auth', $middleware);
      $this->assertContains('active', $middleware);
      $this->assertContains($permissionMiddleware, $middleware);
    }
  }

  public function test_document_route_parameters_remain_numeric(): void
  {
    $routeNames = [
      'documents.show',
      'documents.preview',
      'documents.download',
      'documents.process',
      'documents.processing-status',
    ];

    foreach ($routeNames as $routeName) {
      $route = Route::getRoutes()->getByName($routeName);

      $this->assertNotNull($route);
      $this->assertSame(
        '[0-9]+',
        $route->wheres['document'] ?? null,
        "Route [{$routeName}] must constrain document IDs to numeric values."
      );
    }
  }
}
