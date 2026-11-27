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
        $limits = config('nova-ai-detector.limits');

        $validated = $request->validate([
            'lines' => ['required', 'array', 'max:'.(int) $limits['lines']],
            'lines.*' => ['nullable', 'string', 'max:'.(int) $limits['line_length']],
        ]);

        $novaResource = $request->findResourceOrFail();
        $novaResource->authorizeToView($request);

        // Only a field the user may see on this resource's detail page, with the value it resolved there.
        $field = $novaResource->detailFields($request)
            ->first(fn ($field) => $field instanceof AiDetection && $field->attribute === $attribute);

        abort_if($field === null, 404);

        try {
            $state = $checker->run($novaResource->model(), $attribute, $field->textValue(), $validated['lines']);
        } catch (DetectorException $e) {
            // 422, not the API's status: Nova's client treats 401 as an expired session and 5xx as a crash.
            return response()->json(['message' => $e->getMessage(), 'code' => $e->status], 422);
        }

        return response()->json($state);
    }
}
