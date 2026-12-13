<?php

namespace BlueprintPhp\Laravel\Tests;

use BlueprintPhp\Laravel\Traits\Filterable;
use BlueprintPhp\Laravel\Traits\HasMeta;
use BlueprintPhp\Laravel\Traits\HasSlug;
use BlueprintPhp\Laravel\Traits\HasStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;

/** Uses every trait with its defaults: no configuration properties declared. */
class DefaultsGadget extends Model
{
    use Filterable, HasMeta, HasSlug, HasStatus;

    protected $table = 'gadgets';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['meta' => 'array'];
}

class ConfiguredGadget extends Model
{
    use Filterable, HasStatus;

    protected $table = 'gadgets';

    public $timestamps = false;

    protected $guarded = [];

    protected string $statusColumn = 'state';

    protected string $activeValue = 'on';

    protected string $inactiveValue = 'off';

    protected array $searchable = ['name'];

    protected array $sortable = ['name'];
}

class ModelTraitsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('gadgets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->string('status')->default('inactive');
            $table->string('state')->default('off');
            $table->json('meta')->nullable();
        });
    }

    #[Test]
    public function has_status_works_with_its_defaults(): void
    {
        $gadget = DefaultsGadget::query()->create(['name' => 'Lamp']);

        $this->assertTrue($gadget->activate());
        $this->assertTrue($gadget->isActive());
        $this->assertSame(1, DefaultsGadget::query()->where('status', 'active')->count());
    }

    #[Test]
    public function has_status_honours_declared_properties(): void
    {
        $gadget = ConfiguredGadget::query()->create(['name' => 'Fan']);
        $gadget->toggleStatus();

        $this->assertSame('on', $gadget->fresh()->state);
    }

    #[Test]
    public function has_meta_works_with_its_defaults(): void
    {
        $gadget = DefaultsGadget::query()->create(['name' => 'Desk']);
        $gadget->setMeta('color', 'red');

        $this->assertSame('red', $gadget->fresh()->getMeta('color'));
    }

    #[Test]
    public function has_slug_works_with_its_defaults(): void
    {
        $this->assertSame('big-lamp', DefaultsGadget::query()->create(['name' => 'Big Lamp'])->slug);
    }

    #[Test]
    public function filterable_ignores_non_scalar_search_and_sort_input(): void
    {
        ConfiguredGadget::query()->create(['name' => 'Alpha']);
        ConfiguredGadget::query()->create(['name' => 'Beta']);

        $rows = ConfiguredGadget::filter(['q' => ['x'], 'sort_by' => ['name'], 'sort_dir' => ['desc']])->get();
        $this->assertCount(2, $rows);

        $this->assertSame(['Beta'], ConfiguredGadget::filter(['q' => 'bet'])->pluck('name')->all());
        $this->assertSame(['Beta', 'Alpha'], ConfiguredGadget::filter(['sort_by' => 'name', 'sort_dir' => 'DESC'])->pluck('name')->all());
    }
}
