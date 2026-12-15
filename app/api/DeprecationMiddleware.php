<?php

namespace app\api;

use flight\Engine;

class DeprecationMiddleware
{
    public const SUNSET = 'Tue, 15 Jun 2027 00:00:00 GMT';
    public const SUCCESSOR_LINK = '</api/v2/commandes>; rel="successor-version"';

    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function before(array $params): void
    {
        $this->app->response()
            ->header('Deprecation', 'true')
            ->header('Sunset', self::SUNSET)
            ->header('Link', self::SUCCESSOR_LINK);
    }
}
