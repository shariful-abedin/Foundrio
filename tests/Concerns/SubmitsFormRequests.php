<?php

namespace Tests\Concerns;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Route;
use Illuminate\Validation\ValidationException;

/**
 * Lets a test submit a form request exactly the way Laravel does before a
 * controller action runs:
 *
 *  1. prepareForValidation() tidies the input,
 *  2. authorize() decides whether the user may make the request,
 *  3. the rules (and any after() checks) validate the input.
 *
 * Use it in a Pest file with: uses(SubmitsFormRequests::class);
 */
trait SubmitsFormRequests
{
    /**
     * @param  class-string<FormRequest>  $requestClass
     * @param  array<string, mixed>  $input  the submitted form fields
     * @param  array<string, mixed>  $routeParameters  route values, e.g. ['task' => $task] for /tasks/{task}
     * @param  array<string, UploadedFile|list<UploadedFile>>  $files  uploaded files
     */
    protected function submitFormRequest(
        string $requestClass,
        array $input = [],
        ?User $user = null,
        array $routeParameters = [],
        string $method = 'POST',
        array $files = [],
    ): FormRequestResult {
        if ($user !== null) {
            $this->actingAs($user);
        }

        $request = $requestClass::create('/form-request', $method, $input, [], $files);
        $request->setContainer($this->app)->setRedirector($this->app->make('redirect'));
        $request->setUserResolver(fn (): ?User => $user);

        $route = (new Route($method, '/form-request', []))->bind($request);
        foreach ($routeParameters as $name => $value) {
            $route->setParameter($name, $value);
        }
        $request->setRouteResolver(fn (): Route => $route);

        try {
            $request->validateResolved();
        } catch (AuthorizationException $exception) {
            return new FormRequestResult($request, authorized: false, status: $exception->status() ?? 403);
        } catch (ValidationException $exception) {
            return new FormRequestResult($request, authorized: true, status: 422, errors: $exception->errors(), redirectTo: $exception->redirectTo);
        }

        return new FormRequestResult($request, authorized: true);
    }
}
