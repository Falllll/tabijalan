<?php

declare(strict_types=1);

namespace App\Http\OpenApi;

use Dedoc\Scramble\Support\Generator\Components;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\ArrayType;
use Dedoc\Scramble\Support\Generator\Types\IntegerType;
use Dedoc\Scramble\Support\Generator\Types\ObjectType;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\Generator\Types\Type;
use LogicException;

/**
 * Scramble document transformer: every error response is RFC 9457 problem+json (as ProblemResponse
 * renders them), described once as components.schemas.Problem / ValidationProblem; plus the standard
 * errors each authenticated route can return (401, 403, 429) and the 413 body limit.
 */
final class ProblemJsonDocument
{
    public const string MEDIA_TYPE = 'application/problem+json';

    public function __invoke(OpenApi $openApi): void
    {
        $problem = $openApi->components->addSchema('Problem', self::schema(self::problemType()));

        $messages = new ArrayType;
        $messages->setItems(new StringType);
        $errors = new ObjectType;
        $errors->additionalProperties($messages);
        $errors->setDescription('Messages per input field.');
        $validationType = self::problemType();
        $validationType->addProperty('errors', $errors);
        $validation = $openApi->components->addSchema('ValidationProblem', self::schema($validationType));

        $openApi->info->title = 'Tabijalan API';

        // Shared error responses (AuthenticationException, ValidationException, ModelNotFoundException, ...).
        foreach ($openApi->components->responses as $name => $response) {
            if ($response instanceof Response && is_int($response->code) && $response->code >= 400) {
                $response->content = [self::MEDIA_TYPE => str_ends_with((string) $name, 'ValidationException') ? $validation : $problem];
            }
        }

        foreach ($openApi->paths as $path) {
            foreach ($path->operations as $operation) {
                $this->rewrite($operation, $openApi->components, $problem, $validation);
            }
        }
    }

    private function rewrite(Operation $operation, Components $components, Reference $problem, Reference $validation): void
    {
        $responses = [];
        foreach ($operation->responses ?? [] as $response) {
            $code = $response instanceof Response ? $response->code : null;
            if ($response instanceof Response && is_int($code) && $code >= 400) {
                $response->content = [self::MEDIA_TYPE => $code === 422 ? $validation : $problem];
            }
            $responses[] = $response;
        }

        $codes = [];
        foreach ($responses as $r) {
            if ($r instanceof Response) {
                $codes[] = $r->code;
            } elseif ($r instanceof Reference) {
                $target = $components->responses[$r->fullName ?? ''] ?? null;
                $codes[] = $target instanceof Response ? $target->code : null;
            }
        }
        $secured = $operation->security !== [];
        $standard = [413 => 'Request body larger than 64 KB.'];
        if ($secured) {
            $standard += [
                401 => 'Missing, invalid or revoked token.',
                403 => 'The token lacks the ability this route needs.',
                429 => 'Rate limit (60/min free, 600/min pro) or monthly plan quota; see Retry-After.',
            ];
        }

        foreach ($standard as $code => $description) {
            if (! in_array($code, $codes, true) && ($code !== 413 || in_array($operation->method, ['post', 'patch', 'put'], true))) {
                $added = new Response($code);
                $added->setDescription($description);
                $added->setContent(self::MEDIA_TYPE, $problem);
                $responses[] = $added;
            }
        }

        $operation->responses = $responses;
    }

    /** Schema::fromType() has no declared return type; check it once here. */
    private static function schema(Type $type): Schema
    {
        $schema = Schema::fromType($type);

        return $schema instanceof Schema ? $schema : throw new LogicException('Scramble Schema::fromType() returned no Schema.');
    }

    private static function problemType(): ObjectType
    {
        $type = new StringType;
        $type->setDescription('urn:tabijalan:problem:<slug>');

        $object = new ObjectType;
        $object->addProperty('type', $type);
        $object->addProperty('title', new StringType);
        $object->addProperty('status', new IntegerType);
        $object->addProperty('detail', new StringType);
        $object->setRequired(['type', 'title', 'status', 'detail']);

        return $object;
    }
}
