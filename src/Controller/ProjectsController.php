<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\ExploreSetup;
use Cake\Event\EventInterface;
use Cake\Http\Response;
use Cake\ORM\Query\SelectQuery;

/**
 * Visitor / company page: browse student projects.
 * Bookmarks are kept in the browser session until the login module exists.
 */
class ProjectsController extends AppController
{
    public function initialize(): void
    {
        parent::initialize();
        (new ExploreSetup())->run();
    }

    /**
     * Students cannot open the Explore pages. Visitors and companies can.
     */
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);

        $user = $this->Auth->user();
        if ($user !== null && $user->role === 'student') {
            $this->Flash->error('You do not have access to that page.');
            $event->setResult($this->redirect($this->Auth::HOME['student']));
        }
    }

    public function beforeRender(EventInterface $event): void
    {
        parent::beforeRender($event);
        $this->viewBuilder()->setLayout('explore');
        $this->set('bookmarks', (array)$this->request->getSession()->read('Bookmarks'));
    }

    public function index(): void
    {
        $this->listing(false);
    }

    public function bookmarks(): void
    {
        $this->listing(true);
        $this->viewBuilder()->setTemplate('index');
    }

    public function view(?string $id = null): void
    {
        $project = $this->published()->where(['id' => $id])->firstOrFail();
        // A student's own project keeps its video (uploaded file or link) with the submission.
        $video = $project->video;
        if ($project->submission_id) {
            $submission = $this->fetchTable('StudentSubmissions')->get($project->submission_id);
            $video = $submission->video_url ?: $submission->video_file;
        }
        $this->set(compact('project', 'video'));
        $type = $this->request->getQuery('type');
        $this->set('type', in_array($type, ['contract', 'demo'], true) ? $type : 'internship');
        $this->set('back', $this->request->getSession()->read('LastList') ?: ['action' => 'index']);
    }

    public function bookmark(?string $id = null): Response
    {
        $this->request->allowMethod('post');
        $project = $this->published()->where(['id' => $id])->firstOrFail();
        $session = $this->request->getSession();
        $saved = (array)$session->read('Bookmarks');
        if (isset($saved[$project->id])) {
            unset($saved[$project->id]);
        } else {
            $saved[$project->id] = $project->id;
        }
        $session->write('Bookmarks', $saved);

        return $this->redirect($this->referer(['action' => 'index'], true));
    }

    public function offer(?string $id = null): Response
    {
        $this->request->allowMethod('post');
        $project = $this->published()->where(['id' => $id])->firstOrFail();
        $Offers = $this->fetchTable('ProjectOffers');
        $offer = $Offers->newEntity($this->request->getData(), ['fields' => ['company', 'email', 'type', 'message']]);
        $offer->project_id = $project->id;

        if ($Offers->save($offer)) {
            $this->Flash->success('Your request has been sent.');
        } else {
            $this->Flash->error('Request not sent. Please check the company name and email.');
        }

        return $this->redirect(['action' => 'view', $project->id]);
    }

    private function published(): SelectQuery
    {
        // A student's project shows only while the lecturer's approval still stands.
        $approved = $this->fetchTable('StudentSubmissions')->find()
            ->select(['id'])->where(['status IN' => ['Approved', 'Locked']]);

        return $this->fetchTable('Projects')->find()->where([
            'is_published' => true,
            'OR' => ['submission_id IS' => null, 'submission_id IN' => $approved],
        ]);
    }

    private function listing(bool $onlyBookmarks): void
    {
        $filters = [];
        foreach (['q', 'year', 'category', 'tech', 'programme', 'sort'] as $key) {
            $value = $this->request->getQuery($key);
            $filters[$key] = is_string($value) ? mb_substr(trim($value), 0, 100) : '';
        }

        // Remembered so "Back to projects" returns to the same search.
        $this->request->getSession()->write('LastList', [
            'action' => $onlyBookmarks ? 'bookmarks' : 'index',
            '?' => array_filter($filters),
        ]);

        $query = $this->published();
        if ($onlyBookmarks) {
            $saved = array_values((array)$this->request->getSession()->read('Bookmarks'));
            $query->where(['id IN' => $saved ?: [0]]);
        }
        if ($filters['q'] !== '') {
            $like = '%' . $filters['q'] . '%';
            $query->where(['OR' => ['title LIKE' => $like, 'category LIKE' => $like, 'tech_stack LIKE' => $like]]);
        }
        foreach (['year', 'category', 'programme'] as $key) {
            if ($filters[$key] !== '') {
                $query->where([$key => $filters[$key]]);
            }
        }
        if ($filters['tech'] !== '') {
            $query->where(['tech_stack LIKE' => '%' . $filters['tech'] . '%']);
        }
        $order = ['oldest' => ['year' => 'ASC', 'id' => 'DESC'], 'title' => ['title' => 'ASC']];
        $query->orderBy($order[$filters['sort']] ?? ['year' => 'DESC', 'id' => 'ASC']);

        $years = $categories = $programmes = $techs = [];
        foreach ($this->published()->all() as $p) {
            $years[$p->year] = $p->year;
            $categories[$p->category] = $p->category;
            $programmes[$p->programme] = $p->programme;
            foreach (array_filter(array_map('trim', explode(',', $p->tech_stack))) as $t) {
                $techs[$t] = $t;
            }
        }
        krsort($years);
        ksort($categories);
        ksort($programmes);
        ksort($techs);

        $this->set('projects', $query->all());
        $this->set(compact('filters', 'years', 'categories', 'programmes', 'techs', 'onlyBookmarks'));
    }
}
