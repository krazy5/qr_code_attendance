<?php

namespace App\Livewire\Dashboard;

use App\Models\ClassGroup;
use App\Services\AttendanceService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

class MainDashboard extends Component
{
    public string $role;

    public array $adminStats = [];

    public array $availableClassGroups = [];

    #[Layout('layouts.app')]
    public function render(): View
    {
        return view('livewire.dashboard.main-dashboard');
    }

    public function mount(AttendanceService $attendanceService): void
    {
        $user = Auth::user();
        $this->role = $user->getRoleNames()->first() ?? 'student';

        if (in_array($this->role, ['admin', 'manager', 'reception', 'teacher'])) {
            $this->availableClassGroups = $this->resolveClassGroups($user->getKey());
        }

        if ($this->role === 'admin') {
            $this->adminStats = $attendanceService->computeAdminStats(now());
        }
    }

    protected function resolveClassGroups(int $userId): array
    {
        $user = Auth::user();

        $query = ClassGroup::query()->orderBy('name');

        if ($user->hasRole('teacher')) {
            $query->whereHas('teachers', fn ($builder) => $builder->where('user_id', $userId));
        }

        return $query->get()->map(fn ($group) => [
            'id' => $group->getKey(),
            'name' => $group->name,
        ])->all();
    }
}


