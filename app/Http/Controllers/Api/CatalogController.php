<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Api\AppCatalog;
use App\Support\ApiJson;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class CatalogController extends Controller
{
    private function answer(callable $work, string $failure): JsonResponse
    {
        try {
            [$status, $body] = $work();

            return ApiJson::response(ApiJson::withoutTimestamps($body), $status);
        } catch (Throwable $e) {
            report($e);

            return ApiJson::response(['status' => false, 'message' => $failure], 500);
        }
    }

    private function onlyKeys(array $body, array $allowed): bool
    {
        return array_diff(array_keys($body), $allowed) === [];
    }

    private function deviceInvalid(array $body): bool
    {
        $device = $body['device_id'] ?? null;

        return $device !== null && (! is_string($device) || mb_strlen(trim($device)) > 191);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $input = $request->isMethod('GET') ? $request->query() : ApiJson::body($request);
        if ($request->isMethod('POST')) {
            if (! $this->onlyKeys($input, ['device_id', 'limit', 'seed'])) {
                return ApiJson::response(['status' => false, 'message' => 'Unsupported dashboard field.'], 400);
            }
            if ($this->deviceInvalid($input)) {
                return ApiJson::response(['status' => false, 'message' => 'Provide a valid device_id of up to 191 characters.'], 400);
            }
            if (array_key_exists('limit', $input) && (! ApiJson::positiveId($input['limit']) || (int) $input['limit'] > 50)) {
                return ApiJson::response(['status' => false, 'message' => 'Limit must be between 1 and 50.'], 400);
            }
            $seed = $input['seed'] ?? null;
            if ($seed !== null && (! is_string($seed) || mb_strlen(trim($seed)) > 100)) {
                return ApiJson::response(['status' => false, 'message' => 'Seed must be up to 100 characters.'], 400);
            }
        }

        return $this->answer(fn () => [200, AppCatalog::dashboard($input)], 'Failed to fetch app dashboard data');
    }

    public function categories(Request $request): JsonResponse
    {
        $body = ApiJson::body($request);
        if ($request->isMethod('POST')) {
            if (! $this->onlyKeys($body, ['per_page', 'page_no', 'seed', 'device_id'])) {
                return ApiJson::response(['status' => false, 'message' => 'Unsupported category list field.'], 400);
            }
            if (array_key_exists('per_page', $body) && (! ApiJson::positiveId($body['per_page']) || (int) $body['per_page'] > 100)) {
                return ApiJson::response(['status' => false, 'message' => 'Use per_page from 1 to 100.'], 400);
            }
            if (array_key_exists('page_no', $body) && ! ApiJson::positiveId($body['page_no'])) {
                return ApiJson::response(['status' => false, 'message' => 'Use a positive page_no.'], 400);
            }
            $seed = $body['seed'] ?? null;
            if ($seed !== null && ((! is_string($seed) && ! is_int($seed) && ! is_float($seed)) || mb_strlen((string) ApiJson::jsString($seed)) > 100)) {
                return ApiJson::response(['status' => false, 'message' => 'Seed must be up to 100 characters.'], 400);
            }
            if ($this->deviceInvalid($body)) {
                return ApiJson::response(['status' => false, 'message' => 'Provide a valid device_id of up to 191 characters.'], 400);
            }
        }
        $input = $request->isMethod('POST') ? array_merge($request->query(), $body) : $request->query();

        return $this->answer(fn () => AppCatalog::categories($input), 'Failed to fetch categories.');
    }

    public function filters(Request $request): JsonResponse
    {
        return $this->answer(fn () => AppCatalog::filters($request->query()), 'Failed to fetch product filters.');
    }

    public function products(Request $request): JsonResponse
    {
        $body = ApiJson::body($request);
        if (! $this->onlyKeys($body, ['per_page', 'page_no', 'business_id', 'category_id', 'subcategory_id', 'search', 'minPrice', 'maxPrice', 'minDiscountPercentage', 'hasOffer', 'brand', 'variations', 'device_id'])) {
            return ApiJson::response(['status' => false, 'message' => 'Unsupported product filter field.'], 400);
        }
        if ($this->deviceInvalid($body)) {
            return ApiJson::response(['status' => false, 'message' => 'Provide a valid device_id of up to 191 characters.'], 400);
        }

        return $this->answer(fn () => AppCatalog::products($body), 'Failed to fetch products.');
    }

    public function search(Request $request): JsonResponse
    {
        $body = ApiJson::body($request);
        if (! $this->onlyKeys($body, ['business_id', 'category_id', 'subcategory_id', 'search', 'minPrice', 'maxPrice', 'minDiscountPercentage', 'hasOffer', 'brand', 'variations', 'device_id'])) {
            return ApiJson::response(['status' => false, 'message' => 'Unsupported search field.'], 400);
        }
        if ($this->deviceInvalid($body)) {
            return ApiJson::response(['status' => false, 'message' => 'Provide a valid device_id of up to 191 characters.'], 400);
        }

        return $this->answer(fn () => AppCatalog::search($body), 'Failed to search the catalog.');
    }

    public function product(string $productId): JsonResponse
    {
        return $this->answer(fn () => AppCatalog::product($productId), 'Failed to fetch product details.');
    }
}
