<?php declare(strict_types=1);

/**
 * This implements the Stats endpoint class
 *
 * PHP Version 8
 *
 * @category API
 * @package  Loris
 * @author   Sumit Das <sumitdas1708@icloud.com>
 * @license  http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link     https://github.com/aces/Loris
 */
namespace LORIS\api\Endpoints;

use \Psr\Http\Message\ServerRequestInterface;
use \Psr\Http\Message\ResponseInterface;
use \LORIS\api\Endpoint;

/**
 * A class for handling the api/v????/stats endpoint.
 *
 * @category API
 * @package  Loris
 * @author   Sumit Das <sumitdas1708@icloud.com>
 * @license  http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link     https://github.com/aces/Loris
 */
class Stats extends Endpoint implements \LORIS\Middleware\ETagCalculator
{
    /**
     * A cache of the results of the stats/ endpoint
     */
    private $_cache;

    /**
     * Only logged in users can see stats.
     *
     * @param \User $user The user whose access is being checked
     *
     * @return boolean true if access is permitted
     */
    private function _innerHasAccess(\User $user) : bool
    {
        return !($user instanceof \LORIS\AnonymousUser);
    }

    /**
     * Return which methods are supported by this endpoint.
     *
     * @return array supported HTTP methods
     */
    protected function allowedMethods() : array
    {
        return ['GET'];
    }

    /**
     * Versions of the LORIS API which are supported by this
     * endpoint.
     *
     * @return array a list of supported API versions.
     */
    protected function supportedVersions() : array
    {
        return [
            'v0.0.3',
            'v0.0.4-dev',
        ];
    }

    /**
     * Handles a request starts with /stats/
     *
     * @param ServerRequestInterface $request The incoming PSR7 request
     *
     * @return ResponseInterface The outgoing PSR7 response
     */
    public function handle(ServerRequestInterface $request) : ResponseInterface
    {
        $user = $request->getAttribute('user');
        if (!$this->_innerHasAccess($user)) {
            return new \LORIS\Http\Response\JSON\Unauthorized();
        }

        $pathparts = $request->getAttribute('pathparts');

        if (count($pathparts) === 1) {
            switch ($request->getMethod()) {
            case 'GET':
                return $this->handleGET();

            case 'OPTIONS':
                return (new \LORIS\Http\Response())
                    ->withHeader('Allow', $this->allowedMethods());
            default:
                return new \LORIS\Http\Response\JSON\MethodNotAllowed(
                    $this->allowedMethods()
                );
            }
        }

        return new \LORIS\Http\Response\JSON\NotFound();
    }

    /**
     * Returns aggregate statistics for this LORIS instance.
     *
     * @return ResponseInterface
     */
    protected function handleGET() : ResponseInterface
    {
        if (!isset($this->_cache)) {
            $db = \NDB_Factory::singleton()->database();

            $candidateQuery  = $db->pselectRow(
                "SELECT COUNT(*) as total FROM candidate",
                []
            );
            $totalCandidates = (int)($candidateQuery['total'] ?? 0);

            $sessionQuery  = $db->pselectRow(
                "SELECT COUNT(*) as total FROM session",
                []
            );
            $totalSessions = (int)($sessionQuery['total'] ?? 0);

            $this->_cache = [
                'total_candidates' => $totalCandidates,
                'total_sessions'   => $totalSessions,
            ];
        }

        return new \LORIS\Http\Response\JsonResponse(
            $this->_cache
        );
    }

    /**
     * Implements the ETagCalculator interface
     *
     * @param ServerRequestInterface $request The PSR7 incoming request.
     *
     * @return string etag summarizing value of this request.
     */
    public function ETag(ServerRequestInterface $request) : string
    {
        return md5(json_encode($this->handleGET()->getBody()));
    }
}
