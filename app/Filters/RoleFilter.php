<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * RoleFilter
 *
 * Checks whether the authenticated user has one of the allowed role IDs.
 * The allowed role IDs are passed as filter arguments, e.g.:
 *   ['filter' => 'auth,role:1,2']
 * If the user does not have the required role, a 403 Forbidden response
 * is returned.
 */
class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // Ensure user is logged in – AuthFilter already checks, but guard here as well
        if (!session()->get('logged_in')) {
            return redirect()->to(base_url('login'))
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        // No role arguments means any logged‑in user is allowed
        if (empty($arguments)) {
            return null;
        }

        // Convert arguments to integer role IDs
        $allowed = array_map('intval', $arguments);
        $userRole = (int) session()->get('id_role');

        if (!in_array($userRole, $allowed, true)) {
            // Return a 403 Forbidden response
            $response = service('response');
            $response->setStatusCode(403);
            // Use a view if exists, otherwise plain text
            if (is_file(APPPATH . 'Views/errors/403.php')) {
                $response->setBody(view('errors/403'));
            } else {
                $response->setBody('403 Forbidden – Akses tidak diperbolehkan.');
            }
            return $response;
        }

        return null; // allowed
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // No post‑processing needed
    }
}
