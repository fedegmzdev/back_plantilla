<?php

namespace App\Helpers;

use Illuminate\Http\JsonResponse;

class ApiResponse
{
    public static function success(mixed $data = null, string $message = 'OK', int $code = 200, $pagination = null): JsonResponse
    {
        $response = [
            'success' => true,
            'message' => $message,
            'data'    => $data,
        ];

        if ($pagination && method_exists($pagination, 'currentPage')) {
            $response['pagination'] = [
                'current_page' => $pagination->currentPage(),
                'last_page'    => $pagination->lastPage(),
                'per_page'     => $pagination->perPage(),
                'total'        => $pagination->total(),
            ];
        }

        return response()->json($response, $code);
    }

    public static function error(string $message = 'Error', int $code = 400, mixed $errors = null): JsonResponse
    {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== null) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $code);
    }

    public static function unauthorized(string $message = 'No autorizado'): JsonResponse
    {
        return self::error($message, 401);
    }

    public static function forbidden(string $message = 'Sin permisos'): JsonResponse
    {
        return self::error($message, 403);
    }

    public static function notFound(string $message = 'No encontrado'): JsonResponse
    {
        return self::error($message, 404);
    }

    public static function paginated($paginator, string $message = 'OK'): JsonResponse
    {
        return response()->json([
            'success'    => true,
            'message'    => $message,
            'data'       => $paginator->items(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ],
        ]);
    }
}