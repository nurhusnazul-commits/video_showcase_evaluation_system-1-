<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\AppController;

/**
 * Parent of every admin page. Only admins can get in.
 */
abstract class AdminController extends AppController
{
    protected ?array $allowedRoles = ['admin'];

    /**
     * @return void
     */
    public function initialize(): void
    {
        parent::initialize();
        $this->usePortal();
    }

    /**
     * Read the search and filter values from the URL as short, safe text.
     *
     * @param list<string> $keys Filter names.
     * @return array<string, string>
     */
    protected function filters(array $keys): array
    {
        $filters = [];
        foreach ($keys as $key) {
            $value = $this->request->getQuery($key);
            $filters[$key] = is_string($value) ? mb_substr(trim($value), 0, 100) : '';
        }

        return $filters;
    }

    /**
     * Text for a LIKE search. % and _ are treated as normal letters.
     *
     * @param string $text Search text.
     * @return string
     */
    protected function like(string $text): string
    {
        return '%' . addcslashes($text, '\\%_') . '%';
    }
}
