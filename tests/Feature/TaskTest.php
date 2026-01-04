<?php

use App\Models\Task;
use App\Models\User;

it('redirects guests to login for task routes', function () {
    $task = Task::factory()->create();

    $this->get(route('tasks.index'))->assertRedirectToRoute('login');
    $this->get(route('tasks.create'))->assertRedirectToRoute('login');
    $this->get(route('tasks.edit', $task))->assertRedirectToRoute('login');
});

it('shows the task index for authenticated users', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('tasks.index'));

    $response->assertOk();
});

it('can create a new task', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('tasks.store'), [
        'title' => 'My first task',
        'description' => 'This is a test task',
    ]);

    $response
        ->assertRedirect(route('tasks.index'))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('tasks', [
        'title' => 'My first task',
        'description' => 'This is a test task',
        'is_done' => false,
    ]);
});

it('validates required title when creating a task', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('tasks.store'), [
        'title' => '',
        'description' => 'Task without title',
    ]);

    $response
        ->assertSessionHasErrors('title');
});

it('can update a task', function () {
    $user = User::factory()->create();
    $task = Task::factory()->create([
        'title' => 'Old title',
        'description' => 'Old description',
        'is_done' => false,
    ]);

    $response = $this->actingAs($user)->put(route('tasks.update', $task), [
        'title' => 'Updated title',
        'description' => 'Updated description',
        'is_done' => true,
    ]);

    $response
        ->assertRedirect(route('tasks.index'))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('tasks', [
        'id' => $task->id,
        'title' => 'Updated title',
        'description' => 'Updated description',
        'is_done' => true,
    ]);
});

it('can delete a task', function () {
    $user = User::factory()->create();
    $task = Task::factory()->create();

    $response = $this->actingAs($user)->delete(route('tasks.destroy', $task));

    $response
        ->assertRedirect(route('tasks.index'))
        ->assertSessionHas('status');

    $this->assertDatabaseMissing('tasks', [
        'id' => $task->id,
    ]);
});

it('can toggle a task as done and open again', function () {
    $user = User::factory()->create();
    $task = Task::factory()->create([
        'is_done' => false,
    ]);

    $this->actingAs($user)->patch(route('tasks.toggle', $task));

    $this->assertTrue($task->fresh()->is_done);

    $this->actingAs($user)->patch(route('tasks.toggle', $task));

    $this->assertFalse($task->fresh()->is_done);
});
