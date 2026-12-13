<?php

namespace BlueprintPhp\Laravel\Tests;

use BlueprintPhp\Laravel\Enums\QueryReturnType;
use BlueprintPhp\Laravel\Repository\Eloquent\Repository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;

class Gizmo extends Model
{
    use SoftDeletes;

    protected $table = 'gizmos';

    protected $primaryKey = 'gizmo_id';

    public $timestamps = false;

    protected $guarded = [];
}

class GizmoRepository extends Repository
{
    public function __construct(Gizmo $model)
    {
        parent::__construct($model);
    }
}

class RepositoryTest extends TestCase
{
    private GizmoRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('gizmos', function (Blueprint $table) {
            $table->id('gizmo_id');
            $table->string('name');
            $table->softDeletes();
        });

        foreach (range(1, 5) as $i) {
            Gizmo::query()->create(['name' => "g{$i}"]);
        }

        $this->repository = new GizmoRepository(new Gizmo);
    }

    private function withPerPage(mixed $value): void
    {
        $this->app['request']->query->set('per_page', $value);
    }

    #[Test]
    public function a_client_per_page_is_capped(): void
    {
        config(['blueprint.pagination.max_per_page' => 2]);
        $this->withPerPage('1000000');

        $this->assertSame(2, $this->repository->query(returnType: QueryReturnType::PAGINATE)->perPage());
        $this->assertSame(2, $this->repository->paginate()->perPage());
    }

    #[Test]
    public function an_invalid_per_page_falls_back_to_the_default(): void
    {
        $this->withPerPage('abc');
        $this->assertSame(3, $this->repository->query(returnType: QueryReturnType::PAGINATE, perPage: 3)->perPage());

        $this->withPerPage('-4');
        $this->assertSame(3, $this->repository->paginate(perPage: 3)->perPage());
    }

    #[Test]
    public function the_cap_can_be_disabled_and_never_limits_the_callers_default(): void
    {
        config(['blueprint.pagination.max_per_page' => null]);
        $this->withPerPage('500');
        $this->assertSame(500, $this->repository->paginate()->perPage());

        config(['blueprint.pagination.max_per_page' => 2]);
        $this->withPerPage(null);
        $this->assertSame(4, $this->repository->paginate(perPage: 4)->perPage());
    }

    #[Test]
    public function restore_uses_the_model_key_and_fails_cleanly_when_missing(): void
    {
        $this->repository->delete(2);
        $this->assertTrue($this->repository->restore(2));
        $this->assertSame(5, Gizmo::query()->count());

        $this->expectException(ModelNotFoundException::class);
        $this->repository->restore(3); // not trashed
    }

    #[Test]
    public function get_by_ids_is_keyed_by_the_model_key(): void
    {
        $this->assertSame([1, 3], $this->repository->getByIds([1, 3])->keys()->all());
    }
}
