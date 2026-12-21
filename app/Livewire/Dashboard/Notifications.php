<?php

namespace App\Livewire\Dashboard;

use Illuminate\Notifications\DatabaseNotification;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Dashboard → Notifications: everything the bell has shown the signed-in
 * person, newest first. Each person only ever sees and changes their own.
 * Old ones are removed after Settings → Trash and data retention.
 */
class Notifications extends Component
{
    use WithPagination;

    #[Url(as: 'show', except: 'all')]
    public string $show = 'all';

    public function updatedShow(): void
    {
        $this->show = in_array($this->show, ['all', 'unread'], true) ? $this->show : 'all';
        $this->resetPage();
    }

    /** Open one: mark it read, then go where it points. */
    public function open(string $id): void
    {
        $notification = $this->own($id);
        $notification->markAsRead();
        $url = $notification->data['url'] ?? null;

        // Only to this site: the stored link was built with route(), never from input.
        if ($url && str_starts_with($url, url('/'))) {
            $this->redirect($url, navigate: false);
        }
    }

    public function toggleRead(string $id): void
    {
        $notification = $this->own($id);
        $notification->read() ? $notification->markAsUnread() : $notification->markAsRead();
    }

    public function markAllRead(): void
    {
        auth()->user()->unreadNotifications()->update(['read_at' => now()]);
        $this->dispatch('toast', message: __('All notifications marked as read.'));
    }

    public function delete(string $id): void
    {
        $this->own($id)->delete();
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.dashboard.notifications', [
            'notifications' => $user->notifications()->when($this->show === 'unread', fn ($q) => $q->whereNull('read_at'))->paginate(20),
            'unread' => $user->unreadNotifications()->count(),
        ]);
    }

    private function own(string $id): DatabaseNotification
    {
        return auth()->user()->notifications()->whereKey($id)->firstOrFail();
    }
}
