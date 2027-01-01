<?php

use App\Models\Episode;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Vite;
use Laravel\Scout\Builder;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Engines\NullEngine;

$_SERVER['HTTP_HOST'] = $_SERVER['SERVER_NAME'] = 'kurozora.test';
$_SERVER['HTTPS'] = 'on';
$_SERVER['SERVER_PORT'] = 443;
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/../../../public/index.php';
unset($_SERVER['PATH_INFO']);

require __DIR__ . '/boot.php';

// Every change is rolled back at the end.
if (getenv('BROWSER_TEST_SAVES') === '1') {
    DB::statement('SET SESSION TRANSACTION READ WRITE');
    DB::beginTransaction();
}

// Stands in for the search index: titles whose slug contains the query, the most viewed first.
app(EngineManager::class)->extend('slugs', fn () => new class extends NullEngine {
    public function search(Builder $builder): array
    {
        return ['ids' => $this->ids($builder, 0, $builder->limit ?? 2000)];
    }

    public function paginate(Builder $builder, $perPage, $page): array
    {
        return ['ids' => $this->ids($builder, ($page - 1) * $perPage, $perPage)];
    }

    public function keys(Builder $builder)
    {
        return $this->ids($builder, 0, 2000);
    }

    public function raw(Builder $builder): array
    {
        $ids = $this->ids($builder, 0, 2000);

        return ['hits' => $ids->map(fn ($id) => ['id' => $id])->all(), 'ids' => $ids];
    }

    public function mapIds($results)
    {
        return collect($results['ids']);
    }

    public function map(Builder $builder, $results, $model)
    {
        $ids = $results['ids']->all();
        $order = array_flip($ids);

        return $model->getScoutModelsByIds($builder, $ids)
            ->sortBy(fn ($match) => $order[$match->getScoutKey()] ?? PHP_INT_MAX)
            ->values();
    }

    public function getTotalCount($results): int
    {
        return count($results['ids']);
    }

    private function ids(Builder $builder, int $offset, int $limit)
    {
        if ($builder->model instanceof Episode) {
            return collect();
        }

        $query = $builder->model->newQueryWithoutScopes()
            ->where('slug', 'like', '%' . str_replace(' ', '-', (string) $builder->query) . '%');

        if (isset($builder->whereIns['id'])) {
            $query->whereIn('id', $builder->whereIns['id']);
        }

        return $query->orderBy('view_count', 'desc')
            ->offset($offset)
            ->limit($limit)
            ->pluck('id');
    }
});
config(['scout.driver' => 'slugs']);

Vite::useManifestFilename('../../.build/browser-tests/assets/manifest.json');
ValidateCsrfToken::except(['*']);

if (empty($_SERVER['HTTP_X_TEST_GUEST'])) {
    Auth::guard('web')->setUser($user);
}

$kernel = $app->make(Kernel::class);
$request = Request::capture();
$response = $kernel->handle($request);

if ($response->getStatusCode() >= 500 && isset($response->exception)) {
    $message = $response->exception->getMessage() . ' ' . $response->exception->getFile() . ':' . $response->exception->getLine();
    $response->headers->set('X-Test-Error', substr(str_replace("\n", ' ', $message), 0, 700));
}

$response->send();
$kernel->terminate($request, $response);

while (DB::transactionLevel() > 0) {
    DB::rollBack();
}
