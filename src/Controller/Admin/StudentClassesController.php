<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use Cake\Datasource\EntityInterface;
use Cake\Http\Response;

/**
 * Admin: list, view, add, edit and delete classes, and choose the lecturer of each class.
 */
class StudentClassesController extends AdminController
{
    protected array $paginate = [
        'limit' => 10,
        'sortableFields' => ['name', 'programme'],
        'order' => ['StudentClasses.name' => 'ASC'],
    ];

    /**
     * @return void
     */
    public function index(): void
    {
        $filters = $this->filters(['q']);
        $query = $this->fetchTable('StudentClasses')->find()->contain(['Lecturers', 'Students']);
        if ($filters['q'] !== '') {
            $like = $this->like($filters['q']);
            $query->where(['OR' => [
                'StudentClasses.name LIKE' => $like,
                'StudentClasses.programme LIKE' => $like,
                'Lecturers.name LIKE' => $like,
            ]]);
        }
        $this->set('classes', $this->paginate($query));
        $this->set(compact('filters'));
    }

    /**
     * @param string|null $id Class ID.
     * @return void
     */
    public function view(?string $id = null): void
    {
        $class = $this->fetchTable('StudentClasses')->get(
            (int)$id,
            contain: ['Lecturers', 'Students' => ['sort' => ['Students.name' => 'ASC']]],
        );
        $this->set(compact('class'));
    }

    /**
     * @return \Cake\Http\Response|null
     */
    public function add(): ?Response
    {
        return $this->form($this->fetchTable('StudentClasses')->newEmptyEntity());
    }

    /**
     * @param string|null $id Class ID.
     * @return \Cake\Http\Response|null
     */
    public function edit(?string $id = null): ?Response
    {
        return $this->form($this->fetchTable('StudentClasses')->get((int)$id));
    }

    /**
     * @param string|null $id Class ID.
     * @return \Cake\Http\Response|null
     */
    public function delete(?string $id = null): ?Response
    {
        $this->request->allowMethod(['post', 'delete']);
        $Classes = $this->fetchTable('StudentClasses');
        $class = $Classes->get((int)$id);
        if ($this->fetchTable('Users')->exists(['class_id' => $class->id])) {
            $this->Flash->error("{$class->name} still has students. Move them to another class first.");
        } else {
            $Classes->deleteOrFail($class);
            $this->Auth->record('delete', 'Deleted class ' . $class->name);
            $this->Flash->success("Deleted {$class->name}.");
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Shared by add and edit.
     *
     * @param \Cake\Datasource\EntityInterface $class The class.
     * @return \Cake\Http\Response|null
     */
    private function form(EntityInterface $class): ?Response
    {
        $Classes = $this->fetchTable('StudentClasses');
        $isNew = $class->isNew();
        if ($this->request->is(['post', 'put', 'patch'])) {
            $class = $Classes->patchEntity($class, (array)$this->request->getData(), [
                'fields' => ['name', 'programme', 'lecturer_id'],
            ]);
            if ($Classes->save($class)) {
                $word = $isNew ? 'Added' : 'Updated';
                $this->Auth->record($isNew ? 'create' : 'update', "$word class {$class->name}");
                $this->Flash->success("$word {$class->name}.");

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error('Not saved. Please check the form.');
        }
        $lecturers = $this->fetchTable('Users')->find('list')
            ->where(['role' => 'lecturer'])->orderBy(['name' => 'ASC'])->all();
        $this->set(compact('class', 'lecturers'));

        return $this->render('form');
    }
}
