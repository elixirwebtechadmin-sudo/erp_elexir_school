<?php

namespace App\Filters;

use App\Libraries\ApiTokens;
use CodeIgniter\Filters\CSRF as Base;
use CodeIgniter\HTTP\RequestInterface;

/**
 * CSRF for browser forms. Requests signed with an app token (Authorization: Bearer) carry no cookie-based authority
 * and a browser cannot add that header for another site, so they are not checked here.
 */
class Csrf extends Base
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (ApiTokens::bearer($request)) {
            return null;
        }

        return parent::before($request, $arguments);
    }
}
