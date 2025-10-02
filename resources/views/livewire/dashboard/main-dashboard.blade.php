<div class="py-10">
    <div class="max-w-7xl mx-auto space-y-8">
        <div>
            <h1 class="text-2xl font-semibold text-gray-800">Dashboard</h1>
            <p class="text-sm text-gray-500">Role: {{ ucfirst($role) }}</p>
        </div>

        @if ($role === 'admin')
            <div class="grid gap-6 md:grid-cols-3">
                <div class="p-6 bg-white shadow rounded-lg">
                    <p class="text-sm text-gray-500">Total Students</p>
                    <p class="mt-2 text-3xl font-semibold">{{ $adminStats['students_total'] ?? 0 }}</p>
                </div>
                <div class="p-6 bg-white shadow rounded-lg">
                    <p class="text-sm text-gray-500">Attendance Today</p>
                    <p class="mt-2 text-3xl font-semibold">{{ $adminStats['today_present_percent'] ?? 0 }}%</p>
                </div>
                <div class="p-6 bg-white shadow rounded-lg">
                    <p class="text-sm text-gray-500">Weekly Trend</p>
                    <div class="mt-3 space-y-1 text-sm text-gray-600">
                        @foreach (($adminStats['weekly'] ?? collect()) as $row)
                            <div class="flex items-center justify-between">
                                <span>{{ \Carbon\Carbon::parse($row['date'])->format('D d M') }}</span>
                                <span>{{ $row['present_percent'] }}%</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        @if (in_array($role, ['admin', 'manager', 'reception', 'teacher']))
            <div class="grid gap-8 lg:grid-cols-2">
                <div class="bg-white shadow rounded-lg p-6">
                    <h2 class="text-lg font-semibold">Manual Attendance</h2>
                    <livewire:attendance.manual-attendance-form :class-group-options="$availableClassGroups" />
                </div>

                <div class="bg-white shadow rounded-lg p-6">
                    <h2 class="text-lg font-semibold">Generate Today&#039;s QR Code</h2>
                    <livewire:attendance.generate-today-qr-code />
                </div>
            </div>
        @elseif ($role === 'student')
            <livewire:student.attendance-dashboard />
        @elseif ($role === 'guardian')
            <div class="bg-white shadow rounded-lg p-6">
                <p class="text-gray-700">Guardian features are coming soon. Contact the school office for attendance updates.</p>
            </div>
        @else
            <div class="bg-white shadow rounded-lg p-6">
                <p class="text-gray-700">No dashboard configuration found for the assigned role.</p>
            </div>
        @endif
    </div>
</div>
