<?php

namespace LeebranZadwell\Netparcel\Concerns;

/**
 * Netparcel puts errors in the body: `errors` as [{"errorMessage": "..."}] on rate, ship and
 * order calls, and `errorMessages` on cancel. Either may be a list of strings instead.
 */
trait HasErrors
{
    /**
     * @param  array<string, mixed>  $body
     * @return list<string>
     */
    protected static function errorsIn(array $body): array
    {
        $messages = [];

        foreach (['errors', 'errorMessages'] as $key) {
            foreach ((array) ($body[$key] ?? []) as $error) {
                $message = is_array($error) ? ($error['errorMessage'] ?? $error['message'] ?? json_encode($error)) : $error;

                if (filled($message)) {
                    $messages[] = (string) $message;
                }
            }
        }

        return $messages;
    }
}
