<?php
/**
 * This source file is subject to the MIT License.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this package.
 */
declare(strict_types=1);

namespace Stub\Config;

use Phalcon\Mvc\Micro;
use Phalcon\Mvc\Micro\Collection;
use Stub\Module\Admin\Controller\Index;
use Stub\Module\Admin\Controller\User;

/**
 * Handlers that return a callable mounting the routes, rather than
 * mounting them on the $app in scope.
 */
return static function (Micro $app): void {
    $app->mount(
        (new Collection())
            ->setHandler(User::class, true)
            ->setPrefix('/users')
            ->get('/', 'indexAction', 'apiUsers')
            ->get('/{id:[0-9]+}', 'readAction', 'apiUserRead'),
    );
    $app->mount(
        (new Collection())
            ->setHandler(Index::class, true)
            ->setPrefix('/')
            ->get('/', 'indexAction', 'apiIndex'),
    );
};
