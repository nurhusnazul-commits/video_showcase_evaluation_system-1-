<?php
declare(strict_types=1);

/**
 * CakePHP(tm) : Rapid Development Framework (https://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link      https://cakephp.org CakePHP(tm) Project
 * @since     0.2.9
 * @license   https://opensource.org/licenses/mit-license.php MIT License
 */
namespace App\Controller;

use Cake\Controller\Controller;
use Cake\Event\EventInterface;

/**
 * Application Controller
 *
 * Add your application-wide methods in the class below, your controllers
 * will inherit them.
 *
 * @link https://book.cakephp.org/5/en/controllers.html#the-app-controller
 */
class AppController extends Controller
{
    /**
     * Who can open the pages of a controller. Set this in your own controller:
     *
     * - null: everybody, no login needed (default)
     * - []: every logged-in user
     * - ['student', 'lecturer']: only these roles
     *
     * @var list<string>|null
     */
    protected ?array $allowedRoles = null;

    /**
     * Initialization hook method.
     *
     * Use this method to add common initialization code like loading components.
     *
     * e.g. `$this->loadComponent('FormProtection');`
     *
     * @return void
     */
    public function initialize(): void
    {
        parent::initialize();

        $this->loadComponent('Flash');
        $this->loadComponent('Auth');

        /*
         * Enable the following component for recommended CakePHP form protection settings.
         * see https://book.cakephp.org/5/en/controllers/components/form-protection.html
         */
        //$this->loadComponent('FormProtection');
    }

    /**
     * Stop people who are not allowed to open the page.
     *
     * @param \Cake\Event\EventInterface $event The event.
     * @return void
     */
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);
        if ($this->allowedRoles === null) {
            return;
        }
        // Protected pages are not kept by the browser, so "Back" shows nothing after logout.
        $this->response = $this->response->withDisabledCache();

        $user = $this->Auth->user();
        if ($user === null) {
            $this->Flash->error('Please log in first.');
            $target = $this->request->is('get') ? $this->request->getRequestTarget() : null;
            $event->setResult($this->redirect([
                'prefix' => false,
                'controller' => 'Users',
                'action' => 'login',
                '?' => array_filter(['redirect' => $target]),
            ]));
        } elseif ($this->allowedRoles && !in_array($user->role, $this->allowedRoles, true)) {
            $this->Flash->error('You do not have access to that page.');
            $event->setResult($this->redirect($this->Auth::HOME[$user->role]));
        }
    }

    /**
     * Give every page the logged-in user as $authUser.
     *
     * @param \Cake\Event\EventInterface $event The event.
     * @return void
     */
    public function beforeRender(EventInterface $event): void
    {
        parent::beforeRender($event);
        if ($this->components()->has('Auth')) {
            $this->set('authUser', $this->Auth->user());
        }
    }

    /**
     * Use the Bootstrap layout with the side menu (or 'auth' for the login pages).
     *
     * @param string $layout Layout name.
     * @return void
     */
    protected function usePortal(string $layout = 'portal'): void
    {
        $this->viewBuilder()
            ->setLayout($layout)
            ->addHelper('Form', ['templates' => 'portal_form'])
            ->addHelper('Paginator', ['templates' => 'portal_paginator'])
            ->addHelper('Time', ['outputTimezone' => 'Asia/Kuala_Lumpur']);
    }
}
