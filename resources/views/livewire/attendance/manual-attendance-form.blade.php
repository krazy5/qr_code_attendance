<div class="space-y-6">
    @if (empty($classGroupOptions))
        <p class="text-sm text-gray-600">No class groups are assigned to your account yet.</p>
    @else
        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="block text-sm font-medium text-gray-700">Class Group</label>
                <select wire:model="selectedClassId" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                    <option value="">-- Select Class --</option>
                    @foreach ($classGroupOptions as $option)
                        <option value="{{ $option['id'] }}">{{ $option['name'] }}</option>
                    @endforeach
                </select>
                @error('selectedClassId')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Date</label>
                <input type="date" wire:model="selectedDate" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" />
                @error('selectedDate')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        @if ($isLoaded)
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Student</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Remarks</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse ($students as $studentId => $info)
                            <tr>
                                <td class="px-4 py-2">
                                    <div class="font-medium text-gray-800">{{ $info['name'] }}</div>
                                    <div class="text-xs text-gray-500">{{ $info['student_id_number'] }}</div>
                                </td>
                                <td class="px-4 py-2">
                                    <select wire:model="attendance.{{ $studentId }}.status" class="border-gray-300 rounded-md shadow-sm">
                                        @foreach (\App\Livewire\Attendance\ManualAttendanceForm::STATUSES as $status)
                                            <option value="{{ $status }}">{{ ucfirst($status) }}</option>
                                        @endforeach
                                    </select>
                                    @error('attendance.' . $studentId . '.status')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </td>
                                <td class="px-4 py-2">
                                    <input type="text" wire:model.defer="attendance.{{ $studentId }}.remarks" class="w-full border-gray-300 rounded-md shadow-sm" placeholder="Optional" />
                                    @error('attendance.' . $studentId . '.remarks')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-4 text-center text-sm text-gray-500">No students found for this class.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex justify-end">
                <button wire:click="save" wire:loading.attr="disabled" class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded-md shadow-sm hover:bg-indigo-500">
                    <span wire:loading.remove wire:target="save">Save Attendance</span>
                    <span wire:loading wire:target="save">Saving...</span>
                </button>
            </div>
        @elseif ($selectedClassId)
            <p class="text-sm text-gray-600">Loading students...</p>
        @endif

        @if ($feedback)
            <div class="p-3 text-sm text-green-700 bg-green-100 rounded-md">
                {{ $feedback }}
            </div>
        @endif
    @endif
</div>
