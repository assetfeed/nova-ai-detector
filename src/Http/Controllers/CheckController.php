<?php

namespace AssetFeed\NovaAiDetector\Http\Controllers;

use AssetFeed\NovaAiDetector\AiDetection;
use AssetFeed\NovaAiDetector\Checker;
use AssetFeed\NovaAiDetector\DetectorException;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Laravel\Nova\Http\Requests\NovaRequest;

class CheckController extends Controller
{
    public function __invoke(NovaRequest $request, Checker $checker, string $resource, string $resourceId, string $attribute): JsonResponse
    {
        // The record is looked up the way Nova's detail page does it, so the resource's detailQuery scopes apply.
        $model = tap($request->findModelQuery(), fn ($query) => $request->resource()::detailQuery($request, $query))->firstOrFail();
        $novaResource = $request->newResourceWith($model);
        $novaResource->authorizeToView($request);

        // Only a field the user may see on this resource's detail page, with the value it resolved there.
        $field = $novaResource->detailFields($request)
            ->first(fn ($field) => $field instanceof AiDetection && $field->attribute === $attribute);

        abort_if($field === null, 404);

        try {
            // The text comes from the record, not from the request: nobody can send their own text to the detector.
            $state = $checker->run($model, $field->storeKey(), $field->textValue(), $field->lines());
        } catch (DetectorException $e) {
            // 422, not the API's status: Nova's client treats 401 as an expired session and 5xx as a crash.
            return response()->json(['message' => $e->getMessage(), 'code' => $e->status], 422);
        }

        return response()->json($field->withLines($state));
    }
}
