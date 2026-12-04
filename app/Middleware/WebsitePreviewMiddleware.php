<?php

declare(strict_types=1);

namespace App\Middleware;

final class WebsitePreviewMiddleware
{
    public function handle(): void
    {
        if (getenv('FOCUS_WEBSITE_PREVIEW') !== '1') {
            http_response_code(404);
            exit('Page introuvable.');
        }
    }
}
