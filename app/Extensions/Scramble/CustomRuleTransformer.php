<?php

namespace App\Extensions\Scramble;

use App\Enums\UserLibraryStatus;
use App\Rules\ValidateAPNDeviceToken;
use App\Rules\ValidateBannerImage;
use App\Rules\ValidateBase64;
use App\Rules\ValidateDeviceString;
use App\Rules\ValidateEmail;
use App\Rules\ValidateHexadecimal;
use App\Rules\ValidateIntegerOrPublicID;
use App\Rules\ValidateLibraryStatus;
use App\Rules\ValidatePassword;
use App\Rules\ValidatePlatformName;
use App\Rules\ValidatePlatformVersion;
use App\Rules\ValidateProfileImage;
use App\Rules\ValidateRevealableWord;
use App\Rules\ValidateTVRating;
use App\Rules\ValidateUserBiography;
use App\Rules\ValidateUsername;
use App\Rules\ValidateUserSlug;
use Dedoc\Scramble\Contracts\RuleTransformer;
use Dedoc\Scramble\Support\Generator\Combined\AnyOf;
use Dedoc\Scramble\Support\Generator\Types\ArrayType;
use Dedoc\Scramble\Support\Generator\Types\IntegerType;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\Generator\Types\Type;
use Dedoc\Scramble\Support\Generator\TypeTransformer;
use Dedoc\Scramble\Support\RuleTransforming\NormalizedRule;
use Dedoc\Scramble\Support\RuleTransforming\RuleTransformerContext;
use Dedoc\Scramble\Support\Type\ObjectType;

class CustomRuleTransformer implements RuleTransformer
{
    /**
     * The custom rules that accept a plain string.
     *
     * @var array
     */
    private const STRING_RULES = [
        ValidateAPNDeviceToken::class,
        ValidateDeviceString::class,
        ValidateHexadecimal::class,
        ValidatePlatformVersion::class,
        ValidateRevealableWord::class,
        ValidateUserBiography::class,
        ValidateUsername::class,
        ValidateUserSlug::class,
    ];

    /**
     * The custom rules that accept an uploaded image.
     *
     * @var array
     */
    private const FILE_RULES = [
        ValidateBannerImage::class,
        ValidateProfileImage::class,
    ];

    /**
     * The transformer that turns inferred types into schemas.
     *
     * @var TypeTransformer
     */
    protected TypeTransformer $openApiTransformer;

    /**
     * Create a new custom rule transformer instance.
     *
     * @param TypeTransformer $openApiTransformer
     */
    public function __construct(TypeTransformer $openApiTransformer)
    {
        $this->openApiTransformer = $openApiTransformer;
    }

    /**
     * Determine whether the transformer handles the given rule.
     *
     * @param NormalizedRule $rule
     *
     * @return bool
     */
    public function shouldHandle(NormalizedRule $rule): bool
    {
        return $this->schema($rule) !== null;
    }

    /**
     * Get the schema of a parameter validated by a custom rule.
     *
     * @param Type                   $previous
     * @param NormalizedRule         $rule
     * @param RuleTransformerContext $context
     *
     * @return Type
     */
    public function toSchema(Type $previous, NormalizedRule $rule, RuleTransformerContext $context): Type
    {
        $schema = $this->schema($rule);

        if ($previous instanceof ArrayType) {
            $previous->items = $schema->nullable($previous->items->nullable);

            return $previous;
        }

        return $schema->nullable($previous->nullable);
    }

    /**
     * Get the schema of the values the given rule accepts.
     *
     * @param NormalizedRule $rule
     *
     * @return Type|null
     */
    private function schema(NormalizedRule $rule): ?Type
    {
        if ($rule->is('timezone')) {
            return new StringType;
        }

        foreach (self::STRING_RULES as $ruleClass) {
            if ($rule->instanceOf($ruleClass)) {
                return new StringType;
            }
        }

        foreach (self::FILE_RULES as $ruleClass) {
            if ($rule->instanceOf($ruleClass)) {
                return (new StringType)->format('binary');
            }
        }

        return match (true) {
            $rule->instanceOf(ValidateEmail::class) => (new StringType)->format('email'),
            $rule->instanceOf(ValidatePassword::class) => (new StringType)->format('password'),
            $rule->instanceOf(ValidateBase64::class) => (new StringType)->format('byte'),
            $rule->instanceOf(ValidateTVRating::class) => new IntegerType,
            $rule->instanceOf(ValidatePlatformName::class) => (new StringType)->enum(ValidatePlatformName::VALID_PLATFORMS),
            $rule->instanceOf(ValidateIntegerOrPublicID::class) => (new AnyOf)->setItems([new IntegerType, new StringType]),
            $rule->instanceOf(ValidateLibraryStatus::class) => (new AnyOf)->setItems([
                $this->openApiTransformer->transform(new ObjectType(UserLibraryStatus::class)),
                (new StringType)->enum(UserLibraryStatus::getKeys()),
            ]),
            default => null,
        };
    }
}
