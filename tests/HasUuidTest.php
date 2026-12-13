<?php

namespace BlueprintPhp\Laravel\Tests;

use BlueprintPhp\Laravel\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;

class UuidWidget extends Model
{
    use HasUuid;

    protected $table = 'uuid_widgets';

    public $timestamps = false;

    protected $guarded = [];
}

class PublicIdWidget extends Model
{
    use HasUuid;

    protected $table = 'uuid_widgets';

    public $timestamps = false;

    protected $guarded = [];

    protected string $uuidColumn = 'public_id';
}

class HasUuidTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('uuid_widgets', function (Blueprint $table) {
            $table->id();
            $table->string('uuid', 36)->nullable();
            $table->string('public_id', 36)->nullable();
        });
    }

    #[Test]
    public function it_fills_and_reads_the_default_uuid_column(): void
    {
        $widget = UuidWidget::query()->create();

        $this->assertTrue(Str::isUuid($widget->uuid));
        $this->assertTrue(UuidWidget::findByUuid($widget->uuid)->is($widget));
    }

    #[Test]
    public function it_keeps_a_preset_uuid(): void
    {
        $uuid = (string) Str::uuid();

        $this->assertSame($uuid, UuidWidget::query()->create(['uuid' => $uuid])->uuid);
    }

    #[Test]
    public function the_uuid_accessor_reads_a_custom_column(): void
    {
        $widget = PublicIdWidget::query()->create();

        $this->assertTrue(Str::isUuid($widget->public_id));
        $this->assertSame($widget->public_id, $widget->uuid);
        $this->assertTrue(PublicIdWidget::findByUuidOrFail($widget->public_id)->is($widget));
    }
}
