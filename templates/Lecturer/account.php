<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $entity
 * @var \App\Model\Entity\User|null $authUser
 */
?>
<div class="mb-3">
    <h3 class="fw-bold mb-1">My Account</h3>
    <p class="text-muted mb-0">Your details and password.</p>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Details</h5>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3">
                            <small class="text-muted d-block">Name</small>
                            <strong><?= h($entity->name) ?></strong>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3">
                            <small class="text-muted d-block">Email</small>
                            <strong><?= h($entity->email) ?></strong>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3">
                            <small class="text-muted d-block">Role</small>
                            <strong class="text-capitalize"><?= h($entity->role) ?></strong>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3">
                            <small class="text-muted d-block">Staff number</small>
                            <strong><?= h($entity->id_number ?? '-') ?></strong>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3">
                            <small class="text-muted d-block">Last login</small>
                            <strong>
                                <?= $entity->last_login ? h($entity->last_login->setTimezone('Asia/Kuala_Lumpur')->format('d M Y, g:i A')) : '-' ?>
                            </strong>
                        </div>
                    </div>
                </div>
                <p class="text-muted small mt-3 mb-0">To change these details, please contact the admin.</p>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Change password</h5>
                <?= $this->Form->create(null, ['url' => ['action' => 'account']]) ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Current password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">New password</label>
                        <input type="password" name="new_password" class="form-control" required>
                        <div class="form-text">At least 8 characters, with a letter and a number.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">New password again</label>
                        <input type="password" name="new_password_again" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-teal w-100">Change password</button>
                <?= $this->Form->end() ?>
            </div>
        </div>
    </div>
</div>