<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Models\Reminder;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ReminderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $reminders = Reminder::where('user_id', auth()->id())
            ->when($request->start, function($q) use ($request) {
                $q->where('reminder_date', '>=', $request->start);
            })
            ->when($request->end, function($q) use ($request) {
                $q->where('reminder_date', '<=', $request->end);
            })
            ->orderBy('reminder_date')
            ->get();
        
        $events = $reminders->map(function($reminder) {
            return [
                'id' => $reminder->id,
                'title' => $reminder->title,
                'description' => $reminder->description,
                'start' => $reminder->reminder_date->format('Y-m-d H:i:s'),
                'end' => $reminder->reminder_time ? $reminder->reminder_time->format('Y-m-d H:i:s') : $reminder->reminder_date->format('Y-m-d H:i:s'),
                'color' => $reminder->color,
                'allDay' => false,
                'extendedProps' => [
                    'is_completed' => $reminder->is_completed,
                    'description' => $reminder->description,
                ]
            ];
        });
        
        return response()->json($events);
    }
    
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'reminder_date' => 'required|date',
            'reminder_time' => 'nullable|date',
            'color' => 'nullable|string',
        ]);
        
        $reminder = Reminder::create([
            'user_id' => auth()->id(),
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'reminder_date' => $validated['reminder_date'],
            'reminder_time' => $validated['reminder_time'] ?? null,
            'color' => $validated['color'] ?? '#198754',
            'is_completed' => false,
        ]);
        
        return response()->json([
            'success' => true,
            'reminder' => $reminder,
            'event' => [
                'id' => $reminder->id,
                'title' => $reminder->title,
                'start' => $reminder->reminder_date->format('Y-m-d H:i:s'),
                'color' => $reminder->color,
            ]
        ]);
    }
    
    public function update(Request $request, $id): JsonResponse
    {
        $reminder = Reminder::where('user_id', auth()->id())->findOrFail($id);
        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'reminder_date' => 'required|date',
            'reminder_time' => 'nullable|date',
            'color' => 'nullable|string',
        ]);
        
        $reminder->update($validated);
        
        return response()->json(['success' => true, 'reminder' => $reminder]);
    }
    
    public function destroy($id): JsonResponse
    {
        $reminder = Reminder::where('user_id', auth()->id())->findOrFail($id);
        $reminder->delete();
        
        return response()->json(['success' => true]);
    }
    
    public function toggleComplete($id): JsonResponse
    {
        $reminder = Reminder::where('user_id', auth()->id())->findOrFail($id);
        $reminder->is_completed = !$reminder->is_completed;
        $reminder->save();
        
        return response()->json(['success' => true, 'is_completed' => $reminder->is_completed]);
    }
}