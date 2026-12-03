<?php

namespace App\Extensions\Scramble;

use Dedoc\Scramble\Infer\Reflector\ClassReflector;
use Dedoc\Scramble\Infer\Services\FileNameResolver;
use Dedoc\Scramble\Support\Helpers\JsonResourceHelper;
use Dedoc\Scramble\Support\Type\ArrayType;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionProperty;

class ResourceModels
{
    /**
     * Register the type each API resource declares on its `$resource` property with Scramble.
     *
     * @return void
     */
    public static function register(): void
    {
        $resourcesPath = app_path('Http/Resources');
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($resourcesPath));

        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $relativePath = substr($file->getPathname(), strlen($resourcesPath) + 1, -4);
            $resourceClass = 'App\\Http\\Resources\\' . str_replace('/', '\\', $relativePath);

            if (! is_subclass_of($resourceClass, JsonResource::class) || is_subclass_of($resourceClass, ResourceCollection::class)) {
                continue;
            }

            if ($wrappedType = self::wrappedType($resourceClass)) {
                JsonResourceHelper::$jsonResourcesModelTypesCache[$resourceClass] = $wrappedType;
            }
        }
    }

    /**
     * Get the type declared on the resource's `$resource` property.
     *
     * @param class-string<JsonResource> $resourceClass
     *
     * @return Type|null
     */
    private static function wrappedType(string $resourceClass): ?Type
    {
        if (isset(DeclaredTypes::RESOURCES[$resourceClass])) {
            return DeclaredTypes::parse(DeclaredTypes::RESOURCES[$resourceClass]);
        }

        $property = new ReflectionProperty($resourceClass, 'resource');
        $declaringClass = $property->getDeclaringClass()->getName();

        if ($declaringClass === JsonResource::class || ! preg_match('/@var\s+(\\\\?[\w\\\\]+)/', $property->getDocComment() ?: '', $matches)) {
            return null;
        }

        if ($matches[1] === 'array') {
            return new ArrayType;
        }

        $resolveClassName = new FileNameResolver(ClassReflector::make($declaringClass)->getNameContext());
        $wrappedClass = $resolveClassName($matches[1]);

        return class_exists($wrappedClass) ? new ObjectType($wrappedClass) : null;
    }
}
