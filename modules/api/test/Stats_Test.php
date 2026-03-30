<?php declare(strict_types=1);

/**
 * This contains tests relevant to the Stats endpoint
 *
 * PHP Version 8
 *
 * @category   API
 * @package    Tests
 * @subpackage Stats
 * @author     Sumit Das <sumitdas1708@icloud.com>
 * @license    http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link       https://www.github.com/aces/Loris/
 */
namespace LORIS\api\Test;

use \PHPUnit\Framework\TestCase;
use \Laminas\Diactoros\ServerRequest;

/**
 * PHPUnit class for API Stats tests
 *
 * @category   API
 * @package    Tests
 * @subpackage Stats
 * @author     Sumit Das <sumitdas1708@icloud.com>
 * @license    http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link       https://www.github.com/aces/Loris/
 */
class Stats_Test extends TestCase
{
    /**
     * A PSR Request object representing the incoming request
     * to test.
     *
     * @var \Psr\Http\Message\ServerRequestInterface
     */
    private $_request;

    /**
     * Provide an autoloader for the api module namespace.
     *
     * @return void
     */
    public static function setUpBeforeClass(): void
    {
        spl_autoload_register(
            function ($class) {
                if (strpos($class, "LORIS\\api\\") === 0) {
                    $fpath = __DIR__ . "/../php/"
                    . strtolower(substr($class, strlen("LORIS\\api\\")))
                    . ".class.inc";
                    $fpath = str_replace('\\', '/', $fpath);
                    if (!file_exists($fpath)) {
                        throw new \NotFound(
                            "Could not load module `api`: file `$fpath` " .
                            "does not exist"
                        );
                    }
                    include_once $fpath;
                }
            }
        );
    }

    /**
     * Set a blank server request.
     *
     * @return void
     */
    public function setUp(): void
    {
        $this->_request = new ServerRequest();
    }

    /**
     * Test that an anonymous user gets a 401 Unauthorized response
     *
     * @return void
     */
    public function testStatsAnonymousUser(): void
    {
        $handler = $this->getMockBuilder('\LORIS\api\Endpoints\Stats')
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();

        $request = $this->_request
            ->withAttribute('pathparts', ['stats'])
            ->withAttribute('LORIS-API-Version', 'v0.0.3')
            ->withAttribute('user', new \LORIS\AnonymousUser())
            ->withMethod('GET');

        $response = $handler->handle($request);

        $this->assertEquals(
            401,
            $response->getStatusCode()
        );
    }

    /**
     * Test that an unsupported method returns 405 Method Not Allowed
     *
     * @return void
     */
    public function testStatsMethodNotAllowed(): void
    {
        $handler = $this->getMockBuilder('\LORIS\api\Endpoints\Stats')
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();

        $userMock = $this->createMock('\User');

        $request = $this->_request
            ->withAttribute('pathparts', ['stats'])
            ->withAttribute('LORIS-API-Version', 'v0.0.3')
            ->withAttribute('user', $userMock)
            ->withMethod('POST');

        $response = $handler->handle($request);

        $this->assertEquals(
            405,
            $response->getStatusCode()
        );
    }

    /**
     * Test that an authenticated user can get the stats correctly
     *
     * @return void
     */
    public function testStatsSuccess(): void
    {
        $handler = $this->getMockBuilder('\LORIS\api\Endpoints\Stats')
            ->disableOriginalConstructor()
            ->onlyMethods(['handleGET'])
            ->getMock();

        $handler->expects($this->once())
            ->method('handleGET')
            ->willReturn(
                new \LORIS\Http\Response\JsonResponse(
                    ['total_candidates' => 5, 'total_sessions' => 10]
                )
            );

        $userMock = $this->createMock('\User');

        $request = $this->_request
            ->withAttribute('pathparts', ['stats'])
            ->withAttribute('LORIS-API-Version', 'v0.0.3')
            ->withAttribute('user', $userMock)
            ->withMethod('GET');

        $response = $handler->handle($request);

        $this->assertEquals(
            200,
            $response->getStatusCode()
        );
        $this->assertEquals(
            ['total_candidates' => 5, 'total_sessions' => 10],
            json_decode((string) $response->getBody(), true)
        );
    }
}
