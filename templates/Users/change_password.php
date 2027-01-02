<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $user
 */
?>
<div class="container-fluid px-4">
    <h1 class="mt-4">Change Password</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><?= $this->Html->link('Dashboard', ['controller' => 'Users', 'action' => 'dashboard']) ?></li>
        <li class="breadcrumb-item active">Change Password</li>
    </ol>

    <div class="card mb-4">
        <div class="card-body">
            <?= $this->Form->create(null, ['class' => 'row g-3']) ?>

            <div class="col-md-6">
                <?= $this->Form->control('current_password', [
                    'type' => 'password',
                    'label' => 'Current Password',
                    'class' => 'form-control',
                    'required' => true,
                    'autocomplete' => 'current-password',
                    'value' => '',
                ]) ?>
            </div>

            <div class="w-100"></div>

            <div class="col-md-6">
                <?= $this->Form->control('new_password', [
                    'type' => 'password',
                    'label' => 'New Password (min 12 characters)',
                    'class' => 'form-control',
                    'required' => true,
                    'minlength' => 12,
                    'autocomplete' => 'new-password',
                    'value' => '',
                ]) ?>
            </div>

            <div class="col-md-6">
                <?= $this->Form->control('confirm_password', [
                    'type' => 'password',
                    'label' => 'Confirm New Password',
                    'class' => 'form-control',
                    'required' => true,
                    'minlength' => 12,
                    'autocomplete' => 'new-password',
                    'value' => '',
                ]) ?>
            </div>

            <div class="col-12 d-flex justify-content-between">
                <?= $this->Form->button(__('Update Password'), ['class' => 'btn btn-primary']) ?>
                <?= $this->Html->link('Cancel', ['action' => 'dashboard'], ['class' => 'btn btn-secondary']) ?>
            </div>

            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
