<?php

declare(strict_types=1);

use App\Controllers\AuthenticateController;
use App\Controllers\DashboardController;
use App\Models\APITokenModel;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

/**
 * Alamat aplikasi, cookie "ingat saya", dan penolakan upload yang gagal.
 *
 * @internal
 */
final class WebEntryTest extends CIUnitTestCase
{
    private array $server;

    protected function setUp(): void
    {
        parent::setUp();
        $this->server = $_SERVER;
        cache()->save('app_translations_id', [], 300);
        $this->mockSession();
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
        $_FILES  = [];
        parent::tearDown();
    }

    public function testBaseUrlFollowsInstallFolder(): void
    {
        unset($_SERVER['app.baseURL'], $_ENV['app.baseURL'], $_SERVER['HTTPS']);
        $_SERVER['HTTP_HOST'] = 'host.test';

        foreach (['/index.php' => '/', '/public/index.php' => '/', '/e-meeting/public/index.php' => '/e-meeting/', '/app/index.php' => '/app/'] as $script => $path) {
            $_SERVER['SCRIPT_NAME'] = $script;
            $this->assertSame('http://host.test' . $path, (new App())->baseURL, $script);
        }
    }

    public function testRememberMeCookieReachesTheBrowser(): void
    {
        $detail = array_fill_keys([
            'employee_id', 'full_name', 'email', 'username', 'phone', 'avatar', 'department_id', 'department_name',
            'position_id', 'position_name', 'branch_id', 'branch_name',
        ], null) + ['id' => 1, 'role' => 2, 'is_active' => true];
        $users = $this->createMock(UserModel::class);
        $users->method('findByIdentity')->willReturn(['id' => 1, 'is_active' => true, 'password_hash' => password_hash('test-only', PASSWORD_BCRYPT)]);
        $users->method('getUserDetailById')->willReturn($detail);

        $request = service('request');
        $request->setGlobal('post', ['identity' => 'a', 'password' => 'test-only', 'remember' => 'on']);
        $controller = new AuthenticateController();
        $controller->initController($request, service('response'), service('logger'));
        $this->setPrivateProperty($controller, 'userModel', $users);
        $this->setPrivateProperty($controller, 'tokenModel', $this->createMock(APITokenModel::class));

        $response = $controller->processLogin();

        $this->assertTrue($response->hasCookie('remember_token'));
        $this->assertSame('/', $response->getCookie('remember_token')->getPath());
    }

    public function testRememberedVisitorSkipsTheLoginPage(): void
    {
        $request = service('request');
        $request->setGlobal('cookie', ['remember_token' => 'x']);
        $controller = new AuthenticateController();
        $controller->initController($request, service('response'), service('logger'));

        $this->assertStringEndsWith('/dashboard', $controller->index()->getHeaderLine('Location'));
    }

    public function testFailedUploadIsReportedAndMissingFileIsNot(): void
    {
        $upload = function (int $error): array {
            $_FILES = ['attachment_file' => ['name' => 'a.pdf', 'type' => 'application/pdf', 'tmp_name' => '', 'error' => $error, 'size' => 0]];
            $this->resetServices();
            $this->mockSession();
            if (method_exists(service('superglobals'), 'setFilesArray')) {
                service('superglobals')->setFilesArray($_FILES);
            }
            $controller = new DashboardController();
            $controller->initController(service('request'), service('response'), service('logger'));

            return self::getPrivateMethodInvoker($controller, 'handleBookingAttachmentUpload')();
        };

        $this->assertNull($upload(UPLOAD_ERR_NO_FILE)['error_response']);
        $this->assertSame(422, $upload(UPLOAD_ERR_INI_SIZE)['error_response']->getStatusCode());
    }
}
