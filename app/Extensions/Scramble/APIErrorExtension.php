<?php

namespace App\Extensions\Scramble;

use App\Exceptions\UserTimedOutException;
use Dedoc\Scramble\Extensions\ExceptionToResponseExtension;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Nette\NotImplementedException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class APIErrorExtension extends ExceptionToResponseExtension
{
    /**
     * The status code and title of each exception the API renders as an error response.
     *
     * @var array
     */
    private const ERRORS = [
        AuthenticationException::class => [401, 'Unauthorized'],
        AuthorizationException::class => [403, 'Forbidden'],
        ModelNotFoundException::class => [404, 'Not Found'],
        ConflictHttpException::class => [409, 'Conflict'],
        ValidationException::class => [422, 'Unprocessable Entity'],
        UserTimedOutException::class => [423, 'Locked'],
        TooManyRequestsHttpException::class => [429, 'Too Many Requests'],
        NotImplementedException::class => [501, 'Not Implemented'],
        ServiceUnavailableHttpException::class => [503, 'Service Temporarily Unavailable'],
    ];

    /**
     * Determine whether the extension handles the given exception type.
     *
     * @param Type $type
     *
     * @return bool
     */
    public function shouldHandle(Type $type): bool
    {
        return $type instanceof ObjectType && $this->error($type) !== null;
    }

    /**
     * Get the error response of the given exception type.
     *
     * @param Type $type
     *
     * @return Response|null
     */
    public function toResponse(Type $type): ?Response
    {
        if (! $type instanceof ObjectType || ! $error = $this->error($type)) {
            return null;
        }

        [$status, $title] = $error;
        $schema = $this->openApiTransformer->transform(JSONResultExtension::errorBodyType());

        return Response::make($status)
            ->setDescription($title)
            ->setContent('application/json', Schema::fromType($schema));
    }

    /**
     * Get the reusable component reference of the given exception type.
     *
     * @param ObjectType $type
     *
     * @return Reference
     */
    public function reference(ObjectType $type): Reference
    {
        return new Reference('responses', Str::start($type->name, '\\'), $this->components);
    }

    /**
     * Get the status code and title of the given exception type.
     *
     * @param ObjectType $type
     *
     * @return array|null
     */
    private function error(ObjectType $type): ?array
    {
        foreach (self::ERRORS as $exceptionClass => $error) {
            if ($type->isInstanceOf($exceptionClass)) {
                return $error;
            }
        }

        return null;
    }
}
