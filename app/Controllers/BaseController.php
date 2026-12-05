<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * Extend this class in any new controllers:
 * ```
 *     class Home extends BaseController
 * ```
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    protected $systemModel;

    /**
     * Data user yang sedang login saat ini (lengkap dari session).
     * Dapat langsung dipanggil di controller mana pun dengan $this->currentUser.
     */
    protected ?array $currentUser = null;
    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */

    // protected $session;

    /**
     * @param CLIRequest|IncomingRequest $request
     *
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Load here all helpers you want to be available in your controllers that extend BaseController.
        // Caution: Do not put the this below the parent::initController() call below.
        // $this->helpers = ['form', 'url'];

        // Caution: Do not edit this line.
        parent::initController($request, $response, $logger);
        $this->systemModel = model(\App\Models\SystemModel::class);
        $this->currentUser = current_user();

        // Preload any models, libraries, etc, here.
        // $this->session = service('session');
    }

    /**
     * Helper praktis untuk menampilkan halaman atau respons HTTP 403 Forbidden
     *
     * @param string|null $message
     * @return ResponseInterface
     */
    protected function show403(?string $message = null): ResponseInterface
    {
        $errorCtrl = new ErrorController();
        $errorCtrl->initController($this->request, $this->response, $this->logger);
        return $errorCtrl->show403($message);
    }
}
