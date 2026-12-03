<?php

namespace App\Extensions\Scramble;

use Dedoc\Scramble\Configuration\OperationTransformers;
use Dedoc\Scramble\Configuration\SecurityDocumentationContext;
use Dedoc\Scramble\Contracts\SecurityDocumentationStrategy;
use Dedoc\Scramble\GeneratorConfig;
use Dedoc\Scramble\Support\Generator\Contact;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Parameter;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\SecurityRequirement;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Dedoc\Scramble\Support\Generator\Tag;
use Dedoc\Scramble\Support\Generator\Types\ArrayType;
use Dedoc\Scramble\Support\RouteInfo;
use Illuminate\Support\Str;

class DocumentStrategy implements SecurityDocumentationStrategy
{
    /**
     * The endpoint groups of the API documentation in display order.
     *
     * @var array
     */
    private const TAGS = [
        'explore' => 'Everything explore page related',
        'anime' => 'Everything anime related',
        'games' => 'Everything games related',
        'manga' => 'Everything manga related',
        'schedule' => 'Everything schedule related',
        'images' => 'Everything image related',
        'cast' => 'Everything cast related',
        'characters' => 'Everything character related',
        'charts' => 'Everything chart related',
        'episodes' => 'Everything episodes related',
        'feed' => 'Everything feed related',
        'genres' => 'Everything genre related',
        'kotodama' => 'Everything Kotodama related',
        'languages' => 'Everything language related',
        'me' => 'Endpoints related to the authenticated user.',
        'parentalguide' => 'Everything parental guide related',
        'people' => 'Everything people related',
        'players' => 'Everything player related',
        'providers' => 'Everything provider related',
        'reviews' => 'Everything reviews related',
        'search' => 'Everything search related',
        'seasons' => 'Everything seasons related',
        'songs' => 'Everything song related',
        'stickers' => 'Everything sticker related',
        'studios' => 'Everything studio related',
        'themes' => 'Everything themes related',
        'theme-store' => 'Everything platform theme related',
        'users' => 'Everything user related',
        'store' => 'All store endpoints',
        'legal' => 'All legal endpoints',
        'myanimelist' => 'Endpoints for finding anime or manga using the MyAnimeList ID',
        'misc' => 'All other endpoints',
    ];

    /**
     * The path segments grouped under another tag.
     *
     * @var array
     */
    private const TAG_ALIASES = [
        'game-cast' => 'cast',
        'literature-cast' => 'cast',
        'show-cast' => 'cast',
        'info' => 'misc',
        'settings' => 'misc',
    ];

    /**
     * Configure the document's resource models, metadata, tags, security and enum rules.
     *
     * @param SecurityDocumentationContext $context
     *
     * @return GeneratorConfig
     */
    public function configure(SecurityDocumentationContext $context): GeneratorConfig
    {
        ResourceModels::register();

        return $context->config
            ->withRuleTransformers([CustomRuleTransformer::class, EnumRuleTransformer::class])
            ->withDocumentTransformers(SchemaCleanupTransformer::class)
            ->withDocumentTransformers(function (OpenApi $openApi) {
                $openApi->info
                    ->setVersion(config('app.version'))
                    ->setTermsOfService('https://kurozora.app/legal/terms-of-use')
                    ->setContact(new Contact(email: 'kurozoraapp@gmail.com'));

                $openApi->tags = collect(self::TAGS)
                    ->map(fn (string $description, string $name) => new Tag($name, $description))
                    ->values()
                    ->all();

                $openApi->secure(SecurityScheme::apiKey('header', 'X-API-Key')->as('apiKey'));
                $openApi->components->addSecurityScheme('bearerAuth', SecurityScheme::http('bearer')->as('bearerAuth'));
            })
            ->withOperationTransformers(function (OperationTransformers $transformers) {
                $transformers->append(function (Operation $operation, RouteInfo $routeInfo) {
                    $operation->setTags([$this->tag($routeInfo)]);

                    foreach ($operation->parameters as $parameter) {
                        if (! $parameter instanceof Parameter || ! $parameter->schema instanceof Schema) {
                            continue;
                        }

                        $type = $parameter->schema->type->nullable(false);
                        $reference = $type instanceof ArrayType ? $type->items : $type;

                        if (! empty($parameter->description) || ! $reference instanceof Reference || $reference->referenceType !== 'schemas') {
                            continue;
                        }

                        $component = $reference->resolve();

                        if ($component instanceof Schema && $component->type->enum) {
                            $parameter->description = $component->type->description;
                        }
                    }

                    $middleware = $routeInfo->route->gatherMiddleware();
                    $apiKey = new SecurityRequirement(['apiKey' => []]);
                    $apiKeyAndBearer = new SecurityRequirement(['apiKey' => [], 'bearerAuth' => []]);

                    if (in_array('auth.kurozora', $middleware, true)) {
                        $operation->security = [$apiKeyAndBearer];
                    } elseif (in_array('auth.kurozora:optional', $middleware, true)) {
                        $operation->security = [$apiKey, $apiKeyAndBearer];
                    }
                });
            });
    }

    /**
     * Get the tag of an endpoint from the first segment of its path.
     *
     * @param RouteInfo $routeInfo
     *
     * @return string
     */
    private function tag(RouteInfo $routeInfo): string
    {
        $segment = Str::of($routeInfo->route->uri())
            ->after(config('scramble.api_path'))
            ->trim('/')
            ->before('/')
            ->toString();

        return self::TAG_ALIASES[$segment] ?? ($segment ?: 'misc');
    }
}
