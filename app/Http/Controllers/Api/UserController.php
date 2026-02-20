<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        try {
            $pageNumber = (int) $request->input('page.number', 1);
            $pageSize   = (int) $request->input('page.size', 15);
            $pageNumber = max(1, $pageNumber);
            $pageSize   = min(max(1, $pageSize), 100);

            $query = Customer::query();

            // ----- FILTRES -----
            // ?filter[name]=Eladio&filter[email]=example.com
            $filters = $request->query('filter', []);

            if (!empty($filters['name'])) {
                $query->where('name', 'like', '%' . $filters['name'] . '%');
            }

            if (!empty($filters['email'])) {
                $query->where('email', 'like', '%' . $filters['email'] . '%');
            }

            // ----- TRI -----
            // ?sort[name]=asc&sort[email]=desc
            $sorts   = $request->query('sort', []);
            $allowed = ['id', 'name', 'email', 'created_at'];

            if (!empty($sorts)) {
                foreach ($sorts as $column => $direction) {
                    if (
                        in_array($column, $allowed) &&
                        in_array(strtolower($direction), ['asc', 'desc'])
                    ) {
                        $query->orderBy($column, $direction);
                    }
                }
            } else {
                $query->orderBy('id', 'asc');
            }

            // ----- PAGINATION -----
            $paginator = $query->paginate(
                $pageSize,
                ['id', 'name', 'email'],
                'page',
                $pageNumber
            );

            $baseUrl = $request->url();

            // Conserver les filtres et tris dans les liens de pagination
            $queryParams = array_filter([
                'filter' => $filters ?: null,
                'sort'   => $sorts   ?: null,
            ]);

            $links = [
                'first' => $this->buildPageUrl($baseUrl, 1, $pageSize, $queryParams),
                'last'  => $this->buildPageUrl($baseUrl, $paginator->lastPage(), $pageSize, $queryParams),
                'prev'  => $paginator->currentPage() > 1
                            ? $this->buildPageUrl($baseUrl, $paginator->currentPage() - 1, $pageSize, $queryParams)
                            : null,
                'next'  => $paginator->hasMorePages()
                            ? $this->buildPageUrl($baseUrl, $paginator->currentPage() + 1, $pageSize, $queryParams)
                            : null,
            ];

            $meta = [
                'current_page' => $paginator->currentPage(),
                'from'         => $paginator->firstItem() ?? 0,
                'last_page'    => $paginator->lastPage(),
                'path'         => $baseUrl,
                'per_page'     => $paginator->perPage(),
                'to'           => $paginator->lastItem() ?? 0,
                'total'        => $paginator->total(),
            ];

            return response()->json([
                'data'  => $paginator->items(),
                'links' => $links,
                'meta'  => $meta,
            ], 200, ['x-api-version' => 'v1']);

        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
                'file'  => $e->getFile(),
                'line'  => $e->getLine(),
            ], 500);
        }
    }

    private function buildPageUrl(string $baseUrl, int $page, int $size, array $extra = []): string
    {
        $params = array_merge($extra, [
            'page' => [
                'number' => $page,
                'size'   => $size,
            ],
        ]);

        return $baseUrl . '?' . http_build_query($params);
    }
}