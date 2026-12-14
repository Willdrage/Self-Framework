# Self-Framework

[![CI](https://github.com/Willdrage/Self-Framework/actions/workflows/tests.yml/badge.svg)](https://github.com/Willdrage/Self-Framework/actions/workflows/tests.yml)
![PHP](https://img.shields.io/badge/PHP-8.2%20%7C%208.3%20%7C%208.4-777BB4?logo=php&logoColor=white)
![Dependencies](https://img.shields.io/badge/runtime%20dependencies-0-blue)

A lightweight **PHP MVC framework written from scratch**, inspired by Laravel.
Routing, controllers, an Active Record–style model with a query builder, a small template engine,
migrations and an Artisan-like CLI — in pure PHP, with **zero runtime dependencies**.

I built it to understand what happens under the hood of the frameworks I use every day
(Laravel, Symfony): how a request is matched to a controller, how route model binding works,
how a template is compiled to PHP.

## Features

| | |
|---|---|
| **Routing** | `GET` / `POST` / `PUT` routes, `{param}` placeholders, resource routes (7 CRUD routes in one line) |
| **Route model binding** | A type-hinted model parameter is resolved automatically from the route id (via Reflection) |
| **Models** | PDO-based Active Record: `all()`, `find()`, `create()`, `update()`, `delete()` + chainable `where()->select()` with prepared statements |
| **Views** | Blade-like syntax compiled to PHP: `{{ }}` (escaped), `@if/@elseif/@else`, `@foreach`, `@include` |
| **CLI** | Generators for controllers, resource controllers, models and migrations + a migration runner |
| **Quality** | PHPUnit tests (router, models, templates, CLI) and a syntax check, run by GitHub Actions on PHP 8.2 → 8.4 |

## Quick start

```bash
git clone https://github.com/Willdrage/Self-Framework.git
cd Self-Framework
# Set your database credentials in config/config.php
php -S localhost:8000 -t public
```

## Usage

### Routes — `routes/web.php`

```php
use App\Core\Route;
use App\Controllers\PostController;

Route::get('/posts', [PostController::class, 'index']);
Route::get('/posts/{post}', [PostController::class, 'show']);

// index, create, store, show, edit, update, delete
Route::resource('/posts', PostController::class, 'post');
```

### Controller with route model binding

```php
namespace App\Controllers;

use App\Models\Post;

class PostController extends Controller
{
    public function index()
    {
        $posts = (new Post())->where('published', '=', 1)->select('id', 'title');
        return $this->view('posts/index', ['posts' => $posts]);
    }

    // /posts/42 → Post #42 is fetched and injected automatically
    public function show(Post $post)
    {
        return $this->view('posts/show', ['post' => $post]);
    }
}
```

### Model

```php
namespace App\Models;

class Post extends Model
{
    protected string $table = 'posts';
}
```

### View — `resources/views/posts/index.view.php`

```html
@include('partials/header')

@foreach($posts as $post)
    <h2>{{ $post['title'] }}</h2>
@endforeach

@if(empty($posts))
    <p>No posts yet.</p>
@endif
```

### CLI

```bash
php artisan.php controller admin/UserController   # app/Controllers/Admin/UserController.php
php artisan.php resource PostController           # controller with the 7 CRUD methods
php artisan.php model Post                        # app/Models/Post.php, table "posts"
php artisan.php migration create_posts_table      # database/migrations/2026_..._create_posts_table.php
php artisan.php migrate                           # runs pending migrations
php artisan.php help
```

## Project structure

```
app/
├── Controllers/     # Base controller (views, redirects, JSON) + your controllers
├── Core/            # Router (Route.php) and PDO connection
└── Models/          # Base Model (query builder) + your models
config/              # App/DB configuration and template engine rules
console/             # CLI commands and helpers
public/              # Front controller (index.php) and assets
resources/views/     # *.view.php templates
routes/web.php       # Route definitions
tests/Unit/          # PHPUnit tests
artisan.php          # CLI entry point
```

## Tests

```bash
composer install
composer test
```

Or without PHP installed locally:

```bash
docker compose run --rm tests
```

Model tests run against an in-memory SQLite database, so no MySQL server is needed.
The same checks run on every push and pull request with GitHub Actions.

## Roadmap

- `DELETE` / `PATCH` routes and method spoofing for HTML forms
- Middleware (auth, CSRF)
- Request validation
- Migration rollback
- Static analysis with PHPStan

## Acknowledgments

Inspired by [Laravel](https://laravel.com/). This is a learning project, not meant for production.
