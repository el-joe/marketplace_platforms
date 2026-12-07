@include('errors.page', ['code' => method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : 500])
