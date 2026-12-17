<?php

namespace App\Models;

use App\Enums\Importer;
use App\Enums\Status;
use App\Enums\TitleType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;

class UnmappedImportValue extends KModel
{
    // Table name
    const string TABLE_NAME = 'unmapped_import_values';
    protected $table = self::TABLE_NAME;

    /**
     * The enums whose names differ by the kind of title.
     *
     * @var array
     */
    const array KIND_SCOPED_ENUMS = [
        Status::class,
        TitleType::class,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'importer' => Importer::class,
        ];
    }

    /**
     * The title the importer found the name on.
     *
     * @return MorphTo
     */
    public function model(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Whether the enum has a case for the name now.
     *
     * @return bool
     */
    public function isMapped(): bool
    {
        $kind = self::kind($this->enum_type, $this->model_type);
        $enumCase = $kind === null
            ? $this->enum_type::fromName($this->name)
            : $this->enum_type::fromName($this->name, $kind);

        return $enumCase !== null;
    }

    /**
     * The kind of title whose names the enum looks in.
     *
     * @param string $enumType
     * @param string $modelType
     *
     * @return string|null
     */
    private static function kind(string $enumType, string $modelType): ?string
    {
        return in_array($enumType, self::KIND_SCOPED_ENUMS, true)
            ? Str::lower(class_basename($modelType))
            : null;
    }

    /**
     * Keeps the names an import of the given title couldn't map, and forgets the ones it maps now.
     *
     * @param Model $model
     * @param Importer $importer
     * @param array $unmappedNames
     *
     * @return void
     */
    public static function sync(Model $model, Importer $importer, array $unmappedNames): void
    {
        foreach ($unmappedNames as $enumType => $names) {
            $kind = self::kind($enumType, $model->getMorphClass());
            $enumName = trim($kind . ' ' . Str::lower(Str::headline(class_basename($enumType))));

            UnmappedImportValue::whereMorphedTo('model', $model)
                ->where('enum_type', '=', $enumType)
                ->whereNotIn('name', $names)
                ->delete();

            foreach (array_unique($names) as $name) {
                $unmappedImportValue = UnmappedImportValue::firstOrCreate([
                    'model_type' => $model->getMorphClass(),
                    'model_id' => $model->getKey(),
                    'enum_type' => $enumType,
                    'name' => $name,
                ], [
                    'importer' => $importer,
                ]);

                if ($unmappedImportValue->wasRecentlyCreated && Redis::set('unmapped:' . $enumType . ':' . $kind . ':' . mb_strtolower($name), 1, 'EX', 86400, 'NX')) {
                    logger()->warning('🧩 ' . $importer->description . ' has the ' . $enumName . ' “' . $name . '”, which ' . $enumType . ' has no case for. ' . class_basename($model) . ' ' . $model->getKey() . ' is held, and every held title is imported again within an hour of the case being deployed.');
                }
            }
        }
    }
}
