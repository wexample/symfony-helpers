<?php

namespace Wexample\SymfonyHelpers\Helper;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Wexample\Helpers\Helper\ClassHelper;
use Wexample\Helpers\Helper\TextHelper;

class RequestHelper
{
    final public const URL_PART_SEPARATOR = '/';
    final public const URL_QUERY_STRING_EQUAL = '=';

    final public const STATUS_CODES_REDIRECTIONS = [
        Response::HTTP_FOUND,
        Response::HTTP_MOVED_PERMANENTLY,
    ];

    public static function buildQueryStringPartIfNotEmpty(array $parameters): string
    {
        if (! empty($parameters)) {
            return '?'.RequestHelper::buildQueryString($parameters);
        }

        return '';
    }

    public static function buildQueryString(array $parameters): string
    {
        $output = [];

        foreach ($parameters as $key => $value) {
            $output[] = $key.self::URL_QUERY_STRING_EQUAL.urlencode($value);
        }

        return implode('&', $output);
    }

    public static function parseRequestValue(
        array|float|int|string $value,
        ?string $targetType = null
    ): array|bool|float|int|null|string {
        // Asked for as text, a value stays text: "411", "007" or "true" are words then.
        if (TypesHelper::STRING === $targetType && ! is_array($value)) {
            return (string) $value;
        }

        if (TextHelper::isBooleanOrNull($value)) {
            return TextHelper::parseBooleanOrNull($value);
        }

        if (is_numeric($value)) {
            if (str_contains($value, '.')) {
                return (float) $value;
            }

            $value = (int) $value;
        }

        if (TypesHelper::BOOLEAN === $targetType) {
            return (bool) $value;
        }

        return $value;
    }

    public static function getQueryBoolean(
        Request $request,
        string $name
    ): bool {
        // Request::get() is gone from Symfony 8: the three places it looked
        // in are read here, in the order it had.
        foreach ([$request->attributes, $request->query, $request->request] as $bag) {
            if ($bag->has($name)) {
                return TextHelper::parseBoolean($bag->all()[$name]);
            }
        }

        return false;
    }

    public static function requestIsOnSubClassOf(
        Request $request,
        string $controllerClassName
    ): bool {
        $className = $request->attributes->get('_controller');

        if ($className) {
            $className = ClassHelper::getClassPath($className);

            return is_subclass_of($className, $controllerClassName);
        }

        return false;
    }

    public static function isJsonRequest(Request $request): bool
    {
        if ($request->isXmlHttpRequest()) {
            return true;
        }

        $accept = $request->headers->get('Accept');

        return is_string($accept)
            && str_contains($accept, 'application/json');
    }
}
