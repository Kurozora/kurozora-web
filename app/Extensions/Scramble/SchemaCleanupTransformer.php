<?php

namespace App\Extensions\Scramble;

use Dedoc\Scramble\Contracts\DocumentTransformer;
use Dedoc\Scramble\OpenApiContext;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Types\ArrayType;
use Dedoc\Scramble\Support\Generator\Types\Type;
use SplObjectStorage;

class SchemaCleanupTransformer implements DocumentTransformer
{
    /**
     * The prefixes of code comments that aren't API documentation.
     *
     * @var array
     */
    private const DEVELOPER_NOTE_PREFIXES = [
        'FIXME',
        'TODO',
    ];

    /**
     * Turn uniform tuples into arrays and drop developer notes from descriptions.
     *
     * @param OpenApi        $document
     * @param OpenApiContext $context
     *
     * @return void
     */
    public function handle(OpenApi $document, OpenApiContext $context): void
    {
        $this->visit($document, new SplObjectStorage);
    }

    /**
     * Clean up the given node and its public children.
     *
     * @param mixed            $node
     * @param SplObjectStorage $visitedNodes
     *
     * @return void
     */
    private function visit(mixed $node, SplObjectStorage $visitedNodes): void
    {
        if (is_array($node)) {
            foreach ($node as $child) {
                $this->visit($child, $visitedNodes);
            }

            return;
        }

        if (! is_object($node) || $visitedNodes->contains($node)) {
            return;
        }

        $visitedNodes->attach($node);

        if ($node instanceof ArrayType && $this->hasUniformPrefixItems($node)) {
            $node->setItems($node->prefixItems[0]);
            $node->prefixItems = [];
        }

        if ($node instanceof Type && $this->isDeveloperNote($node->description)) {
            $node->setDescription('');
        }

        foreach (get_object_vars($node) as $child) {
            $this->visit($child, $visitedNodes);
        }
    }

    /**
     * Determine whether every tuple item of the array has the same schema.
     *
     * @param ArrayType $arrayType
     *
     * @return bool
     */
    private function hasUniformPrefixItems(ArrayType $arrayType): bool
    {
        if (empty($arrayType->prefixItems)) {
            return false;
        }

        $schemas = array_map(fn ($item) => json_encode($item), $arrayType->prefixItems);

        return count(array_unique($schemas)) === 1;
    }

    /**
     * Determine whether the given description is a developer note.
     *
     * @param string $description
     *
     * @return bool
     */
    private function isDeveloperNote(string $description): bool
    {
        return collect(self::DEVELOPER_NOTE_PREFIXES)->contains(fn (string $prefix) => str_starts_with(ltrim($description), $prefix));
    }
}
